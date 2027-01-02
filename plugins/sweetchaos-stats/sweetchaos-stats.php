<?php
/**
 * Plugin Name: SweetChaos Stats
 * Description: Lokale, datensparsame Tagesstatistik mit Bot-Klassifizierung.
 * Version: 1.0.2
 * Requires PHP: 7.4
 * Requires at least: 6.2
 * License: GPL-2.0-or-later
 * Update URI: https://github.com/MartinaEchtenbruck/WordPress-Plugins/tree/main/plugins/sweetchaos-stats
 */
namespace SweetChaosStats;
defined('ABSPATH') || exit;

const METRICS = ['hits','bots','bot_search','bot_seo','bot_social','bot_other','suspected_bots','edited'];

function table() {
    global $wpdb;
    return $wpdb->prefix.'sweetchaos_stats';
}

function install_schema(){
    global $wpdb;
    require_once ABSPATH.'wp-admin/includes/upgrade.php';
    $cols = implode(",\n",array_map(function($m){return "$m bigint unsigned NOT NULL DEFAULT 0";},METRICS));
    dbDelta("CREATE TABLE ".table()." (
        stat_day date NOT NULL,
        object_id bigint unsigned NOT NULL,
        $cols,
        PRIMARY KEY  (stat_day,object_id),
        KEY article (object_id,stat_day)
    ) ".$wpdb->get_charset_collate().";");
    if ($wpdb->get_var("SHOW TABLES LIKE '".$wpdb->esc_like(table())."'") !== table()) {
        wp_die('Statistiktabelle konnte nicht angelegt werden.');
    }
    add_option('sweetchaos_stats_since',current_time('Y-m-d'));
    update_option('sweetchaos_stats_schema_version','2');
}
register_activation_hook(__FILE__,__NAMESPACE__.'\install_schema');
add_action('plugins_loaded',function(){
    if(get_option('sweetchaos_stats_schema_version')!=='2') install_schema();
});

function count_events($id,$fields){
    global $wpdb;
    $fields=array_values(array_intersect(METRICS,$fields));
    if (!$fields) return false;
    $changes=implode(',',array_map(function($m){return "$m=$m+1";},$fields));
    $sql='INSERT INTO '.table().' (stat_day,object_id,'.implode(',',$fields).') VALUES (%s,%d'.str_repeat(',1',count($fields)).') ON DUPLICATE KEY UPDATE '.$changes;
    return false!==$wpdb->query($wpdb->prepare($sql,current_time('Y-m-d'),$id));
}

/**
 * Classify the request's User-Agent in memory only. Never persist the string.
 * Unknown or missing identifiers are not asserted to be human.
 */
function bot_category(){
    $ua = isset($_SERVER['HTTP_USER_AGENT']) ? strtolower((string) $_SERVER['HTTP_USER_AGENT']) : '';
    if ('' === trim($ua)) return 'suspected_bots';
    if (preg_match('~googlebot|bingbot|duckduckbot|baiduspider|yandexbot|applebot|slurp|googleother|mediapartners-google~i',$ua)) return 'bot_search';
    if (preg_match('~ahrefsbot|semrushbot|mj12bot|dotbot|rogerbot|screaming frog|screamingfrog|siteauditbot|serpstatbot~i',$ua)) return 'bot_seo';
    if (preg_match('~facebookexternalhit|facebot|twitterbot|pinterestbot|linkedinbot|slackbot|telegrambot|whatsapp|discordbot~i',$ua)) return 'bot_social';
    if (preg_match('~bot|spider|crawler|previewbot|headless|lighthouse|curl/|wget/|python-requests|uptimerobot|monitoring~i',$ua)) return 'bot_other';
    return '';
}

function available($id){
    $p=get_post($id);
    return $id>0 && $p && in_array($p->post_type,['post','page'],true) && $p->post_status==='publish' && !$p->post_password;
}

add_action('post_updated',function($id,$after,$before){
    if (available($id) && $before->post_status==='publish' &&
        ($before->post_content!==$after->post_content || $before->post_title!==$after->post_title || $before->post_excerpt!==$after->post_excerpt)){
        count_events($id,['edited']);
    }
},10,3);

add_action('wp_footer',function(){
    static $done=false;
    if ($done || is_user_logged_in() || is_preview() || is_feed() || is_embed() || is_404() ||
        ($_SERVER['REQUEST_METHOD']??'')!=='GET' || !empty($_SERVER['HTTP_X_MOZ']) ||
        stripos(($_SERVER['HTTP_SEC_PURPOSE']??'').($_SERVER['HTTP_PURPOSE']??''),'prefetch')!==false) return;
    $done=true;
    if (is_home() || is_front_page()) $id=0;
    elseif (is_singular(['post','page']) && available(get_queried_object_id())) $id=get_queried_object_id();
    else return;
    $category=bot_category();
    $fields=['hits'];
    if ($category) $fields=array_merge($fields,['bots',$category]);
    count_events($id,$fields);
},15);

require_once __DIR__.'/admin.php';
require_once __DIR__.'/includes/abilities.php';

require_once __DIR__.'/includes/gsc.php';
