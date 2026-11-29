<?php

declare(strict_types=1);

namespace App\Infrastructure\Security;

use AffiliateFlow\Core\EventIdentifier;
use Symfony\Component\HttpClient\HttpClient;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Symfony\Component\HttpKernel\Exception\ServiceUnavailableHttpException;
use Symfony\Component\HttpKernel\Exception\UnauthorizedHttpException;

final class FeedAuthorization
{
    public function __construct(private readonly string $url, private readonly string $secret)
    {
    }

    public function requireMerchant(Request $request, string $scope): string
    {
        if (!in_array($scope, ['feeds:read','feeds:write'], true)) {
            throw new \LogicException('Invalid feed scope.');
        }
        $header = $request->headers->get('Authorization', '');
        if (!preg_match('/^Bearer [^\s]+$/iD', $header) || strlen($header)>16400) {
            throw new UnauthorizedHttpException('Bearer');
        }
        if (strlen($this->secret)<32) {
            throw new ServiceUnavailableHttpException(5);
        }
        try {
            $response = HttpClient::create()->request('POST',$this->url,[
                'headers'=>['Authorization'=>$header,'X-Catalog-Auth-Secret'=>$this->secret,'X-Catalog-Required-Scope'=>$scope],
                'timeout'=>3,'max_duration'=>5,'max_redirects'=>0,
            ]);
            $status = $response->getStatusCode();
            $body = $status===200 ? $response->toArray(false) : [];
        } catch (\Exception) {
            throw new ServiceUnavailableHttpException(5);
        }
        if ($status===401) {
            throw new UnauthorizedHttpException('Bearer');
        }
        if ($status===403) {
            throw new AccessDeniedHttpException();
        }
        if ($status!==200 || !EventIdentifier::valid($body['merchantId'] ?? null)) {
            throw new ServiceUnavailableHttpException(5);
        }
        if ($body['merchantId']==='00000000-0000-4000-8000-000000000101') {
            throw new AccessDeniedHttpException();
        }

        return $body['merchantId'];
    }
}
