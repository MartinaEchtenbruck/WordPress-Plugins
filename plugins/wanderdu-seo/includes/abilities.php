<?php
/**
 * WordPress Abilities API integration for Wander Dude SEO.
 *
 * Exposes narrowly scoped read and write operations for this plugin's
 * three SEO metadata fields. No post content or publication controls.
 */
namespace Wanderdu\SEO;

defined( 'ABSPATH' ) || exit;

/**
 * Register the plugin's ability category.
 */
function register_ability_category() {
    if ( ! function_exists( 'wp_register_ability_category' ) ) {
        return;
    }

    wp_register_ability_category(
        'wander-dude-seo',
        array(
            'label'       => __( 'Wander Dude SEO', 'wanderdu-seo' ),
            'description' => __( 'Read and manage SEO metadata for WordPress posts.', 'wanderdu-seo' ),
        )
    );
}
add_action( 'wp_abilities_api_categories_init', __NAMESPACE__ . '\register_ability_category' );

/**
 * Register the SEO abilities when WordPress initializes the Abilities API.
 */
function register_abilities() {
    if ( ! function_exists( 'wp_register_ability' ) ) {
        return;
    }

    $post_id_schema = array(
        'type'        => 'integer',
        'minimum'     => 1,
        'description' => __( 'WordPress post ID.', 'wanderdu-seo' ),
    );

    wp_register_ability(
        'wander-dude-seo/get-post-seo',
        array(
            'label'                 => __( 'Get post SEO metadata', 'wanderdu-seo' ),
            'description'           => __( 'Returns the stored SEO title, meta description and focus keyword, plus their effective fallback values. Requires permission to edit the requested post.', 'wanderdu-seo' ),
            'category'              => 'wander-dude-seo',
            'input_schema'          => array(
                'type'                 => 'object',
                'properties'           => array( 'post_id' => $post_id_schema ),
                'required'             => array( 'post_id' ),
                'additionalProperties' => false,
            ),
            'output_schema'         => array(
                'type'                 => 'object',
                'properties'           => array(
                    'post_id'         => array( 'type' => 'integer' ),
                    'post_title'      => array( 'type' => 'string' ),
                    'permalink'       => array( 'type' => 'string' ),
                    'stored'          => array( 'type' => 'object' ),
                    'effective'       => array( 'type' => 'object' ),
                ),
                'required'             => array( 'post_id', 'post_title', 'permalink', 'stored', 'effective' ),
                'additionalProperties' => false,
            ),
            'execute_callback'      => __NAMESPACE__ . '\\get_post_seo_ability',
            'permission_callback'   => __NAMESPACE__ . '\\can_access_post_seo_ability',
            'required_capabilities' => array( 'edit_posts' ),
            'meta'                  => array(
                'public'      => true,
                'annotations' => array( 'readonly' => true, 'destructive' => false, 'idempotent' => true ),
            ),
        )
    );

    wp_register_ability(
        'wander-dude-seo/update-post-seo',
        array(
            'label'                 => __( 'Update post SEO metadata', 'wanderdu-seo' ),
            'description'           => __( 'Updates only SEO title, meta description, focus keyword, canonical URL and noindex setting for a post. Omitted fields remain unchanged; an explicitly empty field clears its stored value. Does not modify post content, status, title or other metadata.', 'wanderdu-seo' ),
            'category'              => 'wander-dude-seo',
            'input_schema'          => array(
                'type'                 => 'object',
                'properties'           => array(
                    'post_id'          => $post_id_schema,
                    'seo_title'        => array( 'type' => 'string', 'maxLength' => 200 ),
                    'meta_description' => array( 'type' => 'string', 'maxLength' => 300 ),
                    'focus_keyword'    => array( 'type' => 'string', 'maxLength' => 100 ),
                    'canonical_url'    => array( 'type' => 'string', 'maxLength' => 2048 ),
                    'noindex'          => array( 'type' => 'boolean' ),
                    'social_image_id'  => array( 'type' => 'integer', 'minimum' => 0 ),
                ),
                'required'             => array( 'post_id' ),
                'additionalProperties' => false,
                'minProperties'        => 2,
            ),
            'output_schema'         => array(
                'type'                 => 'object',
                'properties'           => array(
                    'post_id'   => array( 'type' => 'integer' ),
                    'updated'   => array( 'type' => 'array', 'items' => array( 'type' => 'string' ) ),
                    'seo'       => array( 'type' => 'object' ),
                ),
                'required'             => array( 'post_id', 'updated', 'seo' ),
                'additionalProperties' => false,
            ),
            'execute_callback'      => __NAMESPACE__ . '\\update_post_seo_ability',
            'permission_callback'   => __NAMESPACE__ . '\\can_access_post_seo_ability',
            'required_capabilities' => array( 'edit_posts' ),
            'meta'                  => array(
                'public'      => true,
                'annotations' => array( 'readonly' => false, 'destructive' => false, 'idempotent' => true ),
            ),
        )
    );

    wp_register_ability(
        'wander-dude-seo/list-posts',
        array(
            'label'                 => __( 'List posts with SEO metadata', 'wanderdu-seo' ),
            'description'           => __( 'Lists editable WordPress posts with their SEO metadata. Returns no post body content. Pagination is limited to 50 posts per request.', 'wanderdu-seo' ),
            'category'              => 'wander-dude-seo',
            'input_schema'          => array(
                'type'                 => 'object',
                'properties'           => array(
                    'page'      => array( 'type' => 'integer', 'minimum' => 1, 'default' => 1 ),
                    'per_page'  => array( 'type' => 'integer', 'minimum' => 1, 'maximum' => 50, 'default' => 20 ),
                    'search'    => array( 'type' => 'string', 'maxLength' => 100 ),
                    'post_status' => array( 'type' => 'string', 'enum' => array( 'publish', 'draft', 'pending', 'future', 'private' ), 'default' => 'publish' ),
                ),
                'additionalProperties' => false,
            ),
            'output_schema'         => array(
                'type'                 => 'object',
                'properties'           => array(
                    'items'       => array( 'type' => 'array', 'items' => array( 'type' => 'object' ) ),
                    'page'        => array( 'type' => 'integer' ),
                    'per_page'    => array( 'type' => 'integer' ),
                    'total'       => array( 'type' => 'integer' ),
                    'total_pages' => array( 'type' => 'integer' ),
                ),
                'required'             => array( 'items', 'page', 'per_page', 'total', 'total_pages' ),
                'additionalProperties' => false,
            ),
            'execute_callback'      => __NAMESPACE__ . '\\list_posts_seo_ability',
            'required_capabilities' => array( 'edit_posts' ),
            'permission_callback'   => '__return_true',
            'meta'                  => array(
                'public'      => true,
                'annotations' => array( 'readonly' => true, 'destructive' => false, 'idempotent' => true ),
            ),
        )
    );

    wp_register_ability(
        'wander-dude-seo/get-plugin-status',
        array(
            'label'                 => __( 'Get SEO plugin status', 'wanderdu-seo' ),
            'description'           => __( 'Returns the installed Wander Dude SEO version and whether the WordPress Abilities API is available.', 'wanderdu-seo' ),
            'category'              => 'wander-dude-seo',
            'input_schema'          => array(
                'type'                 => 'object',
                'properties'           => array(),
                'additionalProperties' => false,
            ),
            'output_schema'         => array(
                'type'                 => 'object',
                'properties'           => array(
                    'plugin'                => array( 'type' => 'string' ),
                    'version'               => array( 'type' => 'string' ),
                    'abilities_api'         => array( 'type' => 'boolean' ),
                    'registered_abilities' => array( 'type' => 'array', 'items' => array( 'type' => 'string' ) ),
                ),
                'required'             => array( 'plugin', 'version', 'abilities_api', 'registered_abilities' ),
                'additionalProperties' => false,
            ),
            'execute_callback'      => __NAMESPACE__ . '\\get_plugin_status_ability',
            'required_capabilities' => array( 'manage_options' ),
            'permission_callback'   => '__return_true',
            'meta'                  => array(
                'public'      => true,
                'annotations' => array( 'readonly' => true, 'destructive' => false, 'idempotent' => true ),
            ),
        )
    );
}
add_action( 'wp_abilities_api_init', __NAMESPACE__ . '\register_abilities' );

/**
 * Resolve a post and enforce per-post edit permissions.
 *
 * @param array $input Ability input.
 * @return WP_Post|\WP_Error
 */
function get_accessible_seo_post( $input ) {
    $post_id = isset( $input['post_id'] ) ? absint( $input['post_id'] ) : 0;
    $post    = $post_id ? get_post( $post_id ) : null;

    if ( ! $post || 'post' !== $post->post_type ) {
        return new \WP_Error( 'wanderdu_seo_post_not_found', __( 'Standard post not found.', 'wanderdu-seo' ), array( 'status' => 404 ) );
    }
    if ( ! current_user_can( 'edit_post', $post_id ) ) {
        return new \WP_Error( 'wanderdu_seo_forbidden', __( 'You are not allowed to edit this post.', 'wanderdu-seo' ), array( 'status' => 403 ) );
    }
    return $post;
}

/**
 * Permission callback shared by get and update operations.
 *
 * @param array $input Ability input.
 * @return bool|\WP_Error
 */
function can_access_post_seo_ability( $input ) {
    $post = get_accessible_seo_post( $input );
    return is_wp_error( $post ) ? $post : true;
}

/**
 * Return stored values separately from effective frontend fallback values.
 *
 * @param WP_Post $post Post object.
 * @return array
 */
function get_post_seo_ability( $input ) {
    $post = get_accessible_seo_post( $input );
    if ( is_wp_error( $post ) ) {
        return $post;
    }

    return array(
        'post_id'    => (int) $post->ID,
        'post_title' => (string) $post->post_title,
        'permalink'  => (string) get_permalink( $post ),
        'stored'     => array(
            'seo_title'        => (string) get_post_meta( $post->ID, '_wanderdu_seo_title', true ),
            'meta_description' => (string) get_post_meta( $post->ID, '_wanderdu_seo_description', true ),
            'focus_keyword'    => (string) get_post_meta( $post->ID, '_wanderdu_seo_focus_keyword', true ),
            'canonical_url'    => (string) get_post_meta( $post->ID, '_wanderdu_seo_canonical_url', true ),
            'noindex'          => is_noindex( $post ),
            'social_image_id'  => (int) get_post_meta( $post->ID, '_wanderdu_seo_social_image_id', true ),
        ),
        'effective'  => metadata( $post ),
    );
}

/**
 * Update only explicitly supplied SEO fields.
 *
 * @param array $input Ability input.
 * @return array|\WP_Error
 */
function update_post_seo_ability( $input ) {
    $post = get_accessible_seo_post( $input );
    if ( is_wp_error( $post ) ) {
        return $post;
    }

    $fields = array(
        'seo_title'        => array( '_wanderdu_seo_title', 'sanitize_text_field', 200 ),
        'meta_description' => array( '_wanderdu_seo_description', 'sanitize_textarea_field', 300 ),
        'focus_keyword'    => array( '_wanderdu_seo_focus_keyword', 'sanitize_text_field', 100 ),
        'canonical_url'    => array( '_wanderdu_seo_canonical_url', __NAMESPACE__ . '\\sanitize_canonical_url', 2048 ),
        'noindex'          => array( '_wanderdu_seo_noindex', 'rest_sanitize_boolean', 1 ),
        'social_image_id'  => array( '_wanderdu_seo_social_image_id', __NAMESPACE__ . '\\sanitize_social_image_id', 10 ),
    );

    // Prepare and validate every supplied value before writing anything.
    // This prevents a rejected canonical URL from leaving a partial update.
    $prepared = array();
    foreach ( $fields as $input_key => $config ) {
        if ( ! array_key_exists( $input_key, $input ) ) {
            continue;
        }

        $value = call_user_func( $config[1], $input[ $input_key ] );
        if ( 'social_image_id' === $input_key ) {
            $value = absint( $value );
            if ( absint( $input[ $input_key ] ) > 0 && 0 === $value ) {
                return new \\WP_Error( 'wanderdu_seo_invalid_social_image', __( 'Social image must be an image attachment in the media library.', 'wanderdu-seo' ), array( 'status' => 400 ) );
            }
            $value = $value ? (string) $value : '';
        } elseif ( 'noindex' === $input_key ) {
            $value = $value ? '1' : '';
        } else {
            $value = function_exists( 'mb_substr' ) ? mb_substr( $value, 0, $config[2] ) : substr( $value, 0, $config[2] );
        }

        if ( 'canonical_url' === $input_key && '' !== trim( (string) $input[ $input_key ] ) && '' === $value ) {
            return new \WP_Error( 'wanderdu_seo_invalid_canonical', __( 'Canonical URL must be an absolute HTTP or HTTPS URL without embedded credentials.', 'wanderdu-seo' ), array( 'status' => 400 ) );
        }
        $prepared[ $input_key ] = array( $config[0], $value );
    }

    $updated = array();
    foreach ( $prepared as $input_key => $entry ) {
        list( $meta_key, $value ) = $entry;
        if ( '' === trim( (string) $value ) ) {
            delete_post_meta( $post->ID, $meta_key );
        } else {
            update_post_meta( $post->ID, $meta_key, $value );
        }
        $updated[] = $input_key;
    }

    clean_post_cache( $post->ID );

    return array(
        'post_id' => (int) $post->ID,
        'updated' => $updated,
        'seo'     => get_post_seo_ability( array( 'post_id' => $post->ID ) ),
    );
}

/**
 * List only posts the current user is actually allowed to edit.
 *
 * @param array $input Ability input.
 * @return array
 */
function list_posts_seo_ability( $input ) {
    $page       = isset( $input['page'] ) ? max( 1, absint( $input['page'] ) ) : 1;
    $per_page   = isset( $input['per_page'] ) ? min( 50, max( 1, absint( $input['per_page'] ) ) ) : 20;
    $post_status = isset( $input['post_status'] ) ? sanitize_key( $input['post_status'] ) : 'publish';
    $allowed_statuses = array( 'publish', 'draft', 'pending', 'future', 'private' );

    if ( ! in_array( $post_status, $allowed_statuses, true ) ) {
        return new \WP_Error( 'wanderdu_seo_invalid_status', __( 'Unsupported post status.', 'wanderdu-seo' ) );
    }

    $query = new \WP_Query(
        array(
            'post_type'              => 'post',
            'post_status'            => $post_status,
            'posts_per_page'         => $per_page,
            'paged'                  => $page,
            's'                      => isset( $input['search'] ) ? sanitize_text_field( $input['search'] ) : '',
            'orderby'                => 'modified',
            'order'                  => 'DESC',
            'no_found_rows'          => false,
            'update_post_meta_cache' => true,
            'update_post_term_cache' => false,
        )
    );

    $items = array();
    foreach ( $query->posts as $post ) {
        if ( ! current_user_can( 'edit_post', $post->ID ) ) {
            continue;
        }
        $items[] = array(
            'post_id'    => (int) $post->ID,
            'post_title' => (string) $post->post_title,
            'post_status' => (string) $post->post_status,
            'modified'   => (string) get_post_modified_time( DATE_W3C, true, $post ),
            'permalink'  => (string) get_permalink( $post ),
            'seo'        => array(
                'seo_title'        => (string) get_post_meta( $post->ID, '_wanderdu_seo_title', true ),
                'meta_description' => (string) get_post_meta( $post->ID, '_wanderdu_seo_description', true ),
                'focus_keyword'    => (string) get_post_meta( $post->ID, '_wanderdu_seo_focus_keyword', true ),
                'canonical_url'    => (string) get_post_meta( $post->ID, '_wanderdu_seo_canonical_url', true ),
                'noindex'          => is_noindex( $post ),
                'social_image_id'  => (int) get_post_meta( $post->ID, '_wanderdu_seo_social_image_id', true ),
            ),
        );
    }

    return array(
        'items'       => $items,
        'page'        => $page,
        'per_page'    => $per_page,
        'total'       => (int) $query->found_posts,
        'total_pages' => (int) $query->max_num_pages,
    );
}

/**
 * Report plugin and API availability to administrators.
 *
 * @return array
 */
function get_plugin_status_ability() {
    $version = 'unknown';
    if ( function_exists( 'get_file_data' ) ) {
        $header = get_file_data( dirname( __DIR__ ) . '/wanderdu-seo.php', array( 'Version' => 'Version' ) );
        if ( ! empty( $header['Version'] ) ) {
            $version = $header['Version'];
        }
    }

    $registered = array();
    if ( function_exists( 'wp_get_ability' ) ) {
        foreach ( array(
            'wander-dude-seo/get-post-seo',
            'wander-dude-seo/update-post-seo',
            'wander-dude-seo/list-posts',
            'wander-dude-seo/get-plugin-status',
        ) as $name ) {
            if ( wp_get_ability( $name ) ) {
                $registered[] = $name;
            }
        }
    }

    return array(
        'plugin'                => 'Wander Dude SEO',
        'version'               => $version,
        'abilities_api'         => class_exists( 'WP_Ability' ) && function_exists( 'wp_register_ability' ),
        'registered_abilities' => $registered,
    );
}
