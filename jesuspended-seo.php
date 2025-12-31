<?php
/**
 * Plugin Name: Jesp SEO
 * Plugin URI: https://github.com/gaupoit/jesuspended-seo
 * Description: A lightweight, blazing-fast SEO plugin. No bloat, no ads, just essential SEO: meta tags, Open Graph, XML sitemap, and schema markup.
 * Version: 1.0.0
 * Requires at least: 6.0
 * Requires PHP: 8.0
 * Author: Paul
 * Author URI: https://devbanhmi.com
 * License: GPL v2 or later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: jesuspended-seo
 * Domain Path: /languages
 *
 * @package JesuspendedSeo
 */

declare(strict_types=1);

namespace JesuspendedSeo;

// Prevent direct access
defined('ABSPATH') || exit;

// Plugin constants
define('JESUSPENDED_SEO_VERSION', '1.0.0');
define('JESUSPENDED_SEO_FILE', __FILE__);
define('JESUSPENDED_SEO_PATH', plugin_dir_path(__FILE__));
define('JESUSPENDED_SEO_URL', plugin_dir_url(__FILE__));
define('JESUSPENDED_SEO_BASENAME', plugin_basename(__FILE__));

// Autoloader
spl_autoload_register(function (string $class): void {
    $prefix = 'JesuspendedSeo\\';
    $base_dir = JESUSPENDED_SEO_PATH . 'src/';

    $len = strlen($prefix);
    if (strncmp($prefix, $class, $len) !== 0) {
        return;
    }

    $relative_class = substr($class, $len);
    $file = $base_dir . str_replace('\\', '/', $relative_class) . '.php';

    if (file_exists($file)) {
        require $file;
    }
});

// Initialize plugin
add_action('plugins_loaded', function (): void {
    // Load text domain
    load_plugin_textdomain(
        'jesuspended-seo',
        false,
        dirname(JESUSPENDED_SEO_BASENAME) . '/languages'
    );

    // Initialize main plugin class
    Plugin::getInstance()->init();
});

// Activation hook
register_activation_hook(__FILE__, function (): void {
    Plugin::activate();
});

// Deactivation hook
register_deactivation_hook(__FILE__, function (): void {
    Plugin::deactivate();
});
