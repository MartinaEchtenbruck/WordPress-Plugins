<?php
/**
 * Focused offline regression tests for the Google Search Console module.
 * Run with: php plugins/sweetchaos-stats/tests/test_gsc.php
 */
define('ABSPATH', __DIR__ . '/');
define('ARRAY_A', 'ARRAY_A');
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
function wp_remote_request($url,$args=[]) { $GLOBALS['http_requests'][]=['url'=>$url,'args'=>$args]; if (isset($GLOBALS['http_handler'])) return ($GLOBALS['http_handler'])($url,$args); return $GLOBALS['http_response']; }
function wp_remote_post($url,$args=[]) { return wp_remote_request($url,array_merge($args,['method'=>'POST'])); }
function is_wp_error($value) { return $value instanceof WP_Error; }
function wp_remote_retrieve_body($response) { return $response['body'] ?? ''; }
function wp_remote_retrieve_response_code($response) { return $response['response']['code'] ?? 0; }
function wp_json_encode($value) { return json_encode($value); }
function sanitize_text_field($value) { return trim(strip_tags((string)$value)); }
function admin_url($path='') { return 'https://example.test/wp-admin/'.$path; }
function wp_generate_password($length=12,$special=true,$extra=false) { return str_repeat('x',$length); }
function add_query_arg($args,$url) { return $url.'?'.http_build_query($args); }
function wp_unslash($value) { return $value; }
function current_user_can($cap) { return $cap==='manage_options'; }
function wp_die($message) { throw new RuntimeException($message); }
function wp_safe_redirect($url) { $GLOBALS['redirect']=$url; }
function check_admin_referer($action) { return true; }
function esc_attr($value) { return htmlspecialchars((string)$value,ENT_QUOTES); }
function esc_html($value) { return htmlspecialchars((string)$value,ENT_QUOTES); }
function esc_url($value) { return (string)$value; }
function selected($a,$b,$echo=true) { return (string)$a===(string)$b?' selected="selected"':''; }
function number_format_i18n($number,$decimals=0) { return number_format((float)$number,$decimals,'.',','); }
function wp_date($format,$timestamp) { return date($format,$timestamp); }
function add_dashboard_page(...$args) {}
function wp_nonce_field(...$args) {}
function wp_schedule_event(...$args) {}
function wp_next_scheduled(...$args) { return true; }

class TestWpdb {
    public $prefix='wp_';
    public $last_error='';
    public $replaced=[];
    public $rows=[];
    public $row=[];
    public function prepare($sql,...$args) { return $sql; }
    public function get_row($sql,$format=null) { return $this->row; }
    public function get_results($sql,$format=null) { return $this->rows; }
    public function replace($table,$data,$formats=[]) { $this->replaced[]=['table'=>$table,'data'=>$data,'formats'=>$formats]; return 1; }
}
$GLOBALS['wpdb'] = new TestWpdb();

require __DIR__ . '/../includes/gsc.php';
require __DIR__ . '/../admin.php';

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


$GLOBALS['options'][\SweetChaosStats\GSC_OPTION]=[
    'client_id'=>'test-client.apps.googleusercontent.com',
    'client_secret_enc'=>\SweetChaosStats\gsc_encrypt('test-client-secret')
];
$GLOBALS['http_handler']=function($url,$args) {
    if (strpos($url,'oauth2.googleapis.com/token')!==false) {
        parse_str(is_array($args['body'])?http_build_query($args['body']):$args['body'],$body);
        if (($body['grant_type']??'')==='authorization_code') return ['response'=>['code'=>200],'body'=>json_encode(['access_token'=>'oauth-access','refresh_token'=>'oauth-refresh','expires_in'=>3600])];
        if (($body['grant_type']??'')==='refresh_token') return ['response'=>['code'=>200],'body'=>json_encode(['access_token'=>'refreshed-access','expires_in'=>1800])];
    }
    return ['response'=>['code'=>200],'body'=>'{"rows":[]}'];
};
$state_key='sweetchaos_stats_gsc_state_7';
$GLOBALS['options']['transient_'.$state_key]='expected-state';
$error=\SweetChaosStats\gsc_process_oauth_callback(['state'=>'wrong','code'=>'auth-code']);
check(is_wp_error($error) && $error->get_error_code()==='gsc_oauth_state', 'OAuth callback rejects an invalid state');
check(!get_transient($state_key), 'OAuth state is consumed even after an invalid callback');
$GLOBALS['options']['transient_'.$state_key]='expired-state';
$error=\SweetChaosStats\gsc_process_oauth_callback(['state'=>'expired-state','error'=>'access_denied']);
check(is_wp_error($error), 'OAuth callback rejects a Google user-abort response');
$GLOBALS['options']['transient_'.$state_key]='valid-once';
$ok=\SweetChaosStats\gsc_process_oauth_callback(['state'=>'valid-once','code'=>'auth-code']);
check($ok===true, 'OAuth callback accepts a valid state and exchanges the authorization code');
$config=\SweetChaosStats\gsc_config();
check(\SweetChaosStats\gsc_decrypt($config['access_token_enc'])==='oauth-access' && \SweetChaosStats\gsc_decrypt($config['refresh_token_enc'])==='oauth-refresh', 'OAuth callback stores access and refresh tokens encrypted');
$error=\SweetChaosStats\gsc_process_oauth_callback(['state'=>'valid-once','code'=>'replayed-code']);
check(is_wp_error($error), 'OAuth state cannot be replayed after successful use');

$config['access_token_enc']=\SweetChaosStats\gsc_encrypt('expired-access');
$config['refresh_token_enc']=\SweetChaosStats\gsc_encrypt('valid-refresh');
$config['expires_at']=time()-10;
$GLOBALS['options'][\SweetChaosStats\GSC_OPTION]=$config;
$GLOBALS['http_requests']=[];
$token=\SweetChaosStats\gsc_access_token();
check($token==='refreshed-access', 'expired access token is refreshed successfully');
$config=\SweetChaosStats\gsc_config();
check(\SweetChaosStats\gsc_decrypt($config['access_token_enc'])==='refreshed-access' && $config['expires_at']>time(), 'refreshed access token is encrypted and expiry is updated');
$refreshRequest=$GLOBALS['http_requests'][0];
parse_str(http_build_query($refreshRequest['args']['body']),$refreshBody);
check(($refreshBody['grant_type']??'')==='refresh_token' && ($refreshBody['refresh_token']??'')==='valid-refresh', 'refresh request uses the decrypted refresh token');

$config['property']='sc-domain:example.test';
$config['property']='sc-domain:example.test';
$config['access_token_enc']=\\SweetChaosStats\\gsc_encrypt('expired-access');
$config['refresh_token_enc']=\\SweetChaosStats\\gsc_encrypt('revoked-refresh');
$config['expires_at']=time()-10;
$GLOBALS['options'][\\SweetChaosStats\\GSC_OPTION]=$config;
$GLOBALS['http_handler']=function($url,$args) {
    return ['response'=>['code'=>400],'body'=>json_encode(['error'=>'invalid_grant','error_description'=>'Refresh token revoked'])];
};
$refreshError=\\SweetChaosStats\\gsc_access_token();
check(is_wp_error($refreshError) && $refreshError->get_error_code()==='gsc_token', 'revoked refresh token returns a controlled OAuth error');
check(\\SweetChaosStats\\gsc_decrypt(\\SweetChaosStats\\gsc_config()['refresh_token_enc'])==='revoked-refresh', 'failed refresh does not overwrite or expose the stored refresh token');

$GLOBALS['options'][\\SweetChaosStats\\GSC_OPTION]=$config;
$GLOBALS['http_handler']=function($url,$args) {
    $payload=json_decode($args['body']??'{}',true);
    $offset=$payload['startRow']??0;
    if (($payload['dimensions'][1]??'')==='page' && $offset===0) {
        $rows=[];
        for($i=0;$i<25000;$i++) $rows[]=['keys'=>['2026-12-20','https://example.test/page/'.$i],'clicks'=>1,'impressions'=>2,'ctr'=>0.5,'position'=>4];
        return ['response'=>['code'=>200],'body'=>json_encode(['rows'=>$rows])];
    }
    if (($payload['dimensions'][1]??'')==='page' && $offset===25000) {
        return ['response'=>['code'=>200],'body'=>json_encode(['rows'=>[['keys'=>['2026-12-20','https://example.test/page/25000'],'clicks'=>2,'impressions'=>4,'ctr'=>0.5,'position'=>3]]])];
    }
    return ['response'=>['code'=>200],'body'=>'{"rows":[]}'];
};

$GLOBALS['http_handler']=function($url,$args) {
    $payload=json_decode($args['body']??'{}',true);
    $offset=$payload['startRow']??0;
    if (($payload['dimensions'][1]??'')==='page' && $offset===0) {
        $rows=[];
        for($i=0;$i<25000;$i++) $rows[]=['keys'=>['2026-12-20','https://example.test/page/'.$i],'clicks'=>1,'impressions'=>2,'ctr'=>0.5,'position'=>4];
        return ['response'=>['code'=>200],'body'=>json_encode(['rows'=>$rows])];
    }
    if (($payload['dimensions'][1]??'')==='page' && $offset===25000) {
        return ['response'=>['code'=>200],'body'=>json_encode(['rows'=>[['keys'=>['2026-12-20','https://example.test/page/25000'],'clicks'=>2,'impressions'=>4,'ctr'=>0.5,'position'=>3]]])];
    }
    return ['response'=>['code'=>200],'body'=>'{"rows":[]}'];
};
$result=\SweetChaosStats\gsc_sync_range('2026-12-20','2026-12-20');
check($result===25001, 'pagination imports rows from both the first and second API pages plus the query dimension');
$offsets=[];
foreach($GLOBALS['http_requests'] as $request) { $payload=json_decode($request['args']['body']??'{}',true); $offsets[]=$payload['startRow']??null; }
check(in_array(25000,$offsets,true), 'pagination requests the next 25,000-row page using startRow=25000');

$GLOBALS['wpdb']->row=['clicks'=>12,'impressions'=>240,'position'=>5.25];
$GLOBALS['wpdb']->rows=[
    ['dimension_value'=>'https://example.test/post/','clicks'=>8,'impressions'=>100,'position'=>3.5]
];
ob_start();
\SweetChaosStats\gsc_dashboard_summary(30);
$dashboard=ob_get_clean();
check(strpos($dashboard,'Google Search Console')!==false && strpos($dashboard,'sc-domain:example.test')!==false, 'GSC dashboard renders the selected property and section heading');
check(strpos($dashboard,'12')!==false && strpos($dashboard,'240')!==false && strpos($dashboard,'5.3')!==false, 'GSC dashboard renders aggregate clicks, impressions and weighted position');
check(strpos($dashboard,'Landingpages')!==false && strpos($dashboard,'Suchanfragen')!==false, 'GSC dashboard renders landing-page and query sections');
check(strpos($dashboard,'Noch keine Daten synchronisiert.')===false, 'GSC dashboard renders populated result tables when aggregate rows exist');


echo "All GSC regression tests passed.\n";
