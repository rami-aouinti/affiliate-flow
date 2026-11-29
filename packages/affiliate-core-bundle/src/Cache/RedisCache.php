<?php

declare(strict_types=1);

namespace AffiliateFlow\Core\Cache;

// Compatibility alias for existing consumers.
class_alias(\AffiliateFlow\Core\Infrastructure\Cache\RedisCache::class, __NAMESPACE__.'\\RedisCache');
