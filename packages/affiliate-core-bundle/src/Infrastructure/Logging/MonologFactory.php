<?php

declare(strict_types=1);

namespace AffiliateFlow\Core\Infrastructure\Logging;

use Monolog\Logger;
use Monolog\Handler\StreamHandler;
use Monolog\Formatter\JsonFormatter;
use Monolog\Level;

final class MonologFactory
{
    public static function create(string $name): Logger
    {
        $logger=new Logger($name);
        $handler=new StreamHandler('php://stderr',Level::Info);
        $handler->setFormatter(new JsonFormatter());
        $logger->pushHandler($handler);
        return $logger;
    }
}
