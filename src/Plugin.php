<?php
/**
 * Main plugin class
 *
 * @package JesuspendedSeo
 */

declare(strict_types=1);

namespace JesuspendedSeo;

use JesuspendedSeo\Admin\Settings;
use JesuspendedSeo\Admin\MetaBox;
use JesuspendedSeo\Frontend\Meta;
use JesuspendedSeo\Frontend\Sitemap;
use JesuspendedSeo\Frontend\Schema;

/**
 * Jesp SEO - Lightweight SEO Plugin
 */
final class Plugin
{
    private static ?Plugin $instance = null;

    public static function getInstance(): self
    {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    private function __construct()
    {
    }

    /**
     * Initialize the plugin
     */
    public function init(): void
    {
        // Admin functionality
        if (is_admin()) {
            (new Settings())->register();
            (new MetaBox())->register();
        }

        // Frontend functionality
        if (!is_admin()) {
            (new Meta())->register();
            (new Schema())->register();
        }

        // Sitemap (works on both)
        (new Sitemap())->register();

        // Plugin action links
        add_filter(
            'plugin_action_links_' . JESUSPENDED_SEO_BASENAME,
            [$this, 'addActionLinks']
        );
    }

    /**
     * Add plugin action links
     */
    public function addActionLinks(array $links): array
    {
        $plugin_links = [
            sprintf(
                '<a href="%s">%s</a>',
                admin_url('options-general.php?page=jesp-seo'),
                esc_html__('Settings', 'jesuspended-seo')
            ),
        ];
        return array_merge($plugin_links, $links);
    }

    /**
     * Plugin activation
     */
    public static function activate(): void
    {
        // Check PHP version
        if (version_compare(PHP_VERSION, '8.0', '<')) {
            deactivate_plugins(JESUSPENDED_SEO_BASENAME);
            wp_die(
                esc_html__('This plugin requires PHP 8.0 or higher.', 'jesuspended-seo'),
                'Plugin Activation Error',
                ['back_link' => true]
            );
        }

        // Default options
        $defaults = [
            'separator'        => '|',
            'home_title'       => '',
            'home_description' => '',
            'enable_sitemap'   => 1,
            'enable_schema'    => 1,
            'enable_og'        => 1,
            'twitter_card'     => 'summary_large_image',
            'twitter_handle'   => '',
        ];

        if (get_option('jesp_seo_settings') === false) {
            add_option('jesp_seo_settings', $defaults);
        }

        // Flush rewrite rules for sitemap
        flush_rewrite_rules();
    }

    /**
     * Plugin deactivation
     */
    public static function deactivate(): void
    {
        flush_rewrite_rules();
    }
}
