<?php
declare(strict_types=1);

namespace App\Integration\Application\Saas;

use Symfony\Component\Security\Core\Exception\AccessDeniedException;

final readonly class TenantConnectorDiagnostics
{
    public function __construct(private TenantConnectorDiagnosticAttempts $attempts,private TenantShopwareDraftTester $tester) {}

    // Internal only. Reserve before outbound I/O and keep raw exceptions private.
    public function run(string $org,string $issuer,string $subject,string $draft): array
    {
        $attempt=$this->attempts->reserve($org,$issuer,$subject,$draft);
        try {
            $result=$this->tester->test($org,$issuer,$subject,$draft);
        } catch (AccessDeniedException $e) {
            $this->attempts->finish($org,$draft,$attempt,'unavailable');
            throw new AccessDeniedException('Connector unavailable.');
        } catch (\RuntimeException|\InvalidArgumentException $e) {
            $result=['id'=>$draft,'status'=>'unavailable','scope'=>'oauth_token_only','can_synchronize'=>false];
        }
        $this->attempts->finish($org,$draft,$attempt,$result['status']);
        return $result+['attempt_id'=>$attempt];
    }
}
