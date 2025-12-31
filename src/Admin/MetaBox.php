<?php
/**
 * SEO Meta Box for posts/pages
 *
 * @package JesuspendedSeo\Admin
 */

declare(strict_types=1);

namespace JesuspendedSeo\Admin;

/**
 * Handles the SEO meta box in post editor
 */
class MetaBox
{
    private const NONCE_ACTION = 'jesp_seo_meta_nonce';
    private const NONCE_NAME = 'jesp_seo_nonce';

    public function register(): void
    {
        add_action('add_meta_boxes', [$this, 'addMetaBox']);
        add_action('save_post', [$this, 'saveMetaBox'], 10, 2);
    }

    /**
     * Add meta box to post types
     */
    public function addMetaBox(): void
    {
        $post_types = get_post_types(['public' => true], 'names');

        foreach ($post_types as $post_type) {
            add_meta_box(
                'jesp_seo_meta_box',
                __('Jesp SEO', 'jesuspended-seo'),
                [$this, 'renderMetaBox'],
                $post_type,
                'normal',
                'high'
            );
        }
    }

    /**
     * Render the meta box
     */
    public function renderMetaBox(\WP_Post $post): void
    {
        $meta_title = get_post_meta($post->ID, '_jesp_seo_title', true);
        $meta_desc = get_post_meta($post->ID, '_jesp_seo_description', true);
        $og_title = get_post_meta($post->ID, '_jesp_og_title', true);
        $og_desc = get_post_meta($post->ID, '_jesp_og_description', true);
        $noindex = get_post_meta($post->ID, '_jesp_noindex', true);

        wp_nonce_field(self::NONCE_ACTION, self::NONCE_NAME);
        ?>
        <style>
            .jesp-seo-field { margin-bottom: 15px; }
            .jesp-seo-field label { display: block; font-weight: 600; margin-bottom: 5px; }
            .jesp-seo-field input[type="text"],
            .jesp-seo-field textarea { width: 100%; }
            .jesp-seo-field .description { color: #666; font-size: 12px; margin-top: 3px; }
            .jesp-seo-preview { background: #f9f9f9; padding: 15px; border-radius: 4px; margin-bottom: 15px; }
            .jesp-seo-preview-title { color: #1a0dab; font-size: 18px; margin-bottom: 3px; }
            .jesp-seo-preview-url { color: #006621; font-size: 14px; margin-bottom: 3px; }
            .jesp-seo-preview-desc { color: #545454; font-size: 13px; }
            .jesp-seo-tabs { display: flex; gap: 10px; margin-bottom: 15px; border-bottom: 1px solid #ddd; }
            .jesp-seo-tab { padding: 10px 15px; cursor: pointer; border-bottom: 2px solid transparent; }
            .jesp-seo-tab.active { border-bottom-color: #0073aa; color: #0073aa; }
            .jesp-seo-panel { display: none; }
            .jesp-seo-panel.active { display: block; }
            .jesp-char-count { font-size: 11px; color: #666; }
            .jesp-char-count.warning { color: #d63638; }
        </style>

        <div class="jesp-seo-preview">
            <div class="jesp-seo-preview-title" id="jesp-preview-title"><?php echo esc_html($meta_title ?: $post->post_title); ?></div>
            <div class="jesp-seo-preview-url"><?php echo esc_url(get_permalink($post->ID)); ?></div>
            <div class="jesp-seo-preview-desc" id="jesp-preview-desc"><?php echo esc_html($meta_desc ?: wp_trim_words($post->post_content, 25)); ?></div>
        </div>

        <div class="jesp-seo-tabs">
            <div class="jesp-seo-tab active" data-tab="general"><?php esc_html_e('General', 'jesuspended-seo'); ?></div>
            <div class="jesp-seo-tab" data-tab="social"><?php esc_html_e('Social', 'jesuspended-seo'); ?></div>
            <div class="jesp-seo-tab" data-tab="advanced"><?php esc_html_e('Advanced', 'jesuspended-seo'); ?></div>
        </div>

        <div class="jesp-seo-panel active" id="jesp-panel-general">
            <div class="jesp-seo-field">
                <label for="jesp_seo_title"><?php esc_html_e('SEO Title', 'jesuspended-seo'); ?></label>
                <input type="text" id="jesp_seo_title" name="jesp_seo_title"
                       value="<?php echo esc_attr($meta_title); ?>"
                       placeholder="<?php echo esc_attr($post->post_title); ?>" />
                <p class="description">
                    <span class="jesp-char-count" id="jesp-title-count">0</span>/60 <?php esc_html_e('characters', 'jesuspended-seo'); ?>
                </p>
            </div>

            <div class="jesp-seo-field">
                <label for="jesp_seo_description"><?php esc_html_e('Meta Description', 'jesuspended-seo'); ?></label>
                <textarea id="jesp_seo_description" name="jesp_seo_description" rows="3"
                          placeholder="<?php esc_attr_e('Enter a description for search engines...', 'jesuspended-seo'); ?>"><?php echo esc_textarea($meta_desc); ?></textarea>
                <p class="description">
                    <span class="jesp-char-count" id="jesp-desc-count">0</span>/160 <?php esc_html_e('characters', 'jesuspended-seo'); ?>
                </p>
            </div>
        </div>

        <div class="jesp-seo-panel" id="jesp-panel-social">
            <div class="jesp-seo-field">
                <label for="jesp_og_title"><?php esc_html_e('Social Title', 'jesuspended-seo'); ?></label>
                <input type="text" id="jesp_og_title" name="jesp_og_title"
                       value="<?php echo esc_attr($og_title); ?>"
                       placeholder="<?php esc_attr_e('Leave empty to use SEO title', 'jesuspended-seo'); ?>" />
            </div>

            <div class="jesp-seo-field">
                <label for="jesp_og_description"><?php esc_html_e('Social Description', 'jesuspended-seo'); ?></label>
                <textarea id="jesp_og_description" name="jesp_og_description" rows="2"
                          placeholder="<?php esc_attr_e('Leave empty to use meta description', 'jesuspended-seo'); ?>"><?php echo esc_textarea($og_desc); ?></textarea>
            </div>
        </div>

        <div class="jesp-seo-panel" id="jesp-panel-advanced">
            <div class="jesp-seo-field">
                <label>
                    <input type="checkbox" name="jesp_noindex" value="1" <?php checked($noindex, '1'); ?> />
                    <?php esc_html_e('Exclude from search results (noindex)', 'jesuspended-seo'); ?>
                </label>
            </div>
        </div>

        <script>
        (function() {
            // Tab switching
            document.querySelectorAll('.jesp-seo-tab').forEach(function(tab) {
                tab.addEventListener('click', function() {
                    document.querySelectorAll('.jesp-seo-tab').forEach(t => t.classList.remove('active'));
                    document.querySelectorAll('.jesp-seo-panel').forEach(p => p.classList.remove('active'));
                    this.classList.add('active');
                    document.getElementById('jesp-panel-' + this.dataset.tab).classList.add('active');
                });
            });

            // Character counting and preview
            const titleInput = document.getElementById('jesp_seo_title');
            const descInput = document.getElementById('jesp_seo_description');
            const titleCount = document.getElementById('jesp-title-count');
            const descCount = document.getElementById('jesp-desc-count');
            const previewTitle = document.getElementById('jesp-preview-title');
            const previewDesc = document.getElementById('jesp-preview-desc');

            function updateCounts() {
                const titleLen = titleInput.value.length;
                const descLen = descInput.value.length;

                titleCount.textContent = titleLen;
                descCount.textContent = descLen;

                titleCount.classList.toggle('warning', titleLen > 60);
                descCount.classList.toggle('warning', descLen > 160);

                previewTitle.textContent = titleInput.value || titleInput.placeholder;
                previewDesc.textContent = descInput.value || 'No description provided.';
            }

            titleInput.addEventListener('input', updateCounts);
            descInput.addEventListener('input', updateCounts);
            updateCounts();
        })();
        </script>
        <?php
    }

    /**
     * Save meta box data
     */
    public function saveMetaBox(int $post_id, \WP_Post $post): void
    {
        // Verify nonce
        if (!isset($_POST[self::NONCE_NAME]) ||
            !wp_verify_nonce($_POST[self::NONCE_NAME], self::NONCE_ACTION)) {
            return;
        }

        // Check autosave
        if (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE) {
            return;
        }

        // Check permissions
        if (!current_user_can('edit_post', $post_id)) {
            return;
        }

        // Save fields
        $fields = [
            'jesp_seo_title'       => '_jesp_seo_title',
            'jesp_seo_description' => '_jesp_seo_description',
            'jesp_og_title'        => '_jesp_og_title',
            'jesp_og_description'  => '_jesp_og_description',
        ];

        foreach ($fields as $input => $meta_key) {
            if (isset($_POST[$input])) {
                $value = sanitize_text_field($_POST[$input]);
                if (!empty($value)) {
                    update_post_meta($post_id, $meta_key, $value);
                } else {
                    delete_post_meta($post_id, $meta_key);
                }
            }
        }

        // Checkbox field
        if (isset($_POST['jesp_noindex'])) {
            update_post_meta($post_id, '_jesp_noindex', '1');
        } else {
            delete_post_meta($post_id, '_jesp_noindex');
        }
    }
}
