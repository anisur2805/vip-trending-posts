<?php
/**
 * Plugin Name: VIP Trending Posts
 * Description: A VIP-compliant plugin to display cached posts.
 * Version: 1.0.0
 * Author: Anisur Rahman
 */

// Prevent direct access (VIP Security Standard)
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

add_shortcode( 'vip_trending', 'vip_trending_shortcode' );

function vip_trending_shortcode( $atts ) {
    $atts = shortcode_atts( array(
        'title'  => 'Trending Posts',
        'number' => 5,
    ), $atts, 'vip_trending' );

    $posts = vip_get_cached_posts();
    $tip  = vip_get_daily_tip();

    ob_start();
    ?>

    <div class="vip-widget">
        <h2><?php echo esc_html( $atts['title'] ); ?></h2>
        <p><?php echo esc_html( $tip ); ?></p>

        <ul>
            <?php foreach ( $posts as $post ) : ?>
                <li>
                    <a href="<?php echo esc_url( get_permalink( $post->ID ) ); ?>">
                        <?php echo esc_html( $post->post_title ); ?>
                    </a>
                </li>
            <?php endforeach; ?>
        </ul>
    </div>
    <?php
    return ob_get_clean();
}

function vip_get_cached_posts() {
    $cache_key = 'vip_trending_top_5_posts';
    $cache_group = 'vip_custom_queries';

    $posts = wp_cache_get( $cache_key, $cache_group );

    if ( false === $posts ) {
        $query = new WP_Query( array(
            'posts_per_page' => 5,
            'post_type'      => 'post',
            'no_found_rows' => true,
        ) );

        $posts = $query->posts;

        wp_cache_set( $cache_key, $posts, $cache_group, 3600 ); // Cache for 1 hour
    }

    return $posts;
}

function vip_get_daily_tip() {
    $transient_key = 'vip_daily_tip';
    $tip = get_transient( $transient_key );

    if ( false === $tip ) {
        $response = wp_remote_get( 'https://jsonplaceholder.typicode.com/posts/1' );

        if ( is_wp_error( $response ) ) {
            return 'Unable to fetch tip at this time.';
        }

        $body = wp_remote_retrieve_body( $response );
        $data = json_decode( $body, true );
        $tip  = $data['title'] ?? 'Keep up the great work!';

        set_transient( $transient_key, $tip, 12 * HOUR_IN_SECONDS ); // Cache for 1 hour
    }

    return $tip;
}

function vip_log_custom_error( $message ) {
    error_log( '[VIP Trending Posts] ' . sanitize_text_field( $message ) );
}