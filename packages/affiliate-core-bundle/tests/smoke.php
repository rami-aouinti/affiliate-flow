<?php
declare(strict_types=1);
require dirname(__DIR__).'/vendor/autoload.php';

use AffiliateFlow\Core\Validation\Uuid;
use AffiliateFlow\Core\Authorization\ScopePolicy;
use AffiliateFlow\Core\Tenant\TenantContext;
use AffiliateFlow\Core\Resilience\ExponentialBackoff;
use AffiliateFlow\Core\Resilience\CircuitBreaker;
use AffiliateFlow\Core\Health\HealthChecks;
use AffiliateFlow\Core\Event\EventEnvelope;
use AffiliateFlow\Core\Observability\TraceContext;
use AffiliateFlow\Core\Grpc\CallMetadata;
use AffiliateFlow\Core\Metrics\PrometheusText;

function check(bool $ok,string $label): void {
    if (!$ok) { throw new RuntimeException($label); }
    echo "OK $label\n";
}
$id=Uuid::v4();
check(Uuid::valid($id)&&$id[14]==='4','UUID');
check(!Uuid::valid('invalid'),'invalid UUID');
check(ScopePolicy::allows(['roles'=>['merchant'],'scopes'=>['read']],'merchant',['read']),'scope');
check(!ScopePolicy::allows(['roles'=>['merchant'],'scopes'=>[]],'merchant',['write']),'missing scope');
$ctx=new TenantContext($id,'subject');
$ctx->assertTenant($id);
try { $ctx->assertTenant(Uuid::v4()); throw new LogicException('Expected tenant rejection'); } catch (DomainException) { echo "OK tenant isolation\n"; }
$b=new ExponentialBackoff(5,300);
check($b->delay(1)===5&&$b->delay(20)===300,'backoff cap');
$breaker=new CircuitBreaker(1,30);
try { $breaker->call(fn()=>throw new RuntimeException('failure')); } catch (RuntimeException) {}
try { $breaker->call(fn()=>true); throw new LogicException('Expected open breaker'); } catch (RuntimeException $e) { check($e->getMessage()==='Circuit open.','circuit breaker'); }
check((new HealthChecks())->check(['db'=>fn()=>true])['status']==='up','health up');
check((new HealthChecks())->check(['db'=>fn()=>false])['status']==='down','health down');
$event=new EventEnvelope($id,'ExampleCreated',1,Uuid::v4(),1,[]);
check($event->jsonSerialize()['eventId']===$id,'event envelope');
$trace=TraceContext::fromHeader('00-'.str_repeat('a',32).'-'.str_repeat('b',16).'-01');
check($trace->traceId===str_repeat('a',32)&&$trace->parentSpanId===str_repeat('b',16),'trace propagation');
check(CallMetadata::options(100)['timeout']===100000,'RPC deadline');
check(CallMetadata::build('token',$trace)['authorization']===['Bearer token'],'RPC metadata');
check(str_contains(PrometheusText::render(['test_total'=>['counter',2]]),'test_total 2'),'metrics');
echo "Core smoke: OK\n";
