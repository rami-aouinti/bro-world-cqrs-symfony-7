<?php
declare(strict_types=1);

namespace App\Integration\Infrastructure\Security;

use App\Integration\Application\Saas\{VerifiedDirectoryIdentity,VerifiedIdentityDirectory};

final readonly class KeycloakInvitationDirectory implements VerifiedIdentityDirectory
{
    private string $origin;
    private string $realm;

    // Dedicated, read-only service account; never reuse an administrator credential.
    public function __construct(private string $issuer,private string $clientId,#[\SensitiveParameter] private string $clientSecret)
    {
        $parts=parse_url($issuer);
        if (!is_array($parts)||($parts['scheme']??null)!=='https'||empty($parts['host'])
            ||isset($parts['user'])||isset($parts['pass'])||isset($parts['query'])||isset($parts['fragment'])
            ||!preg_match('~^/realms/([a-zA-Z0-9_-]+)$~D',$parts['path']??'',$match)
            ||!preg_match('/^[a-zA-Z0-9_-]{1,100}$/D',$clientId)||$clientSecret==='') {
            throw new \InvalidArgumentException('Directory configuration unavailable.');
        }
        $this->origin='https://'.$parts['host'].(isset($parts['port'])?':'.$parts['port']:'');
        $this->realm=$match[1];
    }

    public function resolve(string $email): VerifiedDirectoryIdentity
    {
        $email=VerifiedDirectoryIdentity::email($email);
        $credentials=$this->request($this->issuer.'/protocol/openid-connect/token',[
            CURLOPT_POST=>true,
            CURLOPT_POSTFIELDS=>http_build_query(['grant_type'=>'client_credentials']),
            CURLOPT_HTTPAUTH=>CURLAUTH_BASIC,
            CURLOPT_USERPWD=>$this->clientId.':'.$this->clientSecret,
            CURLOPT_HTTPHEADER=>['Accept: application/json','Content-Type: application/x-www-form-urlencoded'],
        ]);
        $token=$credentials['access_token']??null;
        if (!is_string($token)||$token===''||strlen($token)>16384||preg_match('/[\x00-\x20\x7f]/',$token)) {
            throw new \RuntimeException('Directory unavailable.');
        }
        $users=$this->request($this->origin.'/admin/realms/'.$this->realm.'/users?'.http_build_query(['email'=>$email,'exact'=>'true','first'=>0,'max'=>2]),[
            CURLOPT_HTTPHEADER=>['Accept: application/json','Authorization: Bearer '.$token],
        ]);
        return VerifiedDirectoryIdentity::fromUsers($this->issuer,$email,$users);
    }

    private function request(string $url,#[\SensitiveParameter] array $options): array
    {
        $curl=curl_init($url);
        if ($curl===false) {
            throw new \RuntimeException('Directory unavailable.');
        }
        $body='';
        try {
            curl_setopt_array($curl,$options+[
                CURLOPT_FOLLOWLOCATION=>false,
                CURLOPT_PROTOCOLS=>CURLPROTO_HTTPS,
                CURLOPT_SSL_VERIFYPEER=>true,
                CURLOPT_SSL_VERIFYHOST=>2,
                CURLOPT_CONNECTTIMEOUT_MS=>1000,
                CURLOPT_TIMEOUT_MS=>3500,
                CURLOPT_WRITEFUNCTION=>static function($handle,string $chunk) use (&$body):int {
                    if (strlen($body)+strlen($chunk)>65536) {
                        return 0;
                    }
                    $body.=$chunk;
                    return strlen($chunk);
                },
            ]);
            if (curl_exec($curl)!==true||curl_getinfo($curl,CURLINFO_HTTP_CODE)!==200) {
                throw new \RuntimeException('Directory unavailable.');
            }
            $data=json_decode($body,true,16,JSON_THROW_ON_ERROR);
            if (!is_array($data)) {
                throw new \RuntimeException('Directory unavailable.');
            }
            return $data;
        } catch (\JsonException) {
            throw new \RuntimeException('Directory unavailable.');
        } finally {
            curl_close($curl);
        }
    }

    public function __debugInfo(): array { return ['issuer'=>$this->issuer,'clientId'=>$this->clientId,'clientSecret'=>'[redacted]']; }
}
