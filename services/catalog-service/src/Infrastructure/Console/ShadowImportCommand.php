<?php

declare(strict_types=1);

namespace App\Infrastructure\Console;

use AffiliateFlow\Core\EventIdentifier;
use App\Application\Catalog\CatalogService;
use App\Infrastructure\Import\FeedReader;
use Doctrine\DBAL\Connection;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;

#[AsCommand(name: 'app:catalog:shadow-import', description: 'Import synthetic offers into isolated catalog only')]
final class ShadowImportCommand extends Command
{
    public function __construct(private readonly Connection $db, private readonly CatalogService $catalog, private readonly FeedReader $reader)
    {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this->addArgument('merchant', InputArgument::REQUIRED)
            ->addArgument('name', InputArgument::REQUIRED)
            ->addArgument('file', InputArgument::REQUIRED);
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $merchant = (string) $input->getArgument('merchant');
        $name = trim((string) $input->getArgument('name'));
        if ($merchant !== '00000000-0000-4000-8000-000000000101' || $name === '' || mb_strlen($name) > 500) {
            throw new \InvalidArgumentException('Invalid synthetic merchant.');
        }

        $this->db->executeStatement('INSERT INTO merchants (id,name) VALUES (?,?) ON CONFLICT (id) DO NOTHING', [$merchant, $name]);
        $accepted = $rejected = 0;
        foreach ($this->reader->read((string) $input->getArgument('file')) as $row) {
            try {
                $this->catalog->upsert($merchant, $row);
                ++$accepted;
            } catch (\InvalidArgumentException) {
                ++$rejected;
            }
        }
        $output->writeln(json_encode(['accepted' => $accepted, 'rejected' => $rejected], JSON_THROW_ON_ERROR));
        return $rejected === 0 ? Command::SUCCESS : Command::FAILURE;
    }
}
