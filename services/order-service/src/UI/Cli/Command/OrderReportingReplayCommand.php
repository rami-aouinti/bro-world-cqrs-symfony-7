<?php
declare(strict_types=1);

namespace UI\Cli\Command;

use App\Shared\Contract\Reporting\CommerceReported;
use Doctrine\DBAL\Connection;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Messenger\Bridge\Amqp\Transport\AmqpStamp;
use Symfony\Component\Messenger\Envelope;
use Symfony\Component\Messenger\Transport\Sender\SenderInterface;

#[AsCommand(name: 'app:order:reporting:replay', description: 'Replay published order analytics events only; preview by default')]
final class OrderReportingReplayCommand extends Command
{
    public function __construct(private readonly Connection $db, private readonly SenderInterface $sender)
    {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this->addOption('apply', null, InputOption::VALUE_NONE, 'Publish original analytics events')
            ->addOption('limit', null, InputOption::VALUE_REQUIRED, 'Batch size (1-1000)', '100')
            ->addOption('after', null, InputOption::VALUE_REQUIRED, 'Exclusive event UUID cursor', '');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $limit = filter_var($input->getOption('limit'), FILTER_VALIDATE_INT, ['options'=>['min_range'=>1,'max_range'=>1000]]);
        $after = (string) $input->getOption('after');
        if ($limit === false || ($after !== '' && !\Ramsey\Uuid\Uuid::isValid($after))) {
            $output->writeln('Invalid batch size or cursor.');
            return self::INVALID;
        }
        $rows = $this->db->fetchAllAssociative(
            'SELECT event_id,payload FROM order_integration_outbox WHERE event_type=? AND published_at IS NOT NULL AND event_id>? ORDER BY event_id LIMIT '.($limit+1),
            [CommerceReported::ORDER,$after]
        );
        $more = count($rows)>$limit;
        $rows = array_slice($rows,0,$limit);
        $apply = (bool) $input->getOption('apply');
        foreach ($rows as $row) {
            $p = json_decode($row['payload'],true,32,JSON_THROW_ON_ERROR);
            $event = new CommerceReported(CommerceReported::ORDER,$p['id'],$p['occurred_at'],$p['currency'],$p['amount_minor'],$p['country'],$p['lines']);
            if ($apply) {
                $this->sender->send(new Envelope($event,[new AmqpStamp(CommerceReported::ORDER,AMQP_NOPARAM,['delivery_mode'=>2,'message_id'=>$row['event_id']])]));
            }
        }
        $output->writeln(json_encode(['mode'=>$apply?'apply':'dry-run','selected'=>count($rows),'published'=>$apply?count($rows):0,'nextCursor'=>$more?$rows[count($rows)-1]['event_id']:null],JSON_THROW_ON_ERROR|JSON_PRETTY_PRINT));
        return self::SUCCESS;
    }
}
