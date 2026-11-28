<?php

declare(strict_types=1);

namespace App\Domain\Campaign;

final class CampaignAggregate
{
    private int $version = 0;
    private int $balance = 0;
    private int $cpc = 0;
    private string $status = 'draft';

    /** @param array<string, mixed> $payload */
    public function apply(string $type, array $payload): void
    {
        switch ($type) {
            case 'CampaignCreated':
            case 'CampaignImported':
                if (0 !== $this->version) {
                    throw new \LogicException('Campaign already initialized.');
                }
                $this->cpc = (int) $payload['cpcMinor'];
                $this->balance = (int) ($payload['balanceMinor'] ?? 0);
                $this->status = (string) ($payload['status'] ?? 'draft');
                break;
            case 'CampaignFunded':
                $this->balance += (int) $payload['amountMinor'];
                break;
            case 'CampaignStatusChanged':
                $this->status = (string) $payload['status'];
                break;
            case 'CampaignCharged':
                $this->balance -= (int) $payload['amountMinor'];
                break;
            default:
                throw new \LogicException('Unknown campaign event.');
        }

        ++$this->version;
    }

    public function version(): int
    {
        return $this->version;
    }

    public function balance(): int
    {
        return $this->balance;
    }

    public function status(): string
    {
        return $this->status;
    }

    public function validateDeposit(int $amount): void
    {
        if ($amount <= 0 || $amount > 2147483647 || $amount > PHP_INT_MAX - $this->balance) {
            throw new \InvalidArgumentException('Invalid deposit amount.');
        }

        if ('closed' === $this->status) {
            throw new \LogicException('Campaign closed.');
        }
    }

    public function validateTransition(string $status): void
    {
        if (!CampaignRules::canTransition($this->status, $status, $this->balance, $this->cpc)) {
            throw new \LogicException('Invalid campaign transition.');
        }
    }

    public function validateCharge(int $amount): void
    {
        if ('active' !== $this->status || $amount !== $this->cpc || $this->balance < $amount) {
            throw new \LogicException('Campaign cannot fund click.');
        }
    }
}
