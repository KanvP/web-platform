<?php

namespace App\Support;

use Illuminate\Support\Str;

class SafeUrl
{
    /**
     * Sanitize a client-supplied filename against path traversal, null bytes, and control characters.
     */
    public static function sanitizeFileName(string $raw, string $fallback = 'file'): string
    {
        $normalized = str_replace('\\', '/', $raw);
        $base = basename($normalized);
        $clean = preg_replace('/[\x00-\x1F\x7F"\'<>|:*?\/\\\\]+/u', '', $base) ?? '';
        $clean = trim($clean, " .\t\n\r\0\x0B");

        if ($clean === '' || $clean === '.' || $clean === '..') {
            return $fallback;
        }

        return Str::limit($clean, 255, '');
    }

    /**
     * Check whether a URL is safe for navigation links (relative path, hash, or http/https/mailto/tel).
     */
    public static function isSafeLink(?string $url): bool
    {
        if ($url === null) {
            return false;
        }

        $trimmed = trim($url);

        if ($trimmed === '') {
            return false;
        }

        if (str_starts_with($trimmed, '/') && ! str_starts_with($trimmed, '//')) {
            return true;
        }

        if (str_starts_with($trimmed, '#')) {
            return true;
        }

        $normalized = preg_replace('/[\x00-\x20]+/', '', strtolower($trimmed)) ?? '';

        if (str_starts_with($normalized, 'mailto:') || str_starts_with($normalized, 'tel:')) {
            return true;
        }

        $parts = parse_url($trimmed);
        if (! is_array($parts)) {
            return false;
        }

        $scheme = strtolower((string) ($parts['scheme'] ?? ''));

        return in_array($scheme, ['http', 'https'], true) && ! empty($parts['host']);
    }

    /**
     * Check whether an image src URL is safe (relative path or http/https).
     */
    public static function isSafeMediaUrl(?string $url): bool
    {
        if ($url === null) {
            return false;
        }

        $trimmed = trim($url);

        if ($trimmed === '') {
            return false;
        }

        if (str_starts_with($trimmed, '/') && ! str_starts_with($trimmed, '//')) {
            return true;
        }

        $parts = parse_url($trimmed);
        if (! is_array($parts)) {
            return false;
        }

        $scheme = strtolower((string) ($parts['scheme'] ?? ''));

        return in_array($scheme, ['http', 'https'], true) && ! empty($parts['host']);
    }

    /**
     * Check whether an outbound HTTP endpoint URL is safe against SSRF.
     */
    public static function isSafeOutboundEndpoint(string $url): bool
    {
        $trimmed = trim($url);
        $parts = parse_url($trimmed);

        if (! is_array($parts)) {
            return false;
        }

        // Reject embedded credentials (userinfo) to prevent URL parser confusion / credential leakage.
        if (isset($parts['user']) || isset($parts['pass'])) {
            return false;
        }

        $scheme = strtolower((string) ($parts['scheme'] ?? ''));
        $allowedSchemes = app()->environment('local') ? ['https', 'http'] : ['https'];

        if (! in_array($scheme, $allowedSchemes, true)) {
            return false;
        }

        if (isset($parts['port'])) {
            $allowedPorts = app()->environment('local') ? [80, 443] : [443];
            if (! in_array((int) $parts['port'], $allowedPorts, true)) {
                return false;
            }
        }

        $host = rtrim(strtolower(trim((string) ($parts['host'] ?? ''), '[]')), '.');

        if ($host === '') {
            return false;
        }

        if (
            $host === 'localhost'
            || str_ends_with($host, '.localhost')
            || str_ends_with($host, '.local')
            || str_ends_with($host, '.localdomain')
            || str_ends_with($host, '.internal')
        ) {
            return false;
        }

        if (filter_var($host, FILTER_VALIDATE_IP) !== false) {
            return self::isPublicIp($host);
        }

        if (! app()->runningUnitTests()) {
            $records = @dns_get_record($host, DNS_A | DNS_AAAA);

            if (! is_array($records) || $records === []) {
                return false;
            }

            foreach ($records as $record) {
                $ip = $record['ip'] ?? $record['ipv6'] ?? null;

                if (! is_string($ip) || ! self::isPublicIp($ip)) {
                    return false;
                }
            }
        }

        return true;
    }

    protected static function isPublicIp(string $ip): bool
    {
        if (filter_var(
            $ip,
            FILTER_VALIDATE_IP,
            FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE,
        ) === false) {
            return false;
        }

        $packed = @inet_pton($ip);
        if (! is_string($packed)) {
            return false;
        }

        // Unwrap IPv4-mapped IPv6 addresses (e.g. ::ffff:127.0.0.1 or ::ffff:169.254.169.254).
        if (strlen($packed) === 16 && str_starts_with($packed, "\x00\x00\x00\x00\x00\x00\x00\x00\x00\x00\xff\xff")) {
            $mappedIpv4 = @inet_ntop(substr($packed, 12, 4));

            return is_string($mappedIpv4) && self::isPublicIp($mappedIpv4);
        }

        // Block Carrier-Grade NAT 100.64.0.0/10 (includes cloud metadata such as 100.100.100.200).
        if (strlen($packed) === 4) {
            $unpacked = unpack('N', $packed);
            $intIp = is_array($unpacked) ? (int) ($unpacked[1] ?? 0) : 0;

            if (($intIp & 0xFFC00000) === 0x64400000) {
                return false;
            }
        }

        return true;
    }
}
