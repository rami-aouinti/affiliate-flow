<?php

declare(strict_types=1);

namespace App\Infrastructure\Console;

use App\Infrastructure\Messaging\ValidateFeed;
use Doctrine\DBAL\Connection;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Messenger\MessageBusInterface;

#[AsCommand(name: 'app:feed:dispatch', description: 'Relay eligible queued jobs to Messenger')]
final class DispatchFeedCommand extends Command
{
    public function __construct(private readonly Connection $db, private readonly MessageBusInterface $bus, private readonly string $productionEnabled = '0')
    {
        parent::__construct();
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $count = 0;
        for ($i = 0; $i < 100; ++$i) {
            $sent = $this->db->transactional(function (Connection $db): bool {
                $id = $db->fetchOne("SELECT id FROM feed_jobs WHERE status='queued' AND dispatched_at IS NULL AND (merchant_id='00000000-0000-4000-8000-000000000101' OR CAST(? AS text)='1') ORDER BY created_at,id LIMIT 1 FOR UPDATE SKIP LOCKED", [$this->productionEnabled]);
                if ($id === false) {
                    return false;
                }
                $this->bus->dispatch(new ValidateFeed((string) $id));
                $db->executeStatement('UPDATE feed_jobs SET dispatched_at=now() WHERE id=?', [$id]);
                return true;
            });
            if (!$sent) {
                break;
            }
            ++$count;
        }
        $output->writeln(json_encode(['dispatched'=>$count], JSON_THROW_ON_ERROR));
        return Command::SUCCESS;
    }
}
