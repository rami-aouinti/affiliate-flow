<?php

declare(strict_types=1);

namespace App\Infrastructure\Console;

use App\Application\Feed\MerchantFeedJobs;
use App\Infrastructure\Import\RemoteFeedFetcher;
use Doctrine\DBAL\Connection;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;

#[AsCommand(name:'app:feed:schedule',description:'Enqueue due remote sources when production scheduling is enabled')]
final class RunSourcesCommand extends Command
{
    public function __construct(private readonly Connection $db,private readonly RemoteFeedFetcher $fetcher,private readonly MerchantFeedJobs $jobs,private readonly string $enabled,private readonly string $productionEnabled)
    {
        parent::__construct();
    }

    protected function execute(InputInterface $input,OutputInterface $output): int
    {
        if ($this->enabled!=='1' || $this->productionEnabled!=='1') {
            $output->writeln('{"scheduled":0,"paused":true}');
            return Command::SUCCESS;
        }
        $count=0;
        for ($i=0;$i<10;++$i) {
            $processed=$this->db->transactional(function(Connection $db): bool {
                $source=$db->fetchAssociative('SELECT * FROM feed_sources WHERE enabled AND next_run_at<=now() ORDER BY next_run_at,id LIMIT 1 FOR UPDATE SKIP LOCKED');
                if ($source===false) {
                    return false;
                }
                $job=null;
                $error=null;
                try {
                    $bytes=random_bytes(16);
                    $bytes[6]=chr((ord($bytes[6])&15)|64);
                    $bytes[8]=chr((ord($bytes[8])&63)|128);
                    $id=vsprintf('%s%s-%s-%s-%s-%s%s%s',str_split(bin2hex($bytes),4));
                    $content=$this->fetcher->fetch((string)$source['url']);
                    $this->jobs->submit((string)$source['merchant_id'],$id,'scheduled-'.$source['id'].'.'.$source['format'],$content);
                    $job=$id;
                } catch (\InvalidArgumentException|\RuntimeException|\Symfony\Contracts\HttpClient\Exception\ExceptionInterface|\Symfony\Component\HttpKernel\Exception\HttpExceptionInterface) {
                    $error='Remote fetch or enqueue failed.';
                }
                $db->executeStatement("UPDATE feed_sources SET last_run_at=now(),next_run_at=now()+interval '1 minute'*interval_minutes,last_job_id=COALESCE(?,last_job_id),last_error=? WHERE id=?",[$job,$error,$source['id']]);
                return true;
            });
            if (!$processed) {
                break;
            }
            ++$count;
        }
        $output->writeln(json_encode(['scheduled'=>$count,'paused'=>false],JSON_THROW_ON_ERROR));
        return Command::SUCCESS;
    }
}
