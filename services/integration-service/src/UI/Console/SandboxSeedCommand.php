<?php
declare(strict_types=1);
namespace UI\Console;
use App\Integration\Application\ConnectionManager;
use App\Integration\Infrastructure\Security\EndpointPolicy;
use Doctrine\DBAL\Connection;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
#[AsCommand(name:'integration:sandbox:seed')]
final class SandboxSeedCommand extends Command
{
    public function __construct(private readonly ConnectionManager $connections,private readonly Connection $db,private readonly string $token){parent::__construct();}
    protected function execute(InputInterface $input,OutputInterface $output):int
    {
        if(!preg_match('/^[a-f0-9]{64}$/D',$this->token)){$output->writeln('Sandbox disabled');return self::FAILURE;}
        if(!$this->db->fetchOne("SELECT GET_LOCK('integration-sandbox-seed',5)"))return self::FAILURE;
        try{
            foreach(['shopware','sylius','akeneo','pimcore','odoo','sap'] as $kind){
                $name='Sandbox '.ucfirst($kind);
                $old=$this->db->fetchOne('SELECT id FROM integration_connections WHERE connector=? AND endpoint=? AND name=?',[$kind,EndpointPolicy::SANDBOX,$name]);
                if($old){$output->writeln($name.': exists '.$old);continue;}
                $credentials=match($kind){
                    'shopware'=>['client_id'=>'sandbox','client_secret'=>$this->token],
                    'pimcore'=>['configuration'=>'sandbox','api_key'=>$this->token,'schema'=>json_encode(array_combine(['stock','active','updatedAt','description','categories','images','attributes','variants','priceCents','currency','parentId'],['stock','active','updatedAt','description','categories','images','attributes','variants','priceCents','currency','parentId']),JSON_THROW_ON_ERROR)],
                    'odoo'=>['database'=>'sandbox','access_token'=>$this->token],
                    default=>['access_token'=>$this->token],
                };
                $row=$this->connections->create(['name'=>$name,'connector'=>$kind,'endpoint'=>EndpointPolicy::SANDBOX,'credentials'=>$credentials]);
                $output->writeln($name.': created disabled '.$row['id']);
            }
        }finally{$this->db->fetchOne("SELECT RELEASE_LOCK('integration-sandbox-seed')");}
        return self::SUCCESS;
    }
}
