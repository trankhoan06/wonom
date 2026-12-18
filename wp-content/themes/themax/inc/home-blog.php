<?php

if (!defined('ABSPATH')) exit;

/**
 * Blog posts for the homepage "Blog" section and its detail popup.
 */

function wonom_home_blog_option($field, $fallback)
{
    $value = function_exists('tr_options_field') ? tr_options_field('wonom_home_options.' . $field) : '';
    return null === $value || false === $value || '' === $value ? $fallback : $value;
}

/** Card data for one post. Content is only added for the detail request. */
function wonom_home_blog_item($post, $with_content = false)
{
    $post = get_post($post);
    if (!$post) return array();

    $fallback_image = trailingslashit(get_template_directory_uri()) . 'asset/img/store.jpg';
    $thumbnail_id = get_post_thumbnail_id($post);
    $categories = get_the_category($post->ID);
    $excerpt = has_excerpt($post)
        ? wp_strip_all_tags(get_the_excerpt($post))
        : wp_trim_words(wp_strip_all_tags(strip_shortcodes($post->post_content)), 14, '…');

    $item = array(
        'id' => (int) $post->ID,
        'title' => html_entity_decode(get_the_title($post), ENT_QUOTES | ENT_HTML5, 'UTF-8'),
        'image' => get_the_post_thumbnail_url($post, 'large') ?: $fallback_image,
        'popupImage' => get_the_post_thumbnail_url($post, 'full') ?: $fallback_image,
        'imageAlt' => ($thumbnail_id ? (string) get_post_meta($thumbnail_id, '_wp_attachment_image_alt', true) : '') ?: get_the_title($post),
        'date' => get_the_date('d/m/Y', $post),
        'category' => $categories ? $categories[0]->name : '',
        'excerpt' => html_entity_decode($excerpt, ENT_QUOTES | ENT_HTML5, 'UTF-8'),
        'summary' => has_excerpt($post) ? html_entity_decode(wp_strip_all_tags(get_the_excerpt($post)), ENT_QUOTES | ENT_HTML5, 'UTF-8') : '',
        'url' => get_permalink($post),
    );

    if ($with_content) {
        $previous_post = isset($GLOBALS['post']) ? $GLOBALS['post'] : null;
        $GLOBALS['post'] = $post;
        setup_postdata($post);
        $item['content'] = apply_filters('the_content', $post->post_content);
        wp_reset_postdata();
        $GLOBALS['post'] = $previous_post;
    }

    return $item;
}

function wonom_get_home_blog_posts()
{
    $count = max(3, min(18, (int) wonom_home_blog_option('home_blog_count', 9)));
    $posts = get_posts(array(
        'post_type' => 'post',
        'post_status' => 'publish',
        'posts_per_page' => $count,
        'ignore_sticky_posts' => true,
        'no_found_rows' => true,
        'has_password' => false,
        'suppress_filters' => false, // keep Polylang's language filter
    ));

    return array_values(array_filter(array_map('wonom_home_blog_item', $posts)));
}

/** Posts sharing a category with $post, topped up with the latest posts. */
function wonom_get_blog_related_posts($post, $limit = 4)
{
    $post = get_post($post);
    if (!$post) return array();

    $base = array(
        'post_type' => 'post',
        'post_status' => 'publish',
        'ignore_sticky_posts' => true,
        'no_found_rows' => true,
        'has_password' => false,
        'suppress_filters' => false,
    );
    if (function_exists('pll_get_post_language')) {
        $language = pll_get_post_language($post->ID);
        if ($language) $base['lang'] = $language;
    }

    $exclude = array($post->ID);
    $related = array();
    $category_ids = wp_get_post_categories($post->ID);
    if ($category_ids) {
        $related = get_posts($base + array(
            'posts_per_page' => $limit,
            'category__in' => $category_ids,
            'post__not_in' => $exclude,
        ));
    }
    if (count($related) < $limit) {
        $exclude = array_merge($exclude, wp_list_pluck($related, 'ID'));
        $related = array_merge($related, get_posts($base + array(
            'posts_per_page' => $limit - count($related),
            'post__not_in' => $exclude,
        )));
    }

    return array_values(array_filter(array_map('wonom_home_blog_item', $related)));
}

function wonom_ajax_get_home_blog()
{
    check_ajax_referer('wonom_home_detail', 'nonce');

    $post_id = isset($_POST['post_id']) ? absint($_POST['post_id']) : 0;
    $post = $post_id ? get_post($post_id) : null;
    if (!$post || 'post' !== $post->post_type || 'publish' !== $post->post_status || post_password_required($post)) {
        wp_send_json_error(array('message' => wonom_home_t('content_not_found')), 404);
    }

    wp_send_json_success(array(
        'detail' => wonom_home_blog_item($post, true),
        'related' => wonom_get_blog_related_posts($post),
    ));
}
add_action('wp_ajax_wonom_get_home_blog', 'wonom_ajax_get_home_blog');
add_action('wp_ajax_nopriv_wonom_get_home_blog', 'wonom_ajax_get_home_blog');
