<?php

it('allows clients within an allowed CIDR range', function () {
    config(['speedtest.allowed_ips' => '10.0.0.1, 192.168.1.0/24']);

    $this->get('/api/healthcheck', ['REMOTE_ADDR' => '192.168.1.50'])
        ->assertSuccessful();
});

it('allows IPv6 clients within an allowed IPv6 range', function () {
    config(['speedtest.allowed_ips' => '2001:db8::/32']);

    $this->get('/api/healthcheck', ['REMOTE_ADDR' => '2001:db8::5'])
        ->assertSuccessful();
});

it('rejects clients outside the allowed addresses', function () {
    config(['speedtest.allowed_ips' => '10.0.0.1, 192.168.1.0/24']);

    $this->get('/api/healthcheck', ['REMOTE_ADDR' => '192.168.2.1'])
        ->assertForbidden();
});
