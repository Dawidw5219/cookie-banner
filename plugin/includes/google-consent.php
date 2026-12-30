<?php
if (!defined('ABSPATH')) { exit; }

function cookie4_sitekit_consent_enabled(): bool {
    $settings = get_option('googlesitekit_consent_mode', []);
    return defined('GOOGLESITEKIT_VERSION') && !empty($settings['enabled']);
}

function cookie4_js_exclusions(array $items): array {
    $keys = ['cookie-banner.js', 'window.__cookieConsent', 'cookie4-consent-config', 'cookie4-banner-runtime'];
    if (cookie4_sitekit_consent_enabled()) {
        $keys = array_merge($keys, ['google_gtagjs-js', 'googletagmanager.com/gtag/js', 'googlesitekit-consent-mode', '_googlesitekitConsentCategoryMap', 'googlesitekit_post_type']);
    }
    return array_values(array_unique(array_merge($items, $keys)));
}
add_filter('litespeed_optm_js_defer_exc', 'cookie4_js_exclusions');
add_filter('litespeed_optimize_js_excludes', 'cookie4_js_exclusions');

function cookie4_script_order(array $attrs): array {
    $id = $attrs['id'] ?? '';
    if (str_starts_with($id, 'cookie-banner-app4you-js') ||
        (cookie4_sitekit_consent_enabled() && (str_starts_with($id, 'google_gtagjs-js') || $id === 'googlesitekit-consent-mode-js'))) {
        $attrs = ['data-cfasync' => 'false', 'data-no-optimize' => '1', 'data-no-defer' => '1'] + $attrs;
    }
    return $attrs;
}
add_filter('wp_script_attributes', 'cookie4_script_order');
add_filter('wp_inline_script_attributes', 'cookie4_script_order');
