<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * 計算一年內消費金額
 *
 * @param int $user_id
 * @return float
 */
function vt_get_user_annual_spending( $user_id ) {
    if ( ! class_exists( 'WC_Order' ) ) return 0;

    $one_year_ago = strtotime( "-1 year" );

    $orders = wc_get_orders([
        'customer_id' => $user_id,
        'status'      => 'completed',
        'limit'       => -1,
        'return'      => 'ids',
    ]);

    $total = 0;

    foreach ( $orders as $order_id ) {
        $order = wc_get_order( $order_id );
        if ( ! $order ) continue;
        
        $completed = $order->get_date_completed();
        if ( $completed && $completed->getTimestamp() >= $one_year_ago ) {
            $total += $order->get_total();
        }
    }

    return $total;
}

/**
 * 依據金額判斷會員等級
 *
 * @param float $amount
 * @return string
 */
function vt_get_member_level( $amount ) {
    if ( $amount >= 6000 ) return "黑鑽";
    if ( $amount >= 4000 ) return "白金";
    if ( $amount >= 2000 ) return "金";
    return "銀";
}