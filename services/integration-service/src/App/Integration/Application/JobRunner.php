<?php
declare(strict_types=1);
namespace App\Integration\Application;
final readonly class JobRunner
{
    public function __construct(private JobStore $jobs,private ConnectionManager $connections,private CatalogPreview $preview,private CatalogStaging $staging) {}
    public function runOne(): bool
    {
        $job=$this->jobs->claim();
        if (!$job) return false;
        $result=null;
        try {
            JobPolicy::operation($job['operation']);
            if ($job['operation']==='products.preview') {
                $result=$this->preview->collect($job['connection_id'],(int)($job['mapping_version']??0));
                $success=true;
            } elseif (in_array($job['operation'],['products.stage','products.delta'],true)) {
                $result=$this->staging->collect($job);
                $success=true;
            } else {
                $success=$this->connections->test($job['connection_id'])===true;
            }
        } catch (\Exception) { $success=false; }
        $this->jobs->finish($job,$success,$result);
        return true;
    }
}
