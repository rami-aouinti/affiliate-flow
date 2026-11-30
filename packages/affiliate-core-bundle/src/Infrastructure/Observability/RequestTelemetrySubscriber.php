<?php

declare(strict_types=1);

namespace AffiliateFlow\Core\Infrastructure\Observability;

use AffiliateFlow\Core\Application\Port\Logger;
use OpenTelemetry\API\Globals;
use OpenTelemetry\API\Trace\SpanKind;
use OpenTelemetry\API\Trace\StatusCode;
use OpenTelemetry\API\Trace\Propagation\TraceContextPropagator;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Component\HttpKernel\Event\RequestEvent;
use Symfony\Component\HttpKernel\Event\ResponseEvent;
use Symfony\Component\HttpKernel\Event\FinishRequestEvent;
use Symfony\Component\HttpKernel\KernelEvents;

final class RequestTelemetrySubscriber implements EventSubscriberInterface
{
    public function __construct(private readonly Logger $logger,private readonly string $service,private readonly bool $tracing) {}
    public static function getSubscribedEvents(): array
    {
        return [KernelEvents::REQUEST=>['start',128],KernelEvents::RESPONSE=>['finish',-128],KernelEvents::FINISH_REQUEST=>['cleanup',-128]];
    }
    public function start(RequestEvent $event): void
    {
        if (!$event->isMainRequest()) { return; }
        $request=$event->getRequest();
        $request->attributes->set('_core_request_id',bin2hex(random_bytes(16)));
        $request->attributes->set('_core_start',hrtime(true));
        if (!$this->tracing) { return; }
        try {
            $carrier=['traceparent'=>$request->headers->get('traceparent',''),'tracestate'=>$request->headers->get('tracestate','')];
            $parent=TraceContextPropagator::getInstance()->extract($carrier);
            $span=Globals::tracerProvider()->getTracer($this->service)->spanBuilder('HTTP '.$request->getMethod())->setParent($parent)->setSpanKind(SpanKind::KIND_SERVER)->startSpan();
            $request->attributes->set('_core_span',$span);
            $request->attributes->set('_core_scope',$span->activate());
        } catch (\Throwable) {}
    }
    public function finish(ResponseEvent $event): void
    {
        if (!$event->isMainRequest()) { return; }
        $request=$event->getRequest();
        $response=$event->getResponse();
        $id=$request->attributes->get('_core_request_id');
        if (!is_string($id)) { return; }
        $response->headers->set('X-Request-ID',$id);
        $route=(string)$request->attributes->get('_route','unmatched');
        $status=$response->getStatusCode();
        $span=$request->attributes->get('_core_span');
        try {
            if ($span!==null) {
                $span->updateName($request->getMethod().' '.$route);
                $span->setAttribute('http.request.method',$request->getMethod())->setAttribute('http.route',$route)->setAttribute('http.response.status_code',$status);
                if ($status>=500) { $span->setStatus(StatusCode::STATUS_ERROR); }
            }
            $this->logger->log($status>=500?'error':'info','http.request',['service'=>$this->service,'request_id'=>$id,'trace_id'=>$span?->getContext()->getTraceId()??'','route'=>$route,'status'=>$status,'duration_ms'=>(hrtime(true)-(int)$request->attributes->get('_core_start'))/1000000]);
        } catch (\Throwable) {} finally { $this->end($request); }
    }
    public function cleanup(FinishRequestEvent $event): void
    {
        if ($event->isMainRequest()) { $this->end($event->getRequest()); }
    }
    private function end(\Symfony\Component\HttpFoundation\Request $request): void
    {
        $scope=$request->attributes->get('_core_scope');
        $span=$request->attributes->get('_core_span');
        $request->attributes->remove('_core_scope');$request->attributes->remove('_core_span');
        try { $scope?->detach(); } catch (\Throwable) {}
        try { $span?->end(); } catch (\Throwable) {}
    }
}
