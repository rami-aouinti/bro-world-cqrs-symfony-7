<?php
declare(strict_types=1);
namespace Tests;
use App\Integration\Application\JobEvents;
use Doctrine\DBAL\Connection;
use PHPUnit\Framework\TestCase;
final class JobEventsTest extends TestCase
{
    public function testRequiresTransaction(): void
    {
        $db=$this->createMock(Connection::class);
        $db->method('isTransactionActive')->willReturn(false);
        $db->expects(self::never())->method('insert');
        $this->expectException(\LogicException::class);
        (new JobEvents($db))->record('job-id');
    }
    public function testVersionsAndRecordsEvent(): void
    {
        $db=$this->createMock(Connection::class);
        $db->method('isTransactionActive')->willReturn(true);
        $db->method('fetchAssociative')->willReturn(['event_version'=>2,'status'=>'succeeded']);
        $db->expects(self::once())->method('update')->with('integration_jobs',['event_version'=>3],['id'=>'job-id']);
        $db->expects(self::once())->method('insert')->with('enterprise_outbox',self::callback(fn(array $row)=>$row['record_id']==='job-id'&&$row['version']===3&&$row['status']==='succeeded'));
        (new JobEvents($db))->record('job-id');
    }
}
