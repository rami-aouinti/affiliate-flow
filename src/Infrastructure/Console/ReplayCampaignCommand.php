<?php

declare(strict_types=1);

namespace App\Infrastructure\Console;

use App\Infrastructure\Persistence\CampaignEventStore;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;

#[AsCommand(name: 'app:campaign:replay', description: 'Read campaign state by replaying its event stream')]
final class ReplayCampaignCommand extends Command
{
    public function __construct(private readonly CampaignEventStore $store)
    {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this->addArgument('campaign', InputArgument::REQUIRED);
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $id = (string) $input->getArgument('campaign');
        $state = $this->store->load($id);
        if (0 === $state->version()) {
            return Command::FAILURE;
        }

        $output->writeln(json_encode([
            'campaignId' => $id,
            'version' => $state->version(),
            'balanceMinor' => $state->balance(),
            'status' => $state->status(),
        ], JSON_THROW_ON_ERROR | JSON_PRETTY_PRINT));

        return Command::SUCCESS;
    }
}
