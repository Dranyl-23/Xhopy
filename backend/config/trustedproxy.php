<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Trusted Proxy IP Addresses / CIDRs
    |--------------------------------------------------------------------------
    |
    | Configure comma-separated proxy IP addresses/CIDRs, "REMOTE_ADDR", or
    | "*" when running behind a reverse proxy, CDN, or load balancer. Keep
    | null when exposed directly so spoofed forwarding headers are ignored.
    |
    */
    'proxies' => (static function (): ?string {
        $raw = env('TRUSTED_PROXIES');
        if (! is_string($raw)) {
            return null;
        }

        $trimmed = trim($raw);

        return $trimmed !== '' ? $trimmed : null;
    })(),
];
