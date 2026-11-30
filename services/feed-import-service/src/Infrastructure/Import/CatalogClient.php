<?php

declare(strict_types=1);

namespace App\Infrastructure\Import;

use AffiliateFlow\Core\Http\HttpClientFactory;

final class CatalogClient
{
    public function __construct(private readonly string $url, private readonly string $secret, private readonly ?ServiceTokenProvider $tokens = null, private readonly string $authMode = 'shared', private readonly string $productionUrl = '', private readonly ?\App\Infrastructure\Grpc\CatalogGrpcTransport $grpc = null, private readonly string $transport = 'rest')
    {
    }

    /** @param list<array<string,mixed>> $rows
     * @return array{accepted:int,rejected:int}
     */
    public function import(string $id, string $merchant, array $rows): array
    {
        if ($this->transport==='grpc') {
            if ($this->grpc===null||$this->authMode!=='oauth') { throw new \RuntimeException('gRPC requires OAuth and a configured transport.'); }
            return $this->grpc->import($id,$merchant,$rows);
        }
        if ($this->transport!=='rest') { throw new \RuntimeException('Invalid Catalog transport.'); }
        if ($this->authMode !== 'oauth' && ($this->authMode !== 'shared' || strlen($this->secret)<32)) {
            throw new \RuntimeException('Catalog integration not configured.');
        }
        $production = $merchant !== '00000000-0000-4000-8000-000000000101';
        if ($production && ($this->authMode !== 'oauth' || $this->productionUrl === '')) {
            throw new \RuntimeException('Production import requires OAuth.');
        }
        $url = $production ? $this->productionUrl : $this->url;
        $payload = json_encode(['merchantId'=>$merchant,'rows'=>$rows], JSON_THROW_ON_ERROR);
        $headers = ['Idempotency-Key'=>$id,'Content-Type'=>'application/json'];
        if ($this->authMode === 'oauth') {
            if ($this->tokens === null) {
                throw new \RuntimeException('Missing token provider.');
            }
            $headers['Authorization'] = 'Bearer '.$this->tokens->token();
        } else {
            $headers['X-Feed-Catalog-Secret'] = $this->secret;
        }
        $http = (new HttpClientFactory())->create(15,30);
        $response = $http->request('POST',$url,[
            'headers'=>$headers,'body'=>$payload,'timeout'=>15,'max_duration'=>30,'max_redirects'=>0,
        ]);
        if ($response->getStatusCode() === 401 && $this->authMode === 'oauth' && $this->tokens !== null) {
            $this->tokens->invalidate();
            $headers['Authorization'] = 'Bearer '.$this->tokens->token();
            $response = $http->request('POST',$url,[
                'headers'=>$headers,'body'=>$payload,'timeout'=>15,'max_duration'=>30,'max_redirects'=>0,
            ]);
        }
        if ($response->getStatusCode()!==200) {
            throw new \RuntimeException('Catalog import unavailable or rejected.');
        }
        $result = $response->toArray();
        if (!is_int($result['accepted'] ?? null) || !is_int($result['rejected'] ?? null)
            || $result['accepted']<0 || $result['rejected']<0 || $result['accepted']+$result['rejected']!==count($rows)) {
            throw new \RuntimeException('Invalid Catalog response.');
        }
        return ['accepted'=>$result['accepted'],'rejected'=>$result['rejected']];
    }
}
