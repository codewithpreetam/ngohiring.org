<?php
declare(strict_types=1);

namespace App\Core;

/**
 * SSRF-safe outbound HTTP client for the scraper.
 * - only http/https
 * - resolves DNS and blocks private, loopback, link-local, CGNAT, multicast and metadata ranges
 * - pins the resolved IP (CURLOPT_RESOLVE) to prevent DNS rebinding
 * - follows redirects manually, re-validating every hop
 * - size and time limits
 * - optional host allowlist and robots.txt compliance
 */
class Http
{
    public int $timeout = 20;
    public int $maxBytes = 5242880;
    public int $maxRedirects = 5;
    public ?array $allowedHosts = null;
    public bool $respectRobots = true;
    public bool $allowPrivate = false;
    private array $robotsCache = [];
    private array $lastRequestAt = [];
    public int $minIntervalMs = 1000;

    /** Default headers; a caller's own Accept or Accept-Language replaces the default instead of being sent twice. */
    public static function headers(array $headers): array
    {
        $own = [];
        foreach ($headers as $h) {
            $own[strtolower(trim(strstr((string) $h, ':', true) ?: ''))] = true;
        }
        $defaults = ['accept' => 'Accept: text/html,application/json,application/xml;q=0.9,*/*;q=0.8', 'accept-language' => 'Accept-Language: en-IN,en;q=0.9'];
        return array_merge(array_values(array_diff_key($defaults, $own)), $headers);
    }

    public function userAgent(): string
    {
        return 'NGOHiringBot/1.0 (+' . base_url() . '/about)';
    }

    /**
     * @return array{status:int, body:string, url:string, content_type:string}
     */
    public function get(string $url, array $headers = []): array
    {
        return $this->request('GET', $url, null, $headers);
    }

    public function postJson(string $url, array $payload, array $headers = []): array
    {
        return $this->request('POST', $url, json_encode($payload), array_merge(['Content-Type: application/json'], $headers));
    }

    public function request(string $method, string $url, ?string $body = null, array $headers = []): array
    {
        $hops = 0;
        while (true) {
            [$host, $ip, $port] = $this->validate($url);
            if ($this->respectRobots && $method === 'GET' && !$this->robotsAllowed($url)) {
                throw new HttpException('Blocked by robots.txt: ' . $url);
            }
            $this->throttle($host);
            $res = $this->curl($method, $url, $body, $headers, $host, $ip, $port);
            if (in_array($res['status'], [301, 302, 303, 307, 308], true) && $res['location'] !== '') {
                if (++$hops > $this->maxRedirects) {
                    throw new HttpException('Too many redirects');
                }
                $url = $this->resolveRelative($url, $res['location']);
                if ($res['status'] === 303) {
                    $method = 'GET';
                    $body = null;
                }
                continue;
            }
            return ['status' => $res['status'], 'body' => $res['body'], 'url' => $url, 'content_type' => $res['content_type']];
        }
    }

    /** @return array{0:string,1:string,2:int} */
    public function validate(string $url): array
    {
        $parts = parse_url($url);
        $scheme = strtolower($parts['scheme'] ?? '');
        $host = strtolower($parts['host'] ?? '');
        if (!in_array($scheme, ['http', 'https'], true) || $host === '') {
            throw new HttpException('Only http(s) URLs are allowed');
        }
        if (isset($parts['user']) || isset($parts['pass'])) {
            throw new HttpException('Credentials in URL are not allowed');
        }
        $port = (int) ($parts['port'] ?? ($scheme === 'https' ? 443 : 80));
        if (!in_array($port, [80, 443, 8080, 8443], true) && !$this->allowPrivate) {
            throw new HttpException('Port not allowed');
        }
        if ($this->allowedHosts !== null && !$this->hostAllowed($host)) {
            throw new HttpException('Host not in this source\'s allowlist: ' . $host);
        }
        $ips = [];
        if (filter_var($host, FILTER_VALIDATE_IP)) {
            $ips = [$host];
        } else {
            $recs = @dns_get_record($host, DNS_A | DNS_AAAA) ?: [];
            foreach ($recs as $r) {
                if (!empty($r['ip'])) {
                    $ips[] = $r['ip'];
                } elseif (!empty($r['ipv6'])) {
                    $ips[] = $r['ipv6'];
                }
            }
            if (!$ips) {
                $v4 = @gethostbynamel($host) ?: [];
                $ips = $v4;
            }
        }
        if (!$ips) {
            throw new HttpException('Could not resolve host ' . $host);
        }
        foreach ($ips as $ip) {
            if (!$this->allowPrivate && !self::isPublicIp($ip)) {
                throw new HttpException('Blocked non-public address for ' . $host);
            }
        }
        return [$host, $ips[0], $port];
    }

    public function hostAllowed(string $host): bool
    {
        foreach ($this->allowedHosts ?? [] as $allowed) {
            $allowed = strtolower(trim($allowed));
            if ($allowed !== '' && ($host === $allowed || str_ends_with($host, '.' . $allowed))) {
                return true;
            }
        }
        return false;
    }

    public static function isPublicIp(string $ip): bool
    {
        if (!filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE)) {
            return false;
        }
        if (filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4)) {
            $long = ip2long($ip);
            $blocked = [
                ['0.0.0.0', 8], ['10.0.0.0', 8], ['100.64.0.0', 10], ['127.0.0.0', 8], ['169.254.0.0', 16],
                ['172.16.0.0', 12], ['192.0.0.0', 24], ['192.0.2.0', 24], ['192.168.0.0', 16], ['198.18.0.0', 15],
                ['198.51.100.0', 24], ['203.0.113.0', 24], ['224.0.0.0', 4], ['240.0.0.0', 4],
            ];
            foreach ($blocked as [$net, $bits]) {
                $mask = -1 << (32 - $bits);
                if (($long & $mask) === (ip2long($net) & $mask)) {
                    return false;
                }
            }
            return true;
        }
        $lower = strtolower($ip);
        foreach (['::1', 'fc', 'fd', 'fe80', '::ffff:', '64:ff9b', '2001:db8', 'ff'] as $p) {
            if (str_starts_with($lower, $p)) {
                return false;
            }
        }
        return true;
    }

    private function throttle(string $host): void
    {
        $last = $this->lastRequestAt[$host] ?? 0.0;
        $wait = ($this->minIntervalMs / 1000) - (microtime(true) - $last);
        if ($wait > 0) {
            usleep((int) ($wait * 1_000_000));
        }
        $this->lastRequestAt[$host] = microtime(true);
    }

    private function curl(string $method, string $url, ?string $body, array $headers, string $host, string $ip, int $port): array
    {
        $ch = curl_init();
        $buffer = '';
        $tooBig = false;
        $max = $this->maxBytes;
        $respHeaders = [];
        $resolveIp = str_contains($ip, ':') ? '[' . $ip . ']' : $ip;
        curl_setopt_array($ch, [
            CURLOPT_URL => $url,
            CURLOPT_CUSTOMREQUEST => $method,
            CURLOPT_FOLLOWLOCATION => false,
            CURLOPT_CONNECTTIMEOUT => 10,
            CURLOPT_TIMEOUT => $this->timeout,
            CURLOPT_PROTOCOLS => CURLPROTO_HTTP | CURLPROTO_HTTPS,
            CURLOPT_RESOLVE => [$host . ':' . $port . ':' . $resolveIp],
            CURLOPT_USERAGENT => $this->userAgent(),
            CURLOPT_HTTPHEADER => self::headers($headers),
            CURLOPT_ENCODING => '',
            CURLOPT_SSL_VERIFYPEER => true,
            CURLOPT_SSL_VERIFYHOST => 2,
            CURLOPT_HEADERFUNCTION => static function ($ch, $h) use (&$respHeaders) {
                $p = explode(':', $h, 2);
                if (count($p) === 2) {
                    $respHeaders[strtolower(trim($p[0]))] = trim($p[1]);
                }
                return strlen($h);
            },
            CURLOPT_WRITEFUNCTION => static function ($ch, $chunk) use (&$buffer, &$tooBig, $max) {
                $buffer .= $chunk;
                if (strlen($buffer) > $max) {
                    $tooBig = true;
                    return 0;
                }
                return strlen($chunk);
            },
        ]);
        $ca = BASE_PATH . '/storage/cacert.pem';
        if (is_file($ca)) {
            curl_setopt($ch, CURLOPT_CAINFO, $ca);
        }
        if ($body !== null) {
            curl_setopt($ch, CURLOPT_POSTFIELDS, $body);
        }
        $ok = curl_exec($ch);
        $status = (int) curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
        $err = curl_error($ch);
        curl_close($ch);
        if ($tooBig) {
            throw new HttpException('Response too large');
        }
        if ($ok === false) {
            throw new HttpException('Request failed: ' . $err);
        }
        return [
            'status' => $status,
            'body' => $buffer,
            'location' => $respHeaders['location'] ?? '',
            'content_type' => $respHeaders['content-type'] ?? '',
        ];
    }

    public function resolveRelative(string $base, string $rel): string
    {
        if (preg_match('#^https?://#i', $rel)) {
            return $rel;
        }
        $b = parse_url($base);
        $origin = ($b['scheme'] ?? 'https') . '://' . ($b['host'] ?? '') . (isset($b['port']) ? ':' . $b['port'] : '');
        if (str_starts_with($rel, '//')) {
            return ($b['scheme'] ?? 'https') . ':' . $rel;
        }
        if (str_starts_with($rel, '/')) {
            return $origin . $rel;
        }
        $dir = preg_replace('#/[^/]*$#', '/', $b['path'] ?? '/');
        return $origin . $dir . $rel;
    }

    /** Minimal robots.txt parser (User-agent: * and our bot; longest-match Allow/Disallow). */
    public function robotsAllowed(string $url): bool
    {
        $p = parse_url($url);
        $origin = $p['scheme'] . '://' . $p['host'] . (isset($p['port']) ? ':' . $p['port'] : '');
        $path = ($p['path'] ?? '/') . (isset($p['query']) ? '?' . $p['query'] : '');
        if (!array_key_exists($origin, $this->robotsCache)) {
            $rules = [];
            try {
                [$h, $ip, $port] = $this->validate($origin . '/robots.txt');
                $r = $this->curl('GET', $origin . '/robots.txt', null, [], $h, $ip, $port);
                if ($r['status'] === 200) {
                    $rules = self::parseRobots($r['body']);
                }
            } catch (\Throwable) {
                $rules = [];
            }
            $this->robotsCache[$origin] = $rules;
        }
        $rules = $this->robotsCache[$origin];
        $best = null;
        $bestLen = -1;
        foreach ($rules as [$type, $pattern]) {
            if ($pattern === '') {
                continue;
            }
            $re = '#^' . str_replace(['\*', '\$'], ['.*', '$'], preg_quote($pattern, '#')) . '#';
            if (preg_match($re, $path) && strlen($pattern) > $bestLen) {
                $best = $type;
                $bestLen = strlen($pattern);
            }
        }
        return $best !== 'disallow';
    }

    public static function parseRobots(string $txt): array
    {
        $groups = [];
        $current = [];
        $agents = [];
        $lastWasAgent = false;
        foreach (preg_split('/\r?\n/', $txt) ?: [] as $line) {
            $line = trim(preg_replace('/#.*$/', '', $line) ?? '');
            if ($line === '' || !str_contains($line, ':')) {
                continue;
            }
            [$k, $v] = array_map('trim', explode(':', $line, 2));
            $k = strtolower($k);
            if ($k === 'user-agent') {
                if (!$lastWasAgent && $agents) {
                    $groups[] = [$agents, $current];
                    $agents = [];
                    $current = [];
                }
                $agents[] = strtolower($v);
                $lastWasAgent = true;
            } elseif ($k === 'allow' || $k === 'disallow') {
                $current[] = [$k, $v];
                $lastWasAgent = false;
            } else {
                $lastWasAgent = false;
            }
        }
        if ($agents) {
            $groups[] = [$agents, $current];
        }
        $specific = null;
        $star = [];
        foreach ($groups as [$ags, $rules]) {
            foreach ($ags as $a) {
                if (str_contains($a, 'ngohiringbot')) {
                    $specific = array_merge($specific ?? [], $rules);
                } elseif ($a === '*') {
                    $star = array_merge($star, $rules);
                }
            }
        }
        return $specific ?? $star;
    }
}
