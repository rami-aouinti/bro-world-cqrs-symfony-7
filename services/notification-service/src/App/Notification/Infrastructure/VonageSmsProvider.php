<?php

declare(strict_types=1);

namespace App\Notification\Infrastructure;

use App\Notification\Domain\SmsNotification;

final readonly class VonageSmsProvider implements ReferenceAwareSmsProvider
{
    public function __construct(private SmsHttpClient $http, private string $apiKey, private string $apiSecret, private string $from) {}

    public function send(SmsNotification $notification, string $id): void
    {
        $this->submit($notification, $id);
    }

    public function submit(SmsNotification $notification, string $id): SmsProviderAcceptance
    {
        if ($this->apiKey === '' || $this->apiSecret === '' || $this->from === '') {
            throw new SmsProviderException(false);
        }
        $response = $this->http->post('https://rest.nexmo.com/sms/json',[
            'api_key'=>$this->apiKey,'api_secret'=>$this->apiSecret,'from'=>$this->from,
            'to'=>ltrim($notification->recipient,'+'),'text'=>$notification->body,'type'=>'unicode','client-ref'=>$id,
        ]);
        $status = $response['status'];
        if ($status === 429) { throw new SmsProviderException(true); }
        if ($status >= 500 || $status === 408) { throw new SmsProviderException(false,true); }
        if ($status < 200 || $status >= 300) { throw new SmsProviderException(false); }
        $messages = $response['body']['messages']??null;
        if (!is_array($messages) || $messages === []) { throw new SmsProviderException(false,true); }
        $codes = [];
        $references = [];
        foreach ($messages as $message) {
            if (!is_array($message) || !isset($message['status']) || !is_scalar($message['status'])) {
                throw new SmsProviderException(false,true);
            }
            $codes[] = (string)$message['status'];
            if ((string)$message['status'] === '0' && !is_string($message['message-id']??null)) {
                throw new SmsProviderException(false,true);
            }
            if ((string)$message['status'] === '0') {
                $references[] = $message['message-id'];
            }
        }
        if (array_unique($codes) === ['0']) {
            try {
                return new SmsProviderAcceptance($references);
            } catch (\InvalidArgumentException) {
                throw new SmsProviderException(false,true);
            }
        }
        if (in_array('0',$codes,true)) { throw new SmsProviderException(false,true); }
        if (array_unique($codes) === ['1']) { throw new SmsProviderException(true); }
        throw new SmsProviderException(false);
    }
}
