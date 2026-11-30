<?php

declare(strict_types=1);

namespace App\Infrastructure\Security;

// Compatibility entry point; Symfony binds the canonical Core service explicitly.
class_alias(\AffiliateFlow\Core\Infrastructure\Security\JwtVerifier::class, __NAMESPACE__.'\\JwtVerifier');
