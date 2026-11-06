<?php

function wonom_get_home_library_images()
{
    $rows = tr_options_field('wonom_home_options.home_library_images');
    $asset_url = trailingslashit(get_template_directory_uri()) . 'asset/img/';
    if (!is_array($rows) || !$rows) {
        $defaults = array('home_banner.webp', 'home-hero2.webp', 'home-hero3.webp', 'store.jpg', 'img_popup.webp', 'home_banner.webp', 'home-hero2.webp', 'store.jpg');
        $rows = array_map(static function ($filename) use ($asset_url) {
            return array('image' => $asset_url . $filename, 'tag' => 'WONOM');
        }, $defaults);
    }

    $resolve_image = function_exists('wonom_resolve_image_attachment')
        ? 'wonom_resolve_image_attachment'
        : static function ($image) {
            if (is_numeric($image)) {
                return wp_get_attachment_image_url((int) $image, 'full') ?: '';
            }
            if (is_array($image)) {
                $id = !empty($image['id']) ? (int) $image['id'] : 0;
                $url = $id ? (wp_get_attachment_image_url($id, 'full') ?: '') : '';
                return $url ?: (!empty($image['url']) ? esc_url_raw($image['url']) : '');
            }
            return is_string($image) ? esc_url_raw($image) : '';
        };

    $resolve_file = function_exists('wonom_resolve_file_attachment')
        ? 'wonom_resolve_file_attachment'
        : static function ($file) {
            if (is_numeric($file)) {
                return wp_get_attachment_url((int) $file) ?: '';
            }
            if (is_array($file)) {
                $attachment_id = isset($file['id']) ? (int) $file['id'] : 0;
                $url = $attachment_id ? wp_get_attachment_url($attachment_id) : '';
                return $url ?: (isset($file['url']) ? esc_url_raw($file['url']) : '');
            }
            return is_string($file) ? esc_url_raw($file) : '';
        };

    $images = array();
    foreach ($rows as $row) {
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

        $orig_url = '';
        if ($external_video) {
            $media_type = $external_video['type'];
            $url = $external_video['url'];
            $orig_url = isset($external_video['original_url']) ? $external_video['original_url'] : $url;
            if (!$image_url && 'youtube' === $media_type) {
                if (preg_match('/embed\/([A-Za-z0-9_-]{11})/', $url, $yt_m)) {
                    $image_url = 'https://img.youtube.com/vi/' . $yt_m[1] . '/hqdefault.jpg';
                }
            }
        } elseif ($video_url) {
            $media_type = 'video';
            $url = $video_url;
        } elseif ($image_url) {
            $media_type = 'image';
            $url = $image_url;
        } else {
            continue;
        }

        $tag = isset($row['tag']) ? sanitize_text_field($row['tag']) : '';
        $clean_tag = ltrim($tag, '#');
        $image_alt = $clean_tag && 0 !== strcasecmp($clean_tag, 'WONOM')
            ? $clean_tag . ' ¡¤ Wonom'
            : 'Wonom Culture Complex';

        $images[] = array(
            'type' => $media_type,
            'src' => $url,
            'originalUrl' => $orig_url,
            'thumbnail' => $image_url,
            'alt' => $image_alt,
            'tag' => $tag,
            'category' => 'all',
        );
    }
    return $images;
}
