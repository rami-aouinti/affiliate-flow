<?php

declare(strict_types=1);

namespace App\Infrastructure\Security;

use App\Application\Partners\PartnerService;
use Doctrine\DBAL\Connection;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Symfony\Component\HttpKernel\Exception\UnauthorizedHttpException;

final class PartnerAuthorization
{
    public function __construct(
        private readonly PartnerService $partners,
        private readonly JwtVerifier $jwt,
        private readonly Connection $db,
    ) {
    }

    public function resolve(Request $request, string $role, string $scope): ?string
    {
        if (!in_array($role, ['merchant', 'publisher'], true)) {
            return null;
        }

        if (!$request->headers->has('Authorization')) {
            $key = $request->headers->get('X-Api-Key', '');

            return 'merchant' === $role ? $this->partners->merchantId($key) : $this->partners->publisherId($key);
        }

        $header = $request->headers->get('Authorization', '');
        $identity = preg_match('/^Bearer ([^\s]+)$/iD', $header, $matches) ? $this->jwt->verify($matches[1]) : null;
        if (null === $identity) {
            throw new UnauthorizedHttpException('Bearer', 'Invalid bearer token.');
        }

        if (!in_array($role, $identity['roles'], true) || !in_array($scope, $identity['scopes'], true)) {
            throw new AccessDeniedHttpException('Required role or scope missing.');
        }

        $column = 'merchant' === $role ? 'merchant_id' : 'publisher_id';
        $id = $this->db->fetchOne('SELECT '.$column.' FROM oidc_bindings WHERE issuer = ? AND subject = ?', [$identity['issuer'], $identity['subject']]);
        if (!is_string($id)) {
            throw new AccessDeniedHttpException('Identity has no authorized tenant.');
        }

        return $id;
    }
}
