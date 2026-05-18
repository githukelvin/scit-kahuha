<?php

namespace App\Services\Sms;

use AfricasTalking\SDK\AfricasTalking;
use Throwable;

class AfricasTalkingSmsDriver implements SmsDriver
{
    public function __construct(
        private readonly string $username,
        private readonly string $apiKey,
        private readonly string $from,
    ) {}

    public function send(string $to, string $message): SmsResult
    {
        try {
            $at = new AfricasTalking($this->username, $this->apiKey);
            $resp = $at->sms()->send([
                'to' => $to,
                'message' => $message,
                'from' => $this->from,
            ]);

            // AT response shape: ['status' => 'success', 'data' => ['SMSMessageData' => ['Recipients' => [['messageId' => '...']]]]]
            $messageId = $resp['data']->SMSMessageData->Recipients[0]->messageId ?? null;

            return SmsResult::success($messageId);
        } catch (Throwable $e) {
            return SmsResult::failure($e->getMessage());
        }
    }
}
