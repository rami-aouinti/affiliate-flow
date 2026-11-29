<?php

declare(strict_types=1);

namespace App\Infrastructure\Console;

use App\Infrastructure\Search\ElasticSearch;
use Doctrine\DBAL\Connection;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;

#[AsCommand(name: 'app:search:elastic:sync')]
final class ElasticSyncCommand extends Command
{
    public function __construct(private readonly Connection $db, private readonly ElasticSearch $elastic)
    {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this->addOption('limit', null, InputOption::VALUE_REQUIRED, 'Batch size', '100');
        $this->addOption('requeue-all', null, InputOption::VALUE_NONE);
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $limit = filter_var($input->getOption('limit'), FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 500]]);
        if (false === $limit) {
            return Command::INVALID;
        }

        if (!$this->elastic->enabled()) {
            return Command::SUCCESS;
        }

        $this->elastic->initialize();
        if ($input->getOption('requeue-all')) {
            $this->db->executeStatement('INSERT INTO search_index_pending (offer_id) SELECT offer_id FROM search_offers ON CONFLICT DO NOTHING');
        }

        $indexed = 0;
        for ($i = 0; $i < $limit; ++$i) {
            $done = $this->db->transactional(function (Connection $db): bool {
                $row = $db->fetchAssociative('SELECT s.* FROM search_index_pending p JOIN search_offers s ON s.offer_id = p.offer_id ORDER BY p.queued_at,p.offer_id LIMIT 1 FOR UPDATE OF p SKIP LOCKED');
                if (false === $row) {
                    return false;
                }

                $this->elastic->index($row);
                $db->delete('search_index_pending', ['offer_id' => $row['offer_id']]);

                return true;
            });
            if (!$done) {
                break;
            }

            ++$indexed;
        }

        $output->writeln('Indexed: '.$indexed);

        return Command::SUCCESS;
    }
}
