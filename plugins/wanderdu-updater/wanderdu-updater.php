<?php
/**
 * Plugin Name: SweetChaos Updater
 * Description: Verwaltet Installation und Updates der SweetChaos-Plugins.
 * Version: 1.0.4
 * Requires PHP: 7.4
 * Requires at least: 6.2
 * License: GPL-2.0-or-later
 * Update URI: https://github.com/MartinaEchtenbruck/WordPress-Plugins/tree/main/plugins/wanderdu-updater
 */
namespace WanderDude\Updater;
defined('ABSPATH') || exit;

const API = 'https://api.github.com/repos/MartinaEchtenbruck/WordPress-Plugins';
const REPO = 'https://github.com/MartinaEchtenbruck/WordPress-Plugins';
const SECRET = 'wanderdu_updater_token';
const CHANNELS = 'wanderdu_updater_channels';
const SELF_FILE = 'wanderdu-updater/wanderdu-updater.php';
const CATALOG = [
    'seo' => [
        'slug'=>'wanderdu-seo', 'file'=>'wanderdu-seo/wanderdu-seo.php',
        'name'=>'SweetChaos SEO',
        'description'=>'Erzeugt Meta-Beschreibungen, Open-Graph-Daten, X Cards und strukturierte BlogPosting-Daten aus deinen WordPress-Beiträgen.',
    ],
    'stats' => [
        'slug'=>'sweetchaos-stats', 'file'=>'sweetchaos-stats/sweetchaos-stats.php',
        'name'=>'SweetChaos Stats',
        'description'=>'Lokale Tagesstatistik für Beiträge und Seiten mit optionaler, freiwilliger Messung der Leseaktivität.',
    ],
    'updater' => [
        'slug'=>'wanderdu-updater', 'file'=>SELF_FILE,
        'name'=>'SweetChaos Updater',
        'description'=>'Verwaltet die Installation und Aktualisierung der freigegebenen SweetChaos-Plugins.',
    ],
];
const LEGACY_FILES = [
    'stats' => ['wanderdu-stats/wanderdu-stats.php'],
];
function plugin_files($key) {
    if (!isset(CATALOG[$key])) return [];
    return array_merge([CATALOG[$key]['file']], LEGACY_FILES[$key] ?? []);
}
function installed_file($key) {
    $plugins = installed_plugins();
    foreach (plugin_files($key) as $file) if (isset($plugins[$file])) return $file;
    return CATALOG[$key]['file'];
}
function token() {
    return defined('WANDERDU_GITHUB_TOKEN') ? WANDERDU_GITHUB_TOKEN : get_option(SECRET, '');
}
function supported() {
    return !is_multisite() && 'https' === wp_parse_url(home_url(), PHP_URL_SCHEME);
}
function error_message($message) {
    return new \WP_Error('sweetchaos_updater', $message);
}
function api_request($path, $accept) {
    $headers = ['Accept'=>$accept, 'User-Agent'=>'SweetChaos-Updater'];
    if (token()) $headers['Authorization'] = 'Bearer '.token();
    $response = wp_safe_remote_get(API.'/releases'.$path, [
        'headers'=>$headers, 'timeout'=>25, 'redirection'=>0,
        'limit_response_size'=>8388608,
    ]);
    // Keep a legacy token from blocking access while the repository is public.
    if (token() && !is_wp_error($response) &&
        in_array(wp_remote_retrieve_response_code($response), [401,403,404], true)) {
        unset($headers['Authorization']);
        $response = wp_safe_remote_get(API.'/releases'.$path, [
            'headers'=>$headers, 'timeout'=>25, 'redirection'=>0,
            'limit_response_size'=>8388608,
        ]);
    }
    return $response;
}
/**
 * Build a useful, safe diagnostic from GitHub's response without exposing
 * request headers, credentials, or arbitrary response payloads.
 */
function github_api_error($response, $status) {
    $body = json_decode(wp_remote_retrieve_body($response), true);
    $api_message = is_array($body) && isset($body['message']) && is_string($body['message'])
        ? sanitize_text_field($body['message']) : '';
    $remaining = wp_remote_retrieve_header($response, 'x-ratelimit-remaining');
    $reset = wp_remote_retrieve_header($response, 'x-ratelimit-reset');
    $resource = wp_remote_retrieve_header($response, 'x-ratelimit-resource');
    $retry_after = wp_remote_retrieve_header($response, 'retry-after');
    $request_id = wp_remote_retrieve_header($response, 'x-github-request-id');

    $rate_limited = (string)$status === '429' ||
        ($remaining !== '' && (string)$remaining === '0') ||
        ($api_message && stripos($api_message, 'rate limit') !== false);

    if ($rate_limited) {
        $message = 'GitHub-API-Limit erreicht.';
        if ($resource) $message .= ' Ressource: '.sanitize_key($resource).'.';
        if ($reset && is_numeric($reset)) {
            $message .= ' Zurücksetzen: '.gmdate('d.m.Y H:i:s', (int)$reset).' UTC.';
        } elseif ($retry_after && is_numeric($retry_after)) {
            $message .= ' Erneut versuchen in '.(int)$retry_after.' Sekunden.';
        }
        $message .= ' Bitte später erneut prüfen.';
    } else {
        $message = 'GitHub-API antwortet mit HTTP '.(int)$status.'.';
        if ($status === 401) {
            $message .= ' Die Anfrage wurde nicht authentifiziert.';
        } elseif ($status === 403) {
            $message .= ' Zugriff verweigert; möglich sind eine API-Einschränkung oder fehlende Berechtigung.';
        } elseif ($status === 404) {
            $message .= ' Repository oder Release-Endpunkt wurde nicht gefunden.';
        }
        if ($api_message) $message .= ' GitHub: '.$api_message;
    }

    if ($remaining !== '') $message .= ' API-Anfragen übrig: '.(int)$remaining.'.';
    if ($request_id) $message .= ' Anfrage-ID: '.sanitize_text_field($request_id).'.';
    return $message;
}
function channel($key) {
    $channels = (array)get_option(CHANNELS, []);
    return isset($channels[$key]) && $channels[$key] === 'dev' ? 'dev' : 'stable';
}
function releases($only_key=null, $selected='stable') {
    $items = [];
    for ($page=1; $page<=5; $page++) {
        $response = api_request('?per_page=50&page='.$page, 'application/vnd.github+json');
        if (is_wp_error($response)) return error_message('GitHub ist nicht erreichbar: '.$response->get_error_message());
        $status = wp_remote_retrieve_response_code($response);
        $list = json_decode(wp_remote_retrieve_body($response), true);
        if ($status !== 200) {
            return error_message(github_api_error($response, $status));
        }
        if (!is_array($list)) {
            return error_message('GitHub hat keine gültige Release-Liste zurückgegeben (ungültiges JSON).');
        }
        foreach ($list as $release) {
            if (!empty($release['draft'])) continue;
            $is_dev = !empty($release['prerelease']);
            if (($selected === 'dev') !== $is_dev) continue;
            $tag = (string)($release['tag_name'] ?? '');
            if (!preg_match('/^(?:wander-dude-(seo|stats|updater)|sweetchaos-stats)-v([0-9]+\\.[0-9]+\\.[0-9]+(?:-dev\\.[0-9]+)?)$/D', $tag, $m)) continue;
            $key = ($m[1] ?? '') !== '' ? $m[1] : 'stats';
            $version = $m[2];
            if (!isset(CATALOG[$key]) || ($only_key !== null && $only_key !== $key)) continue;
            if (isset($items[$key]) && version_compare($version, $items[$key]['version'], '<=')) continue;
            $prefix = strpos($tag, "sweetchaos-stats-") === 0 ? "sweetchaos-stats" : "wander-dude-$key";
            $name = "$prefix-$version.zip";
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
        if (count($list)<50 || ($only_key !== null && isset($items[$only_key]))) break;
        if ($only_key === null && count($items)===count(CATALOG)) break;
    }
    if ($only_key !== null) return $items[$only_key] ?? error_message('Für diesen Plugin-Kanal ist noch kein passendes GitHub-Release verfügbar.');
    return $items ?: error_message('Keine passenden Plugin-Releases gefunden.');
}
function package_url($item) {
    return API.'/releases/assets/'.$item['id'].'#'.$item['name'];
}
function installed_plugins() {
    if (!function_exists('get_plugins')) require_once ABSPATH.'wp-admin/includes/plugin.php';
    return get_plugins();
}
function installed_version($file) {
    $plugins = installed_plugins();
    return isset($plugins[$file]) ? (string)$plugins[$file]['Version'] : '';
}
function offer($state) {
    if (!supported() || !is_object($state) || empty($state->checked)) return $state;
    if (!isset($state->response) || !is_array($state->response)) $state->response = [];
    if (!isset($state->no_update) || !is_array($state->no_update)) $state->no_update = [];
    foreach (CATALOG as $key=>$plugin) {
        $file = installed_file($key);
        if (!isset($state->checked[$file])) continue;
        foreach (plugin_files($key) as $candidate_file) {
            unset($state->response[$candidate_file], $state->no_update[$candidate_file]);
        }
        $selected = channel($key);
        $item = releases($key, $selected);
        if (is_wp_error($item)) continue;
        $installed = (string)$state->checked[$file];
        $rollback = $selected === 'stable' && strpos($installed, '-dev.') !== false;
        $details = [
            'id'=>REPO.'/tree/main/plugins/'.$plugin['slug'], 'slug'=>$plugin['slug'],
            'plugin'=>$file, 'new_version'=>$item['version'],
            'url'=>REPO.'/releases/tag/'.$item['tag'], 'package'=>package_url($item),
            'icons'=>[], 'banners'=>[], 'banners_rtl'=>[], 'tested'=>'',
            'requires_php'=>'', 'compatibility'=>new \stdClass(),
        ];
        if (version_compare($item['version'], $installed, '>') || $rollback) {
            $state->response[$file] = (object)$details;
        } else {
            $state->no_update[$file] = (object)$details;
        }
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
        $response = wp_safe_remote_get($url, ['timeout'=>35,'redirection'=>0,'limit_response_size'=>8388608]);
    }
    if (is_wp_error($response) || wp_remote_retrieve_response_code($response)!==200) return error_message('Download fehlgeschlagen.');
    return wp_remote_retrieve_body($response);
}
function download($reply, $url, $upgrader, $extra=[]) {
    if (!is_string($url) || strpos($url,API.'/releases/assets/')!==0) return $reply;
    if (!supported()) return error_message('Installation nur auf einer WordPress-Einzelinstallation über HTTPS.');
    $key = '';
    foreach (CATALOG as $candidate=>$plugin) {
        if (!empty($extra['plugin']) && in_array($extra['plugin'],plugin_files($candidate),true)) $key=$candidate;
    }
    if (!$key) {
        foreach (CATALOG as $candidate=>$plugin_data) {
            $candidate_item = releases($candidate, channel($candidate));
            if (!is_wp_error($candidate_item) && package_url($candidate_item)===$url) {
                $key=$candidate;
                break;
            }
        }
    }
    if (!$key) return error_message('Das Paket ist nicht im freigegebenen Plugin-Katalog enthalten.');
    $selected = channel($key);
    $item = releases($key, $selected);
    if (is_wp_error($item) || package_url($item)!==$url) return error_message('Release geändert. Erneut nach Updates suchen.');
    $plugin = CATALOG[$key];
    $current_file = installed_file($key);
    $current = installed_version($current_file);
    $is_install = (($extra['action']??'')==='install' || empty($extra['plugin']));
    if ($is_install && $current) return error_message('Plugin ist bereits installiert. Verwende stattdessen die Updatefunktion.');
    $rollback = $selected === 'stable' && strpos($current, '-dev.') !== false;
    if (!$is_install && (!$current || (!version_compare($item['version'],$current,'>') && !$rollback))) return error_message('Kein neueres Paket oder kein erlaubter Stable-Rollback.');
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
    if ($plugin['file']===SELF_FILE) set_transient('wd_updater_self_upgrade',1,10*MINUTE_IN_SECONDS);
    return $tmp;
}
add_filter('upgrader_pre_download', __NAMESPACE__.'\\download', 99, 4);

function install_plugin($key) {
    if (!isset(CATALOG[$key]) || !current_user_can('install_plugins') || !current_user_can('update_plugins')) {
        return error_message('Keine Berechtigung oder unbekanntes Plugin.');
    }
    foreach (plugin_files($key) as $file) {
        if (installed_version($file)) return error_message('Dieses Plugin ist bereits installiert (auch unter dem bisherigen technischen Namen). Verwende die Updatefunktion.');
    }
    $item = releases($key, channel($key));
    if (is_wp_error($item)) return $item;
    require_once ABSPATH.'wp-admin/includes/class-wp-upgrader.php';
    $skin = new \Automatic_Upgrader_Skin();
    $upgrader = new \Plugin_Upgrader($skin);
    $result = $upgrader->install(package_url($item));
    if (is_wp_error($result)) return $result;
    if (!$result) return error_message('WordPress konnte das Plugin nicht installieren. Prüfe Dateirechte und verfügbaren Speicherplatz.');
    delete_site_transient('update_plugins');
    wp_update_plugins();
    return true;
}
function settings_url() { return admin_url('options-general.php?page=wanderdu-updater'); }
add_action('admin_menu',function(){
    add_options_page('SweetChaos Updater','SweetChaos Updater','manage_options','wanderdu-updater',__NAMESPACE__.'\\settings');
});
function settings() {
    if (!current_user_can('manage_options') || !current_user_can('update_plugins')) return;
    echo '<div class="wrap sweetchaos-updater"><h1>SweetChaos · Plugin-Verwaltung</h1>';
    if (!supported() || !is_ssl()) {
        echo '<div class="notice notice-error"><p>Der Updater benötigt eine WordPress-Einzelinstallation über HTTPS.</p></div></div>';
        return;
    }
    $notice = '';
    if (isset($_POST['wd_action'])) {
        check_admin_referer('wd_updater');
        $action = sanitize_key(wp_unslash($_POST['wd_action']));
        if ($action==='channels' && isset($_POST['wd_channels']) && is_array($_POST['wd_channels'])) {
            $saved=[];
            foreach (CATALOG as $plugin_key=>$plugin_data) {
                $value=isset($_POST['wd_channels'][$plugin_key]) ? sanitize_key(wp_unslash($_POST['wd_channels'][$plugin_key])) : 'stable';
                $saved[$plugin_key]=$value==='dev'?'dev':'stable';
            }
            update_option(CHANNELS,$saved,false);
            $notice='Update-Kanäle gespeichert.';
        }
        if ($action==='remove') {
            delete_option(SECRET);
            $notice='Gespeicherter Token wurde entfernt.';
        } elseif ($action==='save') {
            if (!defined('WANDERDU_GITHUB_TOKEN') && !empty($_POST['wd_token']) && is_string($_POST['wd_token'])) {
                $value=trim(wp_unslash($_POST['wd_token']));
                if (preg_match('/^github_pat_[A-Za-z0-9_]+$/D',$value)) {
                    update_option(SECRET,$value,false);
                    $notice='Token gespeichert.';
                } else $notice='Tokenformat nicht erkannt. Verwende einen Fine-grained Personal Access Token.';
            }
        } elseif ($action==='install') {
            $selected=isset($_POST['wd_plugins']) && is_array($_POST['wd_plugins']) ? array_map('sanitize_key',wp_unslash($_POST['wd_plugins'])) : [];
            $selected=array_values(array_unique(array_intersect($selected,array_keys(CATALOG))));
            if (!$selected) $notice='Bitte mindestens ein Plugin auswählen.';
            else {
                $done=[]; $failed=[];
                foreach ($selected as $key) {
                    $result=install_plugin($key);
                    if (is_wp_error($result)) $failed[]=CATALOG[$key]['name'].': '.$result->get_error_message();
                    else $done[]=CATALOG[$key]['name'];
                }
                if ($done) $notice='Installiert: '.implode(', ',$done).'.';
                if ($failed) $notice.=($notice?' ':'').'Fehler: '.implode(' · ',$failed);
            }
        }
        delete_site_transient('update_plugins');
        wp_update_plugins();
    }
    if ($notice) echo '<div class="notice notice-info is-dismissible"><p>'.esc_html($notice).'</p></div>';
    // The overview must reflect the independently selected channel of each plugin.
    $items=[];
    $release_errors=[];
    foreach (CATALOG as $key=>$plugin) {
        $item=releases($key,channel($key));
        if (is_wp_error($item)) $release_errors[]=$plugin['name'].': '.$item->get_error_message();
        else $items[$key]=$item;
    }
    if ($release_errors) echo '<div class="notice notice-warning"><p>'.esc_html(implode(' · ',$release_errors)).'</p></div>';
    echo '<style>
    .sweetchaos-updater{max-width:980px}.scu-intro{font-size:14px;color:#50575e;max-width:760px}
    .scu-section{background:#fff;border:1px solid #dcdcde;border-radius:6px;padding:20px 24px;margin:20px 0}
    .scu-section h2{margin-top:0}.scu-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(260px,1fr));gap:14px}
    .scu-plugin{border:1px solid #dcdcde;border-radius:5px;padding:16px;display:flex;flex-direction:column;gap:10px}
    .scu-plugin h3{margin:0}.scu-plugin p{margin:0;color:#50575e;min-height:3em}.scu-meta{font-size:12px;color:#646970}
    .scu-actions{margin-top:auto;display:flex;align-items:center;gap:10px;flex-wrap:wrap}
    .scu-token{width:min(100%,560px)}.scu-muted{color:#646970}.scu-badge{font-size:12px;font-weight:600}
    </style>';
    echo '<section class="scu-section"><h2>Update-Kanäle</h2><p class="scu-muted">Jedes Plugin wird unabhängig aktualisiert. Stable ist die sichere Standardeinstellung; Dev verwendet erfolgreiche Entwicklungspakete.</p><form method="post">';
    wp_nonce_field('wd_updater');
    foreach (CATALOG as $key=>$plugin) {
        $selected=channel($key);
        $item=$items[$key]??null;
        $version=$item?$item['version']:'kein Build verfügbar';
        echo '<p><strong>'.esc_html($plugin['name']).'</strong> · '.esc_html(strtoupper($selected)).' · Verfügbar: '.esc_html($version).' &nbsp; <label>Kanal <select name="wd_channels['.esc_attr($key).']"><option value="stable" '.selected($selected,'stable',false).'>Stable (main)</option><option value="dev" '.selected($selected,'dev',false).'>Dev (develop/sweetch)</option></select></label></p>';
    }
    echo '<p><button class="button button-primary" name="wd_action" value="channels">Kanäle speichern und Updates prüfen</button></p></form></section>';
    echo '<p class="scu-intro">Installiere nur die Plugins, die du auf dieser Website verwenden möchtest. Updates laufen anschließend wie gewohnt über WordPress. Die Auswahl ist jederzeit änderbar.</p>';
    echo '<form method="post">';
    wp_nonce_field('wd_updater');
    echo '<section class="scu-section"><h2>Verfügbare Plugins</h2><p class="scu-muted">Wähle einzelne Plugins oder stelle deine gewünschte Erstausstattung zusammen.</p><div class="scu-grid">';
    $installed=installed_plugins();
    $auto=(array)get_site_option('auto_update_plugins',[]);
    foreach (CATALOG as $key=>$plugin) {
        $actual_file = installed_file($key);
        $is_installed=isset($installed[$actual_file]);
        $active=function_exists('is_plugin_active') ? is_plugin_active($actual_file) : (function_exists('is_plugin_active_for_network') && is_plugin_active_for_network($actual_file));
        $version=$is_installed?($installed[$actual_file]['Version']??''):'';
        $latest=!is_wp_error($items) && isset($items[$key])?$items[$key]['version']:'';
        $update=$is_installed && $latest && version_compare($latest,$version,'>');
        echo '<article class="scu-plugin"><h3>'.esc_html($plugin['name']).'</h3><p>'.esc_html($plugin['description']).'</p>';
        echo '<div class="scu-meta">';
        if (!$is_installed) echo 'Nicht installiert'.($latest?' · Release '.$latest:'');
        else echo 'Installiert · '.esc_html($version).' · '.($active?'Aktiv':'Deaktiviert').($update?' · Update '.$latest.' verfügbar':' · '.(in_array($actual_file,$auto,true)?'Auto-Update an':'Auto-Update aus'));
        echo '</div><div class="scu-actions">';
        if (!$is_installed && current_user_can('install_plugins')) {
            echo '<label><input type="checkbox" name="wd_plugins[]" value="'.esc_attr($key).'"> Für Installation auswählen</label>';
        } elseif ($update) {
            echo '<a class="button" href="'.esc_url(wp_nonce_url(self_admin_url('update.php?action=upgrade-plugin&plugin='.rawurlencode($actual_file)),'upgrade-plugin_'.$actual_file)).'">Update in WordPress öffnen</a>';
        } else echo '<span class="scu-badge">'.($active?'Installiert und aktiv':'Installiert').'</span>';
        echo '</div></article>';
    }
    echo '</div><p><button class="button button-primary" name="wd_action" value="install">Ausgewählte Plugins installieren</button> <span class="scu-muted">Die Installation aktiviert Plugins nicht automatisch.</span></p></section>';
    echo '</form>';
    echo '<form method="post">'; wp_nonce_field('wd_updater');
    echo '<section class="scu-section"><h2>Repository-Zugang</h2>';
    if (defined('WANDERDU_GITHUB_TOKEN')) {
        echo '<p>Ein Token ist über <code>WANDERDU_GITHUB_TOKEN</code> in der <code>wp-config.php</code> konfiguriert. Diese Einstellung hat Vorrang.</p>';
    } else {
        echo '<p>Das Repository ist derzeit öffentlich. Für den Zugriff ist kein Token erforderlich. Wenn du es auf privat umstellst, benötigt der Updater einen GitHub-Lesetoken.</p>';
        echo '<details><summary><strong>So erstellst du den benötigten Token</strong></summary><ol><li>Öffne GitHub unter <a href="https://github.com/settings/personal-access-tokens/new" target="_blank" rel="noopener noreferrer">Fine-grained personal access tokens</a>.</li><li>Wähle als Resource owner <code>MartinaEchtenbruck</code>.</li><li>Wähle „Only select repositories“ und dann <code>WordPress-Plugins</code>.</li><li>Unter Repository permissions setze „Contents“ auf „Read-only“. Keine Schreibrechte vergeben.</li><li>Erstelle den Token und füge ihn unten ein. Kopiere ihn nicht in öffentliche Dateien oder Tickets.</li></ol></details>';
        echo '<p><label for="wd-token"><strong>GitHub-Lesetoken</strong></label><br><input class="regular-text scu-token" id="wd-token" type="password" name="wd_token" autocomplete="new-password" placeholder="'.(token()?'Token ist gespeichert – leer lassen, um ihn beizubehalten':'Nur erforderlich, wenn das Repository privat ist').'"></p>';
        echo '<p class="scu-muted">Der Token wird in der WordPress-Datenbank gespeichert und kann dadurch in Datenbank-Backups enthalten sein. Alternativ kannst du ihn als <code>WANDERDU_GITHUB_TOKEN</code> in der <code>wp-config.php</code> hinterlegen. Ein dort gesetzter Token ist vorzuziehen und wird nicht auf dieser Seite angezeigt.</p>';
        if (token()) echo '<p><button class="button" name="wd_action" value="remove">Gespeicherten Token entfernen</button></p>';
        echo '<p><button class="button" name="wd_action" value="save">Zugangsdaten speichern und Verbindung prüfen</button></p>';
    }
    echo '<p class="scu-muted">Repository: <a href="'.esc_url(REPO).'" target="_blank" rel="noopener noreferrer">MartinaEchtenbruck/WordPress-Plugins</a> · Nur stabile, signierte per SHA-256 geprüfte Release-Pakete aus dem fest hinterlegten Repository werden akzeptiert.</p></section>';
    echo '<section class="scu-section"><h2>Updater-Status</h2><p>Version '.esc_html(get_file_data(__FILE__,['Version'=>'Version'])['Version']).' · Letzte Prüfung: '.esc_html(get_option('_transient_timeout_update_plugins')?'WordPress-Prüfung vorgemerkt':'wird durch WordPress verwaltet').'</p><p><a class="button" href="'.esc_url(wp_nonce_url(self_admin_url('update-core.php?force-check=1'),'upgrade-core')).'">WordPress-Updates jetzt prüfen</a></p><p class="scu-muted">Automatische Updates für jedes installierte Plugin steuerst du unter <a href="'.esc_url(admin_url('plugins.php')).'">Plugins → Installierte Plugins</a>.</p></section>';
    echo '</div></form>';
}
// Preserve the token only across this plugin's own upgrade. A normal manual deactivation removes a database-stored token.
register_deactivation_hook(__FILE__,function(){
    if (get_transient('wd_updater_self_upgrade')) delete_transient('wd_updater_self_upgrade');
    else delete_option(SECRET);
    delete_site_transient('update_plugins');
});
add_action('upgrader_process_complete',function($upgrader,$hook_extra){
    $plugins=[];
    if (!empty($hook_extra['plugin'])) $plugins[]=$hook_extra['plugin'];
    if (!empty($hook_extra['plugins']) && is_array($hook_extra['plugins'])) $plugins=array_merge($plugins,$hook_extra['plugins']);
    if (($hook_extra['type']??'')==='plugin' && in_array(SELF_FILE,$plugins,true)) delete_transient('wd_updater_self_upgrade');
},10,2);
