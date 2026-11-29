<?php

declare(strict_types=1);

namespace App\Infrastructure\Import;

use Symfony\Component\HttpClient\HttpClient;

final class CatalogClient
{
    public function __construct(private readonly string $url, private readonly string $secret)
    {
    }

    /** @param list<array<string,mixed>> $rows
     * @return array{accepted:int,rejected:int}
     */
    public function import(string $id, string $merchant, array $rows): array
    {
        if (strlen($this->secret)<32) {
            throw new \RuntimeException('Catalog integration not configured.');
        }
        $payload = json_encode(['merchantId'=>$merchant,'rows'=>$rows], JSON_THROW_ON_ERROR);
        $response = HttpClient::create()->request('POST',$this->url,[
            'headers'=>['X-Feed-Catalog-Secret'=>$this->secret,'Idempotency-Key'=>$id,'Content-Type'=>'application/json'],
            'body'=>$payload,'timeout'=>15,'max_duration'=>30,'max_redirects'=>0,
        ]);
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
