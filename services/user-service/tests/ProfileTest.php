<?php
declare(strict_types=1);
use App\User\Domain\Profile;
use Broadway\Domain\DomainEventStream;
use PHPUnit\Framework\TestCase;
final class ProfileTest extends TestCase
{
    public function testReplayAndIdempotence(): void
    {
        $profile=new Profile();
        $profile->update('https://auth.example','subject-1',null,'Alice');
        $events=iterator_to_array($profile->getUncommittedEvents());
        self::assertCount(1,$events);
        $copy=new Profile();
        $copy->initializeState(new DomainEventStream($events));
        $copy->update('https://auth.example','subject-1',null,'Alice');
        self::assertCount(0,iterator_to_array($copy->getUncommittedEvents()));
        self::assertSame($profile->state(),$copy->state());
    }
}
