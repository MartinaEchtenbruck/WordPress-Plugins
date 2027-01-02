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
    wp_register_ability('sweetchaos-stats/get-plugin-status',[
        'label'=>__('Get statistics plugin status','sweetchaos-stats'),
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
