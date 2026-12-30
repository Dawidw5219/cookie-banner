<?php

if (!defined('ABSPATH')) {
    exit;
}

add_action('wp_head', 'cookie4_print_banner', -9999);
add_shortcode('cookie_preferences_link', 'cookie4_shortcode_preferences_link');
add_shortcode('cookie_policy_table', 'cookie4_shortcode_policy_table');

function cookie4_shortcode_preferences_link($atts): string {
    $atts = shortcode_atts(['text' => ''], $atts, 'cookie_preferences_link');
    $text = $atts['text'] !== '' ? $atts['text'] : cookie4_frontend_translation()['floatingIcon']['label'];
    return sprintf('<a href="#" class="open-consent-settings" role="button">%s</a>', esc_html($text));
}

function cookie4_shortcode_policy_table($atts): string {
    $atts = shortcode_atts([
        'show_unknown' => 'yes',
        'group'        => 'yes',
    ], $atts, 'cookie_policy_table');

    $config = cookie4_build_config();
    $copy = cookie4_frontend_translation($config);
    $tracker_database = cookie4_get_tracker_database();
    $cookies = get_option( 'cookie4_scanned_cookies', [] );

    if ( empty( $cookies ) ) {
        return '<p>' . esc_html($copy['policy']['empty']) . '</p>';
    }

    // Filter out Unknown if requested.
    if ( $atts['show_unknown'] !== 'yes' ) {
        $cookies = array_filter( $cookies, fn( $c ) => ( $c['category'] ?? 'Unknown' ) !== 'Unknown' );
    }

    if ( empty( $cookies ) ) {
        return '<p>' . esc_html($copy['policy']['uncategorized']) . '</p>';
    }

    // Group by category.
    $grouped = [];
    $category_order = [ 'Functional', 'Analytics', 'Marketing', 'Security', 'Personalization', 'Unknown' ];
    foreach ( $cookies as $cookie ) {
        $cat = $cookie['category'] ?? 'Unknown';
        $grouped[ $cat ][] = $cookie;
    }

    // Sort groups by predefined order.
    $sorted = [];
    foreach ( $category_order as $cat ) {
        if ( isset( $grouped[ $cat ] ) ) {
            $sorted[ $cat ] = $grouped[ $cat ];
        }
    }

    $category_labels = [
        'Functional' => $copy['policy']['functional'],
        'Analytics' => $copy['preferences']['categories']['analytics']['label'],
        'Marketing' => $copy['preferences']['categories']['marketing']['label'],
        'Security' => $copy['policy']['security'],
        'Personalization' => $copy['policy']['personalization'],
        'Unknown' => $copy['policy']['other'],
    ];
    $category_descriptions = [
        'Functional' => $copy['policy']['functionalDescription'],
        'Analytics' => $copy['preferences']['categories']['analytics']['description'],
        'Marketing' => $copy['preferences']['categories']['marketing']['description'],
    ];

    ob_start();
    ?>
    <div class="cookie4-policy-table">
    <style>
    .cookie4-policy-table { font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif; font-size: 14px; line-height: 1.5; }
    .cookie4-policy-table h3 { font-size: 18px; font-weight: 600; margin: 1.5em 0 0.25em; }
    .cookie4-policy-table .cookie4-cat-desc { color: #6b7280; font-size: 13px; margin: 0 0 0.75em; }
    .cookie4-policy-table table { width: 100%; border-collapse: collapse; margin-bottom: 1.5em; }
    .cookie4-policy-table th { text-align: left; font-size: 12px; font-weight: 600; text-transform: uppercase; letter-spacing: 0.05em; color: #6b7280; padding: 8px 12px; border-bottom: 2px solid #e5e7eb; }
    .cookie4-policy-table td { padding: 10px 12px; border-bottom: 1px solid #f3f4f6; vertical-align: top; color: #374151; }
    .cookie4-policy-table tr:last-child td { border-bottom: none; }
    .cookie4-policy-table .cookie4-name { font-family: ui-monospace, monospace; font-size: 13px; font-weight: 500; }
    .cookie4-policy-table .cookie4-provider-link { color: #2563eb; text-decoration: none; }
    .cookie4-policy-table .cookie4-provider-link:hover { text-decoration: underline; }
    </style>
    <?php foreach ( $sorted as $cat => $items ) : ?>
        <?php if ( $atts['group'] === 'yes' ) : ?>
            <h3><?php echo esc_html( $category_labels[ $cat ] ?? $cat ); ?></h3>
            <p class="cookie4-cat-desc"><?php echo esc_html( $category_descriptions[ $cat ] ?? '' ); ?></p>
        <?php endif; ?>
        <table>
            <thead>
                <tr>
                    <th><?php echo esc_html($copy['policy']['name']); ?></th>
                    <th><?php echo esc_html($copy['policy']['provider']); ?></th>
                    <th><?php echo esc_html($copy['policy']['purpose']); ?></th>
                    <th><?php echo esc_html($copy['policy']['retention']); ?></th>
                    <?php if ( $atts['group'] !== 'yes' ) : ?>
                        <th><?php echo esc_html($copy['policy']['category']); ?></th>
                    <?php endif; ?>
                </tr>
            </thead>
            <tbody>
                <?php foreach ( $items as $cookie ) :
                    $provider = $cookie['platform'] ?? '';
                    $link     = $cookie['privacy_link'] ?? '';
                    $id = $tracker_database[$provider]['id'] ?? null;
                    $disclosure = $id ? ((array) $config['serviceDisclosures'])[$id] ?? [] : [];
                    $translated = cookie4_translate_content(['description' => $cookie['description'] ?? '', 'retention' => $cookie['retention'] ?? ''], cookie4_provider_language($config['lang']), 'cookies.' . $cookie['name']);
                    $purpose = $translated['description'] !== ($cookie['description'] ?? '') ? $translated['description'] : ($disclosure['description'] ?? $translated['description']);
                    $retention = $translated['retention'] !== ($cookie['retention'] ?? '') ? $translated['retention'] : ($disclosure['retention'] ?? $translated['retention']);
                    if (strtolower($retention) === 'session') { $retention = $copy['policy']['session']; }
                    $link = $disclosure['privacyUrl'] ?? $link;
                    $provider = $disclosure['name'] ?? $provider;

                ?>
                <tr>
                    <td><span class="cookie4-name"><?php echo esc_html( $cookie['name'] ); ?></span></td>
                    <td>
                        <?php if ( $provider && $link ) : ?>
                            <a href="<?php echo esc_url( $link ); ?>" target="_blank" rel="noopener noreferrer" class="cookie4-provider-link"><?php echo esc_html( $provider ); ?></a>
                        <?php else : ?>
                            <?php echo esc_html( $provider ?: '—' ); ?>
                        <?php endif; ?>
                    </td>
                    <td><?php echo esc_html( $purpose ?: '—' ); ?></td>
                    <td><?php echo esc_html( $retention ?: '—' ); ?></td>
                    <?php if ( $atts['group'] !== 'yes' ) : ?>
                        <td><?php echo esc_html( $category_labels[ $cookie['category'] ] ?? $cookie['category'] ); ?></td>
                    <?php endif; ?>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    <?php endforeach; ?>
    </div>
    <?php
    return ob_get_clean();
}

function cookie4_banner_markup(): string {
    $config = cookie4_build_config();
    $js_file = COOKIE4_PLUGIN_DIR . 'assets/cookie-banner.js';
    $js_ver = file_exists($js_file) ? md5_file($js_file) : COOKIE4_VERSION;
    $js_url = COOKIE4_PLUGIN_URL . 'assets/cookie-banner.js?ver=' . $js_ver;
    $json = wp_json_encode($config, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT);
    return '<script id="cookie4-consent-config" data-nowprocket data-cfasync="false" data-no-optimize="1">window.__cookieConsent=' . $json . ';</script>' .
        '<script id="cookie4-banner-runtime" charset="utf-8" data-nowprocket data-cfasync="false" data-no-optimize="1" src="' . esc_url($js_url) . '"></script>';
}

function cookie4_print_banner(): void {
    echo cookie4_banner_markup();
}

function cookie4_build_config(): array {
    $config = cookie4_locale_config(cookie4_resolve_lang());
    $locales = get_option('cookie4_shared_consent_locales', []);
    if (!is_array($locales) || count($locales) < 2 || count($locales) > 20 ||
        !in_array($config['lang'], $locales, true)) { return $config; }

    // Hash the full, ordered set. A revision in either language invalidates both grants.
    $versions = [];
    foreach ($locales as $lang) {
        if (!is_string($lang) || !preg_match('/^[a-z]{2,3}(-[a-z0-9]{2,8})*$/D', $lang)) { return $config; }
        $translation = $lang === $config['lang'] ? $config : cookie4_locale_config($lang);
        if ($translation['lang'] !== $lang || empty($translation['controller']['name']) ||
            $translation['controller']['name'] !== ($config['controller']['name'] ?? null) ||
            !cookie4_disclosure_ready($translation)) { return $config; }
        $versions[$lang] = array_intersect_key($translation, array_flip([
            'noticeVersion', 'detectedServices', 'mode', 'gtmId', 'googleAnalyticsConsent',
        ]));
    }
    if (count($versions) < 2) { return $config; }
    ksort($versions);
    $config['sharedConsentLocales'] = array_keys($versions);
    $config['noticeVersion'] = hash('sha256', 'translations-v1:' . wp_json_encode($versions));
    return $config;
}

function cookie4_locale_config(string $locale): array {
    $primary    = get_option('cookie4_primary_color', '#2563eb');
    $background = get_option('cookie4_background_color', '#ffffff');
    $text       = get_option('cookie4_text_color', '#1a1a1a');
    $privacy    = get_option('cookie4_privacy_policy_url', '') ?: get_privacy_policy_url();
    $cookie_pol = get_option('cookie4_cookie_policy_url', '');
    $gtm_id     = get_option('cookie4_gtm_id', '');

    $has_gtm         = !empty($gtm_id);
    $load_gtm        = get_option('cookie4_load_gtm', '1') === '1';

    $variant = get_option('cookie4_variant', 'modal');

    $observed = array_filter(get_option('cookie4_detected_trackers', []), fn($tracker) =>
        in_array($tracker['category'] ?? '', ['Analytics', 'Marketing'], true) || ($tracker['detected_via'] ?? '') === 'blocked'
    );
    $config = [
        'controller' => ['name' => get_option('cookie4_controller_name', '')],
        'purposes' => get_option('cookie4_purposes', ''),
        'noticeVersion' => get_option('cookie4_notice_version', '1'),
        'receiptEndpoint' => rest_url('cookie4/v1/consent-receipts'),
        'receiptNonce' => wp_create_nonce('wp_rest'),
        'autoBlock' => true,
        'strictCsp' => function_exists('cookie4_csp_enabled') && cookie4_csp_enabled(),
        'auditMode' => get_option('cookie4_audit_mode', '') === '1' && current_user_can('manage_options'),
        'mode'    => $has_gtm ? 'gtm' : 'standalone',
        'variant' => $variant,
        'buttonStyle' => get_option('cookie4_button_style', 'equal'),
        'lang'    => $locale,
        'detectedServices' => array_keys($observed),
        'services' => get_option('cookie4_services', []),
        'serviceDisclosures' => (object) get_option('cookie4_service_disclosures', []),
        'theme'   => [
            'primary'    => $primary,
            'background' => $background,
            'text'       => $text,
        ],
    ];

    if (!$has_gtm && function_exists('cookie4_sitekit_consent_enabled') && cookie4_sitekit_consent_enabled()) {
        $config['googleAnalyticsConsent'] = true;
        $config['detectedServices'] = array_values(array_unique(array_merge($config['detectedServices'], ['ga4'])));
    }

    if (!empty($privacy)) {
        $config['privacyPolicyUrl'] = $privacy;
    }

    if (!empty($cookie_pol)) {
        $config['cookiePolicyUrl'] = $cookie_pol;
    }

    if ($has_gtm) {
        $config['gtmId'] = $gtm_id;
        if (!$load_gtm) {
            $config['loadGtm'] = false;
        }
    }


    // Custom texts: convert flat dot-notation keys to nested object.
    $custom_texts_raw = get_option( 'cookie4_custom_texts', '' );
    if ( $custom_texts_raw ) {
        $flat = json_decode( $custom_texts_raw, true );
        if ( is_array( $flat ) && ! empty( $flat ) ) {
            $nested = [];
            foreach ( $flat as $dot_key => $value ) {
                if ( empty( $value ) ) continue;
                $parts   = explode( '.', $dot_key );
                $current = &$nested;
                foreach ( $parts as $i => $part ) {
                    if ( $i === count( $parts ) - 1 ) {
                        $current[ $part ] = $value;
                    } else {
                        if ( ! isset( $current[ $part ] ) || ! is_array( $current[ $part ] ) ) {
                            $current[ $part ] = [];
                        }
                        $current = &$current[ $part ];
                    }
                }
                unset( $current );
            }
            if ( ! empty( $nested ) ) {
                $config['customTexts'] = $nested;
            }
        }
    }

    $config = cookie4_localize_config(apply_filters('cookie4_config', $config));
    $disclosures = (array) ($config['serviceDisclosures'] ?? []);
    $category_cleanup = array_merge(['analytics' => ['cookies' => []], 'marketing' => ['cookies' => []]], (array) ($config['categoryCleanup'] ?? []));
    $trackers = cookie4_get_tracker_database();
    $host = wp_parse_url(home_url(), PHP_URL_HOST);
    foreach (get_option('cookie4_scanned_cookies', []) as $cookie) {
        $category = strtolower($cookie['category'] ?? '');
        $name = $cookie['name'] ?? '';
        $domain = ltrim($cookie['domain'] ?? '', '.');
        if (!isset($category_cleanup[$category]) || !preg_match('/^[a-z0-9_.-]+$/iD', $name) ||
            ($domain !== '' && $host !== $domain && !str_ends_with($host, '.' . $domain))) { continue; }
        $category_cleanup[$category]['cookies'][] = $name;
        $id = $trackers[$cookie['platform'] ?? '']['id'] ?? null;
        if ($id && isset($disclosures[$id])) { $disclosures[$id]['cleanup']['cookies'][] = $name; }
    }
    $config['serviceDisclosures'] = (object) $disclosures;
    $config['categoryCleanup'] = $category_cleanup;
    // Changing disclosure data invalidates the network grant before HTML parsing.
    $notice = array_intersect_key($config, array_flip(['controller', 'purposes', 'privacyPolicyUrl', 'cookiePolicyUrl', 'services', 'serviceDisclosures', 'customTexts', 'lang', 'noticeVersion']));
    $policy_revisions = [];
    foreach (['privacyPolicyUrl', 'cookiePolicyUrl'] as $key) {
        $post_id = !empty($config[$key]) ? url_to_postid($config[$key]) : 0;
        // Polylang may resolve a URL to the current request's language.
        if ($post_id && function_exists('pll_get_post')) {
            $post_id = pll_get_post($post_id, cookie4_provider_language($config['lang'])) ?: $post_id;
        }
        if ($post_id) { $policy_revisions[$key] = hash('sha256', (string) get_post_field('post_content', $post_id)); }
    }
    static $runtime_hash;
    if ($runtime_hash === null) {
        $runtime = COOKIE4_PLUGIN_DIR . 'assets/cookie-banner.js';
        $runtime_hash = is_file($runtime) ? hash_file('sha256', $runtime) : '';
    }
    $config['noticeVersion'] = hash('sha256', 'disclosure-schema-4:' . wp_json_encode([$notice, $policy_revisions, $runtime_hash]));
    return $config;
}
