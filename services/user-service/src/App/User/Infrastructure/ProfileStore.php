<?php
declare(strict_types=1);
namespace App\User\Infrastructure;
use App\User\Domain\Profile;
use Broadway\Domain\DomainEventStream;
use Broadway\EventStore\EventStore;
use Broadway\EventStore\EventStreamNotFoundException;
use Doctrine\DBAL\Connection;
final readonly class ProfileStore
{
    public function __construct(private EventStore $eventStore,private Connection $connection) {}
    public function load(string $issuer,string $subject): Profile
    {
        $profile=new Profile();
        try { $profile->initializeState($this->eventStore->load(Profile::idFor($issuer,$subject))); }
        catch (EventStreamNotFoundException) {}
        return $profile;
    }
    public function save(Profile $profile): void
    {
        $events=iterator_to_array($profile->getUncommittedEvents());
        if ($events===[]) { return; }
        $state=$profile->state();
        $this->connection->transactional(function () use ($profile,$events,$state): void {
            $this->eventStore->append($profile->getAggregateRootId(),new DomainEventStream($events));
            $this->connection->executeStatement(
                'INSERT INTO user_profiles(id,issuer,subject,email,display_name,version) VALUES(?,?,?,?,?,?) ON DUPLICATE KEY UPDATE email=VALUES(email),display_name=VALUES(display_name),version=VALUES(version)',
                [$state['id'],$state['issuer'],$state['subject'],$state['email'],$state['display_name'],$state['version']]
            );
        });
    }
}
