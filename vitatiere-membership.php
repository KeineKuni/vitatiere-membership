<?php
/**
 * Plugin Name: 活力提爾會員制度
 * Description: 活力提爾會員制度
 * Version: 1.31
 * Author: Kuni
 */

if (!defined('ABSPATH')) exit;

//////////////////////////////////////////
// 註冊 WooCommerce endpoint（避免 404）
//////////////////////////////////////////
add_action('init', function() {
    add_rewrite_endpoint('member-level', EP_PAGES);
});

//////////////////////////////////////////
// 使用者後台顯示會員等級
//////////////////////////////////////////
add_filter('manage_users_columns', function($columns) {
    $columns['vt_member_level'] = '會員等級（一年內消費）';
    return $columns;
});

add_filter('manage_users_custom_column', function($value, $column_name, $user_id) {
    if ($column_name === 'vt_member_level') {
        $total = vt_get_user_annual_spending($user_id);
        $level = vt_get_member_level($total);
        return sprintf("%s (%s)", esc_html($level), number_format($total));
    }
    return $value;
}, 10, 3);

//////////////////////////////////////////
// 一年內消費計算
//////////////////////////////////////////
function vt_get_user_annual_spending($user_id) {
    if (!class_exists('WC_Order')) return 0;

    $one_year_ago = strtotime("-1 year");

    $orders = wc_get_orders([
        'customer_id' => $user_id,
        'status'      => 'completed',
        'limit'       => -1,
        'return'      => 'ids',
    ]);

    $total = 0;

    foreach ($orders as $order_id) {
        $order = wc_get_order($order_id);
        if (!$order) continue;
        $completed = $order->get_date_completed();
        if ($completed && $completed->getTimestamp() >= $one_year_ago) {
            $total += $order->get_total();
        }
    }

    return $total;
}

//////////////////////////////////////////
// 等級判斷
//////////////////////////////////////////
function vt_get_member_level($amount) {
    if ($amount >= 6000) return "黑鑽";
    if ($amount >= 4000) return "白金";
    if ($amount >= 2000) return "金";
    return "銀";
}

//////////////////////////////////////////
// 自動折扣
//////////////////////////////////////////
add_action('woocommerce_cart_calculate_fees', function($cart) {
    if (is_admin() && !defined('DOING_AJAX')) return;

    $user_id = get_current_user_id();
    if (!$user_id) return;

    $total = vt_get_user_annual_spending($user_id);
    $level = vt_get_member_level($total);

    $discount_rate = 0;

    switch ($level) {
        case "金":
        case "白金":
            $discount_rate = 0.02;
            break;
        case "黑鑽":
            $discount_rate = 0.04;
            break;
    }

    if ($discount_rate > 0) {
        $discount = $cart->get_subtotal() * $discount_rate;
        $cart->add_fee("{$level}卡專屬折扣", -$discount);
    }
});

//////////////////////////////////////////
// 會員中心 → 新增「會員等級」頁面
//////////////////////////////////////////

// 左側選單新增「會員等級」 (純文字)
add_filter('woocommerce_account_menu_items', function($items) {
    $new_items = [];
    foreach ($items as $key => $label) {
        $new_items[$key] = $label;
        if ($key === 'edit-account') {
            $new_items['member-level'] = '會員等級';
        }
    }
    return $new_items;
});

// 確保 Dashicons 載入
add_action('wp_enqueue_scripts', function() {
    wp_enqueue_style('dashicons');
});

// CSS 加實心星星（預設大小與顏色）
add_action('wp_head', function() {
    echo '<style>
    .woocommerce-MyAccount-navigation li a[href*="member-level"]::before {
        font-family: "Dashicons";
        content: "\f155"; /* 實心星星 */
    }
    </style>';
});

// 會員等級頁面內容
add_action('woocommerce_account_member-level_endpoint', function() {

    $user_id = get_current_user_id();
    $total = vt_get_user_annual_spending($user_id);
    $level = vt_get_member_level($total);

    // 等級顏色設定
    $level_colors = [
        '銀'    => '#B0B0B0',
        '金'    => '#d4af37',
        '白金'  => '#e5e4e2',
        '黑鑽'  => '#000000'
    ];
    $badge_bg = $level_colors[$level] ?? '#888';

    // 文字顏色設定
    $text_color = ($level === '黑鑽') ? '#ffffff' : '#000000';

    echo '<div class="vt-card" style="background:#fff; border-radius:12px; padding:24px; margin-bottom:32px; box-shadow:0 4px 12px rgba(0,0,0,0.08);">';
    echo '<h2 style="font-size:24px; font-weight:600; margin-bottom:16px;">我的會員等級</h2>';

    // 目前等級徽章
    echo '<p style="font-size:18px; margin:4px 0;">目前等級： 
            <span style="display:inline-block; padding:6px 14px; border-radius:50px; font-weight:bold; font-size:16px; 
                         background:' . esc_attr($badge_bg) . '; color:' . esc_attr($text_color) . '; 
                         border:1px solid #000;">
                 ' . esc_html($level) . '
            </span>
          </p>';

    // 累積消費
    echo '<p style="font-size:18px; margin:15px 0 4px 0;">一年內累積消費：<strong>' . number_format($total) . ' 元</strong></p>';

    // 會員制度圖片
    // 會員制度圖片
    $img_url1 = "https://i.postimg.cc/ydCxcBQZ/1.webp";
    $img_url2 = "https://i.postimg.cc/bJfrk8CS/2.webp";

    echo '<div style="margin-top:28px;">
            <img src="' . esc_url($img_url1) . '" 
                alt="會員制度1" 
                style="width:100%; max-width:100%; border-radius:10px; margin-bottom:20px;">

            <img src="' . esc_url($img_url2) . '" 
                alt="會員制度2" 
                style="width:100%; max-width:100%; border-radius:10px;">
        </div>';

    echo '</div>';
});

/**
 * 前端編輯帳號：生日欄位（位置：Email 下方、改密碼上方）
 * 只顯示月/日，動態調整日期
 */
add_action('woocommerce_edit_account_form', function() {

    $user_id = get_current_user_id();
    $birthday = get_user_meta($user_id, 'birthday_mmdd', true);
    $mm = $dd = '';

    if ($birthday && strpos($birthday, '-') !== false) {
        list($mm, $dd) = explode('-', $birthday);
    }

    ?>
    <p class="woocommerce-form-row woocommerce-form-row--wide form-row form-row-wide" id="birthday-field">
        <label for="birthday_mm">生日</label>

        <select name="birthday_mm" id="birthday_mm" style="width:80px; margin-right:10px;">
            <option value="">月</option>
            <?php for ($i=1; $i<=12; $i++): ?>
                <option value="<?php echo $i; ?>" <?php selected(intval($mm), $i); ?>><?php echo $i; ?></option>
            <?php endfor; ?>
        </select>

        <select name="birthday_dd" id="birthday_dd" style="width:80px;">
            <option value="">日</option>
            <?php
            $days_in_month = 31;
            if ($mm == 2) $days_in_month = 29;
            elseif (in_array($mm, [4,6,9,11])) $days_in_month = 30;

            for ($i=1; $i<=$days_in_month; $i++): ?>
                <option value="<?php echo $i; ?>" <?php selected(intval($dd), $i); ?>><?php echo $i; ?></option>
            <?php endfor; ?>
        </select>
    </p>

    <script>
    document.addEventListener('DOMContentLoaded', function() {
        const monthSelect = document.getElementById('birthday_mm');
        const daySelect = document.getElementById('birthday_dd');

        const updateDays = () => {
            const month = parseInt(monthSelect.value);
            let days = 31;
            if (month === 2) days = 29;
            else if ([4,6,9,11].includes(month)) days = 30;

            const currentDay = parseInt(daySelect.value);
            daySelect.innerHTML = '';
            daySelect.appendChild(new Option('日', ''));

            for (let i=1; i<=days; i++) {
                const opt = new Option(i, i);
                if (i === currentDay) opt.selected = true;
                daySelect.appendChild(opt);
            }
        };

        monthSelect.addEventListener('change', updateDays);
    });
    </script>
    <?php
}, 5); // 優先順序改成 5，比 Email hook 早跑，保證出現在 Email 下方

/**
 * 儲存生日欄位（格式 MM-DD）
 */
add_action('woocommerce_save_account_details', function($user_id) {
    $mm = isset($_POST['birthday_mm']) ? intval($_POST['birthday_mm']) : 0;
    $dd = isset($_POST['birthday_dd']) ? intval($_POST['birthday_dd']) : 0;

    if ($mm && $dd) {
        $birthday = sprintf('%02d-%02d', $mm, $dd);
        update_user_meta($user_id, 'birthday_mmdd', $birthday);
    }
}, 10, 1);

/**
 * ----------------------------------------------
 * 後台使用者列表：新增生日欄位
 * ----------------------------------------------
 */
add_filter('manage_users_columns', function($columns) {
    $columns['birthday_mmdd'] = '生日';
    return $columns;
});

add_filter('manage_users_custom_column', function($value, $column_name, $user_id) {
    if ($column_name === 'birthday_mmdd') {
        $birthday = get_user_meta($user_id, 'birthday_mmdd', true);
        if ($birthday) {
            list($mm, $dd) = explode('-', $birthday);
            return sprintf('%02d 月 %02d 日', $mm, $dd);
        }
        return '-';
    }
    return $value;
}, 10, 3);

add_filter('manage_users_sortable_columns', function($columns) {
    $columns['birthday_mmdd'] = 'birthday_mmdd';
    return $columns;
});


/**
 * ----------------------------------------------
 * 後台編輯頁（user profile）新增生日欄位
 * ----------------------------------------------
 */
function vt_admin_user_birthday_field($user) {
    $birthday = get_user_meta($user->ID, 'birthday_mmdd', true);
    $mm = $dd = '';

    if ($birthday && strpos($birthday, '-') !== false) {
        list($mm, $dd) = explode('-', $birthday);
    }
    ?>

    <h2>生日資料</h2>
    <table class="form-table">
        <tr>
            <th><label for="birthday_mm">生日</label></th>
            <td>
                <select name="birthday_mm" id="birthday_mm">
                    <option value="">月</option>
                    <?php for ($i=1; $i<=12; $i++): ?>
                        <option value="<?php echo $i; ?>" <?php selected(intval($mm), $i); ?>><?php echo $i; ?></option>
                    <?php endfor; ?>
                </select>

                <select name="birthday_dd" id="birthday_dd">
                    <option value="">日</option>
                    <?php
                    $days_in_month = 31;
                    if ($mm == 2) $days_in_month = 29;
                    elseif (in_array($mm, [4,6,9,11])) $days_in_month = 30;

                    for ($i=1; $i<=$days_in_month; $i++): ?>
                        <option value="<?php echo $i; ?>" <?php selected(intval($dd), $i); ?>><?php echo $i; ?></option>
                    <?php endfor; ?>
                </select>

                <p class="description">僅需選擇 月 / 日（不含年份）。</p>
            </td>
        </tr>
    </table>

    <script>
    // 後台也需要動態日數
    document.addEventListener('DOMContentLoaded', function() {
        const mm = document.getElementById('birthday_mm');
        const dd = document.getElementById('birthday_dd');

        const updateDays = () => {
            const month = parseInt(mm.value);
            let days = 31;
            if (month === 2) days = 29;
            else if ([4,6,9,11].includes(month)) days = 30;

            const currentDay = parseInt(dd.value);

            dd.innerHTML = '';
            dd.appendChild(new Option('日', ''));

            for (let i=1; i<=days; i++) {
                const opt = new Option(i, i);
                if (i === currentDay) opt.selected = true;
                dd.appendChild(opt);
            }
        };

        mm.addEventListener('change', updateDays);
    });
    </script>

    <?php
}

add_action('show_user_profile', 'vt_admin_user_birthday_field');  // 自己看自己的 profile
add_action('edit_user_profile', 'vt_admin_user_birthday_field');  // 管理員編輯其他人


/**
 * ----------------------------------------------
 * 儲存後台編輯的生日欄位
 * ----------------------------------------------
 */
function vt_save_admin_user_birthday($user_id) {
    if (!current_user_can('edit_user', $user_id)) return;

    $mm = isset($_POST['birthday_mm']) ? intval($_POST['birthday_mm']) : 0;
    $dd = isset($_POST['birthday_dd']) ? intval($_POST['birthday_dd']) : 0;

    if ($mm && $dd) {
        $birthday = sprintf('%02d-%02d', $mm, $dd);
        update_user_meta($user_id, 'birthday_mmdd', $birthday);
    } else {
        delete_user_meta($user_id, 'birthday_mmdd');
    }
}
add_action('personal_options_update', 'vt_save_admin_user_birthday');
add_action('edit_user_profile_update', 'vt_save_admin_user_birthday');