<?php
/**
 * Credential records in the Yoast XML sitemap (/fidescredential-sitemap.xml), used when Yoast sitemaps are on.
 *
 * The shared core registers a WordPress core sitemap provider, which Yoast switches off with its own sitemaps.
 *
 * @package FidesCredentialCatalog
 */

if (! defined('ABSPATH')) {
    exit;
}

final class Fides_Credential_Sitemap {
    public const TYPE = 'fidescredential';

    public static function bootstrap(): void {
        add_filter('wpseo_sitemaps_providers', array(__CLASS__, 'providers'));
        add_filter('wpseo_exclude_from_sitemap_by_post_ids', array(__CLASS__, 'exclude_template_page'));
        add_filter('wp_sitemaps_posts_query_args', array(__CLASS__, 'exclude_from_core_pages'), 10, 2);
    }

    /**
     * @param mixed $providers
     * @return mixed
     */
    public static function providers($providers) {
        if (! is_array($providers) || ! interface_exists('WPSEO_Sitemap_Provider')) {
            return $providers;
        }
        $providers[] = new class() implements WPSEO_Sitemap_Provider {
            public function handles_type($type) {
                return $type === Fides_Credential_Sitemap::TYPE;
            }

            public function get_index_links($max_entries) {
                $links = Fides_Credential_Sitemap::links();
                if (! $links) {
                    return array();
                }
                $pages = (int) ceil(count($links) / max(1, (int) $max_entries));
                $index = array();
                for ($page = 1; $page <= $pages; $page++) {
                    $index[] = array(
                        'loc'     => WPSEO_Sitemaps_Router::get_base_url(Fides_Credential_Sitemap::TYPE . '-sitemap' . ($pages > 1 ? $page : '') . '.xml'),
                        'lastmod' => max(array_column($links, 'mod')) ?: null,
                    );
                }
                return $index;
            }

            public function get_sitemap_links($type, $max_entries, $current_page) {
                return array_slice(Fides_Credential_Sitemap::links(), (max(1, (int) $current_page) - 1) * (int) $max_entries, (int) $max_entries);
            }
        };
        return $providers;
    }

    /** @return list<array{loc:string, mod:string}> Empty until the record page exists. */
    public static function links(): array {
        if (! class_exists('Fides_Credential_Design') || Fides_Credential_Design::detail_page_id() <= 0) {
            return array();
        }
        $links = array();
        foreach (Fides_Credential_Design::items() as $item) {
            $time    = strtotime((string) ($item['updatedAt'] ?? ''));
            $links[] = array(
                'loc' => Fides_Credential_Design::detail_url((string) $item['id']),
                'mod' => $time ? gmdate('c', $time) : '',
            );
        }
        return $links;
    }

    /**
     * The same for the WordPress sitemap, which is active while Yoast sitemaps are off.
     *
     * @param mixed $args
     * @return mixed
     */
    public static function exclude_from_core_pages($args, $post_type = '') {
        if (! is_array($args) || $post_type !== 'page') {
            return $args;
        }
        $args['post__not_in'] = self::exclude_template_page((array) ($args['post__not_in'] ?? array()));
        return $args;
    }

    /**
     * The record page without a record is an empty template.
     *
     * @param mixed $ids
     * @return mixed
     */
    public static function exclude_template_page($ids) {
        $page = class_exists('Fides_Credential_Design') ? Fides_Credential_Design::detail_page_id() : 0;
        if (is_array($ids) && $page > 0) {
            $ids[] = $page;
        }
        return $ids;
    }
}
