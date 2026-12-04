<?php
declare(strict_types=1);

namespace UI\Cli\Command;

use App\Commerce\Billing\AutomaticInvoiceSnapshot;
use App\Commerce\Billing\RequestOrderInvoice;
use Doctrine\DBAL\Connection;
use Ramsey\Uuid\Uuid;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;

#[AsCommand(name: 'app:order:invoice:backfill', description: 'Preview or request historical demo invoices using fixture shipping addresses')]
final class InvoiceBackfillCommand extends Command
{
    public function __construct(private readonly Connection $db, private readonly AutomaticInvoiceSnapshot $policy, private readonly RequestOrderInvoice $invoices)
    {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this->addOption('demo', null, InputOption::VALUE_NONE, 'Explicitly allow fictional fixture addresses')
            ->addOption('apply', null, InputOption::VALUE_NONE, 'Submit invoice requests')
            ->addOption('limit', null, InputOption::VALUE_REQUIRED, 'Batch size (1-500)', '100')
            ->addOption('after', null, InputOption::VALUE_REQUIRED, 'Exclusive order UUID cursor', '');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $limit = filter_var($input->getOption('limit'), FILTER_VALIDATE_INT, ['options'=>['min_range'=>1,'max_range'=>500]]);
        $after = (string) $input->getOption('after');
        if (!$input->getOption('demo') || !$this->policy->enabled() || $limit === false || ($after !== '' && !Uuid::isValid($after))) {
            $output->writeln('Require --demo, configured demo invoice policy, valid cursor and batch size.');
            return self::INVALID;
        }
        $apply = (bool) $input->getOption('apply');
        $rows = $this->db->fetchAllAssociative("SELECT id,owner_hash,currency,cents,items,shipping FROM shop_orders WHERE status='paid' AND invoice_snapshot IS NULL AND id>? ORDER BY id LIMIT ".($limit+1), [$after]);
        $more = count($rows)>$limit;
        $rows = array_slice($rows,0,$limit);
        $counts = ['selected'=>count($rows),'eligible'=>0,'submitted'=>0,'existing'=>0,'skipped'=>0];
        foreach ($rows as $row) {
            $id = (string) $row['id'];
            $eventId = Uuid::uuid5(Uuid::NAMESPACE_URL,'bro-world:order:'.$id.':ready-for-invoicing')->toString();
            if ($this->db->fetchOne('SELECT event_id FROM order_integration_outbox WHERE event_id=?',[$eventId]) !== false) {
                ++$counts['existing'];
                continue;
            }
            try {
                $shipping = json_decode($row['shipping'],true,32,JSON_THROW_ON_ERROR);
                if (($shipping['country']??null)!=='DE' || !preg_match('/^Fixture Street [1-9][0-9]*$/D',(string)($shipping['address']??''))) {
                    ++$counts['skipped'];
                    continue;
                }
                $buyer = ['name'=>$shipping['name'],'address'=>$shipping['address'],'city'=>$shipping['city'],'postal_code'=>$shipping['postalCode'],'country'=>'DE'];
                $snapshot = $this->policy->build($id,$row['owner_hash'],$row['currency'],json_decode($row['items'],true,32,JSON_THROW_ON_ERROR),(int)$row['cents'],$buyer);
                if (($snapshot['seller']['name']??null)!=='Bro World Demo') {
                    throw new \InvalidArgumentException('Non-demo seller');
                }
                ++$counts['eligible'];
                if ($apply && $this->invoices->submit($id,$snapshot)) {
                    ++$counts['submitted'];
                }
            } catch (\InvalidArgumentException | \DomainException | \JsonException $e) {
                ++$counts['skipped'];
                $output->writeln('Skipped order '.$id.' (snapshot requires review)');
            }
        }
        $output->writeln(json_encode(['mode'=>$apply?'apply':'dry-run']+$counts+['nextCursor'=>$more?$rows[count($rows)-1]['id']:null],JSON_THROW_ON_ERROR|JSON_PRETTY_PRINT));
        return self::SUCCESS;
    }
}
