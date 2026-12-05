<?php
declare(strict_types=1);
namespace UI\Console;
use App\Integration\Application\ConnectorProductReader;
use App\Integration\Application\ProductMapper;
use App\Integration\Infrastructure\Security\EndpointPolicy;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
#[AsCommand(name:'integration:sandbox:smoke')]
final class SandboxSmokeCommand extends Command
{
    public function __construct(private readonly ConnectorProductReader $reader,private readonly ProductMapper $mapper,private readonly string $token){parent::__construct();}
    protected function execute(InputInterface $input,OutputInterface $output):int
    {
        if(!preg_match('/^[a-f0-9]{64}$/D',$this->token))return self::FAILURE;
        $failed=false;
        foreach(['shopware','sylius','akeneo','pimcore','odoo','sap'] as $kind){
            try{
                $credentials=match($kind){
                    'shopware'=>['client_id'=>'sandbox','client_secret'=>$this->token],
                    'pimcore'=>['configuration'=>'sandbox','api_key'=>$this->token],
                    'odoo'=>['database'=>'sandbox','access_token'=>$this->token],
                    default=>['access_token'=>$this->token],
                };
                $a=$this->reader->products($kind,EndpointPolicy::SANDBOX,$credentials,1,25);
                $b=$this->reader->products($kind,EndpointPolicy::SANDBOX,$credentials,2,25);
                if(count($a)!==25||count($b)!==25)throw new \RuntimeException('Unexpected page size');
                $ids=[];
                foreach([...$a,...$b] as $row){$mapped=$this->mapper->map($row);$ids[]=$mapped['external_id'];}
                if(count(array_unique($ids))!==50)throw new \RuntimeException('Duplicate product identities');
                $output->writeln($kind.': OK (50 unique mapped products)');
            }catch(\Throwable){$failed=true;$output->writeln($kind.': FAILED');}
        }
        return $failed?self::FAILURE:self::SUCCESS;
    }
}
