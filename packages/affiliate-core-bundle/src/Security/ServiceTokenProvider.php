<?php

declare(strict_types=1);

namespace AffiliateFlow\Core\Security;

// Compatibility alias for existing consumers.
class_alias(\AffiliateFlow\Core\Infrastructure\Security\ServiceTokenProvider::class, __NAMESPACE__.'\\ServiceTokenProvider');
