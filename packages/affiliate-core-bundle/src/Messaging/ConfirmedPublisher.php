<?php

declare(strict_types=1);

namespace AffiliateFlow\Core\Messaging;

// Compatibility alias for existing consumers.
class_alias(\AffiliateFlow\Core\Infrastructure\Messaging\ConfirmedPublisher::class, __NAMESPACE__.'\\ConfirmedPublisher');
