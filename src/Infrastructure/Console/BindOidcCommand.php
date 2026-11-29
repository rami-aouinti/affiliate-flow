<?php

declare(strict_types=1);

namespace App\Infrastructure\Console;

use Doctrine\DBAL\Connection;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;

#[AsCommand(name: 'app:oidc:bind', description: 'Bind an explicitly verified OIDC subject to an existing partner')]
final class BindOidcCommand extends Command
{
    public function __construct(private readonly Connection $db, private readonly string $issuer)
    {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this->addArgument('subject', InputArgument::REQUIRED);
        $this->addArgument('role', InputArgument::REQUIRED, 'merchant or publisher');
        $this->addArgument('tenant', InputArgument::REQUIRED);
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $role = (string) $input->getArgument('role');
        if (!in_array($role, ['merchant', 'publisher'], true)) {
            return Command::INVALID;
        }

        $this->db->insert('oidc_bindings', [
            'issuer' => $this->issuer,
            'subject' => (string) $input->getArgument('subject'),
            'merchant_id' => 'merchant' === $role ? (string) $input->getArgument('tenant') : null,
            'publisher_id' => 'publisher' === $role ? (string) $input->getArgument('tenant') : null,
        ]);
        $output->writeln('Identity bound.');

        return Command::SUCCESS;
    }
}
