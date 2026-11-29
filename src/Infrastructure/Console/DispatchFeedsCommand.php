<?php

declare(strict_types=1);

namespace App\Infrastructure\Console;

use App\Infrastructure\Messaging\ProcessFeed;
use Doctrine\DBAL\Connection;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Messenger\MessageBusInterface;

#[AsCommand(name: 'app:feeds:dispatch', description: 'Relay queued feed jobs to Messenger')]
final class DispatchFeedsCommand extends Command
{
    public function __construct(private readonly Connection $db, private readonly MessageBusInterface $bus)
    {
        parent::__construct();
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $count = 0;
        while ($count < 100) {
            $sent = $this->db->transactional(function (Connection $db): bool {
                $id = $db->fetchOne("SELECT id FROM feed_jobs WHERE status = 'queued' AND dispatched_at IS NULL ORDER BY created_at, id LIMIT 1 FOR UPDATE SKIP LOCKED");
                if (!is_string($id)) {
                    return false;
                }

                $this->bus->dispatch(new ProcessFeed($id));
                $db->executeStatement('UPDATE feed_jobs SET dispatched_at = now() WHERE id = ?', [$id]);

                return true;
            });
            if (!$sent) {
                break;
            }

            ++$count;
        }

        $output->writeln('Feed messages dispatched: '.$count);

        return Command::SUCCESS;
    }
}
