<?php
declare(strict_types=1);

namespace App\Notification\Infrastructure;

final readonly class SmsIdentityKey
{
    public function __construct(#[\SensitiveParameter] private string $secret)
    {
    }

    public function recipient(string $number): string
    {
        if (!preg_match('/^\+[1-9][0-9]{1,14}$/D', $number)) {
            throw new \InvalidArgumentException('Invalid SMS recipient');
        }

        return $this->derive('recipient', $number);
    }

    public function actor(string $identifier): string
    {
        if (trim($identifier) === '' || strlen($identifier) > 1024) {
            throw new \InvalidArgumentException('Invalid actor identifier');
        }

        return $this->derive('actor', $identifier);
    }

    private function derive(string $scope, string $value): string
    {
        if (!preg_match('/^[a-fA-F0-9]{64}$/D', $this->secret)) {
            throw new \LogicException('SMS identity secret is not configured');
        }

        return hash_hmac('sha256', 'sms:v1:'.$scope.':'.$value, hex2bin($this->secret));
    }
}
