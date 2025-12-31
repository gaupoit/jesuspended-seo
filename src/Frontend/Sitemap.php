<?php
/**
 * XML Sitemap generation
 *
 * @package JesuspendedSeo\Frontend
 */

declare(strict_types=1);

namespace JesuspendedSeo\Frontend;

/**
 * Generates XML sitemap
 */
class Sitemap
{
    public function register(): void
    {
        add_action('init', [$this, 'addRewriteRules']);
        add_action('template_redirect', [$this, 'renderSitemap']);
        add_filter('query_vars', [$this, 'addQueryVars']);
    }

    /**
     * Add rewrite rules for sitemap
     */
    public function addRewriteRules(): void
    {
        add_rewrite_rule(
            '^sitemap\.xml$',
            'index.php?jesp_sitemap=index',
            'top'
        );

        add_rewrite_rule(
            '^sitemap-posts\.xml$',
            'index.php?jesp_sitemap=posts',
            'top'
        );

        add_rewrite_rule(
            '^sitemap-pages\.xml$',
            'index.php?jesp_sitemap=pages',
            'top'
        );
    }

    /**
     * Add query vars
     */
    public function addQueryVars(array $vars): array
    {
        $vars[] = 'jesp_sitemap';
        return $vars;
    }

    /**
     * Render sitemap
     */
    public function renderSitemap(): void
    {
        $sitemap_type = get_query_var('jesp_sitemap');

        if (empty($sitemap_type)) {
            return;
        }

        $options = get_option('jesp_seo_settings', []);
        if (empty($options['enable_sitemap'])) {
            return;
        }

        header('Content-Type: application/xml; charset=UTF-8');
        header('X-Robots-Tag: noindex, follow');

        echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n";

        switch ($sitemap_type) {
            case 'index':
                $this->renderSitemapIndex();
                break;
            case 'posts':
                $this->renderPostsSitemap();
                break;
            case 'pages':
                $this->renderPagesSitemap();
                break;
        }

        exit;
    }

    /**
     * Render sitemap index
     */
    private function renderSitemapIndex(): void
    {
        echo '<sitemapindex xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' . "\n";

        $sitemaps = [
            'sitemap-posts.xml' => $this->getLastModified('post'),
            'sitemap-pages.xml' => $this->getLastModified('page'),
        ];

        foreach ($sitemaps as $loc => $lastmod) {
            echo '<sitemap>' . "\n";
            echo '<loc>' . esc_url(home_url('/' . $loc)) . '</loc>' . "\n";
            if ($lastmod) {
                echo '<lastmod>' . esc_html($lastmod) . '</lastmod>' . "\n";
            }
            echo '</sitemap>' . "\n";
        }

        echo '</sitemapindex>';
    }

    /**
     * Render posts sitemap
     */
    private function renderPostsSitemap(): void
    {
        $this->renderUrlset('post');
    }

    /**
     * Render pages sitemap
     */
    private function renderPagesSitemap(): void
    {
        $this->renderUrlset('page');
    }

    /**
     * Render URL set for post type
     */
    private function renderUrlset(string $post_type): void
    {
        echo '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' . "\n";

        // Add homepage
        if ($post_type === 'page') {
            echo '<url>' . "\n";
            echo '<loc>' . esc_url(home_url('/')) . '</loc>' . "\n";
            echo '<changefreq>daily</changefreq>' . "\n";
            echo '<priority>1.0</priority>' . "\n";
            echo '</url>' . "\n";
        }

        $posts = get_posts([
            'post_type'      => $post_type,
            'post_status'    => 'publish',
            'posts_per_page' => 1000,
            'orderby'        => 'modified',
            'order'          => 'DESC',
            'meta_query'     => [
                'relation' => 'OR',
                [
                    'key'     => '_jesp_noindex',
                    'compare' => 'NOT EXISTS',
                ],
                [
                    'key'     => '_jesp_noindex',
                    'value'   => '1',
                    'compare' => '!=',
                ],
            ],
        ]);

        foreach ($posts as $post) {
            $priority = ($post_type === 'post') ? '0.8' : '0.6';
            $changefreq = ($post_type === 'post') ? 'weekly' : 'monthly';

            echo '<url>' . "\n";
            echo '<loc>' . esc_url(get_permalink($post)) . '</loc>' . "\n";
            echo '<lastmod>' . esc_html(get_the_modified_date('c', $post)) . '</lastmod>' . "\n";
            echo '<changefreq>' . esc_html($changefreq) . '</changefreq>' . "\n";
            echo '<priority>' . esc_html($priority) . '</priority>' . "\n";
            echo '</url>' . "\n";
        }

        echo '</urlset>';
    }

    /**
     * Get last modified date for post type
     */
    private function getLastModified(string $post_type): ?string
    {
        $post = get_posts([
            'post_type'      => $post_type,
            'post_status'    => 'publish',
            'posts_per_page' => 1,
            'orderby'        => 'modified',
            'order'          => 'DESC',
        ]);

        if (!empty($post[0])) {
            return get_the_modified_date('c', $post[0]);
        }

        return null;
    }
}
