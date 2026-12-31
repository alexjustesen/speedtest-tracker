<?php

use Illuminate\Support\Facades\Log;

describe('trusted proxies', function () {
    beforeEach(function () {
        config(['speedtest.allowed_ips' => '203.0.113.10']);
    });

    it('ignores X-Forwarded-For from a client that is not a trusted proxy', function () {
        $this->get('/api/healthcheck', [
            'REMOTE_ADDR' => '198.51.100.7',
            'X-Forwarded-For' => '203.0.113.10',
        ])->assertForbidden();
    });

    it('honors X-Forwarded-For from a proxy on a private network', function () {
        $this->get('/api/healthcheck', [
            'REMOTE_ADDR' => '172.18.0.2',
            'X-Forwarded-For' => '203.0.113.10',
        ])->assertSuccessful();
    });

    it('honors X-Forwarded-For from a proxy listed in TRUSTED_PROXIES', function () {
        config(['trustedproxy.proxies' => '198.51.100.0/24']);

        $this->get('/api/healthcheck', [
            'REMOTE_ADDR' => '198.51.100.7',
            'X-Forwarded-For' => '203.0.113.10',
        ])->assertSuccessful();
    });

    it('stops trusting private networks when TRUSTED_PROXIES lists specific proxies', function () {
        config(['trustedproxy.proxies' => '198.51.100.7']);

        $this->get('/api/healthcheck', [
            'REMOTE_ADDR' => '172.18.0.2',
            'X-Forwarded-For' => '203.0.113.10',
        ])->assertForbidden();
    });

    it('trusts any directly connecting client when TRUSTED_PROXIES is "*"', function () {
        config(['trustedproxy.proxies' => '*']);

        $this->get('/api/healthcheck', [
            'REMOTE_ADDR' => '198.51.100.7',
            'X-Forwarded-For' => '203.0.113.10',
        ])->assertSuccessful();
    });

    it('ignores X-Forwarded headers when TRUSTED_PROXIES is empty', function () {
        config(['trustedproxy.proxies' => '']);

        $this->get('/api/healthcheck', [
            'REMOTE_ADDR' => '172.18.0.2',
            'X-Forwarded-For' => '203.0.113.10',
        ])->assertForbidden();
    });
});

describe('forwarded scheme', function () {
    it('generates https URLs when a trusted proxy forwards an https request', function () {
        $response = $this->get('/', [
            'REMOTE_ADDR' => '172.18.0.2',
            'X-Forwarded-Proto' => 'https',
        ]);

        expect($response->headers->get('Location'))->toStartWith('https://');
    });

    it('ignores the forwarded scheme from a client that is not a trusted proxy', function () {
        $response = $this->get('/', [
            'REMOTE_ADDR' => '198.51.100.7',
            'X-Forwarded-Proto' => 'https',
        ]);

        expect($response->headers->get('Location'))->toStartWith('http://');
    });
});

describe('forwarded prefix', function () {
    it('generates URLs under the path prefix forwarded by a trusted proxy', function () {
        $response = $this->get('/admin', [
            'REMOTE_ADDR' => '172.18.0.2',
            'X-Forwarded-Prefix' => '/speedtest',
        ]);

        expect(parse_url($response->headers->get('Location'), PHP_URL_PATH))->toBe('/speedtest/admin/login');
    });

    it('keeps the forwarded prefix when redirecting to the login page', function () {
        $response = $this->get('/login', [
            'REMOTE_ADDR' => '172.18.0.2',
            'X-Forwarded-Prefix' => '/speedtest',
        ]);

        expect(parse_url($response->headers->get('Location'), PHP_URL_PATH))->toBe('/speedtest/admin/login');
    });

    it('ignores the forwarded prefix from a client that is not a trusted proxy', function () {
        $response = $this->get('/admin', [
            'REMOTE_ADDR' => '198.51.100.7',
            'X-Forwarded-Prefix' => '/speedtest',
        ]);

        expect(parse_url($response->headers->get('Location'), PHP_URL_PATH))->toBe('/admin/login');
    });
});

describe('untrusted proxy warning', function () {
    it('logs a warning at most once an hour for forwarded headers from an untrusted proxy', function () {
        Log::spy();

        $headers = [
            'REMOTE_ADDR' => '198.51.100.7',
            'X-Forwarded-Proto' => 'https',
        ];

        $this->get('/api/healthcheck', $headers);
        $this->get('/api/healthcheck', $headers);

        $this->travel(61)->minutes();

        $this->get('/api/healthcheck', $headers);

        Log::shouldHaveReceived('warning')
            ->with('Ignoring X-Forwarded headers from untrusted proxy 198.51.100.7. Set TRUSTED_PROXIES if this is your reverse proxy.')
            ->twice();
    });

    it('does not log a warning for forwarded headers from a trusted proxy', function () {
        Log::spy();

        $this->get('/api/healthcheck', [
            'REMOTE_ADDR' => '172.18.0.2',
            'X-Forwarded-For' => '203.0.113.10',
        ]);

        Log::shouldNotHaveReceived('warning');
    });
});
