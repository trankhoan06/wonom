<?php

ob_start();
get_template_part('template-parts/layouts/home', 'library');
$library_markup = ob_get_clean();
$library_images = wonom_get_home_library_images();
if (!$library_markup || !$library_images || !class_exists('DOMDocument')) {
    echo $library_markup; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
    return;
}

$library_dom = new DOMDocument('1.0', 'UTF-8');
$library_state = libxml_use_internal_errors(true);
$library_dom->loadHTML('<?xml encoding="utf-8" ?><div id="wonom-library-root">' . $library_markup . '</div>', LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD);
libxml_clear_errors();
libxml_use_internal_errors($library_state);
$library_xpath = new DOMXPath($library_dom);
$library_class = static function ($name) {
    return 'contains(concat(" ", normalize-space(@class), " "), " ' . $name . ' ")';
};
$library_first = static function ($query, $context = null) use ($library_xpath) {
    $nodes = $library_xpath->query($query, $context);
    return $nodes && $nodes->length ? $nodes->item(0) : null;
};
$library_set_text = static function ($node, $text) use ($library_dom) {
    if (!$node) return;
    while ($node->firstChild) $node->removeChild($node->firstChild);
    $decoded = html_entity_decode((string) $text, ENT_QUOTES, 'UTF-8');
    $node->appendChild($library_dom->createTextNode($decoded));
};
$library_option = static function ($field, $fallback) {
    $value = tr_options_field('wonom_home_options.' . $field);
    return null === $value || false === $value || '' === $value ? $fallback : $value;
};

$section = $library_dom->getElementById('library');
$library_set_text($library_first('.//*[' . $library_class('home_space_left_subtitle') . ']', $section), $library_option('home_library_subtitle', 'BÊN TRONG WONOM THẾ NÀO!'));

$library_title_node = $library_first('.//*[' . $library_class('home_event_title') . ']', $section);
if ($library_title_node) {
    while ($library_title_node->firstChild) $library_title_node->removeChild($library_title_node->firstChild);
    $raw_library_title = html_entity_decode((string) $library_option('home_library_title', 'Những khoảnh khắc của không gian.'), ENT_QUOTES, 'UTF-8');
    $title_lines = preg_split('/\r\n|\r|\n/', $raw_library_title);
    foreach ($title_lines as $index => $line) {
        if ($index) $library_title_node->appendChild($library_dom->createElement('br'));
        $library_title_node->appendChild($library_dom->createTextNode($line));
    }
}

$library_set_text($library_first('.//*[' . $library_class('home_space_left_des') . ']', $section), $library_option('home_library_description', 'Không gian chạm và tận hưởng văn hóa đời thường Hàn Quốc ngay tại Sài Gòn, mở ra nhịp cầu kết nối văn hóa hai quốc gia.'));
$library_set_text($library_first('.//*[' . $library_class('home_space_left_button') . ']//*[' . $library_class('btn-inner') . ']', $section), 'XEM TẤT CẢ HÌNH ẢNH');
$library_decor_icon = $library_first('.//*[' . $library_class('home_space_icon') . ']//img', $section);
if ($library_decor_icon) {
    $library_decor_icon->setAttribute(
        'src',
        wonom_get_home_image_url(
            'home_library_decor_icon',
            trailingslashit(get_template_directory_uri()) . 'asset/img/space_icon1.png'
        )
    );
}

$tracks = $library_xpath->query('.//*[' . $library_class('home_space_right_card_wrap') . ']', $section);
if ($tracks && $tracks->length >= 2) {
    foreach ($tracks as $track) while ($track->firstChild) $track->removeChild($track->firstChild);
    $track_positions = array(0, 0);
    foreach ($library_images as $index => $item) {
        $track_index = $index % 2;
        $track_position = $track_positions[$track_index]++;
        $is_square = 0 === $track_index
            ? 0 === $track_position % 2
            : 1 === $track_position % 2;
        $track = $tracks->item($track_index);

        $media_type = isset($item['type']) ? $item['type'] : 'image';
        $is_video = in_array($media_type, array('video', 'youtube', 'facebook'), true);
        $thumb_src = !empty($item['thumbnail']) ? $item['thumbnail'] : ($media_type === 'image' ? $item['src'] : '');
        if (!$thumb_src) {
            $thumb_src = trailingslashit(get_template_directory_uri()) . 'asset/img/store.jpg';
        }

        $slide = $library_dom->createElement('div');
        $slide_class = 'home_space_right_card_item swiper-slide ' . ($is_square ? 'is-square' : 'is-portrait');
        if ($is_video) {
            $slide_class .= ' is-video';
        }
        $slide->setAttribute('class', $slide_class);
        $slide->setAttribute('data-explore-popup', 'library');
        $slide->setAttribute('data-explore-view', 'gallery');
        $slide->setAttribute('data-media-src', $item['src']);
        $slide->setAttribute('role', 'button');
        $slide->setAttribute('tabindex', '0');

        $image_wrap = $library_dom->createElement('div');
        $image_wrap->setAttribute('class', 'home_space_right_card_item_img img_fullfill');

        if ('video' === $media_type) {
            $video = $library_dom->createElement('video');
            $video->setAttribute('class', 'home_space_video_preview');
            $video->setAttribute('src', $item['src']);
            $video->setAttribute('autoplay', 'autoplay');
            $video->setAttribute('muted', 'muted');
            $video->setAttribute('loop', 'loop');
            $video->setAttribute('playsinline', 'playsinline');
            $video->setAttribute('webkit-playsinline', 'webkit-playsinline');
            $video->setAttribute('preload', 'auto');
            $video->setAttribute('tabindex', '-1');
            if ($thumb_src) {
                $video->setAttribute('poster', $thumb_src);
            }
            $image_wrap->appendChild($video);
        } elseif ('youtube' === $media_type) {
            $yt_src = $item['src'];
            if (preg_match('#embed/([A-Za-z0-9_-]{11})#', $yt_src, $yt_matches)) {
                $yt_id = $yt_matches[1];
                $yt_src = 'https://www.youtube-nocookie.com/embed/' . $yt_id . '?autoplay=1&mute=1&controls=0&showinfo=0&rel=0&loop=1&playlist=' . $yt_id . '&playsinline=1&disablekb=1&modestbranding=1';
            } elseif (false === strpos($yt_src, 'autoplay=')) {
                $yt_src .= (false !== strpos($yt_src, '?') ? '&' : '?') . 'autoplay=1&mute=1&controls=0&showinfo=0&rel=0&loop=1&playsinline=1&disablekb=1';
            }
            $iframe = $library_dom->createElement('iframe');
            $iframe->setAttribute('class', 'home_space_video_preview');
            $iframe->setAttribute('src', $yt_src);
            $iframe->setAttribute('allow', 'autoplay; encrypted-media');
            $iframe->setAttribute('tabindex', '-1');
            $image_wrap->appendChild($iframe);
        } elseif ('facebook' === $media_type) {
            $fb_src = $item['src'];
            if (false === strpos($fb_src, 'autoplay=')) {
                $fb_src .= (false !== strpos($fb_src, '?') ? '&' : '?') . 'autoplay=1&muted=1';
            }
            $iframe = $library_dom->createElement('iframe');
            $iframe->setAttribute('class', 'home_space_video_preview wonom-facebook-direct-player');
            $iframe->setAttribute('src', $fb_src);
            $iframe->setAttribute('allow', 'autoplay; encrypted-media; picture-in-picture');
            $iframe->setAttribute('tabindex', '-1');
            $image_wrap->appendChild($iframe);
        } else {
            $image = $library_dom->createElement('img');
            $image->setAttribute('src', $thumb_src);
            $image->setAttribute('alt', $item['alt']);
            $image_wrap->appendChild($image);
        }

        $overlay = $library_dom->createElement('div');
        $overlay->setAttribute('class', 'home_space_card_overlay');
        $overlay->setAttribute('aria-hidden', 'true');
        $image_wrap->appendChild($overlay);

        $tag = $library_dom->createElement('div');
        $tag->setAttribute('class', 'home_space_right_card_item_tag txt_14 txt_bold');
        $tag->appendChild($library_dom->createTextNode(html_entity_decode((string) $item['tag'], ENT_QUOTES, 'UTF-8')));
        $slide->appendChild($image_wrap);
        $slide->appendChild($tag);
        $track->appendChild($slide);
    }
}

$output = $section ? $library_dom->saveHTML($section) : $library_markup;
$asset_url = trailingslashit(get_template_directory_uri()) . 'asset/';
$output = preg_replace('/(?<=["\'])(?:\.\/|\/)?asset\//', $asset_url, $output);
echo $output; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
