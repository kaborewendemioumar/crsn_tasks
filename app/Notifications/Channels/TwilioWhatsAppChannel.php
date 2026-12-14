<?php

namespace App\Notifications\Channels;

use Illuminate\Support\Facades\Http;
use RuntimeException;

class TwilioWhatsAppChannel
{
    public function send(object $notifiable, object $notification): void
    {
        $accountSid = config('services.twilio.account_sid');
        $authToken = config('services.twilio.auth_token');
        $from = config('services.twilio.whatsapp_from');

        if (! $accountSid || ! $authToken || ! $from) {
            throw new RuntimeException('Twilio WhatsApp is not configured. Set TWILIO_ACCOUNT_SID, TWILIO_AUTH_TOKEN, and TWILIO_WHATSAPP_FROM.');
        }

        if (! $notifiable->telephone) {
            throw new RuntimeException('A telephone number is required to send a WhatsApp notification.');
        }

        $url = "https://api.twilio.com/2010-04-01/Accounts/{$accountSid}/Messages.json";
        $message = [
            'From' => 'whatsapp:' . $from,
            'To' => 'whatsapp:' . $notifiable->telephone,
        ];

        $contentSid = config('services.twilio.whatsapp_content_sid');
        if ($contentSid) {
            $message['ContentSid'] = $contentSid;
            $message['ContentVariables'] = json_encode([
                '1' => $notification->toWhatsApp($notifiable),
            ], JSON_THROW_ON_ERROR);
        } else {
            $message['Body'] = $notification->toWhatsApp($notifiable);
        }

        Http::asForm()
            ->withBasicAuth($accountSid, $authToken)
            ->timeout(15)
            ->post($url, $message)
            ->throw();
    }
}
