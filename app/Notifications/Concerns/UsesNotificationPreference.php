<?php

namespace App\Notifications\Concerns;

use App\Notifications\Channels\TwilioWhatsAppChannel;

trait UsesNotificationPreference
{
    public function via(object $notifiable): array
    {
        return $notifiable->canal_notification === 'whatsapp'
            ? [TwilioWhatsAppChannel::class]
            : ['mail'];
    }
}
