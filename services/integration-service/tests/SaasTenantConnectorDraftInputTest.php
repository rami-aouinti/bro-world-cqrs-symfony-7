<?php
declare(strict_types=1);

namespace Tests;

use App\Integration\Application\Saas\TenantConnectorDraftInput;
use App\Integration\Infrastructure\Security\{CredentialVault,EndpointPolicy};
use PHPUnit\Framework\TestCase;

final class SaasTenantConnectorDraftInputTest extends TestCase
{
    private function input(): array
    {
        return ['connector'=>'shopware','name'=>' Example ','endpoint'=>'https://example.com/','credentials'=>['client_id'=>'example','client_secret'=>'secret']];
    }

    public function testCiphertextIsBoundToTenantAndDraft(): void
    {
        $input=TenantConnectorDraftInput::fromArray($this->input(),new EndpointPolicy('example.com'));
        $vault=new CredentialVault(str_repeat('a',64));
        $cipher=$input->encryptedCredentials($vault,'org-a','draft-a');
        self::assertSame('Example',$input->name);
        self::assertSame('https://example.com',$input->endpoint);
        self::assertSame($this->input()['credentials'],$vault->decrypt($cipher,TenantConnectorDraftInput::context('org-a','draft-a','shopware','https://example.com')));
        $this->expectException(\RuntimeException::class);
        $vault->decrypt($cipher,TenantConnectorDraftInput::context('org-b','draft-a','shopware','https://example.com'));
    }

    public function testUnknownCredentialFieldRejected(): void
    {
        $input=$this->input();
        $input['credentials']['extra']='unexpected';
        $this->expectException(\InvalidArgumentException::class);
        TenantConnectorDraftInput::fromArray($input,new EndpointPolicy('example.com'));
    }

    public function testUnapprovedOriginRejected(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        TenantConnectorDraftInput::fromArray($this->input(),new EndpointPolicy('other.example.com'));
    }

    public function testSandboxEndpointRejectedEvenWhenPlatformAllowsIt(): void
    {
        $input=$this->input();
        $input['endpoint']=EndpointPolicy::SANDBOX;
        $this->expectException(\InvalidArgumentException::class);
        TenantConnectorDraftInput::fromArray($input,new EndpointPolicy('example.com',str_repeat('a',64)));
    }

    public function testUnreviewedConnectorRejected(): void
    {
        $input=$this->input();
        $input['connector']='odoo';
        $this->expectException(\InvalidArgumentException::class);
        TenantConnectorDraftInput::fromArray($input,new EndpointPolicy('example.com'));
    }
}
