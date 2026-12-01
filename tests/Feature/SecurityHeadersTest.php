<?php

it('adds browser security headers to web responses', function () {
    $response = $this->get(route('home'))->assertOk();

    expect([
        'content_type' => $response->headers->get('X-Content-Type-Options'),
        'frame_options' => $response->headers->get('X-Frame-Options'),
        'referrer_policy' => $response->headers->get('Referrer-Policy'),
        'permissions_policy' => $response->headers->get('Permissions-Policy'),
        'hsts' => $response->headers->get('Strict-Transport-Security'),
    ])->toBe([
        'content_type' => 'nosniff',
        'frame_options' => 'DENY',
        'referrer_policy' => 'no-referrer',
        'permissions_policy' => 'camera=(self), geolocation=(), microphone=()',
        'hsts' => null,
    ]);
});

it('adds HSTS only when the request uses HTTPS', function () {
    $response = $this->get('https://localhost/')->assertOk();

    expect($response->headers->get('Strict-Transport-Security'))
        ->toBe('max-age=31536000');
});
