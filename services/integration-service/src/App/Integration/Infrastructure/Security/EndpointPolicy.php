<?php
declare(strict_types=1);
namespace App\Integration\Infrastructure\Security;

final readonly class EndpointPolicy
{
    public function __construct(private string $allowedHosts) {}
    public function normalize(string $endpoint): string
    {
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
