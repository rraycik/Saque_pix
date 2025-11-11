<?php

declare(strict_types=1);

namespace App\Repository;

use App\Model\Account;
use Hyperf\DbConnection\Db;

class AccountRepository
{
    public function findById(string $id): ?Account
    {
        return Account::find($id);
    }

    public function updateBalance(string $accountId, float $amount): bool
    {
        return Db::table('account')
            ->where('id', $accountId)
            ->update(['balance' => $amount]) > 0;
    }

    /**
     * Decrement balance with database lock to prevent race conditions
     */
    public function decrementBalanceWithLock(string $accountId, float $amount): bool
    {
        return Db::transaction(function () use ($accountId, $amount) {
            // Lock the row for update
            $account = Db::table('account')
                ->where('id', $accountId)
                ->lockForUpdate()
                ->first();

            if (!$account) {
                return false;
            }

            $newBalance = (float)$account->balance - $amount;

            // Prevent negative balance
            if ($newBalance < 0) {
                return false;
            }

            return Db::table('account')
                ->where('id', $accountId)
                ->update(['balance' => $newBalance]) > 0;
        });
    }

    public function getBalance(string $accountId): ?float
    {
        $account = $this->findById($accountId);
        return $account ? (float)$account->balance : null;
    }
}
