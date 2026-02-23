<?php

namespace App\Jobs\Finance;

use App\Models\PaymentReminder;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use App\Services\Sms\SmsService;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Throwable;

class DispatchPaymentReminderJob implements ShouldQueue
{
    use Queueable, InteractsWithQueue, SerializesModels;

    public function __construct(public int $paymentReminderId)
    {
    }

    public function handle(): void
    {
        $reminder = PaymentReminder::query()->find($this->paymentReminderId);
        if (! $reminder) {
            return;
        }

        if ($reminder->status === 'sent') {
            return;
        }

        try {
            $channel = $reminder->channel;

            if ($channel === 'email') {
                if (! $reminder->recipient) {
                    throw new \RuntimeException('Destinataire email manquant.');
                }

                Mail::raw($reminder->message ?: 'Relance impaye', function ($message) use ($reminder): void {
                    $message->to($reminder->recipient)
                        ->subject($reminder->subject ?: 'Relance impaye');
                });
            } elseif (in_array($channel, ['sms', 'whatsapp'], true)) {
                if (! $reminder->recipient) {
                    throw new \RuntimeException('Destinataire SMS/WhatsApp manquant.');
                }

                $smsService = app(SmsService::class);
                $message    = $reminder->message ?: 'Relance impaye';

                if ($channel === 'whatsapp') {
                    $smsService->sendWhatsApp($reminder->recipient, $message);
                } else {
                    $smsService->sendSms($reminder->recipient, $message);
                }

                Log::info('Payment reminder dispatched via SMS gateway', [
                    'channel'     => $channel,
                    'driver'      => config('sms.driver', 'log'),
                    'reminder_id' => $reminder->id,
                    'recipient'   => $reminder->recipient,
                ]);
            } else {
                Log::info('Payment reminder stored as manual reminder', ['reminder_id' => $reminder->id]);
            }

            $meta = $reminder->meta ?? [];
            $meta['delivery_attempts'] = (int) ($meta['delivery_attempts'] ?? 0) + 1;
            $meta['last_delivery_channel'] = $channel;

            $reminder->update([
                'status' => 'sent',
                'sent_at' => $reminder->sent_at ?? now(),
                'meta' => $meta,
            ]);
        } catch (Throwable $e) {
            $meta = $reminder->meta ?? [];
            $meta['delivery_attempts'] = (int) ($meta['delivery_attempts'] ?? 0) + 1;
            $meta['last_error'] = $e->getMessage();

            $reminder->update([
                'status' => 'failed',
                'meta' => $meta,
            ]);

            throw $e;
        }
    }
}

