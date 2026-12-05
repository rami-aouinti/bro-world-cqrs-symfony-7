<?php
declare(strict_types=1);
namespace App\Integration\Infrastructure\Security;

final readonly class EndpointPolicy
{
    public function __construct(private string $allowedHosts,private string $sandboxToken='') {}
    public const SANDBOX='http://integration-sandbox-service:8080';
    public function isSandbox(string $endpoint):bool
    {
        return $endpoint===self::SANDBOX&&preg_match('/^[a-f0-9]{64}$/D',$this->sandboxToken)===1;
    }
    public function protocol(string $endpoint):int{return $this->isSandbox($endpoint)?CURLPROTO_HTTP:CURLPROTO_HTTPS;}
    public function normalize(string $endpoint): string
    {
        if($this->isSandbox($endpoint))return self::SANDBOX;
        $parts = parse_url($endpoint);
        $host = strtolower($parts['host'] ?? '');
        $allow = array_map(fn(string $v)=>strtolower(trim($v)),explode(',',$this->allowedHosts));
        if (!$parts || ($parts['scheme']??'') !== 'https' || !preg_match('/^[a-z0-9](?:[a-z0-9.-]*[a-z0-9])?$/D',$host)
            || !str_contains($host,'.') || filter_var($host,FILTER_VALIDATE_IP) || !in_array($host,$allow,true)
            || isset($parts['user'],$parts['pass']) || isset($parts['user']) || isset($parts['pass'])
            || isset($parts['query']) || isset($parts['fragment']) || ($parts['port']??443)!==443
            || !in_array($parts['path']??'', ['', '/'],true)) {
            throw new \InvalidArgumentException('Endpoint must be an allowlisted HTTPS origin');
        }
        return 'https://'.$host;
    }
    /** Pin a validated IPv4 address to the request to prevent DNS rebinding. */
    public function resolve(string $endpoint): string
    {
        if($this->isSandbox($endpoint)){
            $ip=gethostbyname('integration-sandbox-service');
            if(!filter_var($ip,FILTER_VALIDATE_IP,FILTER_FLAG_IPV4)||filter_var($ip,FILTER_VALIDATE_IP,FILTER_FLAG_GLOBAL_RANGE)||!preg_match('/^(10\.|172\.(1[6-9]|2[0-9]|3[01])\.|192\.168\.)/',$ip))throw new \RuntimeException('Sandbox DNS unavailable');
            return 'integration-sandbox-service:8080:'.$ip;
        }
        $host = parse_url($this->normalize($endpoint),PHP_URL_HOST);
        $ips = gethostbynamel($host);
        if (!$ips) throw new \RuntimeException('Connector host resolution failed');
        foreach ($ips as $ip) {
            if (!filter_var($ip,FILTER_VALIDATE_IP,FILTER_FLAG_IPV4|FILTER_FLAG_GLOBAL_RANGE)) {
                throw new \RuntimeException('Connector host resolves to a non-public address');
            }
        }
        return $host.':443:'.$ips[0];
    }
}
