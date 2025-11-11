<?php

declare(strict_types=1);

namespace App\Service;

use App\Exception\BusinessException;
use App\Model\AccountWithdraw;
use App\Repository\AccountRepository;
use App\Repository\WithdrawRepository;
use App\Service\Withdraw\WithdrawStrategyFactory;
use Carbon\Carbon;
use Hyperf\Di\Annotation\Inject;
use Psr\Log\LoggerInterface;

class WithdrawService
{
    #[Inject]
    protected AccountRepository $accountRepository;

    #[Inject]
    protected WithdrawRepository $withdrawRepository;

    #[Inject]
    protected WithdrawStrategyFactory $strategyFactory;

    #[Inject]
    protected LoggerInterface $logger;

    /**
     * Process a withdrawal request
     */
    public function withdraw(string $accountId, array $data): AccountWithdraw
    {
        // Validate account exists
        $account = $this->accountRepository->findById($accountId);
        if (!$account) {
            throw new BusinessException('Account not found', 404);
        }

        // Validate method
        $method = strtoupper($data['method'] ?? '');
        $strategy = $this->strategyFactory->getStrategy($method);
        if (!$strategy) {
            throw new BusinessException('Withdrawal method not supported', 400);
        }

        // Validate strategy-specific data
        $validationErrors = $strategy->validate($data);
        if (!empty($validationErrors)) {
            throw new BusinessException(implode(', ', $validationErrors), 400);
        }

        // Validate amount
        $amount = (float)($data['amount'] ?? 0);
        if ($amount <= 0) {
            throw new BusinessException('Amount must be greater than zero', 400);
        }

        // Validate schedule
        $scheduledFor = null;
        $isScheduled = false;
        if (isset($data['schedule']) && $data['schedule'] !== null) {
            $scheduledFor = Carbon::parse($data['schedule']);
            
            if ($scheduledFor->isPast()) {
                throw new BusinessException('Cannot schedule withdrawal for past date', 400);
            }
            
            $isScheduled = true;
        }

        // For immediate withdrawals, check and deduct balance now
        if (!$isScheduled) {
            if ($account->balance < $amount) {
                throw new BusinessException('Insufficient balance', 400);
            }

            // Deduct balance with lock to prevent race conditions
            $success = $this->accountRepository->decrementBalanceWithLock($accountId, $amount);
            if (!$success) {
                throw new BusinessException('Failed to process withdrawal. Please try again.', 500);
            }
        }

        // Create withdrawal record
        $withdrawData = [
            'account_id' => $accountId,
            'method' => $method,
            'amount' => $amount,
            'scheduled' => $isScheduled,
            'scheduled_for' => $scheduledFor,
            'pix' => $data['pix'] ?? null,
        ];

        $withdraw = $this->withdrawRepository->create($withdrawData);

        // Process immediately if not scheduled
        if (!$isScheduled) {
            try {
                $success = $strategy->process($withdraw);
                
                if ($success) {
                    $this->withdrawRepository->markAsDone($withdraw->id);
                } else {
                    // Rollback balance
                    $this->accountRepository->updateBalance(
                        $accountId,
                        $account->balance
                    );
                    $this->withdrawRepository->markAsError($withdraw->id, 'Processing failed');
                    throw new BusinessException('Failed to process withdrawal', 500);
                }
            } catch (\Exception $e) {
                // Rollback balance on error
                $this->accountRepository->updateBalance(
                    $accountId,
                    $account->balance
                );
                $this->withdrawRepository->markAsError($withdraw->id, $e->getMessage());
                throw $e;
            }
        }

        $this->logger->info('Withdrawal created', [
            'withdraw_id' => $withdraw->id,
            'account_id' => $accountId,
            'amount' => $amount,
            'scheduled' => $isScheduled,
        ]);

        return $withdraw->load('pix');
    }

    /**
     * Process scheduled withdrawals
     */
    public function processScheduledWithdrawals(): int
    {
        $pendingWithdraws = $this->withdrawRepository->findPendingScheduled();
        $processed = 0;

        foreach ($pendingWithdraws as $withdraw) {
            try {
                $this->processScheduledWithdraw($withdraw);
                $processed++;
            } catch (\Exception $e) {
                $this->logger->error('Error processing scheduled withdrawal', [
                    'withdraw_id' => $withdraw->id,
                    'error' => $e->getMessage(),
                ]);
            }
        }

        return $processed;
    }

    /**
     * Process a single scheduled withdrawal
     */
    private function processScheduledWithdraw(AccountWithdraw $withdraw): void
    {
        $account = $withdraw->account;

        // Check balance
        if ($account->balance < $withdraw->amount) {
            $this->withdrawRepository->markAsError(
                $withdraw->id,
                'Insufficient balance at scheduled time'
            );
            
            $this->logger->warning('Scheduled withdrawal failed: insufficient balance', [
                'withdraw_id' => $withdraw->id,
                'account_id' => $account->id,
                'required' => $withdraw->amount,
                'available' => $account->balance,
            ]);
            
            return;
        }

        // Deduct balance
        $success = $this->accountRepository->decrementBalanceWithLock(
            $account->id,
            $withdraw->amount
        );

        if (!$success) {
            $this->withdrawRepository->markAsError(
                $withdraw->id,
                'Failed to deduct balance'
            );
            return;
        }

        // Process withdrawal
        $strategy = $this->strategyFactory->getStrategy($withdraw->method);
        if (!$strategy) {
            $this->withdrawRepository->markAsError(
                $withdraw->id,
                'Withdrawal method not supported'
            );
            return;
        }

        try {
            $success = $strategy->process($withdraw);
            
            if ($success) {
                $this->withdrawRepository->markAsDone($withdraw->id);
            } else {
                // Rollback balance
                $this->accountRepository->updateBalance(
                    $account->id,
                    $account->balance
                );
                $this->withdrawRepository->markAsError($withdraw->id, 'Processing failed');
            }
        } catch (\Exception $e) {
            // Rollback balance
            $this->accountRepository->updateBalance(
                $account->id,
                $account->balance
            );
            $this->withdrawRepository->markAsError($withdraw->id, $e->getMessage());
            throw $e;
        }
    }
}
