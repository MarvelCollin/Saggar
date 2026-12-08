<?php

const SAGGAR_SECURITY_HEADERS = [
    'X-Content-Type-Options'       => 'nosniff',
    'X-Frame-Options'              => 'SAMEORIGIN',
    'Referrer-Policy'              => 'strict-origin-when-cross-origin',
    'Permissions-Policy'           => 'camera=(), microphone=(), geolocation=(), usb=(), browsing-topics=()',
    'Cross-Origin-Opener-Policy'   => 'same-origin-allow-popups',
    'Content-Security-Policy'      => "frame-ancestors 'self'; base-uri 'self'; object-src 'none'",
];

function saggar_send_security_headers(): void
{
    if (headers_sent()) {
        return;
    }
    foreach (SAGGAR_SECURITY_HEADERS as $name => $value) {
        header($name . ': ' . $value);
    }
    if (is_ssl()) {
        header('Strict-Transport-Security: max-age=31536000; includeSubDomains');
    }
}

add_action('send_headers', 'saggar_send_security_headers');
add_action('admin_init', 'saggar_send_security_headers');
add_action('login_init', 'saggar_send_security_headers');

add_filter('wp_headers', function (array $headers): array {
    unset($headers['X-Pingback']);
    return $headers;
});

add_filter('xmlrpc_enabled', '__return_false');
