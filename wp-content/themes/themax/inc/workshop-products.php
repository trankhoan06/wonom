<?php

if (!defined('ABSPATH')) exit;

function wonom_register_workshop_category_taxonomy()
{
    register_taxonomy('wonom_workshop_category', array('wonom_workshop'), array(
        'labels' => array(
            'name' => 'Danh mục Workshop',
            'singular_name' => 'Danh mục Workshop',
            'menu_name' => 'Danh mục Workshop',
            'all_items' => 'Tất cả danh mục',
            'edit_item' => 'Sửa danh mục',
            'view_item' => 'Xem danh mục',
            'update_item' => 'Cập nhật danh mục',
            'add_new_item' => 'Thêm danh mục Workshop',
            'new_item_name' => 'Tên danh mục mới',
            'search_items' => 'Tìm danh mục',
            'not_found' => 'Không tìm thấy danh mục',
        ),
        'public' => false,
        'show_ui' => true,
        'show_admin_column' => true,
        'show_in_rest' => false,
        'hierarchical' => true,
        'rewrite' => false,
    ));
}
add_action('init', 'wonom_register_workshop_category_taxonomy', 5);

function wonom_register_workshop_product_post_type()
{
    $labels = array(
        'name' => 'Sản phẩm Workshop',
        'singular_name' => 'Sản phẩm Workshop',
        'menu_name' => 'Sản phẩm Workshop',
        'add_new' => 'Thêm sản phẩm',
        'add_new_item' => 'Thêm sản phẩm Workshop',
        'edit_item' => 'Sửa sản phẩm Workshop',
        'new_item' => 'Sản phẩm Workshop mới',
        'view_item' => 'Xem sản phẩm Workshop',
        'search_items' => 'Tìm sản phẩm Workshop',
        'not_found' => 'Không tìm thấy sản phẩm',
        'not_found_in_trash' => 'Không có sản phẩm trong thùng rác',
        'all_items' => 'Tất cả sản phẩm',
    );

    $post_type = tr_post_type('Wonom Workshop', 'Wonom Workshops', array(
        'labels' => $labels,
        'public' => false,
        'show_ui' => true,
        'show_in_menu' => true,
        'menu_position' => 6,
        'menu_icon' => 'dashicons-hammer',
        'supports' => array('title', 'page-attributes'),
        'taxonomies' => array('wonom_workshop_category'),
        'has_archive' => false,
        'rewrite' => false,
        'show_in_rest' => false,
    ));
    $post_type->setTitlePlaceholder('Nhập tên sản phẩm');
    $post_type->forceDisableGutenberg();

    tr_meta_box('Thông tin sản phẩm Workshop', 'wonom_workshop', array(
        'priority' => 'high',
        'callback' => 'wonom_render_workshop_product_fields',
    ));
}
wonom_register_workshop_product_post_type();

function wonom_render_workshop_product_fields()
{
    global $post;

    $form = tr_form();

    echo '<h3>Thông tin hiển thị trong danh sách sản phẩm</h3>';
    echo $form->image('workshop_image')->setLabel('Hình card sản phẩm');
    echo $form->textarea('workshop_description')->setLabel('Mô tả ngắn trên card');
    echo $form->text('workshop_price')->setLabel('Giá sản phẩm');

    echo '<hr><h3>Popup Product Detail</h3>';
    $workshop_media_fields = array(
        $form->image('image')
            ->setLabel('Hình ảnh')
            ->setHelp('Nếu có link video embed, hình này làm ảnh đại diện/thumbnail. Nếu không có video, hình này hiển thị như ảnh bình thường.'),
        $form->text('youtube_url')
            ->setLabel('Link YouTube / Facebook')
            ->setHelp('Hỗ trợ link YouTube, YouTube Shorts hoặc link video/link nhúng Facebook.'),
    );
    echo $form->repeater('workshop_detail_media')
        ->setLabel('Gallery slide chi tiết (Hỗ trợ cả Ảnh & Video)')
        ->setSetting('classes', 'wonom-repeater-gallery-compact')
        ->setFields($workshop_media_fields);


    wonom_render_workshop_richtext_editor(
        $post,
        'workshop_detail_content',
        'Nội dung giới thiệu chi tiết',
        15
    );

    echo $form->text('workshop_detail_duration')->setLabel('Thời lượng')->setDefault('60-90 phút');
}

function wonom_render_workshop_richtext_editor($post, $meta_key, $label, $rows = 8)
{
    $editor_id = 'wonom_' . $meta_key . '_editor';
    $content = get_post_meta($post->ID, $meta_key, true);

    echo '<div class="wonom-workshop-richtext-field">';
    echo '<div class="wonom-workshop-richtext-title">' . esc_html($label) . '</div>';
    wp_editor((string) $content, $editor_id, array(
        'textarea_name' => 'tr[' . $meta_key . ']',
        'textarea_rows' => (int) $rows,
        'editor_height' => max(320, (int) $rows * 24),
        'media_buttons' => false,
        'teeny' => false,
        'quicktags' => true,
        'drag_drop_upload' => true,
        'tinymce' => array(
            'wpautop' => true,
            'toolbar1' => 'formatselect,bold,italic,bullist,numlist,blockquote,alignleft,aligncenter,alignright,link,unlink,wonom_media,wp_more,fullscreen,wp_adv',
            'toolbar2' => 'strikethrough,hr,forecolor,pastetext,removeformat,charmap,outdent,indent,undo,redo,wp_help',
        ),
    ));
    echo '</div>';
}

function wonom_workshop_tinymce_plugins($plugins)
{
    $screen = function_exists('get_current_screen') ? get_current_screen() : null;
    if (!$screen || !in_array($screen->post_type, array('wonom_workshop', 'wonom_tour', 'wonom_event'), true)) {
        return $plugins;
    }

    $script_path = get_template_directory() . '/asset/js/admin-workshop-tinymce.js';
    $script_version = file_exists($script_path) ? filemtime($script_path) : null;
    $plugins['wonom_media'] = add_query_arg(
        'ver',
        $script_version,
        get_template_directory_uri() . '/asset/js/admin-workshop-tinymce.js'
    );
    return $plugins;
}
add_filter('mce_external_plugins', 'wonom_workshop_tinymce_plugins');

function wonom_workshop_editor_admin_assets()
{
    $screen = function_exists('get_current_screen') ? get_current_screen() : null;
    if (!$screen || !in_array($screen->post_type, array('wonom_workshop', 'wonom_tour', 'wonom_event'), true)) {
        return;
    }

    $style_path = get_template_directory() . '/asset/css/admin-workshop-editor.css';
    wp_enqueue_style(
        'wonom-workshop-editor',
        get_template_directory_uri() . '/asset/css/admin-workshop-editor.css',
        array(),
        file_exists($style_path) ? filemtime($style_path) : null
    );
}
add_action('admin_enqueue_scripts', 'wonom_workshop_editor_admin_assets');

function wonom_save_workshop_custom_meta($post_id)
{
    if (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE) {
        return;
    }
    if (!current_user_can('edit_post', $post_id)) {
        return;
    }
    if (isset($_POST['tr']) && is_array($_POST['tr'])) {
        $tr = $_POST['tr'];
        if (isset($tr['workshop_detail_content'])) {
            update_post_meta($post_id, 'workshop_detail_content', wp_kses_post($tr['workshop_detail_content']));
        }
        if (isset($tr['workshop_detail_media'])) {
            $media = is_array($tr['workshop_detail_media']) ? array_values($tr['workshop_detail_media']) : array();
            update_post_meta($post_id, 'workshop_detail_media', $media);
        }
        if (isset($tr['workshop_price'])) {
            update_post_meta($post_id, 'workshop_price', sanitize_text_field($tr['workshop_price']));
        }
        if (isset($tr['workshop_description'])) {
            update_post_meta($post_id, 'workshop_description', sanitize_textarea_field($tr['workshop_description']));
        }
        if (isset($tr['workshop_image'])) {
            update_post_meta($post_id, 'workshop_image', $tr['workshop_image']);
        }
        if (isset($tr['workshop_detail_duration'])) {
            update_post_meta($post_id, 'workshop_detail_duration', sanitize_text_field($tr['workshop_detail_duration']));
        }
    }
    if (function_exists('wonom_invalidate_translated_content_cache')) {
        wonom_invalidate_translated_content_cache();
    }
}
add_action('save_post_wonom_workshop', 'wonom_save_workshop_custom_meta', 15);

function wonom_get_workshop_detail_media($post_id)
{
    $resolve_image = function_exists('wonom_resolve_image_attachment')
        ? 'wonom_resolve_image_attachment'
        : static function ($img) {
            if (is_numeric($img)) return wp_get_attachment_image_url((int) $img, 'full') ?: '';
            if (is_array($img)) {
                $id = !empty($img['id']) ? (int) $img['id'] : 0;
                return $id ? (wp_get_attachment_image_url($id, 'full') ?: '') : (!empty($img['url']) ? esc_url_raw($img['url']) : '');
            }
            return is_string($img) ? esc_url_raw($img) : '';
        };

    $resolve_file = function_exists('wonom_resolve_file_attachment')
        ? 'wonom_resolve_file_attachment'
        : static function ($file) {
            if (is_numeric($file)) return wp_get_attachment_url((int) $file) ?: '';
            if (is_array($file)) {
                $id = !empty($file['id']) ? (int) $file['id'] : 0;
                return $id ? (wp_get_attachment_url($id) ?: '') : (!empty($file['url']) ? esc_url_raw($file['url']) : '');
            }
            return is_string($file) ? esc_url_raw($file) : '';
        };

    $card_image_url = $resolve_image(get_post_meta($post_id, 'workshop_image', true));
    $default_fallback_thumb = $card_image_url ?: (get_template_directory_uri() . '/asset/img/store.jpg');

    $media_rows = get_post_meta($post_id, 'workshop_detail_media', true);
    $items = array();

    if (is_array($media_rows) && !empty($media_rows)) {
        foreach ($media_rows as $row) {
            if (!is_array($row)) continue;

            $raw_external = isset($row['youtube_url']) ? $row['youtube_url'] : '';
            if (!$raw_external && isset($row['video']) && is_string($row['video']) && (false !== strpos($row['video'], 'facebook.com') || false !== strpos($row['video'], 'youtube.com') || false !== strpos($row['video'], 'youtu.be') || false !== strpos($row['video'], 'fb.watch'))) {
                $raw_external = $row['video'];
            }
            if (!$raw_external && isset($row['image']) && is_string($row['image']) && (false !== strpos($row['image'], 'facebook.com') || false !== strpos($row['image'], 'youtube.com') || false !== strpos($row['image'], 'youtu.be') || false !== strpos($row['image'], 'fb.watch'))) {
                $raw_external = $row['image'];
            }

            $image_url = $resolve_image(isset($row['image']) ? $row['image'] : '');
            if ($image_url && (false !== strpos($image_url, 'facebook.com') || false !== strpos($image_url, 'youtube.com') || false !== strpos($image_url, 'youtu.be') || false !== strpos($image_url, 'fb.watch'))) {
                $image_url = '';
            }

            $video_url = $resolve_file(isset($row['video']) ? $row['video'] : '');
            $external_video = function_exists('wonom_resolve_external_video_embed')
                ? wonom_resolve_external_video_embed($raw_external)
                : null;

            if ($external_video) {
                $type = $external_video['type'];
                $url = $external_video['url'];
                $orig_url = isset($external_video['original_url']) ? $external_video['original_url'] : $url;
                if (!$image_url && 'youtube' === $type) {
                    if (preg_match('/embed\/([A-Za-z0-9_-]{11})/', $url, $yt_m)) {
                        $image_url = 'https://img.youtube.com/vi/' . $yt_m[1] . '/hqdefault.jpg';
                    }
                }
            } elseif ($video_url) {
                $type = 'video';
                $url = $video_url;
                $orig_url = '';
            } elseif ($image_url) {
                $type = 'image';
                $url = $image_url;
                $orig_url = '';
            } else {
                continue;
            }

            $thumb = $image_url;
            if (!$thumb) {
                $thumb = $default_fallback_thumb;
            }

            $items[] = array(
                'type' => $type,
                'src' => $url,
                'originalUrl' => $orig_url,
                'thumbnail' => $thumb,
                'alt' => get_the_title($post_id) ?: 'Workshop Wonom',
            );
        }
    }

    if (empty($items)) {
        $legacy_images = get_post_meta($post_id, 'workshop_detail_images', true);
        if (is_array($legacy_images) && !empty($legacy_images)) {
            foreach ($legacy_images as $img_id) {
                $url = $resolve_image($img_id);
                if ($url) {
                    $items[] = array(
                        'type' => 'image',
                        'src' => $url,
                        'originalUrl' => '',
                        'thumbnail' => $url,
                        'alt' => get_the_title($post_id) ?: 'Workshop Wonom',
                    );
                }
            }
        }
    }

    return $items;
}

function wonom_get_workshop_products()
{
    $lang = function_exists('wonom_home_current_language') ? wonom_home_current_language() : '';
    $post_statuses = array('publish', 'draft', 'pending', 'private');

    $posts = array();
    if (function_exists('pll_current_language') && $lang) {
        $posts = get_posts(array(
            'post_type' => 'wonom_workshop',
            'post_status' => $post_statuses,
            'posts_per_page' => -1,
            'orderby' => array('menu_order' => 'ASC', 'ID' => 'ASC'),
            'suppress_filters' => false,
            'lang' => $lang,
        ));
    }

    if (empty($posts)) {
        $posts = get_posts(array(
            'post_type' => 'wonom_workshop',
            'post_status' => $post_statuses,
            'posts_per_page' => -1,
            'orderby' => array('menu_order' => 'ASC', 'ID' => 'ASC'),
            'suppress_filters' => true,
        ));
    }

    $products = array();
    foreach ($posts as $workshop_post) {
        $category_terms = wp_get_post_terms($workshop_post->ID, 'wonom_workshop_category');
        $category_terms = is_wp_error($category_terms) ? array() : $category_terms;
        $category_slugs = wp_list_pluck($category_terms, 'slug');
        $products[] = array(
            'id' => $workshop_post->ID,
            'title' => get_the_title($workshop_post),
            'image' => get_post_meta($workshop_post->ID, 'workshop_image', true),
            'category' => $category_slugs ? sanitize_key($category_slugs[0]) : 'all',
            'categories' => array_map('sanitize_key', $category_slugs),
            'description' => (string) get_post_meta($workshop_post->ID, 'workshop_description', true),
            'price' => (string) get_post_meta($workshop_post->ID, 'workshop_price', true),
            'detail_images' => wonom_get_workshop_detail_media($workshop_post->ID),
            'detail_content' => (string) get_post_meta($workshop_post->ID, 'workshop_detail_content', true),
            'detail_duration' => (string) get_post_meta($workshop_post->ID, 'workshop_detail_duration', true),
        );
    }

    if ($products) {
        return $products;
    }

    // Keep the old homepage repeater as a non-destructive fallback until it is migrated.
    if (get_option('wonom_workshop_products_migrated')) {
        return array();
    }
    $legacy_products = tr_options_field('wonom_home_options.home_explore_floor_3_workshops');
    return is_array($legacy_products) ? $legacy_products : array();
}

function wonom_get_used_workshop_categories()
{
    $terms = get_terms(array(
        'taxonomy' => 'wonom_workshop_category',
        'hide_empty' => true,
        'orderby' => 'name',
        'order' => 'ASC',
        'lang' => function_exists('wonom_home_current_language') ? wonom_home_current_language() : '',
    ));
    if (!is_wp_error($terms) && $terms) {
        return array_map(static function ($term) {
            return array('slug' => $term->slug, 'label' => $term->name);
        }, $terms);
    }

    if (!get_option('wonom_workshop_categories_migrated_v2') && function_exists('wonom_get_home_workshop_categories')) {
        return wonom_get_home_workshop_categories();
    }

    return array();
}

function wonom_migrate_legacy_workshop_products()
{
    if (get_option('wonom_workshop_products_migrated')) {
        return;
    }

    $existing = get_posts(array(
        'post_type' => 'wonom_workshop',
        'post_status' => 'any',
        'posts_per_page' => 1,
        'fields' => 'ids',
        'suppress_filters' => true,
        'lang' => '',
    ));
    if ($existing) {
        update_option('wonom_workshop_products_migrated', 1, false);
        return;
    }

    $legacy_products = tr_options_field('wonom_home_options.home_explore_floor_3_workshops');
    if (!is_array($legacy_products) || !$legacy_products) {
        update_option('wonom_workshop_products_migrated', 1, false);
        return;
    }

    $meta_map = array(
        'image' => 'workshop_image',
        'category' => 'workshop_category',
        'description' => 'workshop_description',
        'price' => 'workshop_price',
        'detail_images' => 'workshop_detail_images',
        'detail_content' => 'workshop_detail_content',
        'detail_includes' => 'workshop_detail_includes',
        'detail_duration' => 'workshop_detail_duration',
    );

    foreach ($legacy_products as $index => $legacy_product) {
        if (!is_array($legacy_product) || empty($legacy_product['title'])) {
            continue;
        }

        $post_id = wp_insert_post(array(
            'post_type' => 'wonom_workshop',
            'post_status' => 'publish',
            'post_title' => sanitize_text_field($legacy_product['title']),
            'menu_order' => (int) $index,
        ), true);
        if (is_wp_error($post_id)) {
            continue;
        }

        foreach ($meta_map as $legacy_key => $meta_key) {
            if (array_key_exists($legacy_key, $legacy_product)) {
                update_post_meta($post_id, $meta_key, wp_slash($legacy_product[$legacy_key]));
            }
        }
    }

    update_option('wonom_workshop_products_migrated', 1, false);
}
add_action('admin_init', 'wonom_migrate_legacy_workshop_products', 20);

function wonom_migrate_workshop_categories()
{
    if (get_option('wonom_workshop_categories_migrated_v2')) {
        return;
    }

    $legacy_categories = tr_options_field('wonom_home_options.home_explore_floor_3_categories');
    if (!is_array($legacy_categories) || !$legacy_categories) {
        $legacy_categories = array(
            array('slug' => 'hat', 'label' => 'NÓN'),
            array('slug' => 'traditional', 'label' => 'ÁO TRUYỀN THỐNG'),
            array('slug' => 'accessories', 'label' => 'PHỤ KIỆN'),
        );
    }

    $category_labels = array(
        'hat' => 'NÓN',
        'traditional' => 'ÁO TRUYỀN THỐNG',
        'accessories' => 'PHỤ KIỆN',
    );
    foreach ($legacy_categories as $category) {
        if (!empty($category['slug']) && !empty($category['label'])) {
            $category_labels[sanitize_title($category['slug'])] = sanitize_text_field($category['label']);
        }
    }

    foreach ($legacy_categories as $category) {
        $slug = isset($category['slug']) ? sanitize_title($category['slug']) : '';
        $label = isset($category['label']) ? sanitize_text_field($category['label']) : '';
        if (!$slug || !$label || term_exists($slug, 'wonom_workshop_category')) {
            continue;
        }
        wp_insert_term($label, 'wonom_workshop_category', array('slug' => $slug));
    }

    $product_ids = get_posts(array(
        'post_type' => 'wonom_workshop',
        'post_status' => 'any',
        'posts_per_page' => -1,
        'fields' => 'ids',
        'suppress_filters' => true,
        'lang' => '',
    ));
    foreach ($product_ids as $product_id) {
        $legacy_slug = sanitize_title((string) get_post_meta($product_id, 'workshop_category', true));
        if (!$legacy_slug) {
            continue;
        }
        if (!term_exists($legacy_slug, 'wonom_workshop_category')) {
            $legacy_label = isset($category_labels[$legacy_slug])
                ? $category_labels[$legacy_slug]
                : ucwords(str_replace('-', ' ', $legacy_slug));
            wp_insert_term($legacy_label, 'wonom_workshop_category', array('slug' => $legacy_slug));
        }
        wp_set_object_terms($product_id, array($legacy_slug), 'wonom_workshop_category', false);
    }

    update_option('wonom_workshop_categories_migrated', 1, false);
    update_option('wonom_workshop_categories_migrated_v2', 1, false);
}
add_action('admin_init', 'wonom_migrate_workshop_categories', 30);

function wonom_workshop_product_columns($columns)
{
    return array(
        'cb' => isset($columns['cb']) ? $columns['cb'] : '<input type="checkbox">',
        'workshop_image' => 'Hình ảnh',
        'title' => 'Tên sản phẩm',
        'workshop_category' => 'Nhóm sản phẩm',
        'workshop_price' => 'Giá',
        'date' => isset($columns['date']) ? $columns['date'] : 'Ngày',
    );
}
add_filter('manage_wonom_workshop_posts_columns', 'wonom_workshop_product_columns');

function wonom_workshop_product_column_content($column, $post_id)
{
    if ('workshop_image' === $column) {
        $image_id = (int) get_post_meta($post_id, 'workshop_image', true);
        echo $image_id ? wp_get_attachment_image($image_id, array(70, 70)) : '—';
    } elseif ('workshop_category' === $column) {
        $terms = get_the_terms($post_id, 'wonom_workshop_category');
        echo !is_wp_error($terms) && $terms ? esc_html(implode(', ', wp_list_pluck($terms, 'name'))) : '—';
    } elseif ('workshop_price' === $column) {
        echo esc_html((string) get_post_meta($post_id, 'workshop_price', true));
    }
}
add_action('manage_wonom_workshop_posts_custom_column', 'wonom_workshop_product_column_content', 10, 2);
