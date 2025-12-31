<?php
/**
 * Plugin settings page
 *
 * @package JesuspendedSeo\Admin
 */

declare(strict_types=1);

namespace JesuspendedSeo\Admin;

/**
 * Minimal settings page - no bloat, just essentials
 */
class Settings
{
    private const OPTION_GROUP = 'jesp_seo_options';
    private const OPTION_NAME = 'jesp_seo_settings';
    private const PAGE_SLUG = 'jesp-seo';

    public function register(): void
    {
        add_action('admin_menu', [$this, 'addMenuPage']);
        add_action('admin_init', [$this, 'registerSettings']);
    }

    public function addMenuPage(): void
    {
        add_options_page(
            __('Jesp SEO', 'jesuspended-seo'),
            __('Jesp SEO', 'jesuspended-seo'),
            'manage_options',
            self::PAGE_SLUG,
            [$this, 'renderPage']
        );
    }

    public function registerSettings(): void
    {
        register_setting(
            self::OPTION_GROUP,
            self::OPTION_NAME,
            [
                'type'              => 'array',
                'sanitize_callback' => [$this, 'sanitize'],
                'default'           => $this->getDefaults(),
            ]
        );

        // General Section
        add_settings_section(
            'general',
            __('General Settings', 'jesuspended-seo'),
            null,
            self::PAGE_SLUG
        );

        add_settings_field(
            'separator',
            __('Title Separator', 'jesuspended-seo'),
            [$this, 'renderText'],
            self::PAGE_SLUG,
            'general',
            ['field' => 'separator', 'size' => 5]
        );

        add_settings_field(
            'home_title',
            __('Homepage Title', 'jesuspended-seo'),
            [$this, 'renderText'],
            self::PAGE_SLUG,
            'general',
            ['field' => 'home_title', 'size' => 60]
        );

        add_settings_field(
            'home_description',
            __('Homepage Description', 'jesuspended-seo'),
            [$this, 'renderTextarea'],
            self::PAGE_SLUG,
            'general',
            ['field' => 'home_description']
        );

        // Features Section
        add_settings_section(
            'features',
            __('Features', 'jesuspended-seo'),
            null,
            self::PAGE_SLUG
        );

        add_settings_field(
            'enable_sitemap',
            __('XML Sitemap', 'jesuspended-seo'),
            [$this, 'renderCheckbox'],
            self::PAGE_SLUG,
            'features',
            ['field' => 'enable_sitemap', 'label' => __('Enable XML sitemap', 'jesuspended-seo')]
        );

        add_settings_field(
            'enable_schema',
            __('Schema Markup', 'jesuspended-seo'),
            [$this, 'renderCheckbox'],
            self::PAGE_SLUG,
            'features',
            ['field' => 'enable_schema', 'label' => __('Enable schema.org markup', 'jesuspended-seo')]
        );

        add_settings_field(
            'enable_og',
            __('Open Graph', 'jesuspended-seo'),
            [$this, 'renderCheckbox'],
            self::PAGE_SLUG,
            'features',
            ['field' => 'enable_og', 'label' => __('Enable Open Graph meta tags', 'jesuspended-seo')]
        );

        // Social Section
        add_settings_section(
            'social',
            __('Social Media', 'jesuspended-seo'),
            null,
            self::PAGE_SLUG
        );

        add_settings_field(
            'twitter_card',
            __('Twitter Card Type', 'jesuspended-seo'),
            [$this, 'renderSelect'],
            self::PAGE_SLUG,
            'social',
            [
                'field'   => 'twitter_card',
                'options' => [
                    'summary'             => __('Summary', 'jesuspended-seo'),
                    'summary_large_image' => __('Summary with Large Image', 'jesuspended-seo'),
                ],
            ]
        );

        add_settings_field(
            'twitter_handle',
            __('Twitter Handle', 'jesuspended-seo'),
            [$this, 'renderText'],
            self::PAGE_SLUG,
            'social',
            ['field' => 'twitter_handle', 'size' => 30, 'placeholder' => '@username']
        );
    }

    public function sanitize(array $input): array
    {
        $sanitized = [];

        $sanitized['separator'] = sanitize_text_field($input['separator'] ?? '|');
        $sanitized['home_title'] = sanitize_text_field($input['home_title'] ?? '');
        $sanitized['home_description'] = sanitize_textarea_field($input['home_description'] ?? '');
        $sanitized['enable_sitemap'] = isset($input['enable_sitemap']) ? 1 : 0;
        $sanitized['enable_schema'] = isset($input['enable_schema']) ? 1 : 0;
        $sanitized['enable_og'] = isset($input['enable_og']) ? 1 : 0;
        $sanitized['twitter_card'] = sanitize_text_field($input['twitter_card'] ?? 'summary_large_image');
        $sanitized['twitter_handle'] = sanitize_text_field($input['twitter_handle'] ?? '');

        return $sanitized;
    }

    private function getDefaults(): array
    {
        return [
            'separator'        => '|',
            'home_title'       => '',
            'home_description' => '',
            'enable_sitemap'   => 1,
            'enable_schema'    => 1,
            'enable_og'        => 1,
            'twitter_card'     => 'summary_large_image',
            'twitter_handle'   => '',
        ];
    }

    public function renderText(array $args): void
    {
        $options = get_option(self::OPTION_NAME, $this->getDefaults());
        $field = $args['field'];
        $size = $args['size'] ?? 40;
        $placeholder = $args['placeholder'] ?? '';

        printf(
            '<input type="text" id="%s" name="%s[%s]" value="%s" size="%d" placeholder="%s" />',
            esc_attr($field),
            esc_attr(self::OPTION_NAME),
            esc_attr($field),
            esc_attr($options[$field] ?? ''),
            (int) $size,
            esc_attr($placeholder)
        );
    }

    public function renderTextarea(array $args): void
    {
        $options = get_option(self::OPTION_NAME, $this->getDefaults());
        $field = $args['field'];

        printf(
            '<textarea id="%s" name="%s[%s]" rows="3" cols="60">%s</textarea>',
            esc_attr($field),
            esc_attr(self::OPTION_NAME),
            esc_attr($field),
            esc_textarea($options[$field] ?? '')
        );
    }

    public function renderCheckbox(array $args): void
    {
        $options = get_option(self::OPTION_NAME, $this->getDefaults());
        $field = $args['field'];
        $label = $args['label'] ?? '';

        printf(
            '<label><input type="checkbox" id="%s" name="%s[%s]" value="1" %s /> %s</label>',
            esc_attr($field),
            esc_attr(self::OPTION_NAME),
            esc_attr($field),
            checked($options[$field] ?? 0, 1, false),
            esc_html($label)
        );
    }

    public function renderSelect(array $args): void
    {
        $options = get_option(self::OPTION_NAME, $this->getDefaults());
        $field = $args['field'];
        $choices = $args['options'] ?? [];

        printf(
            '<select id="%s" name="%s[%s]">',
            esc_attr($field),
            esc_attr(self::OPTION_NAME),
            esc_attr($field)
        );

        foreach ($choices as $value => $label) {
            printf(
                '<option value="%s" %s>%s</option>',
                esc_attr($value),
                selected($options[$field] ?? '', $value, false),
                esc_html($label)
            );
        }

        echo '</select>';
    }

    public function renderPage(): void
    {
        if (!current_user_can('manage_options')) {
            return;
        }
        ?>
        <div class="wrap">
            <h1><?php echo esc_html(get_admin_page_title()); ?></h1>
            <p style="color: #666; margin-bottom: 20px;">
                <?php esc_html_e('Lightweight SEO settings. No bloat, no ads, just essentials.', 'jesuspended-seo'); ?>
            </p>

            <?php if (isset($_GET['settings-updated'])): ?>
                <div class="notice notice-success is-dismissible">
                    <p><?php esc_html_e('Settings saved.', 'jesuspended-seo'); ?></p>
                </div>
            <?php endif; ?>

            <form action="options.php" method="post">
                <?php
                settings_fields(self::OPTION_GROUP);
                do_settings_sections(self::PAGE_SLUG);
                submit_button();
                ?>
            </form>

            <?php $this->renderSitemapInfo(); ?>
        </div>
        <?php
    }

    private function renderSitemapInfo(): void
    {
        $options = get_option(self::OPTION_NAME, $this->getDefaults());
        if (empty($options['enable_sitemap'])) {
            return;
        }

        $sitemap_url = home_url('/sitemap.xml');
        ?>
        <div style="background: #f9f9f9; padding: 15px; border-radius: 4px; margin-top: 20px;">
            <h3 style="margin-top: 0;"><?php esc_html_e('XML Sitemap', 'jesuspended-seo'); ?></h3>
            <p>
                <?php esc_html_e('Your sitemap is available at:', 'jesuspended-seo'); ?>
                <a href="<?php echo esc_url($sitemap_url); ?>" target="_blank"><?php echo esc_html($sitemap_url); ?></a>
            </p>
        </div>
        <?php
    }
}
