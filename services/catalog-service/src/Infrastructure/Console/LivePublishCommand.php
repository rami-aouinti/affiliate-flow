<?php

declare(strict_types=1);

namespace App\Infrastructure\Console;

use App\Infrastructure\Messaging\CatalogPublisher;
use Doctrine\DBAL\Connection;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;

#[AsCommand(name:'app:catalog:live-publish',description:'Relay production catalog outbox after explicit ownership activation')]
final class LivePublishCommand extends Command
{
    public function __construct(private readonly Connection $db, private readonly CatalogPublisher $publisher)
    {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this->addOption('limit',null,InputOption::VALUE_REQUIRED,'Maximum events','100');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $raw=(string)$input->getOption('limit');
        if (!ctype_digit($raw) || (int)$raw<1 || (int)$raw>1000) {
            throw new \InvalidArgumentException('Limit must be 1–1000.');
        }
        $result=['published'=>0,'failed'=>0,'paused'=>false];
        for ($i=0;$i<(int)$raw;++$i) {
            $state=$this->db->transactional(function(Connection $db): string {
                if ($db->fetchOne('SELECT mode FROM catalog_import_control WHERE singleton=true FOR SHARE')!=='active') {
                    return 'paused';
                }
                if (!in_array($db->fetchOne('SELECT enabled FROM catalog_relay_control WHERE singleton=true FOR SHARE'),[true,1,'1','t'],true)) {
                    return 'paused';
                }
                $row=$db->fetchAssociative("SELECT o.id,o.event_type,o.payload,f.merchant_id FROM catalog_outbox o
                    JOIN offers f ON f.id=o.offer_id LEFT JOIN catalog_relay_retry r ON r.event_id=o.id
                    WHERE f.merchant_id<>'00000000-0000-4000-8000-000000000101' AND o.published_at IS NULL
                    AND (r.next_attempt_at IS NULL OR r.next_attempt_at<=now())
                    ORDER BY o.created_at,o.id LIMIT 1 FOR UPDATE OF o SKIP LOCKED");
                if ($row===false) {
                    return 'empty';
                }
                try {
                    $event=json_decode((string)$row['payload'],true,64,JSON_THROW_ON_ERROR);
                    if (($event['merchantId']??null)!==$row['merchant_id']) {
                        throw new \RuntimeException('Merchant mismatch.');
                    }
                    $this->publisher->publish((string)$row['id'],(string)$row['event_type'],(string)$row['payload'],true);
                } catch (\Exception) {
                    $db->executeStatement("INSERT INTO catalog_relay_retry(event_id,attempts,next_attempt_at)
                        VALUES (?,1,now()+interval '5 seconds')
                        ON CONFLICT(event_id) DO UPDATE SET attempts=catalog_relay_retry.attempts+1,
                        last_failed_at=now(),next_attempt_at=now()+make_interval(secs=>LEAST(300,5*power(2,LEAST(catalog_relay_retry.attempts,6))))",[$row['id']]);
                    $db->executeStatement('UPDATE catalog_relay_stats SET failures=failures+1 WHERE singleton=true');
                    return 'failed';
                }
                $db->executeStatement('UPDATE catalog_outbox SET published_at=now() WHERE id=?',[$row['id']]);
                $db->executeStatement('DELETE FROM catalog_relay_retry WHERE event_id=?',[$row['id']]);
                $db->executeStatement('UPDATE catalog_relay_stats SET confirmed=confirmed+1 WHERE singleton=true');
                return 'published';
            });
            if ($state==='paused') {
                $result['paused']=true;
                break;
            }
            if ($state==='empty') {
                break;
            }
            ++$result[$state];
        }
        $output->writeln(json_encode($result,JSON_THROW_ON_ERROR));
        return $result['failed']>0?Command::FAILURE:Command::SUCCESS;
    }
}
