<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

////////////////////////////////////////////////////////////////////////////////////////////
//  購物車自動折扣
////////////////////////////////////////////////////////////////////////////////////////////
add_action( 'woocommerce_cart_calculate_fees', function( $cart ) {
    if ( is_admin() && ! defined( 'DOING_AJAX' ) ) return;

    $user_id = get_current_user_id();
    if ( ! $user_id ) return;

    $total = vt_get_user_annual_spending( $user_id );
    $level = vt_get_member_level( $total );

    $discount_rate = 0;

    switch ( $level ) {
        case "金":
        case "白金":
            $discount_rate = 0.02;
            break;
        case "黑鑽":
            $discount_rate = 0.04;
            break;
    }

    if ( $discount_rate > 0 ) {
        $discount = $cart->get_subtotal() * $discount_rate;
        $cart->add_fee( "{$level}卡專屬折扣", -$discount );
    }
});

////////////////////////////////////////////////////////////////////////////////////////////
//  會員中心：新增選單項目
////////////////////////////////////////////////////////////////////////////////////////////
add_filter( 'woocommerce_account_menu_items', function( $items ) {
    $new_items = [];
    foreach ( $items as $key => $label ) {
        $new_items[$key] = $label;
        if ( $key === 'edit-account' ) {
            $new_items['member-level'] = '會員等級';
        }
    }
    return $new_items;
});

////////////////////////////////////////////////////////////////////////////////////////////
//  載入樣式與 icon
////////////////////////////////////////////////////////////////////////////////////////////
add_action( 'wp_enqueue_scripts', function() {
    wp_enqueue_style( 'dashicons' );
});

add_action( 'wp_head', function() {
    echo '<style>
    .woocommerce-MyAccount-navigation li a[href*="member-level"]::before {
        font-family: "Dashicons";
        content: "\f155"; /* 實心星星 */
    }
    </style>';
});

////////////////////////////////////////////////////////////////////////////////////////////
//  會員中心：會員等級頁面內容
////////////////////////////////////////////////////////////////////////////////////////////
add_action( 'woocommerce_account_member-level_endpoint', function() {
    $user_id = get_current_user_id();
    $total   = vt_get_user_annual_spending( $user_id );
    $level   = vt_get_member_level( $total );

    $level_colors = [
        '銀'   => '#B0B0B0',
        '金'   => '#d4af37',
        '白金' => '#e5e4e2',
        '黑鑽' => '#000000'
    ];
    $badge_bg   = $level_colors[$level] ?? '#888';
    $text_color = ( $level === '黑鑽' ) ? '#ffffff' : '#000000';

    echo '<div class="vt-card" style="background:#fff; border-radius:12px; padding:24px; margin-bottom:32px; box-shadow:0 4px 12px rgba(0,0,0,0.08);">';
    echo '<h2 style="font-size:24px; font-weight:600; margin-bottom:16px;">我的會員等級</h2>';

    echo '<p style="font-size:18px; margin:4px 0;">目前等級： 
            <span style="display:inline-block; padding:6px 14px; border-radius:50px; font-weight:bold; font-size:16px; 
                         background:' . esc_attr( $badge_bg ) . '; color:' . esc_attr( $text_color ) . '; 
                         border:1px solid #000;">
                 ' . esc_html( $level ) . '
            </span>
          </p>';

    echo '<p style="font-size:18px; margin:15px 0 4px 0;">一年內累積消費：<strong>' . number_format( $total ) . ' 元</strong></p>';

    $img_url1 = "https://vitatiere.com.tw/wp-content/uploads/2025/12/member_special.webp";
    $img_url2 = "https://vitatiere.com.tw/wp-content/uploads/2025/12/member_level.webp";

    echo '<div style="margin-top:28px;">
            <img src="' . esc_url( $img_url1 ) . '" alt="會員制度1" style="width:100%; max-width:100%; border-radius:10px; margin-bottom:20px;">
            <img src="' . esc_url( $img_url2 ) . '" alt="會員制度2" style="width:100%; max-width:100%; border-radius:10px;">
        </div>';
    echo '</div>';
});

////////////////////////////////////////////////////////////////////////////////////////////
//  前端編輯帳號：新增生日欄位 UI
////////////////////////////////////////////////////////////////////////////////////////////
add_action( 'woocommerce_edit_account_form', function() {
    $user_id  = get_current_user_id();
    $birthday = get_user_meta( $user_id, 'birthday_mmdd', true );
    $mm = $dd = '';

    if ( $birthday && strpos( $birthday, '-' ) !== false ) {
        list( $mm, $dd ) = explode( '-', $birthday );
    }
    ?>
    <p class="woocommerce-form-row woocommerce-form-row--wide form-row form-row-wide" id="birthday-field">
        <label for="birthday_mm">生日</label>
        <select name="birthday_mm" id="birthday_mm" style="width:80px; margin-right:10px;">
            <option value="">月</option>
            <?php for ( $i = 1; $i <= 12; $i++ ): ?>
                <option value="<?php echo $i; ?>" <?php selected( intval( $mm ), $i ); ?>><?php echo $i; ?></option>
            <?php endfor; ?>
        </select>
        <select name="birthday_dd" id="birthday_dd" style="width:80px;">
            <option value="">日</option>
            <?php
            $days_in_month = 31;
            if ( $mm == 2 ) $days_in_month = 29;
            elseif ( in_array( $mm, [ 4, 6, 9, 11 ] ) ) $days_in_month = 30;

            for ( $i = 1; $i <= $days_in_month; $i++ ): ?>
                <option value="<?php echo $i; ?>" <?php selected( intval( $dd ), $i ); ?>><?php echo $i; ?></option>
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
}, 5 );

////////////////////////////////////////////////////////////////////////////////////////////
//  前端編輯帳號：儲存生日
////////////////////////////////////////////////////////////////////////////////////////////
add_action( 'woocommerce_save_account_details', function( $user_id ) {
    $mm = isset( $_POST['birthday_mm'] ) ? intval( $_POST['birthday_mm'] ) : 0;
    $dd = isset( $_POST['birthday_dd'] ) ? intval( $_POST['birthday_dd'] ) : 0;

    if ( $mm && $dd ) {
        $birthday = sprintf( '%02d-%02d', $mm, $dd );
        update_user_meta( $user_id, 'birthday_mmdd', $birthday );
    }
}, 10, 1 );
