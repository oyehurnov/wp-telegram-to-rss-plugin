<?php

class Telegram_RSS_Admin
{

    public function init()
    {
        add_action('admin_menu', array($this, 'add_admin_menu'));
        add_action('admin_init', array($this, 'register_settings'));
        add_action('admin_init', array($this, 'maybe_flush_rewrite_rules'));
    }

    public function maybe_flush_rewrite_rules()
    {
        if (get_transient('telegram_rss_flush_rules')) {
            $feed = new Telegram_RSS_Feed();
            $feed->register_feed();
            flush_rewrite_rules();
            delete_transient('telegram_rss_flush_rules');
        }
    }

    public function add_admin_menu()
    {
        add_options_page(
            'Telegram to RSS',
            'Telegram RSS',
            'manage_options',
            'telegram-rss',
            array($this, 'render_settings_page')
        );
    }

    public function register_settings()
    {
        register_setting('telegram_rss_group', 'telegram_rss_channels', array(
            'type' => 'array',
            'sanitize_callback' => array($this, 'sanitize_channels'),
            'default' => array(),
        ));

        register_setting('telegram_rss_group', 'telegram_rss_feed_slug', array(
            'type' => 'string',
            'sanitize_callback' => array($this, 'sanitize_slug'),
            'default' => 'telegram-feed',
        ));
    }

    public function sanitize_slug($input)
    {
        $new_slug = sanitize_title($input);
        $old_slug = get_option('telegram_rss_feed_slug');

        if ($new_slug !== $old_slug) {
            set_transient('telegram_rss_flush_rules', true, 60);
        }
        return $new_slug;
    }
    public function sanitize_channels($input)
    {
        if (!is_array($input)) {
            return array();
        }
        return array_map('esc_url_raw', array_filter($input));
    }

    public function render_settings_page()
    {
        ?>
        <div class="wrap">
            <h1>Telegram to RSS Settings</h1>
            <form method="post" action="options.php">
                <?php
                settings_fields('telegram_rss_group');
                do_settings_sections('telegram_rss_group');

                $channels = get_option('telegram_rss_channels', array());
                $slug = get_option('telegram_rss_feed_slug', 'telegram-feed');
                ?>

                <table class="form-table">
                    <tr valign="top">
                        <th scope="row">RSS Feed Slug</th>
                        <td>
                            <input type="text" name="telegram_rss_feed_slug" value="<?php echo esc_attr($slug); ?>" />
                            <p class="description">Your feed will be available at:
                                <?php echo site_url('/?feed=' . esc_attr($slug)); ?>
                            </p>
                        </td>
                    </tr>
                    <tr valign="top">
                        <th scope="row">Telegram Channels</th>
                        <td>
                            <div id="telegram-channels-list">
                                <?php
                                if (!empty($channels)) {
                                    foreach ($channels as $channel) {
                                        echo '<div class="telegram-channel-item" style="margin-bottom: 10px;">';
                                        echo '<input type="url" name="telegram_rss_channels[]" value="' . esc_attr($channel) . '" class="regular-text" placeholder="https://t.me/channelname" /> ';
                                        echo '<button type="button" class="button remove-channel">Remove</button>';
                                        echo '</div>';
                                    }
                                }
                                ?>
                            </div>
                            <button type="button" class="button" id="add-channel">Add Channel</button>
                        </td>
                    </tr>
                </table>

                <?php submit_button(); ?>
            </form>

            <script>
                document.addEventListener('DOMContentLoaded', function () {
                    const container = document.getElementById('telegram-channels-list');
                    const addButton = document.getElementById('add-channel');

                    addButton.addEventListener('click', function () {
                        const div = document.createElement('div');
                        div.className = 'telegram-channel-item';
                        div.style.marginBottom = '10px';
                        div.innerHTML = '<input type="url" name="telegram_rss_channels[]" class="regular-text" placeholder="https://t.me/channelname" /> <button type="button" class="button remove-channel">Remove</button>';
                        container.appendChild(div);
                    });

                    container.addEventListener('click', function (e) {
                        if (e.target.classList.contains('remove-channel')) {
                            e.target.parentElement.remove();
                        }
                    });
                });
            </script>
        </div>
        <?php
    }
}
