<?php
namespace SweetChaosStats;
defined('ABSPATH') || exit;

/**
 * Read-only Google Search Console integration.
 * OAuth client credentials are supplied by the site administrator; no secrets belong in source control.
 */
const GSC_SCOPE = 'https://www.googleapis.com/auth/webmasters.readonly';
const GSC_OPTION = 'sweetchaos_stats_gsc';
const GSC_TABLE_SUFFIX = 'sweetchaos_stats_gsc';

function gsc_config() {
    $value = get_option(GSC_OPTION, []);
    return is_array($value) ? $value : [];
}
function gsc_table() {
    global $wpdb;
    return $wpdb->prefix . GSC_TABLE_SUFFIX;
}
function gsc_encrypt($value) {
    if (!$value || !defined('AUTH_KEY') || AUTH_KEY === 'put your unique phrase here' || !function_exists('openssl_encrypt')) return '';
    $key = hash('sha256', AUTH_KEY, true);
    $iv = random_bytes(12);
    $tag = '';
    $encrypted = openssl_encrypt($value, 'aes-256-gcm', $key, OPENSSL_RAW_DATA, $iv, $tag);
    return $encrypted === false ? '' : base64_encode($iv . $tag . $encrypted);
}
function gsc_decrypt($value) {
    if (!$value || !defined('AUTH_KEY') || !function_exists('openssl_decrypt')) return '';
    $raw = base64_decode($value, true);
    if (!$raw || strlen($raw) < 29) return '';
    return (string) openssl_decrypt(substr($raw, 28), 'aes-256-gcm', hash('sha256', AUTH_KEY, true), OPENSSL_RAW_DATA, substr($raw, 0, 12), substr($raw, 12, 16));
}
function gsc_redirect_uri() {
    return admin_url('admin-post.php?action=sweetchaos_stats_gsc_callback');
}
function gsc_notice($message, $type = 'success') {
    set_transient('sweetchaos_stats_gsc_notice_' . get_current_user_id(), ['message'=>$message,'type'=>$type], 60);
}
add_action('admin_notices', function () {
    $notice = get_transient('sweetchaos_stats_gsc_notice_' . get_current_user_id());
    if (!$notice) return;
    delete_transient('sweetchaos_stats_gsc_notice_' . get_current_user_id());
    echo '<div class="notice notice-' . esc_attr($notice['type']) . '"><p>' . esc_html($notice['message']) . '</p></div>';
});

function gsc_install_schema() {
    global $wpdb;
    require_once ABSPATH . 'wp-admin/includes/upgrade.php';
    $charset = $wpdb->get_charset_collate();
    dbDelta("CREATE TABLE " . gsc_table() . " (
        stat_day date NOT NULL,
        property varchar(2048) NOT NULL,
        dimension varchar(20) NOT NULL,
        dimension_value varchar(2048) NOT NULL,
        value_hash char(64) NOT NULL,
        clicks bigint unsigned NOT NULL DEFAULT 0,
        impressions bigint unsigned NOT NULL DEFAULT 0,
        ctr double NOT NULL DEFAULT 0,
        position double NOT NULL DEFAULT 0,
        PRIMARY KEY  (stat_day,property(100),dimension,value_hash),
        KEY property_day (property(100),stat_day)
    ) $charset;");
}
add_action('admin_init', function () {
    if (get_option('sweetchaos_stats_gsc_schema') !== '1') {
        gsc_install_schema();
        update_option('sweetchaos_stats_gsc_schema', '1');
    }
});

function gsc_authorize_url() {
    $config = gsc_config();
    if (empty($config['client_id'])) return '';
    $state = wp_generate_password(40, false, false);
    set_transient('sweetchaos_stats_gsc_state_' . get_current_user_id(), $state, 10 * MINUTE_IN_SECONDS);
    return add_query_arg([
        'client_id' => $config['client_id'],
        'redirect_uri' => gsc_redirect_uri(),
        'response_type' => 'code',
        'scope' => GSC_SCOPE,
        'access_type' => 'offline',
        'prompt' => 'consent',
        'include_granted_scopes' => 'true',
        'state' => $state,
    ], 'https://accounts.google.com/o/oauth2/v2/auth');
}
function gsc_token_request($body) {
    $config = gsc_config();
    $secret = gsc_decrypt($config['client_secret_enc'] ?? '');
    if (empty($config['client_id']) || !$secret) return new \WP_Error('gsc_credentials', 'Google OAuth-Zugangsdaten fehlen oder können nicht entschlüsselt werden.');
    $response = wp_remote_post('https://oauth2.googleapis.com/token', [
        'timeout'=>20,
        'body'=>array_merge($body, ['client_id'=>$config['client_id'],'client_secret'=>$secret]),
    ]);
    if (is_wp_error($response)) return $response;
    $data = json_decode(wp_remote_retrieve_body($response), true);
    if (wp_remote_retrieve_response_code($response) !== 200 || empty($data['access_token'])) {
        return new \WP_Error('gsc_token', sanitize_text_field($data['error_description'] ?? $data['error'] ?? 'Google-Token-Anfrage fehlgeschlagen.'));
    }
    return $data;
}
function gsc_access_token() {
    $config = gsc_config();
    $access = gsc_decrypt($config['access_token_enc'] ?? '');
    if ($access && !empty($config['expires_at']) && (int)$config['expires_at'] > time() + 60) return $access;
    $refresh = gsc_decrypt($config['refresh_token_enc'] ?? '');
    if (!$refresh) return new \WP_Error('gsc_disconnected', 'Google-Verbindung ist nicht eingerichtet.');
    $data = gsc_token_request(['grant_type'=>'refresh_token','refresh_token'=>$refresh]);
    if (is_wp_error($data)) return $data;
    $config['access_token_enc'] = gsc_encrypt($data['access_token']);
    $config['expires_at'] = time() + (int)($data['expires_in'] ?? 3600);
    update_option(GSC_OPTION, $config, false);
    return $data['access_token'];
}
function gsc_api($path, $method = 'GET', $body = null) {
    $token = gsc_access_token();
    if (is_wp_error($token)) return $token;
    $args = ['method'=>$method,'timeout'=>30,'headers'=>['Authorization'=>'Bearer '.$token,'Accept'=>'application/json']];
    if ($body !== null) {
        $args['headers']['Content-Type'] = 'application/json';
        $args['body'] = wp_json_encode($body);
    }
    $response = wp_remote_request('https://www.googleapis.com/webmasters/v3/' . ltrim($path, '/'), $args);
    if (is_wp_error($response)) return $response;
    $data = json_decode(wp_remote_retrieve_body($response), true);
    if (wp_remote_retrieve_response_code($response) < 200 || wp_remote_retrieve_response_code($response) >= 300) {
        return new \WP_Error('gsc_api', sanitize_text_field($data['error']['message'] ?? 'Search Console API-Anfrage fehlgeschlagen.'));
    }
    return is_array($data) ? $data : [];
}
function gsc_process_oauth_callback($query) {
    $key = 'sweetchaos_stats_gsc_state_' . get_current_user_id();
    $expected = get_transient($key);
    delete_transient($key);
    $state = sanitize_text_field(wp_unslash($query['state'] ?? ''));
    if (!$expected || !hash_equals($expected, $state) || !empty($query['error']) || empty($query['code'])) {
        return new \WP_Error('gsc_oauth_state', 'Google-Verbindung wurde abgebrochen oder konnte nicht bestätigt werden.');
    }
    $data = gsc_token_request(['grant_type'=>'authorization_code','code'=>sanitize_text_field(wp_unslash($query['code'])),'redirect_uri'=>gsc_redirect_uri()]);
    if (is_wp_error($data)) return $data;
    $config = gsc_config();
    $config['access_token_enc'] = gsc_encrypt($data['access_token']);
    if (!empty($data['refresh_token'])) $config['refresh_token_enc'] = gsc_encrypt($data['refresh_token']);
    $config['expires_at'] = time() + (int)($data['expires_in'] ?? 3600);
    $config['connected_at'] = time();
    update_option(GSC_OPTION, $config, false);
    return true;
}
add_action('admin_post_sweetchaos_stats_gsc_callback', function () {
    if (!current_user_can('manage_options')) wp_die('Kein Zugriff');
    $result = gsc_process_oauth_callback($_GET);
    if (is_wp_error($result)) gsc_notice($result->get_error_message(), 'error');
    else gsc_notice('Google-Konto wurde verbunden. Wähle jetzt die Search-Console-Property aus.');
    wp_safe_redirect(admin_url('index.php?page=wd-stats-gsc')); exit;
});
add_action('admin_post_sweetchaos_stats_gsc_save', function () {
    if (!current_user_can('manage_options')) wp_die('Kein Zugriff');
    check_admin_referer('sweetchaos_stats_gsc_save');
    $config = gsc_config();
    $client = sanitize_text_field(wp_unslash($_POST['client_id'] ?? ''));
    $secret = trim((string)wp_unslash($_POST['client_secret'] ?? ''));
    if ($client !== '') $config['client_id'] = $client;
    if ($secret !== '') {
        $encrypted = gsc_encrypt($secret);
        if (!$encrypted) {
            gsc_notice('Der Clientschlüssel konnte nicht verschlüsselt werden. Bitte AUTH_KEY in wp-config.php prüfen.', 'error');
            wp_safe_redirect(admin_url('index.php?page=wd-stats-gsc')); exit;
        }
        $config['client_secret_enc'] = $encrypted;
    }
    update_option(GSC_OPTION, $config, false);
    gsc_notice('OAuth-Einstellungen gespeichert.');
    wp_safe_redirect(admin_url('index.php?page=wd-stats-gsc')); exit;
});
add_action('admin_post_sweetchaos_stats_gsc_disconnect', function () {
    if (!current_user_can('manage_options')) wp_die('Kein Zugriff');
    check_admin_referer('sweetchaos_stats_gsc_disconnect');
    $config = gsc_config();
    unset($config['access_token_enc'], $config['refresh_token_enc'], $config['expires_at'], $config['connected_at'], $config['property']);
    update_option(GSC_OPTION, $config, false);
    gsc_notice('Google-Verbindung getrennt.');
    wp_safe_redirect(admin_url('index.php?page=wd-stats-gsc')); exit;
});
add_action('admin_post_sweetchaos_stats_gsc_property', function () {
    if (!current_user_can('manage_options')) wp_die('Kein Zugriff');
    check_admin_referer('sweetchaos_stats_gsc_property');
    $property = sanitize_text_field(wp_unslash($_POST['property'] ?? ''));
    $config = gsc_config();
    $config['property'] = $property;
    update_option(GSC_OPTION, $config, false);
    gsc_notice('Search-Console-Property gespeichert.');
    wp_safe_redirect(admin_url('index.php?page=wd-stats-gsc')); exit;
});

function gsc_sync_range($start, $end) {
    global $wpdb;
    $config = gsc_config();
    $property = $config['property'] ?? '';
    if (!$property) return new \WP_Error('gsc_property', 'Bitte zuerst eine Search-Console-Property auswählen.');
    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', (string)$start) ||
        !preg_match('/^\d{4}-\d{2}-\d{2}$/', (string)$end) || $start > $end) {
        return new \WP_Error('gsc_dates', 'Ungültiger Synchronisierungszeitraum.');
    }
    $lock='sweetchaos_stats_gsc_sync_lock';
    $locked=get_option($lock,0);
    if($locked && (int)$locked > time()-20*MINUTE_IN_SECONDS) return new \WP_Error('gsc_sync_busy','Eine GSC-Synchronisierung läuft bereits.');
    if($locked) delete_option($lock);
    if(!add_option($lock,time(),'','no')) return new \WP_Error('gsc_sync_busy','Eine GSC-Synchronisierung läuft bereits.');
    try {
    $total = 0;
    foreach (['page', 'query'] as $dimension) {
        $offset = 0;
        do {
            $result = gsc_api('sites/' . rawurlencode($property) . '/searchAnalytics/query', 'POST', [
                'startDate'=>$start, 'endDate'=>$end, 'dimensions'=>['date', $dimension],
                'rowLimit'=>25000, 'startRow'=>$offset, 'dataState'=>'final'
            ]);
            if (is_wp_error($result)) return $result;
            $rows = $result['rows'] ?? [];
            foreach ($rows as $row) {
                if (count($row['keys'] ?? []) !== 2) continue;
                $day = $row['keys'][0];
                $value = $row['keys'][1];
                if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $day) || $value === '') continue;
                $wpdb->replace(gsc_table(), [
                    'stat_day'=>$day, 'property'=>$property, 'dimension'=>$dimension,
                    'dimension_value'=>$value, 'value_hash'=>hash('sha256', $value), 'clicks'=>(int)($row['clicks'] ?? 0),
                    'impressions'=>(int)($row['impressions'] ?? 0),
                    'ctr'=>(float)($row['ctr'] ?? 0), 'position'=>(float)($row['position'] ?? 0)
                ], ['%s','%s','%s','%s','%s','%d','%d','%f','%f']);
                if ($wpdb->last_error) return new \WP_Error('gsc_db', 'GSC-Daten konnten nicht gespeichert werden.');
                $total++;
            }
            $offset += count($rows);
        } while (count($rows) === 25000 && $offset < 100000);
    }
    $config['last_sync'] = time();
    $config['last_sync_rows'] = $total;
    update_option(GSC_OPTION, $config, false);
    return $total;
    } finally {
        delete_option($lock);
    }
}

function gsc_sync_ability($input) {
    $config=gsc_config();
    $property=$config['property']??'';
    if(!$property) return new \WP_Error('gsc_property','Bitte zuerst eine Search-Console-Property auswählen.',['status'=>400]);
    $zone=new \DateTimeZone('America/Los_Angeles');
    $latest=(new \DateTimeImmutable('today',$zone))->modify('-3 days')->format('Y-m-d');
    $end=$input['end_date']??$latest;
    $start=$input['start_date']??(new \DateTimeImmutable($end,$zone))->modify('-89 days')->format('Y-m-d');
    foreach(['start_date'=>$start,'end_date'=>$end] as $label=>$date){
        if(!is_string($date)) return new \WP_Error('gsc_dates','Ungültiges Datumsformat; erwartet wird YYYY-MM-DD.',['status'=>400]);
        $parsed=\DateTimeImmutable::createFromFormat('!Y-m-d',$date,$zone);
        if(!$parsed || $parsed->format('Y-m-d')!==$date) return new \WP_Error('gsc_dates','Ungültiges Datumsformat; erwartet wird YYYY-MM-DD.',['status'=>400]);
    }
    $span=(int)(new \DateTimeImmutable($start,$zone))->diff(new \DateTimeImmutable($end,$zone))->days;
    if($start>$end || $end>$latest || $span>89) return new \WP_Error('gsc_dates','Der Zeitraum muss höchstens 90 Tage umfassen und darf nur finalisierte Daten enthalten.',['status'=>400]);
    $result=gsc_sync_range($start,$end);
    if(is_wp_error($result)) return $result;
    $config=gsc_config();
    unset($config['last_sync_error']);
    update_option(GSC_OPTION,$config,false);
    return ['success'=>true,'property'=>$property,'start_date'=>$start,'end_date'=>$end,'rows'=>(int)$result,'last_sync'=>(int)($config['last_sync']??time())];
}

function gsc_report($dimension='page',$days=30,$limit=50) {
    global $wpdb;
    $config=gsc_config();
    $property=$config['property']??'';
    if(!$property) return new \WP_Error('gsc_property','Bitte zuerst eine Search-Console-Property auswählen.',['status'=>400]);
    $zone=new \DateTimeZone('America/Los_Angeles');
    $until=(new \DateTimeImmutable('today',$zone))->modify('-3 days')->format('Y-m-d');
    $since=(new \DateTimeImmutable($until,$zone))->modify('-'.($days-1).' days')->format('Y-m-d');
    $table=gsc_table();
    $sql=$wpdb->prepare("SELECT dimension_value, SUM(clicks) AS clicks, SUM(impressions) AS impressions, CASE WHEN SUM(impressions)>0 THEN SUM(position*impressions)/SUM(impressions) ELSE 0 END AS position FROM {$table} WHERE property=%s AND dimension=%s AND stat_day BETWEEN %s AND %s GROUP BY dimension_value ORDER BY clicks DESC, impressions DESC LIMIT %d",$property,$dimension,$since,$until,$limit);
    $raw=$wpdb->get_results($sql,ARRAY_A);
    $rows=[];
    foreach((array)$raw as $row){
        $clicks=(int)$row['clicks']; $impressions=(int)$row['impressions'];
        $rows[]=['value'=>(string)$row['dimension_value'],'clicks'=>$clicks,'impressions'=>$impressions,'ctr'=>$impressions>0?$clicks/$impressions:0,'position'=>(float)$row['position']];
    }
    $totalsql=$wpdb->prepare("SELECT SUM(clicks) AS clicks, SUM(impressions) AS impressions, CASE WHEN SUM(impressions)>0 THEN SUM(position*impressions)/SUM(impressions) ELSE 0 END AS position FROM {$table} WHERE property=%s AND dimension=%s AND stat_day BETWEEN %s AND %s",$property,$dimension,$since,$until);
    $total=$wpdb->get_row($totalsql,ARRAY_A);
    $clicks=(int)($total['clicks']??0); $impressions=(int)($total['impressions']??0);
    return ['property'=>$property,'dimension'=>$dimension,'since'=>$since,'until'=>$until,'days'=>$days,
        'total'=>['clicks'=>$clicks,'impressions'=>$impressions,'ctr'=>$impressions>0?$clicks/$impressions:0,'position'=>(float)($total['position']??0)],
        'rows'=>$rows,'returned'=>count($rows),'limit'=>$limit];
}

function gsc_sync_recent() {
    $config = gsc_config();
    if (empty($config['property']) || empty($config['refresh_token_enc'])) return;
    $zone = new \DateTimeZone('America/Los_Angeles');
    $end = (new \DateTimeImmutable('today', $zone))->modify('-3 days')->format('Y-m-d');
    $start = (new \DateTimeImmutable($end, $zone))->modify('-89 days')->format('Y-m-d');
    $result = gsc_sync_range($start, $end);
    if (is_wp_error($result)) {
        $config['last_sync_error'] = $result->get_error_message();
        update_option(GSC_OPTION, $config, false);
    } else {
        unset($config['last_sync_error']);
        update_option(GSC_OPTION, $config, false);
    }
}
add_action('sweetchaos_stats_gsc_daily_sync', __NAMESPACE__ . '\\gsc_sync_recent');
add_action('admin_post_sweetchaos_stats_gsc_sync', function () {
    if (!current_user_can('manage_options')) wp_die('Kein Zugriff');
    check_admin_referer('sweetchaos_stats_gsc_sync');
    $zone = new \DateTimeZone('America/Los_Angeles');
    $end = (new \DateTimeImmutable('today', $zone))->modify('-3 days')->format('Y-m-d');
    $start = (new \DateTimeImmutable($end, $zone))->modify('-89 days')->format('Y-m-d');
    $result = gsc_sync_range($start, $end);
    gsc_notice(is_wp_error($result) ? $result->get_error_message() : sprintf('%d GSC-Datenzeilen synchronisiert.', $result), is_wp_error($result) ? 'error' : 'success');
    wp_safe_redirect(admin_url('index.php?page=wd-stats-gsc')); exit;
});
add_action('init', function () {
    if (!wp_next_scheduled('sweetchaos_stats_gsc_daily_sync')) {
        wp_schedule_event(time() + HOUR_IN_SECONDS, 'daily', 'sweetchaos_stats_gsc_daily_sync');
    }
});

function gsc_settings_screen() {
    if (!current_user_can('manage_options')) return;
    $config = gsc_config();
    $connected = !empty($config['refresh_token_enc']) || !empty($config['access_token_enc']);
    $properties = $connected ? gsc_api('sites') : [];
    echo '<div class="wrap" style="max-width:900px"><h1>Google Search Console</h1>';
    echo '<p>Optionale, ausschließlich lesende Verbindung. Berechtigung: <code>webmasters.readonly</code>.</p>';
    echo '<h2>OAuth-Konfiguration</h2><p>Trage die OAuth-Client-ID und das Client-Secret aus deinem Google-Cloud-Projekt ein. Als autorisierte Weiterleitungs-URI muss exakt diese Adresse eingetragen sein: <code>'.esc_html(gsc_redirect_uri()).'</code></p>';
    echo '<form method="post" action="'.esc_url(admin_url('admin-post.php')).'"><input type="hidden" name="action" value="sweetchaos_stats_gsc_save">';
    wp_nonce_field('sweetchaos_stats_gsc_save');
    echo '<table class="form-table"><tr><th><label for="gsc-client">OAuth-Client-ID</label></th><td><input id="gsc-client" class="regular-text" name="client_id" value="'.esc_attr($config['client_id'] ?? '').'" autocomplete="off"></td></tr>';
    echo '<tr><th><label for="gsc-secret">Client-Secret</label></th><td><input id="gsc-secret" type="password" class="regular-text" name="client_secret" value="" autocomplete="new-password"><p class="description">Leer lassen, um den gespeicherten Schlüssel beizubehalten. Wird verschlüsselt in der WordPress-Datenbank gespeichert.</p></td></tr></table><p><button class="button button-primary">OAuth-Einstellungen speichern</button></p></form>';
    if (empty($config['client_id']) || empty($config['client_secret_enc'])) {
        echo '<p>Nach dem Speichern kannst du das Google-Konto verbinden.</p>';
    } elseif (!$connected) {
        echo '<p><a class="button button-primary" href="'.esc_url(gsc_authorize_url()).'">Mit Google verbinden</a></p>';
    } elseif (is_wp_error($properties)) {
        echo '<div class="notice notice-error"><p>'.esc_html($properties->get_error_message()).'</p></div>';
    } else {
        echo '<h2>Verbindung</h2><p>Google-Konto verbunden. Die API-Verbindung kann die verfügbaren Properties lesen.</p>';
        if (!empty($config['last_sync'])) echo '<p>Letzte Synchronisierung: '.esc_html(wp_date('d.m.Y H:i', (int)$config['last_sync'])).' · '.esc_html((string)($config['last_sync_rows'] ?? 0)).' Datenzeilen.</p>';
        if (!empty($config['last_sync_error'])) echo '<div class="notice notice-error"><p>'.esc_html($config['last_sync_error']).'</p></div>';
        echo '<form method="post" action="'.esc_url(admin_url('admin-post.php')).'"><input type="hidden" name="action" value="sweetchaos_stats_gsc_property">';
        wp_nonce_field('sweetchaos_stats_gsc_property');
        echo '<label for="gsc-property">Search-Console-Property </label><select id="gsc-property" name="property">';
        foreach (($properties['siteEntry'] ?? []) as $site) {
            $value = $site['siteUrl'] ?? '';
            echo '<option value="'.esc_attr($value).'"'.selected($config['property'] ?? '',$value,false).'>'.esc_html($value.' · '.($site['permissionLevel'] ?? '')).'</option>';
        }
        echo '</select> <button class="button">Property speichern</button></form>';
        if (!empty($config['property'])) {
            echo '<form method="post" action="'.esc_url(admin_url('admin-post.php')).'" style="margin-top:16px"><input type="hidden" name="action" value="sweetchaos_stats_gsc_sync">';
            wp_nonce_field('sweetchaos_stats_gsc_sync');
            echo '<button class="button button-primary">Letzte 90 Tage synchronisieren</button></form>';
        }
        echo '<form method="post" action="'.esc_url(admin_url('admin-post.php')).'" style="margin-top:16px"><input type="hidden" name="action" value="sweetchaos_stats_gsc_disconnect">';
        wp_nonce_field('sweetchaos_stats_gsc_disconnect');
        echo '<button class="button">Google-Verbindung trennen</button></form>';
    }
    echo '<p>Synchronisiert täglich die letzten 90 Tage bis drei Tage vor heute. Google stellt Search-Analytics-Daten mit Verzögerung bereit. Gespeichert werden getrennte Tagesaggregate für Landingpages und Suchanfragen.</p>';
    echo '<p><strong>Weiterleitungs-URI:</strong> <code>'.esc_html(gsc_redirect_uri()).'</code></p></div>';
}
add_action('admin_menu', function () {
    add_dashboard_page('Google Search Console', 'Google Search Console', 'manage_options', 'wd-stats-gsc', __NAMESPACE__ . '\gsc_settings_screen');
});
