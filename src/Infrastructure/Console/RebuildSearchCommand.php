<?php

declare(strict_types=1);

namespace App\Infrastructure\Console;

use App\Application\Search\SearchProjection;
use Doctrine\DBAL\Connection;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;

#[AsCommand(name: 'app:search:rebuild', description: 'Rebuild search from retained catalog outbox; stop consumers first')]
final class RebuildSearchCommand extends Command
{
    public function __construct(
        private readonly Connection $db,
        private readonly SearchProjection $projection,
    ) {
        parent::__construct();
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $count = $this->db->transactional(function (Connection $db): int {
            $db->executeStatement('LOCK TABLE catalog_outbox IN SHARE MODE');
            $db->executeStatement('TRUNCATE search_offers, search_inbox');
            $count = 0;
            foreach ($db->iterateAssociative('SELECT payload FROM catalog_outbox ORDER BY created_at, id') as $row) {
                $event = json_decode((string) $row['payload'], true, 64, JSON_THROW_ON_ERROR);
                if (!is_array($event)) {
                    throw new \InvalidArgumentException('Invalid stored event.');
                }

                $this->projection->apply($event);
                ++$count;
            }

            return $count;
        });
        $output->writeln('Replayed: '.$count);

        return Command::SUCCESS;
    }
}
