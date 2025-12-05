<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

////////////////////////////////////////////////////////////////////////////////////////////
//  後台使用者列表：定義欄位 (等級、註冊時間、生日)
////////////////////////////////////////////////////////////////////////////////////////////
add_filter( 'manage_users_columns', function( $columns ) {
    
    // 建立新陣列
    $new_columns = [];

    // 保留原本的勾選框與使用者名稱
    if ( isset( $columns['cb'] ) ) $new_columns['cb'] = $columns['cb'];
    if ( isset( $columns['username'] ) ) $new_columns['username'] = $columns['username'];
    
    // 放入其餘原本的欄位
    foreach ( $columns as $key => $val ) {
        if ( $key !== 'cb' && $key !== 'username' ) {
            $new_columns[ $key ] = $val;
        }
    }

    // 在最後面追加新的自訂欄位
    // 1. 會員等級
    $new_columns['vt_member_level'] = '會員等級<br>(一年內消費金額)';
    
    // 2. 註冊時間
    $new_columns['registration_date'] = '註冊時間';

    // 3. 生日
    $new_columns['birthday_mmdd'] = '生日';

    return $new_columns;
}, 20 ); // 權重設為 20，確保比預設執行得更晚，避免被覆蓋


////////////////////////////////////////////////////////////////////////////////////////////
//  後台使用者列表：顯示欄位內容
////////////////////////////////////////////////////////////////////////////////////////////
add_filter( 'manage_users_custom_column', function( $value, $column_name, $user_id ) {
    
    // --- 顯示會員等級 ---
    if ( $column_name === 'vt_member_level' ) {
        $total = vt_get_user_annual_spending( $user_id );
        $level = vt_get_member_level( $total );
        return sprintf( "%s<br><small style='color:#777'>($%s)</small>", esc_html( $level ), number_format( $total ) );
    }

    // --- 顯示註冊時間 --- (v1.33)
    if ( $column_name === 'registration_date' ) {
        $user_info = get_userdata( $user_id );
        if ( $user_info ) {
            // user_registered 是 UTC，轉成網站設定時區
            return date_i18n( 'Y/m/d H:i', strtotime( $user_info->user_registered ) );
        }
        return '-';
    }
    
    // --- 顯示生日 ---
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


////////////////////////////////////////////////////////////////////////////////////////////
//  後台使用者列表：設定哪些欄位標題可以點擊排序
////////////////////////////////////////////////////////////////////////////////////////////
add_filter( 'manage_users_sortable_columns', function( $columns ) {
    // 讓「註冊時間」對應到資料庫的原生欄位 'user_registered'
    $columns['registration_date'] = 'user_registered';

    // 讓「生日」對應到我們定義的別名 'birthday_mmdd_sort'
    $columns['birthday_mmdd'] = 'birthday_mmdd_sort';

    return $columns;
});


////////////////////////////////////////////////////////////////////////////////////////////
//  後台使用者列表：處理「自訂欄位」的排序邏輯
////////////////////////////////////////////////////////////////////////////////////////////
add_action( 'pre_get_users', function( $query ) {
    if ( ! is_admin() ) return;

    $orderby = $query->get( 'orderby' );

    // 處理生日排序
    if ( 'birthday_mmdd_sort' === $orderby ) {
        $query->set( 'meta_key', 'birthday_mmdd' ); // 指定讀取這個 Meta Key
        $query->set( 'orderby', 'meta_value' );     // 依照 Meta 的值 (字串) 排序
    }
});


////////////////////////////////////////////////////////////////////////////////////////////
//  後台編輯頁 (Profile)：顯示生日編輯欄位
////////////////////////////////////////////////////////////////////////////////////////////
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


////////////////////////////////////////////////////////////////////////////////////////////
//  後台編輯頁：儲存生日資料
////////////////////////////////////////////////////////////////////////////////////////////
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