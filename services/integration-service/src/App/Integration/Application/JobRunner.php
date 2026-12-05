<?php
declare(strict_types=1);
namespace App\Integration\Application;
final readonly class JobRunner
{
    public function __construct(private JobStore $jobs,private ConnectionManager $connections) {}
    public function runOne(): bool
    {
        $job=$this->jobs->claim();
        if (!$job) return false;
        try {
            JobPolicy::operation($job['operation']);
            $success=$this->connections->test($job['connection_id'])===true;
        } catch (\Exception) { $success=false; }
        $this->jobs->finish($job,$success);
        return true;
    }
}
