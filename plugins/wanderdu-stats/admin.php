<?php
namespace WanderduStats;
defined('ABSPATH') || exit;
function allowed(){return current_user_can('manage_options');}
function period($days){
    return in_array((int)$days,[7,30,90,365],true)?(int)$days:30;
}
function label($id){
    return !$id?'Startseite / Blog':(get_the_title($id)?:'Beitrag #'.$id);
}
function report($days,$id=-1){
    global $wpdb;
    $today=current_datetime()->setTime(0,0);
    $days=period($days);
    $start=$today->modify('-'.($days-1).' days');
    $from=$start->modify("-$days days");
    $rows=$wpdb->get_results($wpdb->prepare('SELECT * FROM '.table().' WHERE stat_day BETWEEN %s AND %s'.($id>=0?' AND object_id='.(int)$id:'').' ORDER BY stat_day',$from->format('Y-m-d'),$today->format('Y-m-d')),ARRAY_A);
    $zero=array_fill_keys(array_merge(METRICS,['filtered']),0);
    $daily=$articles=[];
    $total=$previous=$zero;
    $since=get_option('wd_stats_since');
    for ($d=$start;$d<=$today;$d=$d->modify('+1 day')){
        $day=$d->format('Y-m-d');
        if ($day >= $since) $daily[$day]=$zero;
    }
    foreach ($rows as $row){
        $key=(int)$row['object_id'];
        $day=$row['stat_day'];
        $row['filtered']=$row['hits']-$row['bots'];
        if (!isset($articles[$key])) $articles[$key]=['id'=>$key,'now'=>0,'before'=>0,'edits'=>[]];
        if ($day < $start->format('Y-m-d')){
            $articles[$key]['before']+=$row['filtered'];
            foreach ($zero as $m=>$v) $previous[$m]+=(int)$row[$m];
            continue;
        }
        if (!isset($daily[$day])) $daily[$day]=$zero;
        foreach ($zero as $m=>$v){
            $total[$m]+=(int)$row[$m];
            $daily[$day][$m]+=(int)$row[$m];
        }
        $articles[$key]['now']+=$row['filtered'];
        if ($row['edited']) $articles[$key]['edits'][]=$day;
    }
    foreach ($articles as &$a) $a['delta']=$a['now']-$a['before'];
    unset($a);
    uasort($articles,function($a,$b){return $b['now']<=>$a['now'];});
    $comparable=$since && $since<$from->format('Y-m-d');
    return compact('since','days','daily','articles','total','previous','comparable');
}
add_action('rest_api_init',function(){
    register_rest_route('wanderdu-stats/v1','/daily',[
        'methods'=>'GET','permission_callback'=>__NAMESPACE__.'\\allowed',
        'callback'=>function($r){
            $result=report($r['days']??30,isset($r['article'])?absint($r['article']):-1);
            $response=rest_ensure_response($result);
            $response->header('Cache-Control','private, no-store');
            return $response;
        }
    ]);
});
add_action('admin_post_wd_stats_export',function(){
    if (!allowed()) wp_die('Kein Zugriff');
    check_admin_referer('wd_stats_export');
    $r=report($_GET['days']??30,(int)($_GET['article']??-1));
    nocache_headers();
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="wanderdu-stats.csv"');
    $f=fopen('php://output','w');
    foreach ($r['daily'] as $date=>$v){
        if (!isset($header)){
            $header=true;
            fputcsv($f,array_merge(['date'],array_keys($v)),';','"','');
        }
        fputcsv($f,array_merge([$date],array_values($v)),';','"','');
    }
    fclose($f);
    exit;
});
add_action('admin_post_wd_stats_toggle',function(){
    if (!allowed()) wp_die('Kein Zugriff');
    check_admin_referer('wd_stats_toggle');
    update_option('wd_stats_optin',isset($_POST['enabled'])?1:0);
    wp_safe_redirect(admin_url('index.php?page=wd-stats'));
    exit;
});
function chart($r){
    $data=$r['daily'];
    if (!$data) return;
    $max=max(1,max(array_column($data,'filtered')));
    $step=560/max(1,count($data)-1);
    $line=$markers='';
    $i=0;
    foreach ($data as $date=>$v){
        $x=(int)round(16+$step*$i++);
        $y=135-(int)round(120*$v['filtered']/$max);
        $line.="$x,$y ";
        if ($v['edited']) $markers.="<path d='M$x 6V138' stroke='#bc5800' stroke-dasharray='4 3'><title>$date · Überarbeitung</title></path>";
        $markers.="<circle cx='$x' cy='$y' r='3' fill='#006b65'><title>$date · ".$v['filtered']." Aufrufe</title></circle>";
    }
    echo '<svg viewBox="0 0 595 150" style="width:100%" role="img" aria-label="Gefilterte Seitenaufrufe je Tag"><path d="M16 135H576" stroke="#aaa"/><polyline fill="none" stroke="#006b65" stroke-width="2.5" points="'.esc_attr($line).'"/>'.$markers.'</svg>';
    echo '<div style="display:flex;justify-content:space-between"><span>'.esc_html(array_key_first($data)).'</span><span>Maximum '.(int)$max.'</span><span>'.esc_html(array_key_last($data)).'</span></div>';
}
function link_to($id=-1,$days=30){
    return add_query_arg(['page'=>'wd-stats','article'=>$id,'days'=>$days],admin_url('index.php'));
}
add_action('wp_dashboard_setup',function(){
    if (allowed()) wp_add_dashboard_widget('wd_stats','Wander Dude · Gefilterte Aufrufe',function(){
        global $wpdb;
        $all=(int)$wpdb->get_var('SELECT SUM(hits)-SUM(bots) FROM '.table());
        $r=report(30);
        $values=array_values($r['daily']);
        $n=count($values);
        echo '<p><b>Heute '.(int)($values[$n-1]['filtered']??0).'</b> · Gestern '.($values[$n-2]['filtered']??'–').' · 30 Tage '.$r['total']['filtered'].' · Gesamt '.$all.'</p>';
        chart($r);
        echo '<p>Bekannte Bots abgezogen. Heute läuft noch.</p><a href="'.esc_url(link_to()).'">Artikel, Zeiträume und Export →</a>';
    });
});
add_action('admin_menu',function(){
    add_dashboard_page('Wander Dude Stats','Wander Dude Stats','manage_options','wd-stats',__NAMESPACE__.'\\screen');
});
function screen(){
    if (!allowed()) return;
    $days=period($_GET['days']??30);
    $id=max(-1,(int)($_GET['article']??-1));
    $r=report($days,$id);
    $t=$r['total'];
    $cmp=$r['comparable'];
    echo '<div class="wrap" style="max-width:1080px"><h1>Wander Dude Stats</h1><h2>'.esc_html($id<0?'Gesamtübersicht':label($id)).'</h2><p>';
    foreach ([7,30,90,365] as $n) echo '<a class="button '.($days===$n?'button-primary':'').'" href="'.esc_url(link_to($id,$n)).'">'.$n.' Tage</a> ';
    echo '<a class="button" href="'.esc_url(link_to(-1,$days)).'">Alle Seiten</a> ';
    $url=wp_nonce_url(admin_url("admin-post.php?action=wd_stats_export&article=$id&days=$days"),'wd_stats_export');
    echo '<a class="button" href="'.esc_url($url).'">CSV</a></p><div class="card" style="max-width:none"><h2>'.$t['filtered'].' gefilterte Aufrufe</h2>';
    echo '<p>'.$t['hits'].' Abrufe insgesamt · '.$t['bots'].' erkannte Bots · '.($cmp?'Vorzeitraum '.$r['previous']['filtered']:'Vorzeitraum noch unvollständig').'</p>';
    chart($r);
    echo '<p>Seit '.esc_html($r['since']).' · Heute noch unvollständig · Orange zeigt Änderungen an Titel, Auszug oder Text. Botfilter sind Schätzungen.</p></div>';
    echo '<h2>Freiwillige Stichprobe</h2><p>Nur Aufrufe mit Zustimmung ab 3 sichtbaren Sekunden. Tageswerte über mehrere Tage addiert. Wiederholungen sind enthalten.</p>';
    $metrics=['views'=>'Bestätigte Aufrufe','unique_posts'=>'Erstaufrufe je Seite und Tag','interested'=>'Ab 15 Sekunden','engaged'=>'30 Sekunden und halbe Seite','endread'=>'60 Sekunden und Ende sichtbar','maps'=>'Kartenklicks','topos'=>'Topo-Klicks','excess'=>'Häufigkeitsfilter'];
    if ($id<0 && $t['firsts']) echo '<p>'.esc_html(number_format_i18n($t['views']/$t['firsts'],2)).' bestätigte Aufrufe je Browser-Tag</p>';
    if ($id<0) $metrics+=['firsts'=>'Browser-Tage','twice'=>'Davon mindestens 2 Aufrufe','frequent'=>'Davon mindestens 5 Aufrufe'];
    echo '<table class="widefat striped"><tbody>';
    foreach ($metrics as $m=>$title) echo '<tr><td>'.esc_html($title).'</td><td>'.$t[$m].'</td></tr>';
    echo '</tbody></table>';
    if ($id<0){
        $posts=$r['articles'];
        $lists=['Top 10'=>array_slice($posts,0,10)];
        if ($cmp){
            usort($posts,function($a,$b){return $b['delta']<=>$a['delta'];});
            foreach ([1=>'Größte Zuwächse',-1=>'Größte Rückgänge'] as $sign=>$title)
                $lists[$title]=array_slice(array_filter($sign===1?$posts:array_reverse($posts),function($v)use($sign){return $v['delta']*$sign>0;}),0,5);
        }
        $lists['Alle erfassten Seiten']=$posts;
        foreach ($lists as $title=>$list){
            if (!$list) continue;
            echo '<details '.($title==='Alle erfassten Seiten'?'':'open').'><summary style="cursor:pointer;margin:16px 0;font-weight:bold">'.esc_html($title).'</summary><table class="widefat striped"><tr><th>Seite</th><th>Aufrufe</th><th>Änderung</th></tr>';
            foreach ($list as $a) echo '<tr><td><a href="'.esc_url(link_to($a['id'],$days)).'">'.esc_html(label($a['id'])).'</a></td><td>'.$a['now'].'</td><td>'.($cmp?sprintf('%+d',$a['delta']):'–').'</td></tr>';
            echo '</table></details>';
        }
    }
    echo '<details><summary style="margin:16px 0;cursor:pointer">Tageswerte</summary><table class="widefat striped"><tr><th>Tag</th><th>Gefiltert</th><th>Bestätigt</th><th>Bearbeitet</th></tr>';
    foreach (array_reverse($r['daily'],true) as $date=>$v) echo '<tr><td>'.esc_html($date).'</td><td>'.$v['filtered'].'</td><td>'.$v['views'].'</td><td>'.($v['edited']?'Ja':'–').'</td></tr>';
    echo '</table></details><form method="post" action="'.esc_url(admin_url('admin-post.php')).'"><h2>Einstellungen</h2>';
    wp_nonce_field('wd_stats_toggle');
    echo '<input type="hidden" name="action" value="wd_stats_toggle"><label><input type="checkbox" name="enabled" '.checked(get_option('wd_stats_optin'),1,false).'> Freiwillige Lesestatistik mit Einwilligungsdialog anbieten</label><p>Vorher Datenschutztext ergänzen und vollständigen Seiten-Cache ausschließen.</p>';
    echo '<button type="submit" class="button button-primary">Speichern</button>';
    echo '</form></div>';
}
