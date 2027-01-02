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

add_action('admin_post_wd_stats_articles_export',function(){
    if(!allowed()) wp_die('Kein Zugriff');
    check_admin_referer('wd_stats_articles_export');
    $days=period($_GET['days']??30);
    $search=sanitize_text_field(wp_unslash($_GET['q']??''));
    $sort=sanitize_key($_GET['sort']??'views_desc');
    if(!in_array($sort,['views_desc','views_asc','delta_desc','delta_asc','title_asc','edited_desc'],true)) $sort='views_desc';
    $r=report($days);
    $posts=array_filter($r['articles'],function($a)use($search){return $search==='' || stripos(label($a['id']),$search)!==false;});
    uasort($posts,function($a,$b)use($sort){
        switch($sort){
            case 'views_asc': return $a['now']<=>$b['now'];
            case 'delta_desc': return $b['delta']<=>$a['delta'];
            case 'delta_asc': return $a['delta']<=>$b['delta'];
            case 'title_asc': return strcasecmp(label($a['id']),label($b['id']));
            case 'edited_desc': return count($b['edits'])<=>count($a['edits']);
            default: return $b['now']<=>$a['now'];
        }
    });
    nocache_headers();
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="sweetchaos-stats-artikel.csv"');
    $f=fopen('php://output','w');
    fputcsv($f,['Beitrag','Aufrufe ohne erkannte Bots','Veränderung zum Vorzeitraum','Tage mit redaktionellen Änderungen','Zuletzt bearbeitet'],';','"','');
    foreach($posts as $a){
        $edits=$a['edits']; $last=$edits?$edits[count($edits)-1]:'';
        fputcsv($f,[label($a['id']),$a['now'],$r['comparable']?$a['delta']:'',$edits?count($edits):0,$last],';','"','');
    }
    fclose($f); exit;
});

function chart($r,$metric='filtered',$granularity='daily'){
    $allowed=['filtered'=>'Aufrufe ohne erkannte Bots','hits'=>'Alle Abrufe','bots'=>'Erkannte Bots'];
    if(!isset($allowed[$metric])) $metric='filtered';
    if(!in_array($granularity,['daily','weekly','monthly'],true)) $granularity='daily';
    $source=$r['daily']; if(!$source) return;
    $data=[];
    foreach($source as $date=>$row){
        $key=$date;
        if($granularity==='weekly') $key=(new \DateTimeImmutable($date))->modify('monday this week')->format('Y-m-d');
        elseif($granularity==='monthly') $key=substr($date,0,7);
        if(!isset($data[$key])) $data[$key]=0;
        $data[$key]+=(int)($row[$metric]??0);
    }
    $max=max(1,max($data)); $step=560/max(1,count($data)-1); $line=$markers=''; $i=0;
    foreach($data as $date=>$value){
        $x=(int)round(16+$step*$i++); $y=135-(int)round(120*$value/$max);
        $line.="$x,$y ";
        $markers.="<circle cx='$x' cy='$y' r='3' fill='#006b65'><title>$date · $value</title></circle>";
    }
    echo '<svg viewBox="0 0 595 150" style="width:100%" role="img" aria-label="'.esc_attr($allowed[$metric]).' · '.esc_attr($granularity).'"><path d="M16 135H576" stroke="#aaa"/><polyline fill="none" stroke="#006b65" stroke-width="2.5" points="'.esc_attr($line).'"/>'.$markers.'</svg>';
    echo '<div style="display:flex;justify-content:space-between"><span>'.esc_html(array_key_first($data)).'</span><span>'.esc_html($allowed[$metric]).' · Maximum '.(int)$max.'</span><span>'.esc_html(array_key_last($data)).'</span></div>';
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


function gsc_dashboard_summary($days) {
    global $wpdb;
    if (!function_exists(__NAMESPACE__ . '\\gsc_config') || !function_exists(__NAMESPACE__ . '\\gsc_table')) return;
    $config = gsc_config();
    $property = $config['property'] ?? '';
    if (!$property) return;
    $zone = new \DateTimeZone('America/Los_Angeles');
    $end = (new \DateTimeImmutable('today', $zone))->modify('-3 days')->format('Y-m-d');
    $start = (new \DateTimeImmutable($end, $zone))->modify('-' . (max(1, (int)$days) - 1) . ' days')->format('Y-m-d');
    $table = gsc_table();
    $totals = $wpdb->get_row($wpdb->prepare(
        "SELECT SUM(clicks) clicks, SUM(impressions) impressions, SUM(position*impressions)/NULLIF(SUM(impressions),0) position FROM $table WHERE property=%s AND stat_day BETWEEN %s AND %s AND dimension='page'",
        $property, $start, $end
    ), ARRAY_A);
    $pages = $wpdb->get_results($wpdb->prepare(
        "SELECT dimension_value, SUM(clicks) clicks, SUM(impressions) impressions, SUM(position*impressions)/NULLIF(SUM(impressions),0) position FROM $table WHERE property=%s AND stat_day BETWEEN %s AND %s AND dimension='page' GROUP BY dimension_value ORDER BY clicks DESC LIMIT 10",
        $property, $start, $end
    ), ARRAY_A);
    $queries = $wpdb->get_results($wpdb->prepare(
        "SELECT dimension_value, SUM(clicks) clicks, SUM(impressions) impressions, SUM(position*impressions)/NULLIF(SUM(impressions),0) position FROM $table WHERE property=%s AND stat_day BETWEEN %s AND %s AND dimension='query' GROUP BY dimension_value ORDER BY clicks DESC LIMIT 10",
        $property, $start, $end
    ), ARRAY_A);
    $clicks = (int)($totals['clicks'] ?? 0);
    $impressions = (int)($totals['impressions'] ?? 0);
    echo '<h2>Google Search Console</h2><div class="card" style="max-width:none;padding:12px 16px">';
    echo '<p><strong>Property:</strong> ' . esc_html($property) . ' · ' . esc_html($start) . ' bis ' . esc_html($end) . '</p>';
    echo '<div style="display:flex;gap:24px;flex-wrap:wrap"><span><strong>' . number_format_i18n($clicks) . '</strong> Klicks</span><span><strong>' . number_format_i18n($impressions) . '</strong> Impressionen</span><span><strong>' . ($impressions ? number_format_i18n(100*$clicks/$impressions, 2) . '%' : '–') . '</strong> CTR</span><span><strong>' . (!empty($totals['position']) ? number_format_i18n((float)$totals['position'], 1) : '–') . '</strong> Ø Position*</span></div>';
    foreach (['Landingpages'=>$pages, 'Suchanfragen'=>$queries] as $title=>$rows) {
        echo '<h3>' . esc_html($title) . '</h3>';
        if (!$rows) { echo '<p>Noch keine Daten synchronisiert.</p>'; continue; }
        echo '<table class="widefat striped"><thead><tr><th>' . esc_html($title === 'Landingpages' ? 'URL' : 'Suchanfrage') . '</th><th>Klicks</th><th>Impressionen</th><th>CTR</th><th>Ø Position</th></tr></thead><tbody>';
        foreach ($rows as $row) {
            $impr = (int)$row['impressions'];
            echo '<tr><td>' . esc_html($row['dimension_value']) . '</td><td>' . number_format_i18n((int)$row['clicks']) . '</td><td>' . number_format_i18n($impr) . '</td><td>' . ($impr ? number_format_i18n(100*(int)$row['clicks']/$impr, 2) . '%' : '–') . '</td><td>' . number_format_i18n((float)$row['position'], 1) . '</td></tr>';
        }
        echo '</tbody></table>';
    }
    echo '<p><small>* Die durchschnittliche Position wird impressionsgewichtet aus den gespeicherten Tagesaggregaten berechnet. Die Daten sind von WordPress-Aufrufen getrennt. </small><a href="' . esc_url(admin_url('index.php?page=wd-stats-gsc')) . '">GSC-Verbindung verwalten</a></p></div>';
}

function screen(){
    if(!allowed()) return;
    $days=period($_GET['days']??30); $id=max(-1,(int)($_GET['article']??-1));
    $sort=sanitize_key($_GET['sort']??'views_desc');
    if(!in_array($sort,['views_desc','views_asc','delta_desc','delta_asc','title_asc','edited_desc'],true)) $sort='views_desc';
    $search=sanitize_text_field(wp_unslash($_GET['q']??''));
    $metric=sanitize_key($_GET['metric']??'filtered');
    if(!in_array($metric,['filtered','hits','bots'],true)) $metric='filtered';
    $granularity=sanitize_key($_GET['granularity']??'daily');
    if(!in_array($granularity,['daily','weekly','monthly'],true)) $granularity='daily';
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
    echo '<form method="get" style="display:flex;gap:8px;align-items:center;flex-wrap:wrap;margin:12px 0">';
    echo '<input type="hidden" name="page" value="wd-stats"><input type="hidden" name="days" value="'.(int)$days.'"><input type="hidden" name="article" value="'.(int)$id.'">';
    echo '<label>Verlauf <select name="metric">';
    foreach(['filtered'=>'Aufrufe ohne erkannte Bots','hits'=>'Alle Abrufe','bots'=>'Erkannte Bots'] as $value=>$label_text){
        echo '<option value="'.esc_attr($value).'"'.selected($metric,$value,false).'>'.esc_html($label_text).'</option>';
    }
    echo '</select></label><label>Auflösung <select name="granularity">';
    foreach(['daily'=>'Täglich','weekly'=>'Wöchentlich','monthly'=>'Monatlich'] as $value=>$label_text){
        echo '<option value="'.esc_attr($value).'"'.selected($granularity,$value,false).'>'.esc_html($label_text).'</option>';
    }
    echo '</select></label><button class="button">Verlauf anzeigen</button></form>';
    chart($r,$metric,$granularity);
    echo '<p>Seit '.esc_html($r['since']).' · Der aktuelle Tag ist unvollständig. Wochen- und Monatswerte werden aus den Tageswerten aggregiert.</p></div>';
    echo '<h2>Bot-Klassifizierung</h2><p>Die User-Agent-Kennung wird nur während des Requests im Arbeitsspeicher geprüft und nicht gespeichert. Unbekannte Zugriffe bleiben in „Aufrufe ohne erkannte Bots“ enthalten; das sind nicht zwingend menschliche Besucher.</p>';
    echo '<table class="widefat striped"><tbody>';
    foreach(['bot_search'=>'Suchmaschinen-Crawler','bot_seo'=>'SEO-Crawler','bot_social'=>'Social-Media-Crawler','bot_other'=>'Sonstige erkannte Bots','suspected_bots'=>'Verdächtige / fehlende Kennung'] as $m=>$title)
        echo '<tr><td>'.esc_html($title).'</td><td>'.(int)$t[$m].'</td></tr>';
    echo '</tbody></table>';
    if($id<0){
        $posts=$r['articles'];
        $posts=array_filter($posts,function($a)use($search){return $search==='' || stripos(label($a['id']),$search)!==false;});
        $top=$posts; uasort($top,function($a,$b){return $b['now']<=>$a['now'];});
        $lists=['Top 10'=>array_slice($top,0,10)];
        if($cmp){
            $growth=$posts; uasort($growth,function($a,$b){return $b['delta']<=>$a['delta'];});
            $declines=$posts; uasort($declines,function($a,$b){return $a['delta']<=>$b['delta'];});
            $lists['Größte Zuwächse']=array_slice(array_filter($growth,function($v){return $v['delta']>0;}),0,5);
            $lists['Größte Rückgänge']=array_slice(array_filter($declines,function($v){return $v['delta']<0;}),0,5);
        }
        $all=$posts;
        uasort($all,function($a,$b)use($sort){
            switch($sort){
                case 'views_asc': return $a['now']<=>$b['now'];
                case 'delta_desc': return $b['delta']<=>$a['delta'];
                case 'delta_asc': return $a['delta']<=>$b['delta'];
                case 'title_asc': return strcasecmp(label($a['id']),label($b['id']));
                case 'edited_desc': return count($b['edits'])<=>count($a['edits']);
                default: return $b['now']<=>$a['now'];
            }
        });
        $lists['Alle erfassten Seiten']=$all;
        foreach($lists as $title=>$list){
            if(!$list) continue;
            echo '<details '.($title==='Alle erfassten Seiten'?'':'open').'><summary style="cursor:pointer;margin:16px 0;font-weight:bold">'.esc_html($title).'</summary>';
            if($title==='Alle erfassten Seiten'){
                echo '<form method="get" style="display:flex;gap:8px;align-items:center;flex-wrap:wrap;margin:8px 0"><input type="hidden" name="page" value="wd-stats"><input type="hidden" name="days" value="'.(int)$days.'"><input type="hidden" name="article" value="'.(int)$id.'"><label>Seite suchen <input type="search" name="q" value="'.esc_attr($search).'" placeholder="Titel enthält …"></label><label>Sortieren <select name="sort"><option value="views_desc" '.selected($sort,'views_desc',false).'>Meiste Aufrufe</option><option value="views_asc" '.selected($sort,'views_asc',false).'>Wenigste Aufrufe</option><option value="delta_desc" '.selected($sort,'delta_desc',false).'>Stärkster Zuwachs</option><option value="delta_asc" '.selected($sort,'delta_asc',false).'>Stärkster Rückgang</option><option value="title_asc" '.selected($sort,'title_asc',false).'>Titel A–Z</option><option value="edited_desc" '.selected($sort,'edited_desc',false).'>Meiste Änderungstage</option></select></label><button class="button">Anwenden</button> <a class="button" href="'.esc_url(link_to($id,$days)).'">Zurücksetzen</a></form>';
                $article_csv=wp_nonce_url(admin_url('admin-post.php?action=wd_stats_articles_export&days='.$days.'&sort='.rawurlencode($sort).'&q='.rawurlencode($search)),'wd_stats_articles_export');
                echo '<p>'.count($list).' passende Seiten · <a class="button" href="'.esc_url($article_csv).'">Gefilterte Artikelliste als CSV</a></p>';
            }
            echo '<table class="widefat striped"><tr><th>Seite</th><th>Aufrufe ohne erkannte Bots</th><th>Veränderung</th><th>Tage mit redaktionellen Änderungen</th><th>Zuletzt bearbeitet</th></tr>';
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
    if (function_exists(__NAMESPACE__ . '\\gsc_config')) gsc_dashboard_summary($days);
}
