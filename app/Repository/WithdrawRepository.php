<?php

declare(strict_types=1);

namespace App\Repository;

use App\Model\AccountWithdraw;
use App\Model\AccountWithdrawPix;
use Carbon\Carbon;
use Hyperf\DbConnection\Db;
use Ramsey\Uuid\Uuid;

class WithdrawRepository
{
    public function create(array $data): AccountWithdraw
    {
        return Db::transaction(function () use ($data) {
            $withdrawId = Uuid::uuid4()->toString();

            $withdraw = AccountWithdraw::create([
                'id' => $withdrawId,
                'account_id' => $data['account_id'],
                'method' => $data['method'],
                'amount' => $data['amount'],
                'scheduled' => $data['scheduled'] ?? false,
                'scheduled_for' => $data['scheduled_for'] ?? null,
                'done' => false,
                'error' => false,
            ]);

            if (isset($data['pix'])) {
                AccountWithdrawPix::create([
                    'account_withdraw_id' => $withdrawId,
                    'type' => $data['pix']['type'],
                    'key' => $data['pix']['key'],
                ]);
            }

            return $withdraw->load('pix');
        });
    }

    public function markAsDone(string $withdrawId): bool
    {
        return AccountWithdraw::where('id', $withdrawId)
            ->update(['done' => true]) > 0;
    }

    public function markAsError(string $withdrawId, string $errorReason): bool
    {
        return AccountWithdraw::where('id', $withdrawId)
            ->update([
                'done' => true,
                'error' => true,
                'error_reason' => $errorReason,
            ]) > 0;
    }

    public function findPendingScheduled(): array
    {
        return AccountWithdraw::with(['account', 'pix'])
            ->where('scheduled', true)
            ->where('done', false)
            ->where('scheduled_for', '<=', Carbon::now())
            ->get()
            ->all();
    }

    public function findById(string $id): ?AccountWithdraw
    {
        return AccountWithdraw::with(['pix'])->find($id);
    }
}
