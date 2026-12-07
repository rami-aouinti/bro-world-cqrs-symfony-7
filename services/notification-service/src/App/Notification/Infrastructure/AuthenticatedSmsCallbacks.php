<?php
declare(strict_types=1);

namespace App\Notification\Infrastructure;

use App\Notification\Domain\SmsCallback;

final readonly class AuthenticatedSmsCallbacks
{
    public function __construct(
        private StrictSmsFormParser $parser,
        private TwilioWebhookVerifier $twilio,
        private VonageWebhookVerifier $vonage,
        private SmsCallbackNormalizer $normalizer,
        private string $twilioAccountSid,
        private string $vonageApiKey,
    ) {
    }

    // Internal form-only helpers. No HTTP routes are registered.
    public function twilio(string $url, #[\SensitiveParameter] string $body, #[\SensitiveParameter] string $signature): ?SmsCallback
    {
        $form = $this->parser->parse($body);
        if (!preg_match('/^AC[a-fA-F0-9]{32}$/D', $this->twilioAccountSid)
            || !$this->twilio->valid($url, $form, $signature)
            || !hash_equals($this->twilioAccountSid, $form['AccountSid'] ?? '')) {
            throw new \DomainException('SMS callback authentication failed');
        }
        return $this->normalizer->twilio($form);
    }

    public function vonage(#[\SensitiveParameter] string $body, int $now): ?SmsCallback
    {
        $form = $this->parser->parse($body);
        if ($this->vonageApiKey === '' || !$this->vonage->valid($form, $now)
            || !hash_equals($this->vonageApiKey, $form['api-key'] ?? '')) {
            throw new \DomainException('SMS callback authentication failed');
        }
        return $this->normalizer->vonage($form);
    }
}
