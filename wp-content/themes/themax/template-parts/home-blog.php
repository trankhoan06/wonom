<?php
/**
 * Home "Blog" section: same layout and styling as the Event section, but the
 * cards are the latest blog posts and open the blog detail popup.
 */
if (!defined('ABSPATH')) exit;

$blog_posts = function_exists('wonom_get_home_blog_posts') ? wonom_get_home_blog_posts() : array();
if (!$blog_posts) return;
$blog_option = 'wonom_home_blog_option';

$blog_asset_url = trailingslashit(get_template_directory_uri()) . 'asset/img/';
$blog_subtitle = html_entity_decode((string) $blog_option('home_blog_subtitle', 'BLOG'), ENT_QUOTES | ENT_HTML5, 'UTF-8');
$blog_title = html_entity_decode((string) $blog_option('home_blog_title', "Tin tức & câu chuyện\ntừ WONOM"), ENT_QUOTES | ENT_HTML5, 'UTF-8');
$blog_title_lines = preg_split('/\r\n|\r|\n/', wp_strip_all_tags($blog_title));
?>
<section id="blog" class="home_event home_blog pa_section">
    <div class="container">
        <div class="home_event_subtitle txt_title txt_center"><?php echo esc_html(wp_strip_all_tags($blog_subtitle)); ?></div>
        <div class="home_event_title h2 h4_mb heading txt_center"><?php echo implode('<br>', array_map('esc_html', $blog_title_lines)); ?></div>
        <div class="home_event_card_super">
            <div class="home_event_card swiper">
                <div class="home_event_card_wrap swiper-wrapper">
                    <?php foreach ($blog_posts as $blog_post) : ?>
                        <a class="home_event_card_item svg_rotate_wrap swiper-slide" href="<?php echo esc_url($blog_post['url']); ?>" data-blog-id="<?php echo (int) $blog_post['id']; ?>">
                            <div class="home_event_card_item_img img_fullfill img-hover">
                                <img src="<?php echo esc_url($blog_post['image']); ?>" alt="<?php echo esc_attr($blog_post['imageAlt']); ?>" loading="lazy" decoding="async">
                            </div>
                            <div class="home_event_card_item_txt">
                                <div class="home_event_card_item_txt_subtitle txt_title txt_13"><?php echo esc_html($blog_post['date']); ?></div>
                                <div class="home_event_card_item_txt_inner">
                                    <div class="home_event_card_item_txt_content">
                                        <div class="home_event_card_item_txt_title txt_18 txt_extrabold"><?php echo esc_html($blog_post['title']); ?></div>
                                        <?php if ($blog_post['excerpt']) : ?>
                                            <div class="home_event_card_item_txt_des txt_14"><?php echo esc_html($blog_post['excerpt']); ?></div>
                                        <?php endif; ?>
                                    </div>
                                    <div class="home_event_card_item_txt_icon svg_full svg_rotate">
                                        <svg width="24" height="24" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
                                            <g opacity="0.4">
                                                <path d="M7 7L17 17" stroke="#460700" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" />
                                                <path d="M8 16.9998L17 16.9998L17 7.99976" stroke="#460700" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" />
                                            </g>
                                        </svg>
                                    </div>
                                </div>
                                <?php if ($blog_post['category']) : ?>
                                    <div class="home_event_card_item_label cl_dark_brown txt_uppercase txt_13 txt_bold"><?php echo esc_html($blog_post['category']); ?></div>
                                <?php endif; ?>
                            </div>
                        </a>
                    <?php endforeach; ?>
                </div>
            </div>
            <div class="home_event_card_item_button bg_white btn home_event_card_item_button_next" aria-label="Bài tiếp theo">
                <div class="home_event_card_item_button_inner btn-inner svg_full">
                    <svg width="20" height="20" viewBox="0 0 20 20" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
                        <path d="M4.10744 9.99998L15.8926 9.99998" stroke="#460700" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" />
                        <path d="M10.5892 15.3034L15.8925 10.0001L10.5892 4.69678" stroke="#460700" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" />
                    </svg>
                </div>
            </div>
            <div class="home_event_card_item_button bg_white btn home_event_card_item_button_prev" aria-label="Bài trước">
                <div class="home_explore_list_button_inner btn-inner svg_full">
                    <svg width="20" height="20" viewBox="0 0 20 20" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
                        <path d="M15.8926 9.99998L4.10744 9.99998" stroke="#460700" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" />
                        <path d="M9.41076 15.3034L4.10747 10.0001L9.41077 4.69678" stroke="#460700" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" />
                    </svg>
                </div>
            </div>
        </div>
        <div class="home_event_icon img_full icon1">
            <img src="<?php echo esc_url(wonom_get_home_image_url('home_event_decor_icon_1', $blog_asset_url . 'event_icon1.png')); ?>" alt="">
        </div>
        <div class="home_event_icon img_full icon2">
            <img src="<?php echo esc_url(wonom_get_home_image_url('home_event_decor_icon_2', $blog_asset_url . 'event_icon2.png')); ?>" alt="">
        </div>
    </div>
    <div class="home_event_bot img_full"></div>
    <script id="wonom-blog-data" type="application/json"><?php echo wp_json_encode($blog_posts, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT); ?></script>
</section>
