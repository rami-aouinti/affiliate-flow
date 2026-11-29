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

#[AsCommand(name: 'app:catalog:shadow-publish', description: 'Publish reserved synthetic merchant events to isolated RabbitMQ exchange')]
final class ShadowPublishCommand extends Command
{
    public function __construct(private readonly Connection $db, private readonly CatalogPublisher $publisher)
    {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this->addOption('limit', null, InputOption::VALUE_REQUIRED, 'Maximum events', '100');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $raw = (string) $input->getOption('limit');
        if (!ctype_digit($raw) || (int) $raw < 1 || (int) $raw > 1000) {
            throw new \InvalidArgumentException('Limit must be 1–1000.');
        }

        $count = 0;
        for ($i = 0; $i < (int) $raw; ++$i) {
            $published = $this->db->transactional(function (Connection $db): bool {
                $row = $db->fetchAssociative(
                    "SELECT o.id,o.event_type,o.payload FROM catalog_outbox o JOIN offers f ON f.id=o.offer_id
                     WHERE f.merchant_id='00000000-0000-4000-8000-000000000101' AND o.published_at IS NULL
                     ORDER BY o.created_at,o.id LIMIT 1 FOR UPDATE OF o SKIP LOCKED"
                );
                if ($row === false) {
                    return false;
                }
                $this->publisher->publish((string) $row['id'], (string) $row['event_type'], (string) $row['payload']);
                $db->executeStatement('UPDATE catalog_outbox SET published_at=now() WHERE id=?', [$row['id']]);
                return true;
            });
            if (!$published) {
                break;
            }
            ++$count;
        }
        $output->writeln(json_encode(['published' => $count], JSON_THROW_ON_ERROR));
        return Command::SUCCESS;
    }
}
