<?php

declare(strict_types=1);

namespace Tests;

use App\Notification\Domain\SmsNotification;
use App\Notification\Infrastructure\{SmsHttpClient,SmsProviderException,TwilioSmsProvider,VonageSmsProvider};
use PHPUnit\Framework\TestCase;

final class SmsRealProviderTest extends TestCase
{
    private function notification(): SmsNotification
    {
        return new SmsNotification('+491234567890','Order','Ready');
    }

    public function testTwilioAcceptance(): void
    {
        $http=$this->createMock(SmsHttpClient::class);
        $sid='AC'.str_repeat('a',32);
        $http->expects(self::once())->method('post')->with(
            'https://api.twilio.com/2010-04-01/Accounts/'.$sid.'/Messages.json',
            ['To'=>'+491234567890','From'=>'+491111111111','Body'=>'Ready'],
            $sid.':secret'
        )->willReturn(['status'=>201,'body'=>['sid'=>'SMtest','status'=>'queued']]);
        (new TwilioSmsProvider($http,$sid,'secret','+491111111111'))->send($this->notification(),'job');
    }

    public function testTwilioRateLimitIsRetryable(): void
    {
        $http=$this->createMock(SmsHttpClient::class);
        $http->method('post')->willReturn(['status'=>429,'body'=>[]]);
        try {
            (new TwilioSmsProvider($http,'AC'.str_repeat('a',32),'secret','sender'))->send($this->notification(),'job');
            self::fail('Expected failure');
        } catch (SmsProviderException $error) {
            self::assertTrue($error->retryable);
            self::assertFalse($error->ambiguous);
        }
    }

    public function testVonageAcceptance(): void
    {
        $http=$this->createMock(SmsHttpClient::class);
        $http->expects(self::once())->method('post')->with('https://rest.nexmo.com/sms/json',[
            'api_key'=>'key','api_secret'=>'secret','from'=>'BroWorld','to'=>'491234567890',
            'text'=>'Ready','type'=>'unicode','client-ref'=>'job',
        ])->willReturn(['status'=>200,'body'=>['messages'=>[['status'=>'0','message-id'=>'abc']]]]);
        (new VonageSmsProvider($http,'key','secret','BroWorld'))->send($this->notification(),'job');
    }

    public function testPartialAcceptanceIsNotRetried(): void
    {
        $http=$this->createMock(SmsHttpClient::class);
        $http->method('post')->willReturn(['status'=>200,'body'=>['messages'=>[
            ['status'=>'0','message-id'=>'abc'],['status'=>'1'],
        ]]]);
        try {
            (new VonageSmsProvider($http,'key','secret','BroWorld'))->send($this->notification(),'job');
            self::fail('Expected failure');
        } catch (SmsProviderException $error) {
            self::assertFalse($error->retryable);
            self::assertTrue($error->ambiguous);
        }
    }

    public function testVonageReturnsAllAcceptedSegmentReferences(): void
    {
        $http = $this->createMock(SmsHttpClient::class);
        $http->expects(self::once())->method('post')->willReturn(['status'=>200,'body'=>['messages'=>[
            ['status'=>'0','message-id'=>'segment-1'],
            ['status'=>'0','message-id'=>'segment-2'],
        ]]]);
        $result = (new VonageSmsProvider($http,'key','secret','BroWorld'))->submit($this->notification(),'job');
        self::assertSame(['segment-1','segment-2'], $result->references);
    }

    public function testTwilioReturnsAcceptanceReference(): void
    {
        $http = $this->createMock(SmsHttpClient::class);
        $http->expects(self::once())->method('post')->willReturn(['status'=>201,'body'=>['sid'=>'SMtest','status'=>'queued']]);
        $result = (new TwilioSmsProvider($http,'AC'.str_repeat('a',32),'secret','sender'))->submit($this->notification(),'job');
        self::assertSame(['SMtest'], $result->references);
    }

    public function testDuplicateProviderReferencesAreAmbiguous(): void
    {
        $http = $this->createMock(SmsHttpClient::class);
        $http->method('post')->willReturn(['status'=>200,'body'=>['messages'=>[
            ['status'=>'0','message-id'=>'duplicate'],
            ['status'=>'0','message-id'=>'duplicate'],
        ]]]);
        try {
            (new VonageSmsProvider($http,'key','secret','BroWorld'))->submit($this->notification(),'job');
            self::fail('Expected ambiguous provider response');
        } catch (SmsProviderException $error) {
            self::assertTrue($error->ambiguous);
            self::assertFalse($error->retryable);
        }
    }
}
