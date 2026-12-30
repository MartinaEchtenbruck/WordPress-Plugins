<?php
/**
 * Plugin Name: Wander Dude Stats
 * Description: Lokale Tagesstatistik mit optionaler Lesemessung.
 * Version: 1.0.2
 * Requires PHP: 7.4
 * Requires at least: 6.2
 * License: GPL-2.0-or-later
 * Update URI: https://github.com/MartinaEchtenbruck/WordPress-Plugins/tree/main/plugins/wanderdu-stats
 */
namespace WanderduStats;
defined('ABSPATH') || exit;
const METRICS = ['hits','bots','views','firsts','unique_posts','twice','frequent','interested','engaged','endread','maps','topos','excess','edited'];
function table() {
    global $wpdb;
    return $wpdb->prefix.'wanderdu_stats';
}
register_activation_hook(__FILE__,function(){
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
    add_option('wd_stats_since',current_time('Y-m-d'));
});
function count_events($id,$fields){
    global $wpdb;
    $fields=array_values(array_intersect(METRICS,$fields));
    if (!$fields) return false;
    $changes=implode(',',array_map(function($m){return "$m=$m+1";},$fields));
    $sql='INSERT INTO '.table().' (stat_day,object_id,'.implode(',',$fields).') VALUES (%s,%d'.str_repeat(',1',count($fields)).') ON DUPLICATE KEY UPDATE '.$changes;
    return false!==$wpdb->query($wpdb->prepare($sql,current_time('Y-m-d'),$id));
}
function bot(){
    $ua=$_SERVER['HTTP_USER_AGENT']??'';
    return !$ua || preg_match('~bot|spider|crawler|slurp|bingpreview|facebookexternalhit|previewbot|headless|lighthouse|curl/|wget/|python-requests|googleother|mediapartners-google|applebot|chatgpt-user|whatsapp|uptimerobot~i',$ua);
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
    $robot=bot();
    count_events($id,$robot?['hits','bots']:['hits']);
    if ($robot || !get_option('wd_stats_optin')) return;
    $config=['url'=>admin_url('admin-ajax.php','relative'),'id'=>$id,'token'=>wp_create_nonce('wd_event_'.$id),'privacy'=>is_privacy_policy(),'expiry'=>current_datetime()->modify('tomorrow midnight')->getTimestamp()];
    echo '<div id="wd-measure" style="text-align:center;padding:12px" data-config="'.esc_attr(wp_json_encode($config)).'">
    <button type="button" id="wd-settings">Statistik-Einstellungen</button>
    <dialog aria-labelledby="wd-heading" style="max-width:min(90vw,460px);box-sizing:border-box;text-align:left;background:white;color:#222;padding:24px;border:1px solid #888">
    <h2 id="wd-heading">Freiwillige Lesestatistik</h2>
    <p>Wir zählen Seitenabrufe auf dem Server. Mit deiner Zustimmung messen wir zusätzlich sichtbare Lesezeit, Scrolltiefe, wiederholte Aufrufe und Klicks auf Karten und Topos. WordPress erhält Zählsignale ohne Besucher-ID.</p>
    <p>Deine Wahl und Tageszähler pro Artikel liegen bis zum Tageswechsel in einem eigenen Cookie. Widerruf jederzeit über Statistik-Einstellungen. Bereits gezählte Summen bleiben bestehen.</p>
    <p><a href="'.esc_url(get_privacy_policy_url()?:home_url('/datenschutz/')).'">Datenschutz</a></p>
    <div style="display:flex;gap:12px;flex-wrap:wrap"><button type="button" id="wd-no">Ablehnen</button><button type="button" id="wd-yes">Zustimmen</button></div>
    </dialog><span role="status"></span></div>';
    echo '<script defer src="'.esc_url(plugins_url('stats.js',__FILE__)).'?v=1.0.2"></script>';
},15);
add_action('wp_ajax_nopriv_wd_stats',function(){
    if (($_SERVER['REQUEST_METHOD']??'')!=='POST' || !get_option('wd_stats_optin') || bot() ||
        ($_SERVER['HTTP_SEC_FETCH_SITE']??'same-origin')!=='same-origin') wp_die('', '', ['response'=>403]);
    $id=isset($_POST['article']) && is_string($_POST['article']) && ctype_digit($_POST['article'])?(int)$_POST['article']:-1;
    if ($id!==0 && !available($id)) wp_send_json_error(null,400);
    check_ajax_referer('wd_event_'.$id,'token');
    $event=$_POST['metric']??'';
    if (!in_array($event,['views','interested','engaged','endread','maps','topos','excess'],true)) wp_send_json_error(null,400);
    $fields=[$event];
    if ($event==='views'){
        $milestone=['1'=>'firsts','2'=>'twice','5'=>'frequent'];
        $n=(int)($_POST['n']??0);
        if (isset($milestone[$n])) $fields[]=$milestone[$n];
        if (($_POST['newpage']??'')==='1') $fields[]='unique_posts';
    }
    if (!count_events($id,$fields)) wp_send_json_error(null,500);
    wp_send_json_success();
});
require_once __DIR__.'/admin.php';
