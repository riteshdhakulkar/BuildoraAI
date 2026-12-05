<?php

namespace App\Services\Security;

class UrlSafetyService
{
    /**
     * Validate a URL against unsafe schemes, localhost, internal TLDs, and private IP ranges (SSRF guard).
     *
     * @return array{safe: bool, reason: ?string}
     */
    public function validate(string $url): array
    {
        $parts = parse_url(trim($url));

        if (! is_array($parts) || empty($parts['scheme']) || empty($parts['host'])) {
            return ['safe' => false, 'reason' => 'Malformed URL.'];
        }

        $scheme = strtolower($parts['scheme']);
        if (! in_array($scheme, ['http', 'https'], true)) {
            return ['safe' => false, 'reason' => "Unsupported URL scheme ({$scheme}). Only http and https are permitted."];
        }

        if (! empty($parts['user']) || ! empty($parts['pass'])) {
            return ['safe' => false, 'reason' => 'URLs with embedded credentials are blocked for security.'];
        }

        $host = strtolower(trim($parts['host'], '[]'));

        if ($host === 'localhost' || str_ends_with($host, '.localhost') || str_ends_with($host, '.local') || str_ends_with($host, '.internal')) {
            return ['safe' => false, 'reason' => "Internal or loopback hostname ({$host}) is blocked."];
        }

        if (filter_var($host, FILTER_VALIDATE_IP)) {
            if (! $this->isPublicIp($host)) {
                return ['safe' => false, 'reason' => "Private or reserved IP address ({$host}) is blocked."];
            }

            return ['safe' => true, 'reason' => null];
        }

        // Resolve DNS records when running against real hostnames; if DNS lookup fails, let HTTP client report reachability safely unless private IP resolves.
        $ips = @gethostbynamel($host);
        if (is_array($ips)) {
            foreach ($ips as $ip) {
                if (! $this->isPublicIp($ip)) {
                    return ['safe' => false, 'reason' => "Hostname resolves to a private or reserved IP address ({$ip})."];
                }
            }
        }

        return ['safe' => true, 'reason' => null];
    }

    protected function isPublicIp(string $ip): bool
    {
        return filter_var(
            $ip,
            FILTER_VALIDATE_IP,
            FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE
        ) !== false;
    }
}

