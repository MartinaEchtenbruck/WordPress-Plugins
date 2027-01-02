<?php
namespace SweetChaosStats;
defined('ABSPATH') || exit;

function allowed(){return current_user_can('manage_options');}
function period($days){return in_array((int)$days,[7,30,90,365],true)?(int)$days:30;}
function label($id){return !$id?'Startseite / Blog':(get_the_title($id)?:'Beitrag #'.$id);}

function report($days,$id=-1){
    global $wpdb;
    $today=current_datetime()->setTime(0,0);
    $days=period($days);
    $start=$today->modify('-'.($days-1).' days');
    $from=$start->modify("-$days days");
    $rows=$wpdb->get_results($wpdb->prepare('SELECT * FROM '.table().' WHERE stat_day BETWEEN %s AND %s'.($id>=0?' AND object_id='.(int)$id:'').' ORDER BY stat_day',$from->format('Y-m-d'),$today->format('Y-m-d')),ARRAY_A);
    $zero=array_fill_keys(array_merge(METRICS,['filtered','human_or_unknown']),0);
    $daily=$articles=[];
    $total=$previous=$zero;
    $since=get_option('sweetchaos_stats_since');
    for($d=$start;$d<=$today;$d=$d->modify('+1 day')){
        $day=$d->format('Y-m-d');
        if($day >= $since) $daily[$day]=$zero;
    }
    foreach($rows as $row){
        $key=(int)$row['object_id']; $day=$row['stat_day'];
        $row['filtered']=(int)$row['hits']-(int)$row['bots'];
        $row['human_or_unknown']=$row['filtered'];
        if(!isset($articles[$key])) $articles[$key]=['id'=>$key,'now'=>0,'before'=>0,'edits'=>[]];
        if($day<$start->format('Y-m-d')){
            $articles[$key]['before']+=$row['filtered'];
            foreach($zero as $m=>$v) $previous[$m]+=(int)($row[$m]??0);
            continue;
        }
        if(!isset($daily[$day])) $daily[$day]=$zero;
        foreach($zero as $m=>$v){
            $value=(int)($row[$m]??0);
            $total[$m]+=$value; $daily[$day][$m]+=$value;
        }
        $articles[$key]['now']+=$row['filtered'];
        if(!empty($row['edited'])) $articles[$key]['edits'][]=$day;
    }
    $total['filtered']=$total['hits']-$total['bots'];
    $total['human_or_unknown']=$total['filtered'];
    $previous['filtered']=$previous['hits']-$previous['bots'];
    $previous['human_or_unknown']=$previous['filtered'];
    foreach($daily as &$dayrow){$dayrow['filtered']=$dayrow['hits']-$dayrow['bots'];$dayrow['human_or_unknown']=$dayrow['filtered'];}
    unset($dayrow);
    foreach($articles as &$a) $a['delta']=$a['now']-$a['before'];
    unset($a);
    uasort($articles,function($a,$b){return $b['now']<=>$a['now'];});
    $comparable=$since && $since<=$from->format('Y-m-d');
    return compact('since','days','daily','articles','total','previous','comparable');
}

add_action('rest_api_init',function(){
    register_rest_route('sweetchaos-stats/v1','/daily',[
        'methods'=>'GET','permission_callback'=>__NAMESPACE__.'\allowed',
        'callback'=>function($r){
            $result=report($r['days']??30,isset($r['article'])?absint($r['article']):-1);
            $response=rest_ensure_response($result);
            $response->header('Cache-Control','private, no-store');
            return $response;
        }
    ]);
});

add_action('admin_post_wd_stats_export',function(){
    if(!allowed()) wp_die('Kein Zugriff');
    check_admin_referer('wd_stats_export');
    $r=report($_GET['days']??30,(int)($_GET['article']??-1));
    nocache_headers();
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="sweetchaos-stats.csv"');
    $f=fopen('php://output','w');
    $header=false;
    foreach($r['daily'] as $date=>$v){
        if(!$header){$header=true;fputcsv($f,array_merge(['date'],array_keys($v)),';','"','');}
        fputcsv($f,array_merge([$date],array_values($v)),';','"','');
    }
    fclose($f); exit;
});

function chart($r){
    $data=$r['daily']; if(!$data) return;
    $max=max(1,max(array_column($data,'filtered')));
    $step=560/max(1,count($data)-1); $line=$markers=''; $i=0;
    foreach($data as $date=>$v){
        $x=(int)round(16+$step*$i++); $y=135-(int)round(120*$v['filtered']/$max);
        $line.="$x,$y ";
        if(!empty($v['edited'])) $markers.="<path d='M$x 6V138' stroke='#bc5800' stroke-dasharray='4 3'><title>$date · Überarbeitung</title></path>";
        $markers.="<circle cx='$x' cy='$y' r='3' fill='#006b65'><title>$date · ".$v['filtered']." Aufrufe</title></circle>";
    }
    echo '<svg viewBox="0 0 595 150" style="width:100%" role="img" aria-label="Gefilterte Seitenaufrufe je Tag"><path d="M16 135H576" stroke="#aaa"/><polyline fill="none" stroke="#006b65" stroke-width="2.5" points="'.esc_attr($line).'"/>'.$markers.'</svg>';
    echo '<div style="display:flex;justify-content:space-between"><span>'.esc_html(array_key_first($data)).'</span><span>Maximum '.(int)$max.'</span><span>'.esc_html(array_key_last($data)).'</span></div>';
}
function link_to($id=-1,$days=30){return add_query_arg(['page'=>'wd-stats','article'=>$id,'days'=>$days],admin_url('index.php'));}

add_action('wp_dashboard_setup',function(){
    if(allowed()) wp_add_dashboard_widget('wd_stats','SweetChaos Stats · Gefilterte Aufrufe',function(){
        global $wpdb;
        $all=(int)$wpdb->get_var('SELECT SUM(hits)-SUM(bots) FROM '.table());
        $r=report(30); $values=array_values($r['daily']); $n=count($values);
        echo '<p><b>Heute '.(int)($values[$n-1]['filtered']??0).'</b> · Gestern '.($values[$n-2]['filtered']??'–').' · 30 Tage '.$r['total']['filtered'].' · Gesamt '.$all.'</p>';
        chart($r);
        echo '<p>Bekannte Bots abgezogen. Unbekannte Kennungen werden nicht als sicher menschlich klassifiziert.</p><a href="'.esc_url(link_to()).'">Artikel, Zeiträume und Export →</a>';
    });
});
add_action('admin_menu',function(){add_dashboard_page('SweetChaos Stats','SweetChaos Stats','manage_options','wd-stats',__NAMESPACE__.'\screen');});

function screen(){
    if(!allowed()) return;
    $days=period($_GET['days']??30); $id=max(-1,(int)($_GET['article']??-1));
    $r=report($days,$id); $t=$r['total']; $cmp=$r['comparable'];
    echo '<div class="wrap" style="max-width:1080px"><h1>SweetChaos Stats</h1><h2>'.esc_html($id<0?'Gesamtübersicht':label($id)).'</h2><p>';
    foreach([7,30,90,365] as $n) echo '<a class="button '.($days===$n?'button-primary':'').'" href="'.esc_url(link_to($id,$n)).'">'.$n.' Tage</a> ';
    echo '<a class="button" href="'.esc_url(link_to(-1,$days)).'">Alle Seiten</a> ';
    $url=wp_nonce_url(admin_url("admin-post.php?action=wd_stats_export&article=$id&days=$days"),'wd_stats_export');
    echo '<a class="button" href="'.esc_url($url).'">CSV</a></p><div class="card" style="max-width:none;padding:10px 12px">';
    $cards=[
        ['Ohne erkannte Bots',$t['filtered'],'Keine bestätigten menschlichen Besucher'],
        ['Alle Abrufe',$t['hits'],'Einschließlich erkannter Bots'],
        ['Erkannte Bots',$t['bots'],$t['hits']>0?number_format_i18n(100*$t['bots']/$t['hits'],1).'% aller Abrufe':'Noch keine Abrufe'],
        ['Redaktionelle Änderungen',$t['edited'],'Titel, Auszug oder Inhalt'],
    ];
    echo '<div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(150px,1fr));gap:8px;margin:0">';
    foreach($cards as $card) echo '<div style="min-width:0;padding:7px 10px;border:1px solid #dcdcde;border-radius:4px"><div style="font-size:12px;line-height:1.35;color:#646970">'.esc_html($card[0]).'</div><div style="font-size:21px;line-height:1.2;font-weight:600;margin:3px 0">'.number_format_i18n((int)$card[1]).'</div><div style="font-size:11px;line-height:1.35;color:#646970">'.esc_html(trim($card[2])).'</div></div>';
    echo '</div><p style="font-size:11px;line-height:1.4;color:#646970;margin:8px 0 0">'.$t['hits'].' Abrufe insgesamt · '.($cmp?'Vorzeitraum: '.number_format_i18n($r['previous']['filtered']).' Aufrufe ohne erkannte Bots':'Vorperiodenvergleich erst nach vollständiger Vorlaufzeit verfügbar').'</p>';
    chart($r);
    echo '<p>Seit '.esc_html($r['since']).' · Der aktuelle Tag ist unvollständig. Orange Markierungen zeigen Tage mit redaktionellen Änderungen.</p></div>';
    echo '<h2>Bot-Klassifizierung</h2><p>Die User-Agent-Kennung wird nur während des Requests im Arbeitsspeicher geprüft und nicht gespeichert. Unbekannte Zugriffe bleiben in „Aufrufe ohne erkannte Bots“ enthalten; das sind nicht zwingend menschliche Besucher.</p>';
    echo '<table class="widefat striped"><tbody>';
    foreach(['bot_search'=>'Suchmaschinen-Crawler','bot_seo'=>'SEO-Crawler','bot_social'=>'Social-Media-Crawler','bot_other'=>'Sonstige erkannte Bots','suspected_bots'=>'Verdächtige / fehlende Kennung'] as $m=>$title)
        echo '<tr><td>'.esc_html($title).'</td><td>'.(int)$t[$m].'</td></tr>';
    echo '</tbody></table>';
    if($id<0){
        $posts=$r['articles']; $lists=['Top 10'=>array_slice($posts,0,10)];
        if($cmp){
            usort($posts,function($a,$b){return $b['delta']<=>$a['delta'];});
            foreach([1=>'Größte Zuwächse',-1=>'Größte Rückgänge'] as $sign=>$title)
                $lists[$title]=array_slice(array_filter($sign===1?$posts:array_reverse($posts),function($v)use($sign){return $v['delta']*$sign>0;}),0,5);
        }
        $lists['Alle erfassten Seiten']=$posts;
        foreach($lists as $title=>$list){
            if(!$list) continue;
            echo '<details '.($title==='Alle erfassten Seiten'?'':'open').'><summary style="cursor:pointer;margin:16px 0;font-weight:bold">'.esc_html($title).'</summary><table class="widefat striped"><tr><th>Seite</th><th>Aufrufe ohne erkannte Bots</th><th>Veränderung</th><th>Redaktionelle Änderungen</th><th>Zuletzt bearbeitet</th></tr>';
            foreach($list as $a){
                $edit_count=count($a['edits']);
                $last_edit=$edit_count?end($a['edits']):'–';
                $delta=$cmp?sprintf('%+d',$a['delta']):'–';
                echo '<tr><td><a href="'.esc_url(link_to($a['id'],$days)).'">'.esc_html(label($a['id'])).'</a></td><td>'.number_format_i18n((int)$a['now']).'</td><td>'.esc_html($delta).'</td><td>'.number_format_i18n($edit_count).'</td><td>'.esc_html($last_edit).'</td></tr>';
            }
            echo '</table></details>';
        }
    }
    echo '<details><summary style="margin:16px 0;cursor:pointer">Tageswerte</summary><table class="widefat striped"><tr><th>Tag</th><th>Aufrufe ohne erkannte Bots</th><th>Erkannte Bots</th><th>Bearbeitet</th></tr>';
    foreach(array_reverse($r['daily'],true) as $date=>$v) echo '<tr><td>'.esc_html($date).'</td><td>'.$v['filtered'].'</td><td>'.$v['bots'].'</td><td>'.($v['edited']?'Ja':'–').'</td></tr>';
    echo '</table></details></div>';
}
