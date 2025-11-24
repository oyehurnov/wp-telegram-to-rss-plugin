<?php
/**
 * Plugin Name: Telegram to RSS
 * Description: Converts Telegram channels to a custom RSS feed.
 * Version: 1.0.0
 * Author: Antigravity
 */

if (!defined('ABSPATH')) {
	exit;
}

define('TELEGRAM_RSS_PATH', plugin_dir_path(__FILE__));
define('TELEGRAM_RSS_URL', plugin_dir_url(__FILE__));

require_once TELEGRAM_RSS_PATH . 'includes/class-telegram-rss-admin.php';
require_once TELEGRAM_RSS_PATH . 'includes/class-telegram-rss-feed.php';

class Telegram_RSS_Plugin
{

	public function run()
	{
		$admin = new Telegram_RSS_Admin();
		$admin->init();

		$feed = new Telegram_RSS_Feed();
		$feed->init();
	}

	public function activate()
	{
		$feed = new Telegram_RSS_Feed();
		$feed->add_feed_rule();
		flush_rewrite_rules();
	}

	public function deactivate()
	{
		flush_rewrite_rules();
	}
}

$plugin = new Telegram_RSS_Plugin();
$plugin->run();

register_activation_hook(__FILE__, array($plugin, 'activate'));
register_deactivation_hook(__FILE__, array($plugin, 'deactivate'));
