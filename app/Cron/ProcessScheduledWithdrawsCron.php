<?php

declare(strict_types=1);

namespace App\Cron;

use App\Service\WithdrawService;
use Hyperf\Di\Annotation\Inject;
use Psr\Log\LoggerInterface;

class ProcessScheduledWithdrawsCron
{
    #[Inject]
    protected WithdrawService $withdrawService;

    #[Inject]
    protected LoggerInterface $logger;

    public function execute(): void
    {
        $this->logger->info('Starting scheduled withdrawals processing');

        try {
            $processed = $this->withdrawService->processScheduledWithdrawals();

            $this->logger->info('Scheduled withdrawals processing completed', [
                'processed' => $processed,
            ]);
        } catch (\Exception $e) {
            $this->logger->error('Error processing scheduled withdrawals', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);
        }
    }
}
