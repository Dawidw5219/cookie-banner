<?php
define('ABSPATH', __DIR__);
define('GOOGLESITEKIT_VERSION', 'test');
function add_action(...$args) {}
function add_filter(...$args) {}
function apply_filters($key, $value) { return $value; }
function get_option($key, $default) { return $GLOBALS['options'][$key] ?? $default; }
function pll_current_language($field) { return $GLOBALS['lang']; }
require __DIR__.'/../../includes/multilingual.php';
require __DIR__.'/../../includes/google-consent.php';
foreach (['pl', 'en'] as $lang) {
    if (cookie4_resolve_lang() !== $lang) throw new Exception('Polylang language mismatch');
}
$tag = ['id' => 'google_gtagjs-js-after'];
if (cookie4_script_order($tag) !== $tag) throw new Exception('Unexpected Site Kit override');
$options['googlesitekit_consent_mode'] = ['enabled' => true];
if (cookie4_script_order($tag)['data-cfasync'] !== 'false') throw new Exception('Rocket Loader exclusion');
if (cookie4_script_order(['id'=>'other']) !== ['id'=>'other']) throw new Exception('Unrelated script');
$items = cookie4_js_exclusions(['existing']);
if (!in_array('existing', $items) || !in_array('googletagmanager.com/gtag/js', $items) ||
    cookie4_js_exclusions($items) !== $items) throw new Exception('LiteSpeed exclusions');
echo "PASS Site Kit and Polylang\n";
