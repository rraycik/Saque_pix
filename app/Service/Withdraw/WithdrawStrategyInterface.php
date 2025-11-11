<?php

declare(strict_types=1);

namespace App\Service\Withdraw;

use App\Model\AccountWithdraw;

interface WithdrawStrategyInterface
{
    /**
     * Process the withdrawal
     */
    public function process(AccountWithdraw $withdraw): bool;

    /**
     * Get the method name this strategy handles
     */
    public function getMethod(): string;

    /**
     * Validate withdrawal data
     */
    public function validate(array $data): array;
}
