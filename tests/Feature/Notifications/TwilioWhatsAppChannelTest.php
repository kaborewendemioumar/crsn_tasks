<?php

namespace Tests\Feature\Notifications;

use App\Models\User;
use App\Notifications\AccountActivated;
use App\Notifications\Channels\TwilioWhatsAppChannel;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use RuntimeException;
use Tests\TestCase;

class TwilioWhatsAppChannelTest extends TestCase
{
    public function test_account_activation_is_sent_to_the_users_whatsapp_number(): void
    {
        config([
            'services.twilio.account_sid' => 'AC123456789',
            'services.twilio.auth_token' => 'test-auth-token',
            'services.twilio.whatsapp_from' => '+14155238886',
            'services.twilio.whatsapp_content_sid' => null,
        ]);
        Http::fake([
            'api.twilio.com/*' => Http::response(['sid' => 'SM123'], 201),
        ]);

        $user = new User([
            'name' => 'Test User',
            'telephone' => '+22670123456',
            'canal_notification' => 'whatsapp',
        ]);
        $user->notify(new AccountActivated());

        Http::assertSent(fn (Request $request) => $request->url() === 'https://api.twilio.com/2010-04-01/Accounts/AC123456789/Messages.json'
            && $request->method() === 'POST'
            && $request['From'] === 'whatsapp:+14155238886'
            && $request['To'] === 'whatsapp:+22670123456'
            && str_contains($request['Body'], 'votre compte CRSN_Tasks est activé'));
    }

    public function test_whatsapp_channel_requires_twilio_configuration(): void
    {
        config([
            'services.twilio.account_sid' => null,
            'services.twilio.auth_token' => null,
            'services.twilio.whatsapp_from' => null,
        ]);

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('Twilio WhatsApp is not configured');

        app(TwilioWhatsAppChannel::class)
            ->send(new User(['telephone' => '+22670123456']), new AccountActivated());
    }

    public function test_whatsapp_channel_uses_the_approved_twilio_content_template_when_configured(): void
    {
        config([
            'services.twilio.account_sid' => 'AC123456789',
            'services.twilio.auth_token' => 'test-auth-token',
            'services.twilio.whatsapp_from' => '+14155238886',
            'services.twilio.whatsapp_content_sid' => 'HX123456789',
        ]);
        Http::fake([
            'api.twilio.com/*' => Http::response(['sid' => 'SM123'], 201),
        ]);

        $user = new User([
            'name' => 'Test User',
            'telephone' => '+22670123456',
            'canal_notification' => 'whatsapp',
        ]);
        $user->notify(new AccountActivated());

        Http::assertSent(fn (Request $request) => $request['ContentSid'] === 'HX123456789'
            && json_decode($request['ContentVariables'], true)['1'] === (new AccountActivated())->toWhatsApp($user)
            && ! isset($request['Body']));
    }
}
