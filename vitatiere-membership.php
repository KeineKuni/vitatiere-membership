<?php
/**
 * Plugin Name: 活力提爾會員制度
 * Description: 活力提爾會員制度 - 自動計算等級、折扣與生日欄位
 * Version: 1.32
 * Author: Kuni
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

// 定義外掛路徑常數 (方便之後引用)
define( 'VT_PLUGIN_PATH', plugin_dir_path( __FILE__ ) );

// 載入模組
require_once VT_PLUGIN_PATH . 'includes/functions.php'; // 核心計算
require_once VT_PLUGIN_PATH . 'includes/admin.php';     // 後台功能
require_once VT_PLUGIN_PATH . 'includes/frontend.php';  // 前台功能

/**
 * 註冊 WooCommerce endpoint（避免 404）
 * 注意：外掛啟用後，建議去「設定 > 永久連結」按一次儲存，以刷新規則
 */
add_action( 'init', function() {
    add_rewrite_endpoint( 'member-level', EP_PAGES );
});