<?php

declare(strict_types=1);

use App\Kernel;
use Nyholm\Psr7\Factory\Psr17Factory;
use Spiral\RoadRunner\Http\PSR7Worker;
use Spiral\RoadRunner\Worker;
use Symfony\Bridge\PsrHttpMessage\Factory\HttpFoundationFactory;
use Symfony\Bridge\PsrHttpMessage\Factory\PsrHttpFactory;

require dirname(__DIR__).'/vendor/autoload.php';

$factory = new Psr17Factory();
$worker = new PSR7Worker(Worker::create(), $factory, $factory, $factory);
$httpFactory = new HttpFoundationFactory();
$psrFactory = new PsrHttpFactory($factory, $factory, $factory, $factory);

while ($request = $worker->waitRequest()) {
    // Fresh kernel per request deliberately favors isolation over kernel reuse.
    $kernel = new Kernel($_SERVER['APP_ENV'] ?? 'dev', false);
    try {
        $symfonyRequest = $httpFactory->createRequest($request);
        $response = $kernel->handle($symfonyRequest);
        $worker->respond($psrFactory->createResponse($response));
        $kernel->terminate($symfonyRequest, $response);
    } catch (\Throwable) {
        $worker->getWorker()->error('Request processing failed.');
    } finally {
        $kernel->shutdown();
    }
}
