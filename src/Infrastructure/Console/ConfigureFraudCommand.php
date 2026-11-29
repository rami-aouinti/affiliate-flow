<?php

declare(strict_types=1);

namespace App\Infrastructure\Console;

use Doctrine\DBAL\Connection;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;

#[AsCommand(name: 'app:fraud:configure')]
final class ConfigureFraudCommand extends Command
{
    public function __construct(private readonly Connection $db)
    {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this->addOption('threshold', null, InputOption::VALUE_REQUIRED);
        $this->addOption('minute-limit', null, InputOption::VALUE_REQUIRED);
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $threshold = $input->getOption('threshold');
        $minute = $input->getOption('minute-limit');
        if (null !== $threshold || null !== $minute) {
            $t = null === $threshold ? null : filter_var($threshold, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 100]]);
            $m = null === $minute ? null : filter_var($minute, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 10000]]);
            if (false === $t || false === $m) {
                return Command::INVALID;
            }

            $this->db->executeStatement('UPDATE fraud_policy_config SET threshold = COALESCE(CAST(? AS integer),threshold), minute_limit = COALESCE(CAST(? AS integer),minute_limit), version = version + 1 WHERE id = 1', [$t, $m]);
        }

        $output->writeln(json_encode($this->db->fetchAssociative('SELECT * FROM fraud_policy_config WHERE id = 1'), JSON_THROW_ON_ERROR));

        return Command::SUCCESS;
    }
}
