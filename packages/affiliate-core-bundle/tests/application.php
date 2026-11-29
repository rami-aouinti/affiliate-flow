<?php
declare(strict_types=1);
require dirname(__DIR__).'/vendor/autoload.php';
use AffiliateFlow\Core\Application\Port\Clock;
use AffiliateFlow\Core\Application\Port\Sleeper;
use AffiliateFlow\Core\Application\Resilience\CircuitBreaker;
use AffiliateFlow\Core\Application\Resilience\RetryExecutor;
use AffiliateFlow\Core\Domain\Resilience\ExponentialBackoff;
use AffiliateFlow\Core\Application\Port\TokenVerifier;
use AffiliateFlow\Core\Application\Security\AccessPolicy;
use AffiliateFlow\Core\Application\Port\Inbox;
use AffiliateFlow\Core\Application\Port\TransactionManager;
use AffiliateFlow\Core\Application\Messaging\IdempotentConsumer;
use AffiliateFlow\Core\Domain\Event\EventEnvelope;
use AffiliateFlow\Core\Domain\Identity\Uuid;

function expect(bool $ok,string $label): void { if (!$ok) { throw new RuntimeException($label); } echo "OK $label\n"; }
$clock=new class implements Clock { public float $time=100; public function now(): float {return $this->time;} };
$breaker=new CircuitBreaker($clock,1,30);
try {$breaker->call(fn()=>throw new RuntimeException('fail'));}catch(RuntimeException){}
expect($breaker->state()==='open','open');
$clock->time=130;
expect($breaker->state()==='half-open','half-open');
expect($breaker->call(fn()=>42)===42&&$breaker->state()==='closed','recovery');
$sleeper=new class implements Sleeper {public array $delays=[];public function sleep(int $milliseconds):void{$this->delays[]=$milliseconds;}};
$retry=new RetryExecutor($sleeper,new ExponentialBackoff(10,100));
$n=0;
expect($retry->execute(function()use(&$n){if(++$n<3){throw new RuntimeException('transient');}return 'ok';},fn($e)=>true)==='ok'&&$sleeper->delays===[10,20],'retry');
$verifier=new class implements TokenVerifier {public function verify(string $token):?array{return $token==='valid'?['roles'=>['merchant'],'scopes'=>['read']]:null;}};
$policy=new AccessPolicy($verifier);
expect($policy->authorize('valid','merchant',['read'])!==null&&$policy->authorize('valid','merchant',['write'])===null&&$policy->authorize('invalid','merchant',['read'])===null,'access policy');
$inbox=new class implements Inbox {private array $seen=[];public function claim(string $eventId):bool{if(isset($this->seen[$eventId])){return false;}$this->seen[$eventId]=true;return true;}};
$tx=new class implements TransactionManager {public function run(callable $work):mixed{return $work();}};
$consumer=new IdempotentConsumer($tx,$inbox);
$event=new EventEnvelope(Uuid::v4(),'Example',1,Uuid::v4(),1,[]);
$n=0;$project=function()use(&$n){++$n;};
expect($consumer->consume($event,$project)&&!$consumer->consume($event,$project)&&$n===1,'consumer deduplication');
echo "Core application tests: OK\n";
