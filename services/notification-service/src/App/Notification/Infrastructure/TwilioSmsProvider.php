<?php

declare(strict_types=1);

namespace App\Notification\Infrastructure;

use App\Notification\Domain\SmsNotification;

final readonly class TwilioSmsProvider implements ReferenceAwareSmsProvider
{
    public function __construct(private SmsHttpClient $http, private string $accountSid, private string $authToken, private string $from) {}

    public function send(SmsNotification $notification, string $id): void
    {
        $this->submit($notification, $id);
    }

    public function submit(SmsNotification $notification, string $id): SmsProviderAcceptance
    {
        if (!preg_match('/^AC[a-fA-F0-9]{32}$/D',$this->accountSid) || $this->authToken === '' || $this->from === '') {
            throw new SmsProviderException(false);
        }
        $response = $this->http->post(
            'https://api.twilio.com/2010-04-01/Accounts/'.$this->accountSid.'/Messages.json',
            ['To'=>$notification->recipient,'From'=>$this->from,'Body'=>$notification->body],
            $this->accountSid.':'.$this->authToken
        );
        $status = $response['status'];
        if ($status === 429) { throw new SmsProviderException(true); }
        if ($status >= 500 || $status === 408) { throw new SmsProviderException(false,true); }
        if ($status < 200 || $status >= 300) { throw new SmsProviderException(false); }
        if (!is_string($response['body']['sid']??null) || !in_array($response['body']['status']??null,['queued','accepted','sending','sent','delivered'],true)) {
            throw new SmsProviderException(false,true);
        }
        try {
            return new SmsProviderAcceptance([$response['body']['sid']]);
        } catch (\InvalidArgumentException) {
            throw new SmsProviderException(false,true);
        }
    }
}
