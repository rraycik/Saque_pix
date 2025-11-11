<?php

declare(strict_types=1);

use Hyperf\Crontab\Crontab;

return [
    'enable' => true,
    'crontab' => [
        (new Crontab())
            ->setName('process-scheduled-withdraws')
            ->setRule('* * * * *') // Every minute
            ->setCallback([App\Cron\ProcessScheduledWithdrawsCron::class, 'execute'])
            ->setMemo('Process scheduled PIX withdrawals'),
    ],
];
