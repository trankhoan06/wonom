<?php
/**
 * Blog detail popup. Same layout as the event popup (it shares the
 * "popup_tour event" styling); index.js fills it from wonom_get_home_blog.
 */
if (!defined('ABSPATH')) exit;

$blog_posts = function_exists('wonom_get_home_blog_posts') ? wonom_get_home_blog_posts() : array();
if (!$blog_posts) return;
$first = $blog_posts[0];
?>
<section class="popup_tour event blog_popup" aria-hidden="true">
    <div class="popup_tour_head">
        <div class="popup_tour_title heading h4 cl_cream h5_mb"><?php echo esc_html(wp_strip_all_tags((string) wonom_home_blog_option('home_blog_popup_title', 'BLOG WONOM'))); ?></div>
        <div class="popup_tour_img img_fullfill">
            <img src="<?php echo esc_url(get_template_directory_uri() . '/asset/img/ex_bg_bot.png'); ?>" alt="">
        </div>
        <div class="popup_tour_close btn" role="button" tabindex="0" aria-label="Đóng">
            <div class="popup_tour_close_inner btn-inner svg_full">
                <svg width="24" height="24" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
                    <path d="M18.043 4.54289C18.4335 4.15237 19.0666 4.15237 19.4571 4.54289C19.8475 4.93342 19.8476 5.56646 19.4571 5.95696L13.4141 11.9999L19.4571 18.0429C19.8475 18.4334 19.8476 19.0665 19.4571 19.457C19.0666 19.8475 18.4335 19.8474 18.043 19.457L12 13.414L5.95708 19.457C5.56658 19.8475 4.93355 19.8474 4.54302 19.457C4.15249 19.0664 4.15249 18.4334 4.54302 18.0429L10.586 11.9999L4.54302 5.95696C4.15249 5.56643 4.15249 4.93342 4.54302 4.54289C4.93354 4.15237 5.56655 4.15237 5.95708 4.54289L12 10.5859L18.043 4.54289Z" fill="#460700" />
                </svg>
            </div>
        </div>
    </div>
    <div class="container grid">
        <div class="popup_tour_sidebar">
            <div class="popup_tour_sidebar_card">
                <div class="popup_tour_sidebar_card_title heading h6 blog_popup_sidebar_title"><?php echo esc_html($first['title']); ?></div>
                <div class="popup_tour_sidebar_card_time txt_13 cl_meta">NGÀY ĐĂNG</div>
                <div class="popup_tour_sidebar_card_timedes txt_bold blog_popup_date"><?php echo esc_html($first['date']); ?></div>
                <div class="popup_tour_sidebar_card_cost txt_13 cl_meta blog_popup_category_label"<?php echo $first['category'] ? '' : ' hidden'; ?>>DANH MỤC</div>
                <div class="popup_tour_sidebar_card_costdes txt_bold blog_popup_category"<?php echo $first['category'] ? '' : ' hidden'; ?>><?php echo esc_html($first['category']); ?></div>
            </div>
            <div class="popup_tour_sidebar_title txt_title txt_18">BÀI VIẾT LIÊN QUAN</div>
            <div class="popup_tour_sidebar_suggest"></div>
        </div>
        <div class="popup_tour_content">
            <div class="popup_tour_content_img img_full blog_popup_img">
                <img src="<?php echo esc_url($first['popupImage']); ?>" alt="<?php echo esc_attr($first['imageAlt']); ?>">
            </div>
            <div class="popup_tour_content_txt">
                <div class="popup_tour_content_title txt_title h4 heading blog_popup_title"><?php echo esc_html($first['title']); ?></div>
                <div class="popup_tour_content_subtitle txt_18 txt_extrabold blog_popup_summary"<?php echo $first['summary'] ? '' : ' hidden'; ?>><?php echo esc_html($first['summary']); ?></div>
                <div class="popup_tour_content_des blog_popup_content"></div>
            </div>
        </div>
    </div>
    <div class="home_piano" aria-hidden="true">
        <div class="home_piano_item item1"></div>
        <div class="home_piano_item item2"></div>
        <div class="home_piano_item item3"></div>
        <div class="home_piano_item item4"></div>
        <div class="home_piano_item item5"></div>
    </div>
</section>
