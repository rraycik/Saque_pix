<?php

declare(strict_types=1);

namespace App\Controller;

use App\Service\WithdrawService;
use Hyperf\Di\Annotation\Inject;
use Hyperf\HttpServer\Annotation\Controller;
use Hyperf\HttpServer\Annotation\PostMapping;
use Psr\Log\LoggerInterface;

#[Controller]
class WithdrawController extends AbstractController
{
    #[Inject]
    protected WithdrawService $withdrawService;

    #[Inject]
    protected LoggerInterface $logger;

    #[PostMapping(path: '/account/{accountId}/balance/withdraw')]
    public function withdraw(string $accountId)
    {
        $data = $this->request->all();

        $this->logger->info('Withdraw request received', [
            'account_id' => $accountId,
            'method' => $data['method'] ?? null,
            'amount' => $data['amount'] ?? null,
        ]);

        $withdraw = $this->withdrawService->withdraw($accountId, $data);

        return [
            'success' => true,
            'message' => $withdraw->scheduled 
                ? 'Withdrawal scheduled successfully' 
                : 'Withdrawal processed successfully',
            'data' => [
                'id' => $withdraw->id,
                'account_id' => $withdraw->account_id,
                'method' => $withdraw->method,
                'amount' => (float)$withdraw->amount,
                'scheduled' => $withdraw->scheduled,
                'scheduled_for' => $withdraw->scheduled_for?->format('Y-m-d H:i:s'),
                'done' => $withdraw->done,
                'pix' => $withdraw->pix ? [
                    'type' => $withdraw->pix->type,
                    'key' => $withdraw->pix->key,
                ] : null,
            ],
        ];
    }
}
