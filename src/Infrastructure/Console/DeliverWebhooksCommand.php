<?php

declare(strict_types=1);

namespace App\Infrastructure\Console;

use App\Application\Webhook\Webhooks;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;

#[AsCommand(name: 'app:webhooks:deliver')]
final class DeliverWebhooksCommand extends Command
{
    public function __construct(private readonly Webhooks $webhooks)
    {
        parent::__construct();
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $count = 0;
        while ($count < 5 && $this->webhooks->deliverOne()) {
            ++$count;
        }

        $output->writeln('Webhook attempts: '.$count);

        return Command::SUCCESS;
    }
}
