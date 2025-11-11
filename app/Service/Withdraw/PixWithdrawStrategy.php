<?php

declare(strict_types=1);

namespace App\Service\Withdraw;

use App\Model\AccountWithdraw;
use App\Service\EmailService;
use Hyperf\Di\Annotation\Inject;
use Psr\Log\LoggerInterface;

class PixWithdrawStrategy implements WithdrawStrategyInterface
{
    #[Inject]
    protected LoggerInterface $logger;

    #[Inject]
    protected EmailService $emailService;

    public function process(AccountWithdraw $withdraw): bool
    {
        try {
            // Log the withdrawal for observability
            $this->logger->info('Processing PIX withdrawal', [
                'withdraw_id' => $withdraw->id,
                'account_id' => $withdraw->account_id,
                'amount' => $withdraw->amount,
                'pix_key' => $withdraw->pix->key ?? null,
            ]);

            // Here would be the integration with PIX provider
            // For this implementation, we simulate a successful transaction
            $this->simulatePixTransaction($withdraw);

            // Send notification email
            $this->emailService->sendWithdrawNotification($withdraw);

            $this->logger->info('PIX withdrawal processed successfully', [
                'withdraw_id' => $withdraw->id,
            ]);

            return true;
        } catch (\Exception $e) {
            $this->logger->error('Error processing PIX withdrawal', [
                'withdraw_id' => $withdraw->id,
                'error' => $e->getMessage(),
            ]);

            return false;
        }
    }

    public function getMethod(): string
    {
        return 'PIX';
    }

    public function validate(array $data): array
    {
        $errors = [];

        if (!isset($data['pix'])) {
            $errors[] = 'PIX data is required';
            return $errors;
        }

        if (!isset($data['pix']['type'])) {
            $errors[] = 'PIX type is required';
        }

        if (!isset($data['pix']['key'])) {
            $errors[] = 'PIX key is required';
        }

        // Validate PIX type
        if (isset($data['pix']['type']) && $data['pix']['type'] !== 'email') {
            $errors[] = 'Only email PIX keys are supported';
        }

        // Validate email format
        if (isset($data['pix']['key']) && !filter_var($data['pix']['key'], FILTER_VALIDATE_EMAIL)) {
            $errors[] = 'Invalid email format for PIX key';
        }

        return $errors;
    }

    /**
     * Simulate PIX transaction
     * In production, this would integrate with a real PIX provider
     */
    private function simulatePixTransaction(AccountWithdraw $withdraw): void
    {
        // Simulate processing time
        usleep(100000); // 100ms

        // In production, this would:
        // 1. Connect to PIX provider API
        // 2. Create transaction
        // 3. Wait for confirmation
        // 4. Handle callbacks
    }
}
