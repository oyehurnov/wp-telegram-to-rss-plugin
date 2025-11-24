<?php
/**
 * Plugin Name: Telegram to RSS
 * Description: Converts Telegram channels to a custom RSS feed.
 * Version: 1.0.0
 * Author: Antigravity
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'TELEGRAM_RSS_PATH', plugin_dir_path( __FILE__ ) );
define( 'TELEGRAM_RSS_URL', plugin_dir_url( __FILE__ ) );

require_once TELEGRAM_RSS_PATH . 'includes/class-telegram-rss-admin.php';
require_once TELEGRAM_RSS_PATH . 'includes/class-telegram-rss-feed.php';

class Telegram_RSS_Plugin {

	public function run() {
		$admin = new Telegram_RSS_Admin();
		$admin->init();

		$feed = new Telegram_RSS_Feed();
		$feed->init();
	}
}

$plugin = new Telegram_RSS_Plugin();
$plugin->run();
