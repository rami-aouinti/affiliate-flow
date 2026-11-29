<?php

declare(strict_types=1);

namespace App\Infrastructure\Console;

use App\Infrastructure\Messaging\LiveHub;
use Doctrine\DBAL\Connection;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;

#[AsCommand(name: 'app:live:publish')]
final class PublishLiveCommand extends Command
{
    public function __construct(private readonly Connection $db, private readonly LiveHub $hub)
    {
        parent::__construct();
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        if (!$this->hub->enabled()) {
            return Command::SUCCESS;
        }

        $count = 0;
        while ($count < 100) {
            $sent = $this->db->transactional(function (Connection $db): bool {
                $row = $db->fetchAssociative('SELECT id, topic FROM live_notifications WHERE published_at IS NULL ORDER BY id LIMIT 1 FOR UPDATE SKIP LOCKED');
                if (false === $row) {
                    return false;
                }

                $this->hub->publish((string) $row['topic']);
                $db->executeStatement('UPDATE live_notifications SET published_at = now() WHERE id = ?', [$row['id']]);

                return true;
            });
            if (!$sent) {
                break;
            }

            ++$count;
        }

        $output->writeln('Live notifications: '.$count);

        return Command::SUCCESS;
    }
}
