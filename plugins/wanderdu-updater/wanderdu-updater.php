<?php
/**
 * Plugin Name: SweetChaos Updater
 * Description: Verwaltet Updates für SweetChaos SEO, Stats und den Updater selbst.
 * Version: 1.0.2
 * Requires PHP: 7.4
 * Requires at least: 6.2
 * License: GPL-2.0-or-later
 * Update URI: https://github.com/MartinaEchtenbruck/WordPress-Plugins/tree/main/plugins/wanderdu-updater
 */
namespace WanderDude\Updater;
defined('ABSPATH') || exit;

const API = 'https://api.github.com/repos/MartinaEchtenbruck/WordPress-Plugins/releases';
const REPO = 'https://github.com/MartinaEchtenbruck/WordPress-Plugins';
const TARGETS = [
    'wanderdu-seo/wanderdu-seo.php' => 'seo',
    'wanderdu-stats/wanderdu-stats.php' => 'stats',
    'wanderdu-updater/wanderdu-updater.php' => 'updater',
];
const SECRET = 'wanderdu_updater_token';
const CHANNELS = 'wanderdu_updater_channels';
const SELF_FILE = 'wanderdu-updater/wanderdu-updater.php';

function token() {
    return defined('WANDERDU_GITHUB_TOKEN') ? WANDERDU_GITHUB_TOKEN : get_option(SECRET, '');
}
function supported() {
    return !is_multisite() && 'https' === wp_parse_url(home_url(), PHP_URL_SCHEME);
}
function error_message($message) {
    return new \WP_Error('wanderdu_update', $message);
}
function api_request($path, $accept) {
    $headers = ['Accept'=>$accept];
    if (token()) $headers['Authorization'] = 'Bearer '.token();
    $args = [
        'headers'=>$headers,
        'timeout'=>20, 'redirection'=>0, 'limit_response_size'=>8388608,
    ];
    $response = wp_safe_remote_get(API.$path, $args);
    // A legacy token may be scoped to the former repository. If GitHub
    // rejects it, retry anonymously because the current repository is public.
    if (token() && !is_wp_error($response) &&
        in_array(wp_remote_retrieve_response_code($response), [401,403,404], true)) {
        unset($args['headers']['Authorization']);
        $response = wp_safe_remote_get(API.$path, $args);
    }
    return $response;
}
function channel($key) {
    $channels = (array)get_option(CHANNELS, []);
    return isset($channels[$key]) && $channels[$key] === 'dev' ? 'dev' : 'stable';
}
function releases($key, $selected='stable') {
    $items = [];
    for ($page=1; $page<=5; $page++) {
        $response = api_request('?per_page=50&page='.$page, 'application/vnd.github+json');
        $status = wp_remote_retrieve_response_code($response);
        $list = json_decode(wp_remote_retrieve_body($response), true);
        if ($status !== 200 || !is_array($list)) {
            return error_message('GitHub nicht erreichbar oder Leserecht fehlt. HTTP '.(int)$status);
        }
        foreach ($list as $release) {
            if (!empty($release['draft'])) continue;
            $is_dev = !empty($release['prerelease']);
            if (($selected === 'dev') !== $is_dev) continue;
            if (!preg_match('/^wander-dude-(seo|stats|updater)-v([0-9]+\\.[0-9]+\\.[0-9]+(?:-dev\\.[0-9]+)?)$/D', $release['tag_name']??'', $m)) continue;
            [, $release_key, $version] = $m;
            if ($key !== $release_key) continue;
            if (isset($items[$key]) && version_compare($version, $items[$key]['version'], '<=')) continue;
            $name = "wander-dude-$key-$version.zip";
            $assets = [];
            foreach ($release['assets']??[] as $asset) {
                if (($asset['state']??'') === 'uploaded') $assets[$asset['name']] = (int)$asset['id'];
            }
            if (empty($assets[$name]) || empty($assets[$name.'.sha256'])) continue;
            $items[$key] = [
                'version'=>$version, 'name'=>$name, 'id'=>$assets[$name],
                'checksum'=>$assets[$name.'.sha256'], 'tag'=>$m[0],
            ];
        }
        if (count($list)<50 || count($items)>0) break;
    }
    return $items[$key] ?? error_message('Für diesen Plugin-Kanal ist noch kein passendes GitHub-Release verfügbar.');
}
function package_url($item) {
    return API.'/assets/'.$item['id'].'#'.$item['name'];
}
function offer($state) {
    if (!supported() || !is_object($state) || empty($state->checked)) return $state;
    foreach (TARGETS as $file=>$key) {
        if (!isset($state->checked[$file])) continue;
        unset($state->response[$file]);
        $selected = channel($key);
        $item = releases($key, $selected);
        if (is_wp_error($item)) continue;
        $installed = (string)$state->checked[$file];
        $rollback = $selected === 'stable' && strpos($installed, '-dev.') !== false;
        if (!version_compare($item['version'], $installed, '>') && !$rollback) continue;
        unset($state->no_update[$file]);
        $state->response[$file] = (object)[
            'id'=>REPO.'/tree/main/plugins/'.dirname($file),
            'slug'=>dirname($file), 'plugin'=>$file, 'new_version'=>$item['version'],
            'url'=>REPO.'/releases/tag/'.$item['tag'], 'package'=>package_url($item),
        ];
    }
    return $state;
}
add_filter('pre_set_site_transient_update_plugins', __NAMESPACE__.'\\offer', 99);

function asset_bytes($id) {
    $response = api_request('/assets/'.(int)$id, 'application/octet-stream');
    if (is_wp_error($response)) return error_message('GitHub-Asset konnte nicht abgerufen werden.');
    if (wp_remote_retrieve_response_code($response)===302) {
        $url = wp_remote_retrieve_header($response, 'location');
        $host = wp_parse_url($url, PHP_URL_HOST);
        if (wp_parse_url($url, PHP_URL_SCHEME)!=='https' ||
            !in_array($host,['release-assets.githubusercontent.com','objects.githubusercontent.com'],true)) {
            return error_message('Unbekanntes Downloadziel.');
        }
        // Never forward the GitHub token to the signed CDN URL.
        $response = wp_safe_remote_get($url, ['timeout'=>30,'redirection'=>0,'limit_response_size'=>8388608]);
    }
    if (is_wp_error($response) || wp_remote_retrieve_response_code($response)!==200) return error_message('Download fehlgeschlagen.');
    return wp_remote_retrieve_body($response);
}
function download($reply, $url, $upgrader, $extra=[]) {
    if (!is_string($url) || strpos($url,API.'/assets/')!==0) return $reply;
    $file = $extra['plugin']??'';
    if (!supported() || !isset(TARGETS[$file])) return error_message('Unbekanntes Updateziel.');
    $key = TARGETS[$file];
    $selected = channel($key);
    $item = releases($key, $selected);
    if (is_wp_error($item) || package_url($item)!==$url) return error_message('Release geändert. Erneut nach Updates suchen.');
    $installed = get_file_data(WP_PLUGIN_DIR.'/'.$file,['v'=>'Version']);
    $rollback = $selected === 'stable' && strpos((string)$installed['v'], '-dev.') !== false;
    if (!$installed['v'] || (!version_compare($item['version'],$installed['v'],'>') && !$rollback)) return error_message('Kein neueres Paket oder kein erlaubter Stable-Rollback.');
    $sum = asset_bytes($item['checksum']);
    if (is_wp_error($sum)) return $sum;
    $zip = asset_bytes($item['id']);
    if (is_wp_error($zip)) return $zip;
    if (!hash_equals(hash('sha256',$zip).'  '.$item['name'],trim($sum))) return error_message('SHA-256 stimmt nicht überein.');
    $tmp = wp_tempnam($item['name']);
    if (!$tmp || file_put_contents($tmp,$zip)!==strlen($zip)) {
        if ($tmp) wp_delete_file($tmp);
        return error_message('Temporäre Datei konnte nicht geschrieben werden.');
    }
    if ($file === SELF_FILE) set_transient('wd_updater_self_upgrade', 1, 10 * MINUTE_IN_SECONDS);
    return $tmp;
}
add_filter('upgrader_pre_download', __NAMESPACE__.'\\download', 99, 4);

add_action('admin_menu',function(){
    add_options_page('SweetChaos Updater','SweetChaos Updater','manage_options','wanderdu-updater',__NAMESPACE__.'\\settings');
});
function settings() {
    if (!current_user_can('manage_options') || !current_user_can('update_plugins')) return;
    echo '<div class="wrap"><h1>SweetChaos Updater</h1>';
    if (!supported() || !is_ssl()) {
        echo '<p>Nur für eine WordPress-Einzelinstallation über HTTPS.</p></div>';
        return;
    }
    if (isset($_POST['wd_action'])) {
        check_admin_referer('wd_updater');
        if ($_POST['wd_action'] === 'channels' && isset($_POST['wd_channels']) && is_array($_POST['wd_channels'])) {
            $saved = [];
            foreach (TARGETS as $key_file=>$plugin_key) {
                $value = isset($_POST['wd_channels'][$plugin_key]) ? sanitize_key(wp_unslash($_POST['wd_channels'][$plugin_key])) : 'stable';
                $saved[$plugin_key] = $value === 'dev' ? 'dev' : 'stable';
            }
            update_option(CHANNELS, $saved, false);
        }
        if ($_POST['wd_action']==='remove') {
            delete_option(SECRET);
        } elseif (!defined('WANDERDU_GITHUB_TOKEN') && !empty($_POST['wd_token']) && is_string($_POST['wd_token'])) {
            $value = trim(wp_unslash($_POST['wd_token']));
            if (preg_match('/^github_pat_[A-Za-z0-9_]+$/D',$value)) update_option(SECRET,$value,false);
            else echo '<p>Bitte einen Fine-grained Token verwenden.</p>';
        }
        delete_site_transient('update_plugins');
        wp_update_plugins();
    }
    echo '<p>Quelle <strong>MartinaEchtenbruck/WordPress-Plugins</strong>. Jeder Plugin-Kanal wird unabhängig verwaltet.</p>';
    if (token()) echo '<p>Optionaler GitHub-Lesetoken ist konfiguriert.</p>';
    else echo '<p>Das Repository ist öffentlich; ein GitHub-Token ist derzeit nicht erforderlich.</p>';
    echo '<h2>Update-Kanäle</h2><form method="post">';
    wp_nonce_field('wd_updater');
    $enabled=(array)get_site_option('auto_update_plugins',[]);
    foreach (TARGETS as $file=>$key) {
        $selected = channel($key);
        $item = releases($key, $selected);
        $version = is_wp_error($item) ? 'kein Build verfügbar' : $item['version'];
        echo '<div style="background:#fff;border:1px solid #c3c4c7;padding:14px 18px;margin:12px 0;max-width:760px">';
        echo '<h3 style="margin-top:0">'.esc_html(ucfirst($key==='seo'?'SEO':($key==='stats'?'Stats':'Updater'))).'</h3>';
        echo '<p>Installierte Update-Quelle: <strong>'.esc_html(strtoupper($selected)).'</strong> · Verfügbare Version: '.esc_html($version).' · Auto-Update: '.(in_array($file,$enabled,true)?'aktiv':'inaktiv').'</p>';
        echo '<label>Update-Kanal <select name="wd_channels['.esc_attr($key).']"><option value="stable" '.selected($selected,'stable',false).'>Stable – veröffentlichte Versionen aus main</option><option value="dev" '.selected($selected,'dev',false).'>Dev – geprüfte Entwicklungsversionen</option></select></label>';
        echo '</div>';
    }
    echo '<p><button class="button button-primary" name="wd_action" value="channels">Kanäle speichern und Updates prüfen</button></p></form>';
    echo '<h2>Repository-Zugang</h2><form method="post">';
    wp_nonce_field('wd_updater');
    if (defined('WANDERDU_GITHUB_TOKEN')) echo '<p>Token über wp-config.php konfiguriert.</p>';
    else {
        echo '<p>Optional: Falls das Repository künftig privat wird, kann hier ein Fine-grained GitHub-Token nur für dieses Repository mit Contents auf Read-only hinterlegt werden. Alternativ WANDERDU_GITHUB_TOKEN in wp-config.php setzen.</p>
        <p>Bei Eingabe hier wird der Token in der WordPress-Datenbank gespeichert und kann in Backups enthalten sein. Für das derzeit öffentliche Repository ist er nicht erforderlich.</p>
        <input aria-label="GitHub-Token" type="password" name="wd_token" autocomplete="new-password"> ';
    }
    echo '<button class="button button-primary" name="wd_action" value="save">Speichern und prüfen</button> ';
    if (!defined('WANDERDU_GITHUB_TOKEN') && token()) echo '<button class="button" name="wd_action" value="remove">Token entfernen</button>';
    echo '</form><p>Unter <a href="'.esc_url(admin_url('plugins.php')).'">Plugins</a> für SEO, Stats und Updater automatische Aktualisierungen aktivieren. WordPress prüft regelmäßig über WP-Cron. Der Updater behält seinen Token auch während einer Deaktivierung durch WordPress beim eigenen Update.</p></div>';
}
// Preserve the token only across this plugin's own upgrade. A normal manual
// deactivation continues to remove the stored credential.
register_deactivation_hook(__FILE__,function(){
    if (get_transient('wd_updater_self_upgrade')) {
        delete_transient('wd_updater_self_upgrade');
    } else {
        delete_option(SECRET);
    }
    delete_site_transient('update_plugins');
});
add_action('upgrader_process_complete',function($upgrader,$hook_extra){
    $plugins = [];
    if (!empty($hook_extra['plugin'])) $plugins[] = $hook_extra['plugin'];
    if (!empty($hook_extra['plugins']) && is_array($hook_extra['plugins'])) {
        $plugins = array_merge($plugins,$hook_extra['plugins']);
    }
    if (($hook_extra['type']??'') === 'plugin' && in_array(SELF_FILE,$plugins,true)) {
        delete_transient('wd_updater_self_upgrade');
    }
},10,2);
