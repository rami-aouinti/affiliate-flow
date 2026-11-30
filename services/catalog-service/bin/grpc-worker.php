<?php
declare(strict_types=1);
require dirname(__DIR__).'/vendor/autoload.php';
$server=new \Spiral\RoadRunner\GRPC\Server(new \Spiral\RoadRunner\GRPC\Invoker(),['debug'=>false]);
$server->registerService(\App\Infrastructure\Grpc\CatalogImportInterface::class,new \App\Infrastructure\Grpc\CatalogImportService());
$server->serve(\Spiral\RoadRunner\Worker::create());
