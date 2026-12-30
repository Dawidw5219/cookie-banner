<?php
require __DIR__.'/site-kit-consent.php';
define('COOKIE4_PLUGIN_DIR', __DIR__.'/../../');
function add_shortcode(...$args) {}
function home_url() { return 'https://example.test/'; }
function wp_parse_url($url,$part) { return parse_url($url,$part); }
function wp_json_encode($data) { return json_encode($data); }
function rest_url($path) { return home_url().$path; }
function wp_create_nonce($action) { return 'fixture'; }
function add_query_arg($key,$value,$url) { return "$url?$key=$value"; }
function cookie4_get_tracker_database() { return []; }
function url_to_postid($url) { return $GLOBALS['lang'] === 'en' || $url === home_url().'privacy' ? 2 : 1; }
function pll_get_post($id,$lang) { return $lang === 'en' ? 2 : 1; }
function get_permalink($id) { return home_url().($id === 2 ? 'privacy' : 'prywatnosc'); }
function get_post_field($key,$id) { return $GLOBALS['policy'][$id]; }
function wp_unslash($value) { return $value; }
foreach (['frontend','consent-records','csp'] as $file) require __DIR__."/../../includes/$file.php";
$options += [
    'cookie4_controller_name'=>'Test',
    'cookie4_purposes'=>'Analityka',
    'cookie4_localizations'=>'{"en":{"purposes":"Analytics"}}',
    'cookie4_service_disclosures'=>['ga4'=>['description'=>'Analytics','privacyUrl'=>home_url().'privacy','retention'=>'Session']],
    'cookie4_privacy_policy_url'=>home_url().'prywatnosc',
];
$policy = [1=>'PL',2=>'EN'];
$lang='pl';
$old=cookie4_build_config();
if (isset($old['sharedConsentLocales'])) throw new Exception('Sharing must be opt-in');
$options['cookie4_shared_consent_locales']=['pl','en'];
$pl=cookie4_build_config();
$lang='en';
$en=cookie4_build_config();
if ($pl['noticeVersion'] !== $en['noticeVersion'] || $pl['purposes'] === $en['purposes'] ||
    $pl['privacyPolicyUrl'] === $en['privacyPolicyUrl']) throw new Exception('Wrong localization');
$_COOKIE['cb_csp_consent']=json_encode(['version'=>$pl['noticeVersion'],'expires'=>(time()+120)*1000,'services'=>['ga4']]);
if (cookie4_csp_grants() !== ['ga4']) throw new Exception('Lost grant');
$policy[1]='PL changed';
if (cookie4_csp_grants() !== []) throw new Exception('Stale grant');
echo "PASS localized notice and policy revision invalidation\n";
