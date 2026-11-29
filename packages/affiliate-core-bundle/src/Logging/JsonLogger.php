<?php

declare(strict_types=1);

namespace AffiliateFlow\Core\Logging;

// Compatibility alias for existing consumers.
class_alias(\AffiliateFlow\Core\Infrastructure\Logging\JsonLogger::class, __NAMESPACE__.'\\JsonLogger');
