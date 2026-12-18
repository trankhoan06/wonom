<?php

if (!defined('ABSPATH')) exit;

/**
 * Standalone, distraction-free member desk for staff:
 *   /quan-ly-thanh-vien/  (or ?wonom_member_desk=1 with plain permalinks)
 * Look up a member by card number, edit details and adjust points.
 * Only users with the capability below (administrators by default) can open it.
 */

const WONOM_MEMBER_DESK_SLUG = 'quan-ly-thanh-vien';

function wonom_member_desk_capability()
{
    return apply_filters('wonom_member_desk_capability', 'manage_options');
}

function wonom_member_desk_url($args = array())
{
    $base = get_option('permalink_structure')
        ? home_url('/' . WONOM_MEMBER_DESK_SLUG . '/')
        : add_query_arg('wonom_member_desk', '1', home_url('/'));
    return $args ? add_query_arg($args, $base) : $base;
}

function wonom_member_desk_rewrite()
{
    add_rewrite_rule('^' . WONOM_MEMBER_DESK_SLUG . '/?$', 'index.php?wonom_member_desk=1', 'top');
    if ('1' !== get_option('wonom_member_desk_rewrite_v1')) {
        flush_rewrite_rules(false);
        update_option('wonom_member_desk_rewrite_v1', '1', false);
    }
}
add_action('init', 'wonom_member_desk_rewrite');

function wonom_member_desk_query_vars($vars)
{
    $vars[] = 'wonom_member_desk';
    return $vars;
}
add_filter('query_vars', 'wonom_member_desk_query_vars');

/** Accepts "WN-000123", "wn-123" or just "123". */
function wonom_member_desk_find($code)
{
    $code = strtoupper(trim((string) $code));
    if ('' === $code) return 0;

    $candidates = array($code);
    if (preg_match('/^(?:WN-?)?(\d{1,9})$/', $code, $m)) {
        $candidates[] = 'WN-' . str_pad(ltrim($m[1], '0') ?: '0', 6, '0', STR_PAD_LEFT);
    }

    $query = new WP_Query(array(
        'post_type' => 'wonom_member',
        'post_status' => array('publish', 'draft', 'pending', 'private'),
        'posts_per_page' => 1,
        'fields' => 'ids',
        'no_found_rows' => true,
        'meta_query' => array(
            array('key' => '_wonom_member_number', 'value' => array_unique($candidates), 'compare' => 'IN'),
        ),
    ));
    return $query->posts ? absint($query->posts[0]) : 0;
}

const WONOM_MEMBER_DESK_PER_PAGE = 20;

/** Reads list state (search, filter, sort, page) from an array such as $_GET. */
function wonom_member_desk_list_state($source)
{
    $get = function ($key, $max = 100) use ($source) {
        return isset($source[$key]) ? substr(sanitize_text_field(wp_unslash($source[$key])), 0, $max) : '';
    };
    $q = trim($get('q'));
    // Phone numbers are stored as digits only (0xxxxxxxxx).
    if (preg_match('/^[\d\s.+()-]{4,}$/', $q)) {
        $q = preg_replace('/\D/', '', $q);
        if (0 === strpos($q, '84') && strlen($q) >= 11) $q = '0' . substr($q, 2);
    }
    $status = $get('status', 10);
    return array(
        'q' => $q,
        'status' => in_array($status, array('active', 'inactive'), true) ? $status : '',
        'sort' => 'name' === $get('sort', 10) ? 'name' : '',
        'pg' => max(1, absint($get('pg', 6))),
    );
}

/** Non-default list params only, for building URLs and hidden fields. */
function wonom_member_desk_list_args($state)
{
    $args = array();
    if ($state['q']) $args['q'] = $state['q'];
    if ($state['status']) $args['status'] = $state['status'];
    if ($state['sort']) $args['sort'] = $state['sort'];
    if ($state['pg'] > 1) $args['pg'] = $state['pg'];
    return $args;
}

function wonom_member_desk_list_query($state)
{
    $args = array(
        'post_type' => 'wonom_member',
        'post_status' => array('publish', 'draft', 'pending', 'private'),
        'posts_per_page' => WONOM_MEMBER_DESK_PER_PAGE,
        'paged' => $state['pg'],
        'orderby' => 'name' === $state['sort'] ? 'title' : 'date',
        'order' => 'name' === $state['sort'] ? 'ASC' : 'DESC',
    );
    if ($state['q']) {
        $args['s'] = $state['q'];
        $args['wonom_member_search'] = true; // see wonom_member_admin_search()
    }
    if ($state['status']) {
        $args['meta_query'] = array(array('key' => '_wonom_member_status', 'value' => $state['status']));
    }
    return new WP_Query($args);
}

function wonom_member_desk_notice($message = null, $type = 'error')
{
    $key = 'wonom_desk_notice_' . get_current_user_id();
    if (null !== $message) {
        set_transient($key, array('message' => (string) $message, 'type' => $type), MINUTE_IN_SECONDS);
        return null;
    }
    $notice = get_transient($key);
    delete_transient($key);
    return is_array($notice) ? $notice : null;
}

function wonom_member_desk_handle_save()
{
    $post_id = isset($_POST['member_id']) ? absint($_POST['member_id']) : 0;
    $nonce = isset($_POST['_wonom_desk_nonce']) ? sanitize_text_field(wp_unslash($_POST['_wonom_desk_nonce'])) : '';
    if (!$post_id || !wp_verify_nonce($nonce, 'wonom_desk_save_' . $post_id) || !current_user_can('edit_post', $post_id)) {
        wonom_member_desk_notice('Phiên làm việc đã hết hạn. Vui lòng thử lại.');
        wp_safe_redirect(wonom_member_desk_url());
        exit;
    }

    $field = function ($key) {
        return isset($_POST[$key]) ? wp_unslash($_POST[$key]) : '';
    };

    // If staff typed a new absolute value use it, otherwise start from the
    // stored value so concurrent adjustments are not lost.
    $current = (int) get_post_meta($post_id, '_wonom_points', true);
    $posted = (int) $field('points');
    $original = (int) $field('points_original');
    $base = $posted !== $original ? $posted : $current;
    $points = max(0, $base + (int) $field('points_delta'));

    $result = wonom_member_apply_update($post_id, array(
        'name' => $field('name'),
        'phone' => $field('phone'),
        'email' => $field('email'),
        'status' => $field('status'),
        'points' => $points,
    ));

    if (is_wp_error($result)) {
        wonom_member_desk_notice($result->get_error_message());
    } else {
        wonom_member_desk_notice('Đã cập nhật thành viên.', 'success');
    }
    $list = array();
    foreach (array('q', 'status', 'sort', 'pg') as $key) {
        if (isset($_POST['list_' . $key])) $list[$key] = $_POST['list_' . $key];
    }
    $number = (string) get_post_meta($post_id, '_wonom_member_number', true);
    $args = wonom_member_desk_list_args(wonom_member_desk_list_state($list));
    wp_safe_redirect(wonom_member_desk_url(array('code' => $number) + $args));
    exit;
}

function wonom_member_desk_route()
{
    if (!get_query_var('wonom_member_desk')) return;

    nocache_headers();
    header('X-Robots-Tag: noindex, nofollow', true);
    header('X-Frame-Options: SAMEORIGIN', true);

    if (!is_user_logged_in()) {
        auth_redirect();
        exit;
    }
    if (!current_user_can(wonom_member_desk_capability())) {
        wp_die('Bạn không có quyền truy cập trang này.', 'Không có quyền', array('response' => 403));
    }

    if ('POST' === strtoupper($_SERVER['REQUEST_METHOD'] ?? '')) {
        wonom_member_desk_handle_save();
    }

    $code = isset($_GET['code']) ? sanitize_text_field(wp_unslash($_GET['code'])) : '';
    $state = wonom_member_desk_list_state($_GET);

    // Typing a full card number (WN-…) in the search box opens that member directly.
    if (!$code && preg_match('/^WN-?\d+$/i', $state['q'])) {
        $exact = wonom_member_desk_find($state['q']);
        if ($exact) {
            $number = (string) get_post_meta($exact, '_wonom_member_number', true);
            wp_safe_redirect(wonom_member_desk_url(array('code' => $number) + wonom_member_desk_list_args($state)));
            exit;
        }
    }

    $member_id = $code ? wonom_member_desk_find($code) : 0;
    $list = $code ? null : wonom_member_desk_list_query($state);
    wonom_member_desk_render($code, $member_id, $state, $list, wonom_member_desk_notice());
    exit;
}
add_action('template_redirect', 'wonom_member_desk_route', 0);

function wonom_member_desk_render($code, $member_id, $state, $list, $notice)
{
    $list_args = wonom_member_desk_list_args($state);
    $plain = !get_option('permalink_structure');
    status_header(200);
    header('Content-Type: text/html; charset=UTF-8');

    $m = null;
    if ($member_id) {
        $meta = function ($key) use ($member_id) {
            return (string) get_post_meta($member_id, '_wonom_' . $key, true);
        };
        $log = get_post_meta($member_id, '_wonom_points_log', true);
        $m = array(
            'name' => $meta('name'),
            'phone' => $meta('phone'),
            'email' => $meta('email'),
            'number' => $meta('member_number'),
            'status' => $meta('member_status') ?: 'active',
            'points' => (int) $meta('points'),
            'verified_at' => $meta('verified_at'),
            'log' => is_array($log) ? array_slice($log, 0, 8) : array(),
        );
    }
    $user = wp_get_current_user();
    ?>
<!DOCTYPE html>
<html lang="vi">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex, nofollow">
<title>Quản lý thành viên · WONOM</title>
<style>
*{box-sizing:border-box}
body{margin:0;font:15px/1.5 -apple-system,BlinkMacSystemFont,"Segoe UI",Roboto,Helvetica,Arial,sans-serif;background:#f4f4f2;color:#1d1d1b}
.wrap{max-width:600px;margin:0 auto;padding:24px 16px 48px}
header{display:flex;justify-content:space-between;align-items:center;margin-bottom:20px}
header h1{font-size:18px;margin:0;letter-spacing:.02em}
header .who{font-size:13px;color:#6b6b66}
header .who a{color:inherit}
.card{background:#fff;border-radius:14px;padding:20px;box-shadow:0 1px 2px rgba(0,0,0,.05);margin-bottom:16px}
.search{display:flex;gap:8px}
input,select{font:inherit;width:100%;padding:10px 12px;border:1px solid #d6d6d1;border-radius:9px;background:#fff;color:inherit}
input:focus,select:focus{outline:2px solid #1d1d1b;outline-offset:-1px;border-color:transparent}
input[readonly]{background:#f4f4f2;color:#6b6b66}
button{font:inherit;font-weight:600;padding:10px 18px;border:0;border-radius:9px;background:#1d1d1b;color:#fff;cursor:pointer;white-space:nowrap}
button:hover{background:#000}
.notice{padding:10px 14px;border-radius:9px;margin-bottom:16px;font-weight:500}
.notice.success{background:#e7f7ed;color:#176b3a}
.notice.error{background:#fdebec;color:#a51d2d}
.empty{color:#6b6b66;text-align:center;padding:28px 0}
.head{display:flex;justify-content:space-between;gap:12px;align-items:flex-start;margin-bottom:18px}
.head h2{margin:0 0 2px;font-size:20px}
.num{font-family:ui-monospace,Consolas,monospace;color:#6b6b66}
.pill{display:inline-block;padding:3px 10px;border-radius:999px;font-size:13px;font-weight:600}
.pill.active{background:#e7f7ed;color:#176b3a}
.pill.inactive{background:#fdebec;color:#a51d2d}
.points{display:flex;align-items:center;justify-content:space-between;gap:16px;background:#f4f4f2;border-radius:12px;padding:16px;margin-bottom:18px}
.points .big{font-size:34px;font-weight:700;line-height:1}
.points small{display:block;color:#6b6b66;font-size:12px;margin-bottom:4px;text-transform:uppercase;letter-spacing:.05em}
.chips{display:flex;flex-wrap:wrap;gap:6px;margin-top:8px}
.chips button{padding:5px 10px;font-size:13px;background:#fff;color:#1d1d1b;border:1px solid #d6d6d1}
.chips button:hover{background:#ecece8}
.grid{display:grid;grid-template-columns:1fr 1fr;gap:12px}
.grid .full{grid-column:1/-1}
label{display:block;font-size:13px;font-weight:600;margin-bottom:4px}
.hint{font-size:12px;color:#6b6b66;margin-top:4px}
.actions{margin-top:18px;display:flex;justify-content:flex-end}
.log{margin:0;padding:0;list-style:none;font-size:13px}
.log li{display:flex;justify-content:space-between;gap:8px;padding:6px 0;border-top:1px solid #eee}
.log li:first-child{border-top:0}
.log .meta{color:#6b6b66}
h3{font-size:14px;margin:0 0 8px}
.filters{padding:14px}
.filter-row{display:flex;gap:8px;margin-top:8px}
.filter-row select{padding:7px 10px;font-size:14px}
.back{display:inline-block;margin:0 0 12px 4px;color:#1d1d1b;text-decoration:none;font-weight:600;font-size:14px}
.back:hover{text-decoration:underline}
.list-meta{font-size:13px;color:#6b6b66;margin:0 4px 8px}
.list-meta a{color:inherit}
.list{padding:4px 0}
.row{display:flex;justify-content:space-between;align-items:center;gap:12px;padding:12px 20px;border-top:1px solid #efefeb;color:inherit;text-decoration:none}
.row:first-child{border-top:0}
.row:hover{background:#fafaf8}
.row-main{min-width:0}
.row-main strong{display:block;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
.row-sub{font-size:13px;color:#6b6b66}
.row-sub .pill{padding:1px 7px;font-size:11px}
.row-points{font-weight:700;font-size:18px;text-align:right;white-space:nowrap}
.row-points small{display:block;font-size:11px;font-weight:500;color:#6b6b66}
.pager{display:flex;justify-content:space-between;align-items:center;font-size:14px;color:#6b6b66;padding:0 4px}
.pager a{color:#1d1d1b;font-weight:600;text-decoration:none;padding:8px 0}
@media (max-width:480px){.grid{grid-template-columns:1fr}.points{flex-direction:column;align-items:stretch}}
</style>
</head>
<body>
<div class="wrap">
    <header>
        <h1>WONOM · Thành viên</h1>
        <div class="who"><?php echo esc_html($user->display_name); ?> · <a href="<?php echo esc_url(wp_logout_url(wonom_member_desk_url())); ?>">Đăng xuất</a></div>
    </header>

    <?php if ($notice) : ?>
        <div class="notice <?php echo 'success' === $notice['type'] ? 'success' : 'error'; ?>"><?php echo esc_html($notice['message']); ?></div>
    <?php endif; ?>

    <form class="card filters" method="get" action="<?php echo esc_url(wonom_member_desk_url()); ?>">
        <?php if ($plain) : ?><input type="hidden" name="wonom_member_desk" value="1"><?php endif; ?>
        <div class="search">
            <input type="search" name="q" value="<?php echo esc_attr($state['q']); ?>" placeholder="Tìm theo tên, mã thành viên, SĐT hoặc email" autocomplete="off" <?php echo $m ? '' : 'autofocus'; ?>>
            <button type="submit">Tìm</button>
        </div>
        <div class="filter-row">
            <select name="status" onchange="this.form.submit()">
                <option value="">Tất cả trạng thái</option>
                <option value="active" <?php selected($state['status'], 'active'); ?>>Đang hoạt động</option>
                <option value="inactive" <?php selected($state['status'], 'inactive'); ?>>Tạm khóa</option>
            </select>
            <select name="sort" onchange="this.form.submit()">
                <option value="">Mới nhất</option>
                <option value="name" <?php selected($state['sort'], 'name'); ?>>Tên A–Z</option>
            </select>
        </div>
    </form>

    <?php if ($code) : ?>
        <a class="back" href="<?php echo esc_url(wonom_member_desk_url($list_args)); ?>">← Danh sách thành viên</a>
    <?php endif; ?>

    <?php if ($code && !$m) : ?>
        <div class="card empty">Không tìm thấy thành viên với mã <strong><?php echo esc_html($code); ?></strong>.</div>
    <?php elseif ($m) : ?>
        <form class="card" method="post" action="<?php echo esc_url(wonom_member_desk_url(array('code' => $m['number']) + $list_args)); ?>">
            <?php wp_nonce_field('wonom_desk_save_' . $member_id, '_wonom_desk_nonce'); ?>
            <?php foreach ($list_args as $key => $value) : ?>
                <input type="hidden" name="list_<?php echo esc_attr($key); ?>" value="<?php echo esc_attr((string) $value); ?>">
            <?php endforeach; ?>
            <input type="hidden" name="member_id" value="<?php echo esc_attr((string) $member_id); ?>">
            <input type="hidden" name="points_original" value="<?php echo esc_attr((string) $m['points']); ?>">

            <div class="head">
                <div>
                    <h2><?php echo esc_html($m['name']); ?></h2>
                    <div class="num"><?php echo esc_html($m['number']); ?></div>
                </div>
                <span class="pill <?php echo 'active' === $m['status'] ? 'active' : 'inactive'; ?>"><?php echo 'active' === $m['status'] ? 'Đang hoạt động' : 'Tạm khóa'; ?></span>
            </div>

            <div class="points">
                <div>
                    <small>Điểm hiện tại</small>
                    <div class="big" id="pointsPreview"><?php echo esc_html(number_format_i18n($m['points'])); ?></div>
                </div>
                <div style="flex:1;max-width:260px">
                    <label for="points_delta">Cộng / trừ điểm</label>
                    <input type="number" step="1" id="points_delta" name="points_delta" placeholder="VD: 50 hoặc -20">
                    <div class="chips">
                        <?php foreach (array(10, 50, 100, -10, -50) as $chip) : ?>
                            <button type="button" data-delta="<?php echo (int) $chip; ?>"><?php echo $chip > 0 ? '+' . $chip : $chip; ?></button>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>

            <div class="grid">
                <div class="full">
                    <label for="name">Họ và tên</label>
                    <input id="name" name="name" type="text" maxlength="80" value="<?php echo esc_attr($m['name']); ?>" required>
                </div>
                <div>
                    <label for="phone">Số điện thoại</label>
                    <input id="phone" name="phone" type="tel" maxlength="20" value="<?php echo esc_attr($m['phone']); ?>" required>
                </div>
                <div>
                    <label for="email">Email</label>
                    <input id="email" name="email" type="email" maxlength="190" value="<?php echo esc_attr($m['email']); ?>" required>
                </div>
                <div>
                    <label for="points">Đặt điểm</label>
                    <input id="points" name="points" type="number" min="0" step="1" value="<?php echo esc_attr((string) $m['points']); ?>">
                    <div class="hint">Chỉ sửa khi cần đặt lại tổng điểm.</div>
                </div>
                <div>
                    <label for="status">Trạng thái</label>
                    <select id="status" name="status">
                        <option value="active" <?php selected($m['status'], 'active'); ?>>Đang hoạt động</option>
                        <option value="inactive" <?php selected($m['status'], 'inactive'); ?>>Tạm khóa</option>
                    </select>
                </div>
                <div class="full">
                    <label>Mã thành viên</label>
                    <input type="text" value="<?php echo esc_attr($m['number']); ?>" readonly>
                    <div class="hint">Mã đã cấp thẻ, không thể thay đổi.<?php if ($m['verified_at']) echo ' Xác nhận lúc ' . esc_html($m['verified_at']) . '.'; ?></div>
                </div>
            </div>

            <div class="actions"><button type="submit">Lưu thay đổi</button></div>
        </form>

        <?php if ($m['log']) : ?>
            <div class="card">
                <h3>Lịch sử điểm</h3>
                <ul class="log">
                    <?php foreach ($m['log'] as $entry) :
                        $diff = (int) $entry['to'] - (int) $entry['from']; ?>
                        <li>
                            <span><strong><?php echo esc_html(($diff > 0 ? '+' : '') . number_format_i18n($diff)); ?></strong> → <?php echo esc_html(number_format_i18n((int) $entry['to'])); ?></span>
                            <span class="meta"><?php echo esc_html(trim($entry['time'] . ' · ' . $entry['user'], ' ·')); ?></span>
                        </li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>

        <script>
        (function () {
            var delta = document.getElementById('points_delta');
            var abs = document.getElementById('points');
            var preview = document.getElementById('pointsPreview');
            function update() {
                var total = Math.max(0, (parseInt(abs.value, 10) || 0) + (parseInt(delta.value, 10) || 0));
                preview.textContent = total.toLocaleString('vi-VN');
            }
            document.querySelectorAll('[data-delta]').forEach(function (btn) {
                btn.addEventListener('click', function () {
                    delta.value = (parseInt(delta.value, 10) || 0) + parseInt(btn.dataset.delta, 10);
                    update();
                });
            });
            delta.addEventListener('input', update);
            abs.addEventListener('input', update);
        })();
        </script>
    <?php elseif ($list) :
        $total = (int) $list->found_posts;
        $pages = (int) $list->max_num_pages; ?>
        <div class="list-meta">
            <?php if ($state['q']) : ?>
                <?php echo esc_html(number_format_i18n($total)); ?> kết quả cho “<?php echo esc_html($state['q']); ?>” · <a href="<?php echo esc_url(wonom_member_desk_url(array_diff_key($list_args, array('q' => 1, 'pg' => 1)))); ?>">Xóa tìm kiếm</a>
            <?php else : ?>
                <?php echo esc_html(number_format_i18n($total)); ?> thành viên
            <?php endif; ?>
        </div>

        <?php if (!$list->posts) : ?>
            <div class="card empty">Không có thành viên nào phù hợp.</div>
        <?php else : ?>
            <div class="card list">
                <?php foreach ($list->posts as $row) :
                    $row_number = (string) get_post_meta($row->ID, '_wonom_member_number', true);
                    $row_active = 'inactive' !== get_post_meta($row->ID, '_wonom_member_status', true);
                    $row_name = (string) get_post_meta($row->ID, '_wonom_name', true) ?: $row->post_title;
                    $row_phone = (string) get_post_meta($row->ID, '_wonom_phone', true);
                    $row_points = (int) get_post_meta($row->ID, '_wonom_points', true);
                    $row_url = wonom_member_desk_url(array('code' => $row_number) + $list_args); ?>
                    <a class="row" href="<?php echo esc_url($row_url); ?>">
                        <span class="row-main">
                            <strong><?php echo esc_html($row_name); ?></strong>
                            <span class="row-sub">
                                <span class="num"><?php echo esc_html($row_number); ?></span>
                                <?php if ($row_phone) echo ' · ' . esc_html($row_phone); ?>
                                <?php if (!$row_active) : ?> · <span class="pill inactive">Tạm khóa</span><?php endif; ?>
                            </span>
                        </span>
                        <span class="row-points"><?php echo esc_html(number_format_i18n($row_points)); ?><small>điểm</small></span>
                    </a>
                <?php endforeach; ?>
            </div>

            <?php if ($pages > 1) :
                $page_url = function ($n) use ($list_args) {
                    $args = $list_args;
                    unset($args['pg']);
                    if ($n > 1) $args['pg'] = $n;
                    return wonom_member_desk_url($args);
                }; ?>
                <nav class="pager">
                    <?php if ($state['pg'] > 1) : ?>
                        <a href="<?php echo esc_url($page_url($state['pg'] - 1)); ?>">← Trước</a>
                    <?php else : ?><span></span><?php endif; ?>
                    <span>Trang <?php echo (int) $state['pg']; ?> / <?php echo (int) $pages; ?></span>
                    <?php if ($state['pg'] < $pages) : ?>
                        <a href="<?php echo esc_url($page_url($state['pg'] + 1)); ?>">Sau →</a>
                    <?php else : ?><span></span><?php endif; ?>
                </nav>
            <?php endif; ?>
        <?php endif; ?>
    <?php endif; ?>
</div>
</body>
</html>
    <?php
}

/** Shortcut in wp-admin under "Thành viên WONOM". */
function wonom_member_desk_admin_menu()
{
    global $submenu;
    $parent = 'edit.php?post_type=wonom_member';
    if (current_user_can(wonom_member_desk_capability())) {
        $submenu[$parent][] = array('Trang tra cứu nhanh ↗', wonom_member_desk_capability(), wonom_member_desk_url());
    }
}
add_action('admin_menu', 'wonom_member_desk_admin_menu', 99);
