<?php
declare(strict_types=1);

use App\Integration\Application\Saas\{Plan,TenantContext,TenantRole,TenantConnectorDraftInput};
use App\Integration\Infrastructure\Security\{CredentialVault,EndpointPolicy};

/** In-memory fixtures only; intentionally no database or production registration. */
function demoFixtures(#[\SensitiveParameter] string $secret, CredentialVault $vault): array
{
    if (getenv('SAAS_SANDBOX_CONTRACT_TEST') !== '1' || strlen($secret)<32) {
        throw new RuntimeException('Dedicated sandbox test mode required.');
    }
    $fixtures=[];
    foreach (['tenant-a','tenant-b'] as $index=>$tenant) {
        $org=sprintf('00000000-0000-4000-8000-%012d',$index+1);
        $draft=sprintf('00000000-0000-4000-8001-%012d',$index+1);
        $context=new TenantContext($org,'urn:bro-world:saas:sandbox',$tenant,TenantRole::from('owner'));
        $endpoint=EndpointPolicy::SANDBOX;
        $credentials=['client_id'=>$tenant,'client_secret'=>hash_hmac('sha256','client:'.$tenant,$secret)];
        $fixtures[$tenant]=[
            'context'=>$context,
            'subscription'=>['plan'=>Plan::Starter->value,'status'=>'trialing','access_until'=>gmdate('Y-m-d H:i:s',time()+86400)],
            'draft'=>[
                'id'=>$draft,'organization_id'=>$org,'connector'=>'shopware','name'=>'Demo '.$tenant,
                'endpoint'=>$endpoint,'credential_version'=>1,
                'credentials_ciphertext'=>$vault->encrypt($credentials,TenantConnectorDraftInput::context($org,$draft,'shopware',$endpoint)),
            ],
        ];
        unset($credentials);
    }
    return $fixtures;
}
