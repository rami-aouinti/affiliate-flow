<?php
declare(strict_types=1);
use PHPUnit\Framework\TestCase;
use Doctrine\DBAL\DriverManager;
use Doctrine\DBAL\Tools\DsnParser;
use AffiliateFlow\Core\Infrastructure\Persistence\DbalIdempotencyStore;
use AffiliateFlow\Core\Domain\Exception\IdempotencyConflict;
use AffiliateFlow\Core\Domain\Identity\Uuid;
use AffiliateFlow\Core\Domain\Event\EventEnvelope;
use AffiliateFlow\Core\Outbox\Outbox;
use AffiliateFlow\Core\Infrastructure\Messaging\DurableOutboxRelay;
use AffiliateFlow\Core\Domain\Resilience\ExponentialBackoff;

final class PostgresEnterpriseTest extends TestCase
{
    public function testIdempotencyAndOutbox(): void
    {
        $url=getenv('CORE_TEST_DATABASE_URL');
        if (!$url) { self::markTestSkipped('Isolated PostgreSQL not configured'); }
        $db=DriverManager::getConnection((new DsnParser(['postgresql'=>'pdo_pgsql']))->parse($url));
        $schema='core_test_'.bin2hex(random_bytes(6));
        $db->executeStatement('CREATE SCHEMA '.$schema);
        try {
            $db->executeStatement('SET search_path TO '.$schema);
            foreach (['postgresql.sql','enterprise.sql'] as $file) {
                foreach (explode(';',file_get_contents(dirname(__DIR__,2).'/resources/sql/'.$file)) as $sql) {
                    if (trim($sql)!=='') { $db->executeStatement($sql); }
                }
            }
            $store=new DbalIdempotencyStore($db);
            $tenant=Uuid::v4();$hash=hash('sha256','body');$calls=0;
            $work=function()use(&$calls){++$calls;return ['ok'=>true];};
            self::assertSame(['ok'=>true],$store->execute($tenant,'create','key',$hash,$work));
            self::assertSame(['ok'=>true],$store->execute($tenant,'create','key',$hash,$work));
            self::assertSame(1,$calls);
            try {$store->execute($tenant,'create','key',hash('sha256','changed'),$work);self::fail('Expected conflict');}
            catch(IdempotencyConflict){self::assertSame(1,$calls);}
            $event=new EventEnvelope(Uuid::v4(),'Example',1,Uuid::v4(),1,[]);
            $db->transactional(fn()=> (new Outbox($db))->append($event));
            $relay=new DurableOutboxRelay($db,new ExponentialBackoff(1,10),1);
            self::assertSame(1,$relay->run(fn()=>throw new RuntimeException('broker unavailable'))['dead']);
            self::assertTrue($relay->requeue($event->eventId));
            self::assertSame(1,$relay->run(fn()=>null)['published']);
        } finally {
            $db->executeStatement('SET search_path TO public');
            $db->executeStatement('DROP SCHEMA '.$schema.' CASCADE');
            $db->close();
        }
    }
}
