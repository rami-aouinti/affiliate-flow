<?php

declare(strict_types=1);

namespace App\Infrastructure\Console;

use App\Application\Partners\PartnerService;
use Doctrine\DBAL\Connection;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;

#[AsCommand(name: 'app:demo:partners', description: 'Create synthetic demo partners and campaign')]
final class DemoPartnersCommand extends Command
{
    public function __construct(private readonly PartnerService $partners, private readonly Connection $db)
    {
        parent::__construct();
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $result = $this->db->transactional(function (): array {
            $merchant = $this->partners->registerMerchant('Demo Electronics');
            $publisher = $this->partners->createPublisher('Demo Comparison');
            $campaign = $this->partners->createCampaign($merchant['id'], 'Demo campaign', 30, 20);
            $this->partners->deposit($merchant['id'], $campaign, 100000, 'initial-demo');
            $this->partners->transition($merchant['id'], $campaign, 'active');

            return ['merchant' => $merchant, 'publisher' => $publisher, 'campaignId' => $campaign];
        });

        $output->writeln(json_encode($result, JSON_THROW_ON_ERROR | JSON_PRETTY_PRINT));

        return Command::SUCCESS;
    }
}
