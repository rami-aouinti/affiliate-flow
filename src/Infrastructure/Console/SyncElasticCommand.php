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

#[AsCommand(name: 'app:search:elastic:sync', description: 'Synchronize pending offer projections to Elasticsearch')]
final class SyncElasticCommand extends Command
{
    public function __construct(
        private readonly Connection $db,
        private readonly ElasticSearch $elastic,
    ) {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this->addOption('limit', null, InputOption::VALUE_REQUIRED, 'Maximum documents', '100');
        $this->addOption('requeue-all', null, InputOption::VALUE_NONE, 'Requeue every current PostgreSQL offer');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        if (!$this->elastic->enabled()) {
            $output->writeln('Elasticsearch disabled.');

            return Command::FAILURE;
        }

        $limit = (int) $input->getOption('limit');
        if ($limit < 1 || $limit > 10000) {
            return Command::INVALID;
        }

        $this->elastic->initialize();
        if ($input->getOption('requeue-all')) {
            $this->db->executeStatement('INSERT INTO search_index_pending (offer_id) SELECT offer_id FROM search_offers ON CONFLICT DO NOTHING');
        }

        $count = 0;
        for ($i = 0; $i < $limit; ++$i) {
            $processed = $this->db->transactional(function (Connection $db): bool {
                $id = $db->fetchOne('SELECT offer_id FROM search_index_pending ORDER BY queued_at, offer_id LIMIT 1 FOR UPDATE SKIP LOCKED');
                if (false === $id) {
                    return false;
                }

                $row = $db->fetchAssociative('SELECT offer_id, merchant_id, title, ean, price_minor, currency, version FROM search_offers WHERE offer_id = ?', [$id]);
                if (false === $row) {
                    throw new \RuntimeException('Pending offer projection missing; rebuild the index with consumers stopped.');
                }

                $this->elastic->index($row);
                $db->delete('search_index_pending', ['offer_id' => $id]);

                return true;
            });
            if (!$processed) {
                break;
            }

            ++$count;
        }

        $output->writeln('Indexed: '.$count);

        return Command::SUCCESS;
    }
}
