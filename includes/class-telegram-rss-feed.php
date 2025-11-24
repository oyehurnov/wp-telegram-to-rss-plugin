<?php

class Telegram_RSS_Feed
{

    public function init()
    {
        add_action('init', array($this, 'add_feed_rule'));
        add_filter('query_vars', array($this, 'add_query_var'));
        add_action('template_redirect', array($this, 'load_feed_template'));
    }

    public function add_feed_rule()
    {
        $slug = get_option('telegram_rss_feed_slug', 'telegram-feed');
        add_rewrite_rule(
            '^' . preg_quote($slug, '/') . '/?$',
            'index.php?telegram_rss_feed=1',
            'top'
        );
    }

    public function add_query_var($vars)
    {
        $vars[] = 'telegram_rss_feed';
        return $vars;
    }

    public function load_feed_template()
    {
        if (get_query_var('telegram_rss_feed')) {
            $this->generate_feed();
            exit;
        }
    }

    public function generate_feed()
    {
        $channels = get_option('telegram_rss_channels', array());
        $items = array();

        foreach ($channels as $channel_url) {
            $items = array_merge($items, $this->fetch_channel_posts($channel_url));
        }

        // Sort by date descending
        usort($items, function ($a, $b) {
            return $b['timestamp'] - $a['timestamp'];
        });

        header('Content-Type: application/rss+xml; charset=' . get_option('blog_charset'), true);
        echo '<?xml version="1.0" encoding="' . get_option('blog_charset') . '"?' . '>';
        ?>
        <rss version="2.0" xmlns:content="http://purl.org/rss/1.0/modules/content/"
            xmlns:wfw="http://wellformedweb.org/CommentAPI/" xmlns:dc="http://purl.org/dc/elements/1.1/"
            xmlns:atom="http://www.w3.org/2005/Atom" xmlns:sy="http://purl.org/rss/1.0/modules/syndication/"
            xmlns:slash="http://purl.org/rss/1.0/modules/slash/">

            <channel>
                <title><?php echo get_bloginfo_rss('name'); ?> - Telegram Feed</title>
                <atom:link
                    href="<?php echo esc_url(home_url('/' . get_option('telegram_rss_feed_slug', 'telegram-feed'))); ?>"
                    rel="self" type="application/rss+xml" />
                <link><?php bloginfo_rss('url'); ?></link>
                <description><?php bloginfo_rss('description'); ?></description>
                <lastBuildDate><?php echo mysql2date('D, d M Y H:i:s +0000', get_lastpostmodified('GMT'), false); ?>
                </lastBuildDate>
                <language><?php bloginfo_rss('language'); ?></language>
                <sy:updatePeriod>hourly</sy:updatePeriod>
                <sy:updateFrequency>1</sy:updateFrequency>
                <generator>https://wordpress.org/?v=<?php bloginfo_rss('version'); ?></generator>

                <?php foreach ($items as $item): ?>
                    <item>
                        <title><?php echo esc_html(wp_trim_words($item['content'], 10)); ?></title>
                        <link><?php echo esc_url($item['link']); ?></link>
                        <pubDate><?php echo date('D, d M Y H:i:s +0000', $item['timestamp']); ?></pubDate>
                        <dc:creator><![CDATA[<?php echo esc_html($item['channel_title']); ?>]]></dc:creator>
                        <guid isPermaLink="false"><?php echo esc_url($item['guid']); ?></guid>
                        <description><![CDATA[<?php echo $item['content']; ?>]]></description>
                        <content:encoded><![CDATA[<?php echo $item['content']; ?>]]></content:encoded>
                    </item>
                <?php endforeach; ?>
            </channel>
        </rss>
        <?php
    }

    private function fetch_channel_posts($url)
    {
        // Ensure URL is the preview URL (t.me/s/channelname)
        if (strpos($url, '/s/') === false) {
            $url = str_replace('t.me/', 't.me/s/', $url);
        }

        $response = wp_remote_get($url);

        if (is_wp_error($response)) {
            return array();
        }

        $body = wp_remote_retrieve_body($response);

        if (empty($body)) {
            return array();
        }

        $dom = new DOMDocument();
        @$dom->loadHTML($body);
        $xpath = new DOMXPath($dom);

        $posts = array();

        // Get channel title
        $title_nodes = $xpath->query("//div[contains(@class, 'tgme_channel_info_header_title')]/span");
        $channel_title = $title_nodes->length > 0 ? $title_nodes->item(0)->textContent : 'Telegram Channel';

        // Get posts
        $message_nodes = $xpath->query("//div[contains(@class, 'tgme_widget_message_wrap')]");

        foreach ($message_nodes as $node) {
            $item = array();
            $item['channel_title'] = $channel_title;

            // Content
            $content_node = $xpath->query(".//div[contains(@class, 'tgme_widget_message_text')]", $node);
            $item['content'] = $content_node->length > 0 ? $dom->saveHTML($content_node->item(0)) : '';

            // Image
            $image_node = $xpath->query(".//a[contains(@class, 'tgme_widget_message_photo_wrap')]", $node);
            if ($image_node->length > 0) {
                $style = $image_node->item(0)->getAttribute('style');
                if (preg_match("/background-image:url\('(.*?)'\)/", $style, $matches)) {
                    $item['content'] = '<img src="' . $matches[1] . '" /><br/>' . $item['content'];
                }
            }

            // Date & Link
            $date_node = $xpath->query(".//a[contains(@class, 'tgme_widget_message_date')]", $node);
            if ($date_node->length > 0) {
                $item['link'] = $date_node->item(0)->getAttribute('href');
                $time_node = $xpath->query(".//time", $date_node->item(0));
                if ($time_node->length > 0) {
                    $datetime = $time_node->item(0)->getAttribute('datetime');
                    $item['timestamp'] = strtotime($datetime);
                } else {
                    $item['timestamp'] = time();
                }
            } else {
                $item['link'] = $url;
                $item['timestamp'] = time();
            }

            $item['guid'] = $item['link'];

            if (!empty($item['content'])) {
                $posts[] = $item;
            }
        }

        return $posts;
    }
}
