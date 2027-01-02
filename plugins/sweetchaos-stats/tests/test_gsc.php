<?php
/**
 * Focused offline regression tests for the Google Search Console module.
 * Run with: php plugins/sweetchaos-stats/tests/test_gsc.php
 */
define('ABSPATH', __DIR__ . '/');
define('AUTH_KEY', 'local-test-key-not-for-production');
define('MINUTE_IN_SECONDS', 60);
define('HOUR_IN_SECONDS', 3600);

class WP_Error {
    private $code;
    private $message;
    public function __construct($code, $message) { $this->code=$code; $this->message=$message; }
    public function get_error_code() { return $this->code; }
    public function get_error_message() { return $this->message; }
}
$GLOBALS['options'] = [];
$GLOBALS['hooks'] = [];
$GLOBALS['http_requests'] = [];
$GLOBALS['http_response'] = ['response'=>['code'=>200], 'body'=>'{"rows":[]}'];
function add_action($hook, $callback, $priority=10, $args=1) { $GLOBALS['hooks'][$hook][]=$callback; }
function get_option($key, $default=false) { return $GLOBALS['options'][$key] ?? $default; }
function update_option($key, $value, $autoload=null) { $GLOBALS['options'][$key]=$value; return true; }
function set_transient($key,$value,$expiration=0) { $GLOBALS['options']['transient_'.$key]=$value; return true; }
function get_transient($key) { return $GLOBALS['options']['transient_'.$key] ?? false; }
function delete_transient($key) { unset($GLOBALS['options']['transient_'.$key]); }
function get_current_user_id() { return 7; }
function wp_remote_request($url,$args=[]) { $GLOBALS['http_requests'][]=['url'=>$url,'args'=>$args]; return $GLOBALS['http_response']; }
function wp_remote_post($url,$args=[]) { return wp_remote_request($url,array_merge($args,['method'=>'POST'])); }
function is_wp_error($value) { return $value instanceof WP_Error; }
function wp_remote_retrieve_body($response) { return $response['body'] ?? ''; }
function wp_remote_retrieve_response_code($response) { return $response['response']['code'] ?? 0; }
function wp_json_encode($value) { return json_encode($value); }
function sanitize_text_field($value) { return trim(strip_tags((string)$value)); }
function admin_url($path='') { return 'https://example.test/wp-admin/'.$path; }
function wp_generate_password($length=12,$special=true,$extra=false) { return str_repeat('x',$length); }
function add_query_arg($args,$url) { return $url.'?'.http_build_query($args); }

class TestWpdb {
    public $prefix='wp_';
    public $last_error='';
    public $replaced=[];
    public function replace($table,$data,$formats=[]) { $this->replaced[]=['table'=>$table,'data'=>$data,'formats'=>$formats]; return 1; }
}
$GLOBALS['wpdb'] = new TestWpdb();

require __DIR__ . '/../includes/gsc.php';

function check($condition,$message) {
    if (!$condition) { fwrite(STDERR,"FAIL: ".$message."\n"); exit(1); }
    echo "PASS: ".$message."\n";
}

$secret='client-secret-123';
$encrypted=\SweetChaosStats\gsc_encrypt($secret);
check($encrypted !== '' && $encrypted !== $secret, 'OAuth secrets are encrypted, not stored as plaintext');
check(\SweetChaosStats\gsc_decrypt($encrypted) === $secret, 'AES-256-GCM ciphertext decrypts with the same AUTH_KEY');
$tampered=base64_encode(substr(base64_decode($encrypted),0,28).'tampered');
check(\SweetChaosStats\gsc_decrypt($tampered) === '', 'tampered ciphertext is rejected');

$GLOBALS['options'][\SweetChaosStats\GSC_OPTION]=[];
$error=\SweetChaosStats\gsc_sync_range('2027-01-01','2027-01-02');
check(is_wp_error($error) && $error->get_error_code()==='gsc_property', 'sync refuses to run without a selected property');
$GLOBALS['options'][\SweetChaosStats\GSC_OPTION]=['property'=>'sc-domain:example.test'];
$error=\SweetChaosStats\gsc_sync_range('2027-1-01','2027-01-02');
check(is_wp_error($error) && $error->get_error_code()==='gsc_dates', 'sync rejects malformed dates');
$error=\SweetChaosStats\gsc_sync_range('2027-01-03','2027-01-02');
check(is_wp_error($error) && $error->get_error_code()==='gsc_dates', 'sync rejects reversed date ranges');

$config=$GLOBALS['options'][\SweetChaosStats\GSC_OPTION];
$config['access_token_enc']=\SweetChaosStats\gsc_encrypt('test-access-token');
$config['expires_at']=time()+3600;
$GLOBALS['options'][\SweetChaosStats\GSC_OPTION]=$config;
$GLOBALS['http_response']=['response'=>['code'=>200],'body'=>'{"rows":[{"keys":["2026-12-20","https://example.test/post/"],"clicks":5,"impressions":20,"ctr":0.25,"position":3.5}]}'];
$result=\SweetChaosStats\gsc_sync_range('2026-12-20','2026-12-20');
check($result===2, 'sync requests both page and query dimensions');
check(count($GLOBALS['wpdb']->replaced)===2, 'page and query aggregates are persisted separately');
$first=$GLOBALS['http_requests'][0];
check(strpos($first['url'],'sc-domain%3Aexample.test')!==false, 'property is URL-encoded in the Search Analytics endpoint');
$payload=json_decode($first['args']['body'],true);
check($payload['dimensions']===['date','page'] && $payload['rowLimit']===25000 && $payload['dataState']==='final', 'API request uses final date/page data and the documented row limit');
check($payload['startRow']===0, 'first API page starts at row zero');

$cron=$GLOBALS['hooks']['sweetchaos_stats_gsc_daily_sync'][0] ?? null;
check($cron==='SweetChaosStats\\gsc_sync_recent' && is_callable($cron), 'daily cron hook points to a callable namespaced function');

echo "All GSC regression tests passed.\n";
