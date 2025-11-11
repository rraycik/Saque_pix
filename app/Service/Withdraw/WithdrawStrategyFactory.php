<?php

declare(strict_types=1);

namespace App\Service\Withdraw;

use Hyperf\Di\Annotation\Inject;

class WithdrawStrategyFactory
{
    #[Inject]
    protected PixWithdrawStrategy $pixStrategy;

    private array $strategies = [];

    public function __construct()
    {
        // Register strategies here
        // This makes it easy to add new withdrawal methods in the future
    }

    public function getStrategy(string $method): ?WithdrawStrategyInterface
    {
        // Initialize strategies on first use
        if (empty($this->strategies)) {
            $this->registerStrategies();
        }

        return $this->strategies[$method] ?? null;
    }

    private function registerStrategies(): void
    {
        $this->strategies['PIX'] = $this->pixStrategy;
        
        // Future withdrawal methods can be added here:
        // $this->strategies['TED'] = $this->tedStrategy;
        // $this->strategies['BANK_TRANSFER'] = $this->bankTransferStrategy;
    }

    public function getSupportedMethods(): array
    {
        if (empty($this->strategies)) {
            $this->registerStrategies();
        }

        return array_keys($this->strategies);
    }
}
