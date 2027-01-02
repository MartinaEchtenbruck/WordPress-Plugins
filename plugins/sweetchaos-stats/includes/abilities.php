<?php
/**
 * Read-only WordPress Abilities API for aggregated site statistics.
 */
namespace SweetChaosStats;
defined('ABSPATH') || exit;

function register_ability_category(){
    if(!function_exists('wp_register_ability_category')) return;
    wp_register_ability_category('sweetchaos-stats',[
        'label'=>__('SweetChaos Stats','sweetchaos-stats'),
        'description'=>__('Read aggregated, non-user-specific WordPress traffic statistics.','sweetchaos-stats'),
    ]);
}
add_action('wp_abilities_api_categories_init',__NAMESPACE__.'\register_ability_category');

function register_abilities(){
    if(!function_exists('wp_register_ability')) return;
    wp_register_ability('sweetchaos-stats/get-report',[
        'label'=>__('Get aggregated statistics report','sweetchaos-stats'),
        'description'=>__('Returns daily aggregate page and bot counts for the site or one public post/page. No visitor-level records, IP addresses, cookies or user identifiers are collected. Requires manage_options.','sweetchaos-stats'),
        'category'=>'sweetchaos-stats',
        'input_schema'=>[
            'type'=>'object',
            'properties'=>[
                'days'=>['type'=>'integer','enum'=>[7,30,90,365],'default'=>30],
                'article'=>['type'=>'integer','minimum'=>0,'description'=>'Optional public post/page ID. Omit for the whole site.'],
            ],
            'additionalProperties'=>false,
        ],
        'output_schema'=>[
            'type'=>'object',
            'properties'=>[
                'since'=>['type'=>'string'],
                'days'=>['type'=>'integer'],
                'daily'=>['type'=>'object'],
                'articles'=>['type'=>'object'],
                'total'=>['type'=>'object'],
                'previous'=>['type'=>'object'],
                'comparable'=>['type'=>'boolean'],
            ],
            'required'=>['since','days','daily','articles','total','previous','comparable'],
            'additionalProperties'=>false,
        ],
        'execute_callback'=>__NAMESPACE__.'\get_report_ability',
        'permission_callback'=>'__return_true',
        'required_capabilities'=>['manage_options'],
        'meta'=>['public'=>true,'annotations'=>['readonly'=>true,'destructive'=>false,'idempotent'=>true]],
    ]);
    wp_register_ability('sweetchaos-stats/get-gsc-report',[
        'label'=>__('Get Google Search Console report','sweetchaos-stats'),
        'description'=>__('Returns aggregated Google Search Console clicks, impressions, CTR and average position grouped by landing page or query. Requires manage_options.','sweetchaos-stats'),
        'category'=>'sweetchaos-stats',
        'input_schema'=>[
            'type'=>'object',
            'properties'=>[
                'dimension'=>['type'=>'string','enum'=>['page','query'],'default'=>'page'],
                'days'=>['type'=>'integer','enum'=>[7,30,90,365],'default'=>30],
                'limit'=>['type'=>'integer','minimum'=>1,'maximum'=>100,'default'=>50],
            ],
            'additionalProperties'=>false,
        ],
        'output_schema'=>[
            'type'=>'object',
            'properties'=>[
                'property'=>['type'=>'string'],'dimension'=>['type'=>'string'],'since'=>['type'=>'string'],'until'=>['type'=>'string'],
                'days'=>['type'=>'integer'],'total'=>['type'=>'object'],'rows'=>['type'=>'array','items'=>['type'=>'object']],
                'returned'=>['type'=>'integer'],'limit'=>['type'=>'integer'],
            ],
            'required'=>['property','dimension','since','until','days','total','rows','returned','limit'],
            'additionalProperties'=>false,
        ],
        'execute_callback'=>__NAMESPACE__.'\\get_gsc_report_ability',
        'permission_callback'=>'__return_true',
        'required_capabilities'=>['manage_options'],
        'meta'=>['public'=>true,'annotations'=>['readonly'=>true,'destructive'=>false,'idempotent'=>true]],
    ]);
    wp_register_ability('sweetchaos-stats/sync-gsc',[
        'label'=>__('Synchronize Google Search Console data','sweetchaos-stats'),
        'description'=>__('Triggers a bounded, administrator-only synchronization of finalized Google Search Console data for the selected property. Defaults to the latest 90 finalized days. Requires manage_options.','sweetchaos-stats'),
        'category'=>'sweetchaos-stats',
        'input_schema'=>[
            'type'=>'object',
            'properties'=>[
                'start_date'=>['type'=>'string','pattern'=>'^\\\\d{4}-\\\\d{2}-\\\\d{2},'sweetchaos-stats'),
        'description'=>__('Returns plugin version and Abilities API registration status. Requires manage_options.','sweetchaos-stats'),
        'category'=>'sweetchaos-stats',
        'input_schema'=>['type'=>'object','properties'=>[],'additionalProperties'=>false],
        'output_schema'=>[
            'type'=>'object',
            'properties'=>[
                'plugin'=>['type'=>'string'],
                'version'=>['type'=>'string'],
                'abilities_api'=>['type'=>'boolean'],
                'registered_abilities'=>['type'=>'array','items'=>['type'=>'string']],
                'consent_tracking'=>['type'=>'boolean'],
            ],
            'required'=>['plugin','version','abilities_api','registered_abilities','consent_tracking'],
            'additionalProperties'=>false,
        ],
        'execute_callback'=>__NAMESPACE__.'\get_plugin_status_ability',
        'permission_callback'=>'__return_true',
        'required_capabilities'=>['manage_options'],
        'meta'=>['public'=>true,'annotations'=>['readonly'=>true,'destructive'=>false,'idempotent'=>true]],
    ]);
}
add_action('wp_abilities_api_init',__NAMESPACE__.'\register_abilities');

function get_report_ability($input){
    if(!current_user_can('manage_options')) return new \WP_Error('sweetchaos_stats_forbidden',__('You are not allowed to read statistics.','sweetchaos-stats'),['status'=>403]);
    $days=isset($input['days'])?(int)$input['days']:30;
    if(!in_array($days,[7,30,90,365],true)) return new \WP_Error('sweetchaos_stats_invalid_period',__('Unsupported report period.','sweetchaos-stats'),['status'=>400]);
    $article=isset($input['article'])?(int)$input['article']:-1;
    if($article>=0 && $article!==0 && !available($article)) return new \WP_Error('sweetchaos_stats_invalid_article',__('Only public, published posts and pages can be reported.','sweetchaos-stats'),['status'=>404]);
    return report($days,$article);
}
function get_plugin_status_ability(){
    if(!current_user_can('manage_options')) return new \WP_Error('sweetchaos_stats_forbidden',__('Administrator access required.','sweetchaos-stats'),['status'=>403]);
    $header=function_exists('get_file_data')?get_file_data(__DIR__.'/../sweetchaos-stats.php',['Version'=>'Version']):[];
    $names=['sweetchaos-stats/get-report','sweetchaos-stats/get-plugin-status','sweetchaos-stats/get-gsc-report','sweetchaos-stats/sync-gsc'];
    $registered=[];
    foreach($names as $name) if(function_exists('wp_get_ability') && wp_get_ability($name)) $registered[]=$name;
    return [
        'plugin'=>'SweetChaos Stats',
        'version'=>$header['Version']??'unknown',
        'abilities_api'=>function_exists('wp_register_ability'),
        'registered_abilities'=>$registered,
        'consent_tracking'=>false,
    ];
}
],
                'end_date'=>['type'=>'string','pattern'=>'^\\\\d{4}-\\\\d{2}-\\\\d{2},'sweetchaos-stats'),
        'description'=>__('Returns plugin version and Abilities API registration status. Requires manage_options.','sweetchaos-stats'),
        'category'=>'sweetchaos-stats',
        'input_schema'=>['type'=>'object','properties'=>[],'additionalProperties'=>false],
        'output_schema'=>[
            'type'=>'object',
            'properties'=>[
                'plugin'=>['type'=>'string'],
                'version'=>['type'=>'string'],
                'abilities_api'=>['type'=>'boolean'],
                'registered_abilities'=>['type'=>'array','items'=>['type'=>'string']],
                'consent_tracking'=>['type'=>'boolean'],
            ],
            'required'=>['plugin','version','abilities_api','registered_abilities','consent_tracking'],
            'additionalProperties'=>false,
        ],
        'execute_callback'=>__NAMESPACE__.'\get_plugin_status_ability',
        'permission_callback'=>'__return_true',
        'required_capabilities'=>['manage_options'],
        'meta'=>['public'=>true,'annotations'=>['readonly'=>true,'destructive'=>false,'idempotent'=>true]],
    ]);
}
add_action('wp_abilities_api_init',__NAMESPACE__.'\register_abilities');

function get_report_ability($input){
    if(!current_user_can('manage_options')) return new \WP_Error('sweetchaos_stats_forbidden',__('You are not allowed to read statistics.','sweetchaos-stats'),['status'=>403]);
    $days=isset($input['days'])?(int)$input['days']:30;
    if(!in_array($days,[7,30,90,365],true)) return new \WP_Error('sweetchaos_stats_invalid_period',__('Unsupported report period.','sweetchaos-stats'),['status'=>400]);
    $article=isset($input['article'])?(int)$input['article']:-1;
    if($article>=0 && $article!==0 && !available($article)) return new \WP_Error('sweetchaos_stats_invalid_article',__('Only public, published posts and pages can be reported.','sweetchaos-stats'),['status'=>404]);
    return report($days,$article);
}
function get_plugin_status_ability(){
    if(!current_user_can('manage_options')) return new \WP_Error('sweetchaos_stats_forbidden',__('Administrator access required.','sweetchaos-stats'),['status'=>403]);
    $header=function_exists('get_file_data')?get_file_data(__DIR__.'/../sweetchaos-stats.php',['Version'=>'Version']):[];
    $names=['sweetchaos-stats/get-report','sweetchaos-stats/get-plugin-status'];
    $registered=[];
    foreach($names as $name) if(function_exists('wp_get_ability') && wp_get_ability($name)) $registered[]=$name;
    return [
        'plugin'=>'SweetChaos Stats',
        'version'=>$header['Version']??'unknown',
        'abilities_api'=>function_exists('wp_register_ability'),
        'registered_abilities'=>$registered,
        'consent_tracking'=>false,
    ];
}
],
            ],
            'additionalProperties'=>false,
        ],
        'output_schema'=>[
            'type'=>'object',
            'properties'=>[
                'success'=>['type'=>'boolean'],'property'=>['type'=>'string'],'start_date'=>['type'=>'string'],
                'end_date'=>['type'=>'string'],'rows'=>['type'=>'integer'],'last_sync'=>['type'=>'integer'],
            ],
            'required'=>['success','property','start_date','end_date','rows','last_sync'],
            'additionalProperties'=>false,
        ],
        'execute_callback'=>__NAMESPACE__.'\\sync_gsc_ability',
        'permission_callback'=>'__return_true',
        'required_capabilities'=>['manage_options'],
        'meta'=>['public'=>true,'annotations'=>['readonly'=>false,'destructive'=>false,'idempotent'=>false]],
    ]);
    wp_register_ability('sweetchaos-stats/get-plugin-status',[\n        'label'=>__('Get statistics plugin status','sweetchaos-stats'),
        'description'=>__('Returns plugin version and Abilities API registration status. Requires manage_options.','sweetchaos-stats'),
        'category'=>'sweetchaos-stats',
        'input_schema'=>['type'=>'object','properties'=>[],'additionalProperties'=>false],
        'output_schema'=>[
            'type'=>'object',
            'properties'=>[
                'plugin'=>['type'=>'string'],
                'version'=>['type'=>'string'],
                'abilities_api'=>['type'=>'boolean'],
                'registered_abilities'=>['type'=>'array','items'=>['type'=>'string']],
                'consent_tracking'=>['type'=>'boolean'],
            ],
            'required'=>['plugin','version','abilities_api','registered_abilities','consent_tracking'],
            'additionalProperties'=>false,
        ],
        'execute_callback'=>__NAMESPACE__.'\get_plugin_status_ability',
        'permission_callback'=>'__return_true',
        'required_capabilities'=>['manage_options'],
        'meta'=>['public'=>true,'annotations'=>['readonly'=>true,'destructive'=>false,'idempotent'=>true]],
    ]);
}
add_action('wp_abilities_api_init',__NAMESPACE__.'\register_abilities');

function get_report_ability($input){
    if(!current_user_can('manage_options')) return new \WP_Error('sweetchaos_stats_forbidden',__('You are not allowed to read statistics.','sweetchaos-stats'),['status'=>403]);
    $days=isset($input['days'])?(int)$input['days']:30;
    if(!in_array($days,[7,30,90,365],true)) return new \WP_Error('sweetchaos_stats_invalid_period',__('Unsupported report period.','sweetchaos-stats'),['status'=>400]);
    $article=isset($input['article'])?(int)$input['article']:-1;
    if($article>=0 && $article!==0 && !available($article)) return new \WP_Error('sweetchaos_stats_invalid_article',__('Only public, published posts and pages can be reported.','sweetchaos-stats'),['status'=>404]);
    return report($days,$article);
}
function get_plugin_status_ability(){
    if(!current_user_can('manage_options')) return new \WP_Error('sweetchaos_stats_forbidden',__('Administrator access required.','sweetchaos-stats'),['status'=>403]);
    $header=function_exists('get_file_data')?get_file_data(__DIR__.'/../sweetchaos-stats.php',['Version'=>'Version']):[];
    $names=['sweetchaos-stats/get-report','sweetchaos-stats/get-plugin-status'];
    $registered=[];
    foreach($names as $name) if(function_exists('wp_get_ability') && wp_get_ability($name)) $registered[]=$name;
    return [
        'plugin'=>'SweetChaos Stats',
        'version'=>$header['Version']??'unknown',
        'abilities_api'=>function_exists('wp_register_ability'),
        'registered_abilities'=>$registered,
        'consent_tracking'=>false,
    ];
}


function get_gsc_report_ability($input){
    if(!current_user_can('manage_options')) return new \\WP_Error('sweetchaos_stats_forbidden',__('Administrator access required.','sweetchaos-stats'),['status'=>403]);
    $dimension=$input['dimension']??'page';
    $days=isset($input['days'])?(int)$input['days']:30;
    $limit=isset($input['limit'])?(int)$input['limit']:50;
    if(!in_array($dimension,['page','query'],true) || !in_array($days,[7,30,90,365],true) || $limit<1 || $limit>100)
        return new \\WP_Error('sweetchaos_stats_gsc_invalid_input',__('Invalid GSC report parameters.','sweetchaos-stats'),['status'=>400]);
    return gsc_report($dimension,$days,$limit);
}
function sync_gsc_ability($input){
    if(!current_user_can('manage_options')) return new \\WP_Error('sweetchaos_stats_forbidden',__('Administrator access required.','sweetchaos-stats'),['status'=>403]);
    return gsc_sync_ability($input);
}
