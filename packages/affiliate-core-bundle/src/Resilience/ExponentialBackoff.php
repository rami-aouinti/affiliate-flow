<?php

declare(strict_types=1);

namespace AffiliateFlow\Core\Resilience;

// Compatibility alias; use the canonical namespace for new code.
class_alias(\AffiliateFlow\Core\Domain\Resilience\ExponentialBackoff::class, __NAMESPACE__.'\\ExponentialBackoff');
