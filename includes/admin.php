<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * 後台使用者列表：新增欄位標題 (等級 & 生日)
 */
add_filter( 'manage_users_columns', function( $columns ) {
    $columns['vt_member_level'] = '會員等級（一年內消費）';
    $columns['birthday_mmdd']   = '生日';
    return $columns;
});

/**
 * 後台使用者列表：顯示欄位內容
 */
add_filter( 'manage_users_custom_column', function( $value, $column_name, $user_id ) {
    // 顯示會員等級
    if ( $column_name === 'vt_member_level' ) {
        $total = vt_get_user_annual_spending( $user_id );
        $level = vt_get_member_level( $total );
        return sprintf( "%s (%s)", esc_html( $level ), number_format( $total ) );
    }
    
    // 顯示生日
    if ( $column_name === 'birthday_mmdd' ) {
        $birthday = get_user_meta( $user_id, 'birthday_mmdd', true );
        if ( $birthday ) {
            list( $mm, $dd ) = explode( '-', $birthday );
            return sprintf( '%02d 月 %02d 日', $mm, $dd );
        }
        return '-';
    }

    return $value;
}, 10, 3 );

// 讓生日欄位可排序
add_filter( 'manage_users_sortable_columns', function( $columns ) {
    $columns['birthday_mmdd'] = 'birthday_mmdd';
    return $columns;
});

/**
 * 後台編輯頁（User Profile）：顯示生日編輯欄位
 */
function vt_admin_user_birthday_field( $user ) {
    $birthday = get_user_meta( $user->ID, 'birthday_mmdd', true );
    $mm = $dd = '';

    if ( $birthday && strpos( $birthday, '-' ) !== false ) {
        list( $mm, $dd ) = explode( '-', $birthday );
    }
    ?>
    <h2>生日資料</h2>
    <table class="form-table">
        <tr>
            <th><label for="birthday_mm">生日</label></th>
            <td>
                <select name="birthday_mm" id="birthday_mm">
                    <option value="">月</option>
                    <?php for ( $i = 1; $i <= 12; $i++ ): ?>
                        <option value="<?php echo $i; ?>" <?php selected( intval( $mm ), $i ); ?>><?php echo $i; ?></option>
                    <?php endfor; ?>
                </select>

                <select name="birthday_dd" id="birthday_dd">
                    <option value="">日</option>
                    <?php
                    $days_in_month = 31;
                    if ( $mm == 2 ) $days_in_month = 29;
                    elseif ( in_array( $mm, [ 4, 6, 9, 11 ] ) ) $days_in_month = 30;

                    for ( $i = 1; $i <= $days_in_month; $i++ ): ?>
                        <option value="<?php echo $i; ?>" <?php selected( intval( $dd ), $i ); ?>><?php echo $i; ?></option>
                    <?php endfor; ?>
                </select>

                <p class="description">僅需選擇 月 / 日（不含年份）。</p>
            </td>
        </tr>
    </table>

    <script>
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
add_action( 'show_user_profile', 'vt_admin_user_birthday_field' );
add_action( 'edit_user_profile', 'vt_admin_user_birthday_field' );

/**
 * 儲存後台編輯的生日欄位
 */
function vt_save_admin_user_birthday( $user_id ) {
    if ( ! current_user_can( 'edit_user', $user_id ) ) return;

    $mm = isset( $_POST['birthday_mm'] ) ? intval( $_POST['birthday_mm'] ) : 0;
    $dd = isset( $_POST['birthday_dd'] ) ? intval( $_POST['birthday_dd'] ) : 0;

    if ( $mm && $dd ) {
        $birthday = sprintf( '%02d-%02d', $mm, $dd );
        update_user_meta( $user_id, 'birthday_mmdd', $birthday );
    } else {
        delete_user_meta( $user_id, 'birthday_mmdd' );
    }
}
add_action( 'personal_options_update', 'vt_save_admin_user_birthday' );
add_action( 'edit_user_profile_update', 'vt_save_admin_user_birthday' );