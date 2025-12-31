<?php
/**
 * Plugin uninstall handler
 *
 * Runs when the plugin is deleted via WordPress admin.
 * This file removes all plugin data from the database.
 *
 * @package JesuspendedSeo
 */

// Exit if uninstall not called from WordPress
if (!defined('WP_UNINSTALL_PLUGIN')) {
    exit;
}

// Delete plugin options
delete_option('jesp_seo_settings');

// Delete post meta
global $wpdb;
$wpdb->query("DELETE FROM {$wpdb->postmeta} WHERE meta_key LIKE '_jesp_%'");

// For multisite, clean up each site
if (is_multisite()) {
    $sites = get_sites(['fields' => 'ids']);

    foreach ($sites as $site_id) {
        switch_to_blog($site_id);

        delete_option('jesp_seo_settings');
        $wpdb->query("DELETE FROM {$wpdb->postmeta} WHERE meta_key LIKE '_jesp_%'");

        restore_current_blog();
    }
}

// Clear any cached data
wp_cache_flush();
