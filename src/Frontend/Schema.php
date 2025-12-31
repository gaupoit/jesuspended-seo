<?php
/**
 * Schema.org markup
 *
 * @package JesuspendedSeo\Frontend
 */

declare(strict_types=1);

namespace JesuspendedSeo\Frontend;

/**
 * Generates JSON-LD schema markup
 */
class Schema
{
    public function register(): void
    {
        add_action('wp_head', [$this, 'outputSchema'], 99);
    }

    /**
     * Output schema markup
     */
    public function outputSchema(): void
    {
        $options = get_option('jesp_seo_settings', []);
        if (empty($options['enable_schema'])) {
            return;
        }

        $schema = $this->getSchema();

        if (!empty($schema)) {
            printf(
                '<script type="application/ld+json">%s</script>' . "\n",
                wp_json_encode($schema, JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT)
            );
        }
    }

    /**
     * Get schema based on current page
     */
    private function getSchema(): ?array
    {
        if (is_front_page()) {
            return $this->getWebsiteSchema();
        }

        if (is_singular('post')) {
            return $this->getArticleSchema();
        }

        if (is_singular('page')) {
            return $this->getWebPageSchema();
        }

        if (is_author()) {
            return $this->getPersonSchema();
        }

        return null;
    }

    /**
     * Get Website schema for homepage
     */
    private function getWebsiteSchema(): array
    {
        $schema = [
            '@context' => 'https://schema.org',
            '@type'    => 'WebSite',
            'name'     => get_bloginfo('name'),
            'url'      => home_url('/'),
        ];

        $description = get_bloginfo('description');
        if (!empty($description)) {
            $schema['description'] = $description;
        }

        // Add search action
        $schema['potentialAction'] = [
            '@type'       => 'SearchAction',
            'target'      => [
                '@type'        => 'EntryPoint',
                'urlTemplate'  => home_url('/?s={search_term_string}'),
            ],
            'query-input' => 'required name=search_term_string',
        ];

        return $schema;
    }

    /**
     * Get Article schema for posts
     */
    private function getArticleSchema(): array
    {
        $post = get_post();

        $schema = [
            '@context'      => 'https://schema.org',
            '@type'         => 'Article',
            'headline'      => get_the_title(),
            'url'           => get_permalink(),
            'datePublished' => get_the_date('c'),
            'dateModified'  => get_the_modified_date('c'),
            'author'        => [
                '@type' => 'Person',
                'name'  => get_the_author(),
                'url'   => get_author_posts_url(get_the_author_meta('ID')),
            ],
            'publisher'     => [
                '@type' => 'Organization',
                'name'  => get_bloginfo('name'),
                'url'   => home_url('/'),
            ],
            'mainEntityOfPage' => [
                '@type' => 'WebPage',
                '@id'   => get_permalink(),
            ],
        ];

        // Add featured image
        if (has_post_thumbnail()) {
            $image = wp_get_attachment_image_src(get_post_thumbnail_id(), 'large');
            if (!empty($image[0])) {
                $schema['image'] = [
                    '@type'  => 'ImageObject',
                    'url'    => $image[0],
                    'width'  => $image[1],
                    'height' => $image[2],
                ];
            }
        }

        // Add description
        $description = get_post_meta($post->ID, '_jesp_seo_description', true);
        if (empty($description)) {
            $description = wp_trim_words(wp_strip_all_tags($post->post_content), 30);
        }
        if (!empty($description)) {
            $schema['description'] = $description;
        }

        // Add word count
        $schema['wordCount'] = str_word_count(wp_strip_all_tags($post->post_content));

        return $schema;
    }

    /**
     * Get WebPage schema for pages
     */
    private function getWebPageSchema(): array
    {
        return [
            '@context'      => 'https://schema.org',
            '@type'         => 'WebPage',
            'name'          => get_the_title(),
            'url'           => get_permalink(),
            'datePublished' => get_the_date('c'),
            'dateModified'  => get_the_modified_date('c'),
            'isPartOf'      => [
                '@type' => 'WebSite',
                'name'  => get_bloginfo('name'),
                'url'   => home_url('/'),
            ],
        ];
    }

    /**
     * Get Person schema for author pages
     */
    private function getPersonSchema(): array
    {
        $author_id = get_queried_object_id();

        $schema = [
            '@context' => 'https://schema.org',
            '@type'    => 'Person',
            'name'     => get_the_author_meta('display_name', $author_id),
            'url'      => get_author_posts_url($author_id),
        ];

        $description = get_the_author_meta('description', $author_id);
        if (!empty($description)) {
            $schema['description'] = $description;
        }

        return $schema;
    }
}
