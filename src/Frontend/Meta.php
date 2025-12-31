<?php
/**
 * Frontend meta tags output
 *
 * @package JesuspendedSeo\Frontend
 */

declare(strict_types=1);

namespace JesuspendedSeo\Frontend;

/**
 * Handles meta tags output in the head
 */
class Meta
{
    public function register(): void
    {
        // Remove WordPress default SEO actions
        remove_action('wp_head', 'rel_canonical');

        // Add our meta tags
        add_action('wp_head', [$this, 'outputMetaTags'], 1);
        add_filter('document_title_parts', [$this, 'filterTitle']);
        add_filter('document_title_separator', [$this, 'filterSeparator']);
    }

    /**
     * Filter the document title
     */
    public function filterTitle(array $title): array
    {
        if (is_singular()) {
            $post_id = get_the_ID();
            $custom_title = get_post_meta($post_id, '_jesp_seo_title', true);

            if (!empty($custom_title)) {
                $title['title'] = $custom_title;
            }
        } elseif (is_front_page() || is_home()) {
            $options = get_option('jesp_seo_settings', []);
            if (!empty($options['home_title'])) {
                $title['title'] = $options['home_title'];
                unset($title['tagline']);
            }
        }

        return $title;
    }

    /**
     * Filter title separator
     */
    public function filterSeparator(string $sep): string
    {
        $options = get_option('jesp_seo_settings', []);
        return $options['separator'] ?? '|';
    }

    /**
     * Output meta tags
     */
    public function outputMetaTags(): void
    {
        $this->outputDescription();
        $this->outputRobots();
        $this->outputCanonical();
        $this->outputOpenGraph();
        $this->outputTwitterCard();
    }

    /**
     * Output meta description
     */
    private function outputDescription(): void
    {
        $description = $this->getDescription();

        if (!empty($description)) {
            printf(
                '<meta name="description" content="%s" />' . "\n",
                esc_attr($description)
            );
        }
    }

    /**
     * Get meta description
     */
    private function getDescription(): string
    {
        if (is_singular()) {
            $post_id = get_the_ID();
            $description = get_post_meta($post_id, '_jesp_seo_description', true);

            if (empty($description)) {
                $post = get_post($post_id);
                $description = wp_trim_words(
                    wp_strip_all_tags($post->post_content),
                    25,
                    '...'
                );
            }

            return $description;
        }

        if (is_front_page() || is_home()) {
            $options = get_option('jesp_seo_settings', []);
            return $options['home_description'] ?? get_bloginfo('description');
        }

        if (is_category() || is_tag() || is_tax()) {
            return term_description() ?: '';
        }

        if (is_author()) {
            return get_the_author_meta('description') ?: '';
        }

        return '';
    }

    /**
     * Output robots meta
     */
    private function outputRobots(): void
    {
        $noindex = false;

        if (is_singular()) {
            $noindex = get_post_meta(get_the_ID(), '_jesp_noindex', true) === '1';
        }

        // Always noindex search results and archives by default
        if (is_search() || is_404()) {
            $noindex = true;
        }

        if ($noindex) {
            echo '<meta name="robots" content="noindex, follow" />' . "\n";
        }
    }

    /**
     * Output canonical URL
     */
    private function outputCanonical(): void
    {
        $canonical = '';

        if (is_singular()) {
            $canonical = get_permalink();
        } elseif (is_front_page()) {
            $canonical = home_url('/');
        } elseif (is_home()) {
            $canonical = get_permalink(get_option('page_for_posts'));
        } elseif (is_category() || is_tag() || is_tax()) {
            $canonical = get_term_link(get_queried_object());
        } elseif (is_author()) {
            $canonical = get_author_posts_url(get_queried_object_id());
        }

        if (!empty($canonical) && !is_wp_error($canonical)) {
            printf(
                '<link rel="canonical" href="%s" />' . "\n",
                esc_url($canonical)
            );
        }
    }

    /**
     * Output Open Graph tags
     */
    private function outputOpenGraph(): void
    {
        $options = get_option('jesp_seo_settings', []);
        if (empty($options['enable_og'])) {
            return;
        }

        $og = [
            'og:type'   => $this->getOgType(),
            'og:title'  => $this->getOgTitle(),
            'og:url'    => $this->getCurrentUrl(),
            'og:site_name' => get_bloginfo('name'),
        ];

        $description = $this->getOgDescription();
        if (!empty($description)) {
            $og['og:description'] = $description;
        }

        $image = $this->getOgImage();
        if (!empty($image)) {
            $og['og:image'] = $image;
        }

        $og['og:locale'] = get_locale();

        foreach ($og as $property => $content) {
            if (!empty($content)) {
                printf(
                    '<meta property="%s" content="%s" />' . "\n",
                    esc_attr($property),
                    esc_attr($content)
                );
            }
        }
    }

    /**
     * Output Twitter Card tags
     */
    private function outputTwitterCard(): void
    {
        $options = get_option('jesp_seo_settings', []);
        if (empty($options['enable_og'])) {
            return;
        }

        $card_type = $options['twitter_card'] ?? 'summary_large_image';

        printf(
            '<meta name="twitter:card" content="%s" />' . "\n",
            esc_attr($card_type)
        );

        if (!empty($options['twitter_handle'])) {
            printf(
                '<meta name="twitter:site" content="%s" />' . "\n",
                esc_attr($options['twitter_handle'])
            );
        }
    }

    /**
     * Get OG type
     */
    private function getOgType(): string
    {
        if (is_singular('post')) {
            return 'article';
        }
        return 'website';
    }

    /**
     * Get OG title
     */
    private function getOgTitle(): string
    {
        if (is_singular()) {
            $og_title = get_post_meta(get_the_ID(), '_jesp_og_title', true);
            if (!empty($og_title)) {
                return $og_title;
            }

            $seo_title = get_post_meta(get_the_ID(), '_jesp_seo_title', true);
            if (!empty($seo_title)) {
                return $seo_title;
            }

            return get_the_title();
        }

        return wp_get_document_title();
    }

    /**
     * Get OG description
     */
    private function getOgDescription(): string
    {
        if (is_singular()) {
            $og_desc = get_post_meta(get_the_ID(), '_jesp_og_description', true);
            if (!empty($og_desc)) {
                return $og_desc;
            }
        }

        return $this->getDescription();
    }

    /**
     * Get OG image
     */
    private function getOgImage(): string
    {
        if (is_singular() && has_post_thumbnail()) {
            $image = wp_get_attachment_image_src(get_post_thumbnail_id(), 'large');
            if (!empty($image[0])) {
                return $image[0];
            }
        }

        return '';
    }

    /**
     * Get current URL
     */
    private function getCurrentUrl(): string
    {
        global $wp;
        return home_url(add_query_arg([], $wp->request));
    }
}
