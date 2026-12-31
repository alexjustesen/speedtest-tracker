<?php

return [

    /**
     * Reverse proxies allowed to set the X-Forwarded-* headers, which determine
     * the client IP address, scheme, host, port and path prefix of a request.
     *
     * Accepts a comma separated list of IP addresses and/or CIDR ranges, or:
     * - "private_ranges": private networks, loopback, link-local, CGNAT/Tailscale
     *   and IPv6 unique local addresses (default).
     * - "*": any directly connecting client (not recommended).
     *
     * Set to an empty value to ignore the X-Forwarded-* headers entirely.
     */

    'proxies' => env('TRUSTED_PROXIES', 'private_ranges'),

];
