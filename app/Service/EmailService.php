<?php

declare(strict_types=1);

namespace App\Service;

use App\Model\AccountWithdraw;
use Psr\Log\LoggerInterface;
use Hyperf\Di\Annotation\Inject;

class EmailService
{
    #[Inject]
    protected LoggerInterface $logger;

    /**
     * Send withdrawal notification email
     */
    public function sendWithdrawNotification(AccountWithdraw $withdraw): bool
    {
        try {
            $pix = $withdraw->pix;
            
            if (!$pix) {
                $this->logger->warning('No PIX data found for withdrawal', [
                    'withdraw_id' => $withdraw->id,
                ]);
                return false;
            }

            $to = $pix->key;
            $subject = 'Saque PIX Realizado - SaquePix';
            $body = $this->buildEmailBody($withdraw);

            // Send email using SMTP
            $this->sendEmail($to, $subject, $body);

            $this->logger->info('Withdrawal notification email sent', [
                'withdraw_id' => $withdraw->id,
                'to' => $to,
            ]);

            return true;
        } catch (\Exception $e) {
            $this->logger->error('Failed to send withdrawal notification', [
                'withdraw_id' => $withdraw->id,
                'error' => $e->getMessage(),
            ]);

            return false;
        }
    }

    /**
     * Build email body
     */
    private function buildEmailBody(AccountWithdraw $withdraw): string
    {
        $pix = $withdraw->pix;
        $date = $withdraw->created_at->format('d/m/Y H:i:s');
        $amount = number_format((float)$withdraw->amount, 2, ',', '.');

        return <<<HTML
<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <style>
        body { font-family: Arial, sans-serif; line-height: 1.6; color: #333; }
        .container { max-width: 600px; margin: 0 auto; padding: 20px; }
        .header { background-color: #4CAF50; color: white; padding: 20px; text-align: center; }
        .content { background-color: #f9f9f9; padding: 20px; border: 1px solid #ddd; }
        .info { margin: 10px 0; }
        .label { font-weight: bold; }
        .footer { text-align: center; margin-top: 20px; font-size: 12px; color: #666; }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1>Saque PIX Realizado</h1>
        </div>
        <div class="content">
            <p>Olá,</p>
            <p>Seu saque via PIX foi realizado com sucesso!</p>
            
            <div class="info">
                <span class="label">Data e Hora:</span> {$date}
            </div>
            <div class="info">
                <span class="label">Valor:</span> R$ {$amount}
            </div>
            <div class="info">
                <span class="label">Tipo de Chave PIX:</span> {$pix->type}
            </div>
            <div class="info">
                <span class="label">Chave PIX:</span> {$pix->key}
            </div>
            
            <p>O valor estará disponível em sua conta em instantes.</p>
        </div>
        <div class="footer">
            <p>SaquePix - Plataforma de Conta Digital</p>
        </div>
    </div>
</body>
</html>
HTML;
    }

    /**
     * Send email via SMTP
     */
    private function sendEmail(string $to, string $subject, string $body): void
    {
        $from = env('MAIL_FROM_ADDRESS', 'noreply@saquepix.com');
        $fromName = env('MAIL_FROM_NAME', 'SaquePix');
        $host = env('MAIL_HOST', 'mailhog');
        $port = (int)env('MAIL_PORT', 1025);

        // Create email headers
        $headers = [
            'From' => "{$fromName} <{$from}>",
            'Reply-To' => $from,
            'MIME-Version' => '1.0',
            'Content-Type' => 'text/html; charset=UTF-8',
        ];

        // Connect to SMTP server
        $socket = @fsockopen($host, $port, $errno, $errstr, 10);
        
        if (!$socket) {
            throw new \RuntimeException("Failed to connect to SMTP server: {$errstr}");
        }

        try {
            // Read server greeting
            $this->readSmtpResponse($socket);

            // Send EHLO
            $this->sendSmtpCommand($socket, "EHLO localhost\r\n");

            // Send MAIL FROM
            $this->sendSmtpCommand($socket, "MAIL FROM:<{$from}>\r\n");

            // Send RCPT TO
            $this->sendSmtpCommand($socket, "RCPT TO:<{$to}>\r\n");

            // Send DATA
            $this->sendSmtpCommand($socket, "DATA\r\n");

            // Send email content
            $headerStr = '';
            foreach ($headers as $key => $value) {
                $headerStr .= "{$key}: {$value}\r\n";
            }
            
            $message = $headerStr . "Subject: {$subject}\r\n\r\n{$body}\r\n.\r\n";
            fwrite($socket, $message);
            $this->readSmtpResponse($socket);

            // Send QUIT
            fwrite($socket, "QUIT\r\n");
            $this->readSmtpResponse($socket);
        } finally {
            fclose($socket);
        }
    }

    /**
     * Send SMTP command and read response
     */
    private function sendSmtpCommand($socket, string $command): void
    {
        fwrite($socket, $command);
        $this->readSmtpResponse($socket);
    }

    /**
     * Read SMTP response
     */
    private function readSmtpResponse($socket): string
    {
        $response = '';
        while ($line = fgets($socket, 515)) {
            $response .= $line;
            if (substr($line, 3, 1) === ' ') {
                break;
            }
        }
        return $response;
    }
}
