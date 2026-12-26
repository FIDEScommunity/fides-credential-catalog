<?php
/**
 * Plugin Name: FIDES Credential Catalog
 * Plugin URI: https://github.com/FIDEScommunity/fides-credential-catalog
 * Description: Display an interactive catalog of credentials with search and filters. When the master fides_catalog_ssr_enabled flag (provided by FIDES Community Tools Tiles ≥ 1.6.3) is enabled, the plugin also emits a server-rendered listing fallback, per-deeplink SEO meta tags and a DigitalDocument JSON-LD payload so credential detail URLs become indexable by search engines.
 * Version: 1.7.3
 * Author: FIDES Community
 * Author URI: https://fides.community
 * License: Apache-2.0
 * Text Domain: fides-credential-catalog
 */

if (!defined('ABSPATH')) {
    exit;
}

define('FIDES_CREDENTIAL_CATALOG_VERSION', '1.7.3');
define('FIDES_CREDENTIAL_CATALOG_PLUGIN_DIR', plugin_dir_path(__FILE__));
define('FIDES_CREDENTIAL_CATALOG_PLUGIN_URL', plugin_dir_url(__FILE__));
define('FIDES_CREDENTIAL_CATALOG_DEFAULT_UPDATE_FORM_PATH', '/credentials-update/');
define('FIDES_CREDENTIAL_CATALOG_DEFAULT_ISSUER_CATALOG_URL', 'https://fides.community/ecosystem-explorer/issuer-catalog/');
define('FIDES_CREDENTIAL_CATALOG_DEFAULT_RP_CATALOG_URL', 'https://fides.community/ecosystem-explorer/relying-party-catalog/');
define('FIDES_CREDENTIAL_CATALOG_DEFAULT_WALLET_CATALOG_URL', 'https://fides.community/ecosystem-explorer/personal-wallets/');

/**
 * Stored catalog base URL, or the default when the option is missing or empty.
 * Detail pages call this when the matching design-pilot catalog is not installed.
 */
function fides_credential_catalog_url_option(string $option, string $default): string {
    $value = trim((string) get_option($option, ''));
    return $value !== '' ? $value : $default;
}

require_once FIDES_CREDENTIAL_CATALOG_PLUGIN_DIR . 'includes/class-fides-credential-catalog-ssr.php';
require_once FIDES_CREDENTIAL_CATALOG_PLUGIN_DIR . 'includes/class-fides-credential-catalog-submission-adapter.php';
require_once FIDES_CREDENTIAL_CATALOG_PLUGIN_DIR . 'includes/class-fides-credential-catalog-submission-forms.php';
require_once FIDES_CREDENTIAL_CATALOG_PLUGIN_DIR . 'includes/class-fides-credential-design.php';
require_once FIDES_CREDENTIAL_CATALOG_PLUGIN_DIR . 'includes/class-fides-credential-overview.php';
require_once FIDES_CREDENTIAL_CATALOG_PLUGIN_DIR . 'includes/class-fides-credential-detail-page.php';
require_once FIDES_CREDENTIAL_CATALOG_PLUGIN_DIR . 'includes/class-fides-credential-sitemap.php';
/**
 * Credential overview, record and forms use the same 1440px frame and white content area as the wallet views.
 * The theme paints the body blue for its header and limits page content to its content width.
 */
function fides_credential_catalog_is_credential_view(string $content): bool {
    return (class_exists('Fides_Credential_Design') && Fides_Credential_Design::is_pilot_content($content))
        || has_shortcode($content, 'fides_credential_submit_form')
        || has_shortcode($content, 'fides_credential_update_form');
}

add_filter('body_class', static function (array $classes): array {
    $post = is_singular() ? get_post() : null;
    if ($post instanceof WP_Post && fides_credential_catalog_is_credential_view((string) $post->post_content)) {
        $classes[] = 'fides-credential-view';
    }
    return $classes;
});

add_action('wp_head', static function (): void {
    $post = is_singular() ? get_post() : null;
    if (! $post instanceof WP_Post || ! fides_credential_catalog_is_credential_view((string) $post->post_content)) {
        return;
    }
    echo '<style id="fides-credential-view">'
        . 'body.fides-credential-view main#main{display:flow-root;background:var(--theme-palette-color-5,#fff)}'
        . 'body.fides-credential-view main#main .entry-content>.wp-block-stackable-spacer:first-child{margin-top:0;margin-bottom:0;'
        . 'background:var(--theme-palette-color-1,#0a6ef3);box-shadow:0 0 0 100vmax var(--theme-palette-color-1,#0a6ef3);clip-path:inset(0 -100vmax)}'
        . 'body.fides-credential-view .entry-content>:is(.fides-ds.fides-cx,.fides-credential-submission-root)'
        . '{max-width:none!important;width:auto!important;margin-inline:0!important}'
        // The sign-in card stays a narrow card, with the 20px page gutter on phones.
        . 'body.fides-credential-view .entry-content>.fides-use-case-card.fides-cxf-signin'
        . '{width:calc(100% - 40px)!important;max-width:40rem!important;margin-inline:auto!important}'
        . "</style>\n";
}, 100);

Fides_Credential_Catalog_SSR::bootstrap();
Fides_Credential_Catalog_Submission_Adapter::bootstrap();
Fides_Credential_Catalog_Submission_Forms::bootstrap();
Fides_Credential_Design::bootstrap();
Fides_Credential_Detail_Page::bootstrap();
Fides_Credential_Sitemap::bootstrap();

/**
 * Detect if the site is running on a .local or localhost URL (local dev).
 * When true, the plugin uses bundled data/aggregated.json and data/issuer-aggregated.json.
 */
function fides_credential_catalog_is_local_site() {
    $host = '';
    if (function_exists('get_site_url')) {
        $url = get_site_url();
        if (is_string($url)) {
            $parsed = parse_url($url);
            $host = isset($parsed['host']) ? $parsed['host'] : '';
        }
    }
    if ($host === '' && !empty($_SERVER['HTTP_HOST'])) {
        $host = (string) $_SERVER['HTTP_HOST'];
    }
    $host = strtolower(trim($host));
    return ($host !== '' && (preg_match('/\.local$/i', $host) || $host === 'localhost'));
}

/**
 * Enqueue frontend assets only when the credential catalog shortcode is present.
 * A filter hook is provided for template-driven pages (same pattern as wallet /
 * trust-scheme catalogs). Site-wide enqueue previously collided with other
 * catalogs via the shared FidesCatalogUI singleton.
 */
function fides_credential_catalog_should_enqueue_assets() {
    if (is_admin()) {
        return false;
    }

    if (is_singular()) {
        $post = get_post();
        if ($post instanceof WP_Post && has_shortcode($post->post_content, 'fides_credential_catalog')) {
            // Pilot overview loads CX assets instead of the classic listing script.
            if (strpos((string) $post->post_content, 'design="pilot"') !== false
                && class_exists('Fides_Credential_Design')
                && Fides_Credential_Design::available()) {
                return false;
            }
            return true;
        }
    }

    return (bool) apply_filters('fides_credential_catalog_force_enqueue_assets', false);
}

function fides_credential_catalog_enqueue_assets() {
    if (!fides_credential_catalog_should_enqueue_assets()) {
        return;
    }

    $style_path = FIDES_CREDENTIAL_CATALOG_PLUGIN_DIR . 'assets/style.css';
    $script_path = FIDES_CREDENTIAL_CATALOG_PLUGIN_DIR . 'assets/credential-catalog.js';
    $ui_lib_css_path = FIDES_CREDENTIAL_CATALOG_PLUGIN_DIR . 'assets/lib/fides-catalog-ui.css';
    $ui_lib_js_path = FIDES_CREDENTIAL_CATALOG_PLUGIN_DIR . 'assets/lib/fides-catalog-ui.js';
    $style_version = file_exists($style_path) ? filemtime($style_path) : FIDES_CREDENTIAL_CATALOG_VERSION;
    $script_version = file_exists($script_path) ? filemtime($script_path) : FIDES_CREDENTIAL_CATALOG_VERSION;
    $ui_lib_css_version = file_exists($ui_lib_css_path) ? filemtime($ui_lib_css_path) : FIDES_CREDENTIAL_CATALOG_VERSION;
    $ui_lib_js_version = file_exists($ui_lib_js_path) ? filemtime($ui_lib_js_path) : FIDES_CREDENTIAL_CATALOG_VERSION;

    wp_enqueue_style(
        'fides-credential-catalog-style',
        FIDES_CREDENTIAL_CATALOG_PLUGIN_URL . 'assets/style.css',
        array(),
        $style_version
    );
    wp_enqueue_style(
        'fides-credential-catalog-ui-lib',
        FIDES_CREDENTIAL_CATALOG_PLUGIN_URL . 'assets/lib/fides-catalog-ui.css',
        array(),
        $ui_lib_css_version
    );

    wp_enqueue_script(
        'fides-credential-catalog-ui-lib',
        FIDES_CREDENTIAL_CATALOG_PLUGIN_URL . 'assets/lib/fides-catalog-ui.js',
        array(),
        $ui_lib_js_version,
        true
    );
    wp_enqueue_script(
        'fides-credential-catalog-script',
        FIDES_CREDENTIAL_CATALOG_PLUGIN_URL . 'assets/credential-catalog.js',
        array('fides-credential-catalog-ui-lib'),
        $script_version,
        true
    );

    $plugin_url = FIDES_CREDENTIAL_CATALOG_PLUGIN_URL;
    $use_local = fides_credential_catalog_is_local_site();

    $credential_data_url = $use_local
        ? $plugin_url . 'data/aggregated.json'
        : 'https://raw.githubusercontent.com/FIDEScommunity/fides-credential-catalog/main/data/aggregated.json';
    $issuer_data_url = $use_local
        ? $plugin_url . 'data/issuer-aggregated.json'
        : get_option(
            'fides_credential_catalog_issuer_data_url',
            'https://raw.githubusercontent.com/FIDEScommunity/fides-issuer-catalog/main/data/aggregated.json'
        );
    $rp_data_url = $use_local
        ? $plugin_url . 'data/rp-aggregated.json'
        : get_option(
            'fides_credential_catalog_rp_data_url',
            'https://raw.githubusercontent.com/FIDEScommunity/fides-rp-catalog/main/data/aggregated.json'
        );
    $wallet_catalog_url = $use_local
        ? rtrim(get_site_url(), '/') . '/community-tools/personal-wallets/'
        : get_option('fides_credential_catalog_wallet_catalog_url', 'https://fides.community/community-tools/personal-wallets/');
    $current_request_uri = isset($_SERVER['REQUEST_URI']) ? wp_unslash($_SERVER['REQUEST_URI']) : '';
    $current_host = isset($_SERVER['HTTP_HOST']) ? sanitize_text_field(wp_unslash($_SERVER['HTTP_HOST'])) : '';
    $current_url = $current_host !== ''
        ? ((is_ssl() ? 'https://' : 'http://') . $current_host . $current_request_uri)
        : home_url('/');
    $oid4vp_options = get_option('universal_openid4vp_options', array());
    $oid4vp_login_url = '';
    if (is_array($oid4vp_options) && ! empty($oid4vp_options['loginUrl'])) {
        $oid4vp_login_url = esc_url_raw((string) $oid4vp_options['loginUrl']);
    }
    $ratings_login_url = $oid4vp_login_url !== '' ? $oid4vp_login_url : wp_login_url($current_url);

    wp_localize_script('fides-credential-catalog-script', 'fidesCredentialCatalog', array(
        'pluginUrl' => $plugin_url,
        'githubDataUrl' => $credential_data_url,
        'cacheDataUrl' => rest_url('fides-catalog/v1/aggregated/credential'),
        'rpAggregatedUrl' => $rp_data_url,
        'rpCatalogUrl' => get_option('fides_credential_catalog_rp_catalog_url', 'https://fides.community/community-tools/relying-party-catalog/'),
        'issuerAggregatedUrl' => $issuer_data_url,
        'issuerCatalogUrl' => get_option(
            'fides_credential_catalog_issuer_catalog_url',
            'https://fides.community/ecosystem-explorer/issuer-catalog/'
        ),
        'walletCatalogUrl' => $wallet_catalog_url,
        'trustSchemeCatalogUrl' => $use_local
            ? rtrim(get_site_url(), '/') . '/trust-schemes/'
            : get_option(
                'fides_credential_catalog_trust_scheme_catalog_url',
                'https://fides.community/ecosystem-explorer/trust-scheme-catalog/'
            ),
        'organizationCatalogUrl' => $use_local
            ? rtrim(get_site_url(), '/') . '/organizations/'
            : get_option(
                'fides_credential_catalog_organization_catalog_url',
                'https://fides.community/ecosystem-explorer/organization-catalog/'
            ),
        'vocabularyUrl' => 'https://raw.githubusercontent.com/FIDEScommunity/fides-interop-profiles/main/data/vocabulary.json',
        'vocabularyFallbackUrl' => $plugin_url . 'assets/vocabulary.json',
        'ratingsApiBase' => rest_url('fides-catalog/v1'),
        'ratingsNonce' => wp_create_nonce('wp_rest'),
        'ratingsIsLoggedIn' => is_user_logged_in(),
        'ratingsLoginUrl' => $ratings_login_url,
        'updateFormUrl' => fides_credential_catalog_update_form_url(),
        'editAccess' => class_exists('Fides_Catalog_Org_Tier')
            ? Fides_Catalog_Org_Tier::edit_access_for_user(get_current_user_id())
            : array('isLoggedIn' => is_user_logged_in()),
        'ecosystemExplorerUrl' => get_option(
            'fides_credential_catalog_ecosystem_explorer_url',
            'https://fides.community/topics/ecosystem-explorer/'
        ),
        'useCaseCatalogUrl' => get_option(
            'fides_credential_catalog_use_case_catalog_url',
            'https://fides.community/ecosystem-explorer/use-cases/'
        ),
        'useCaseAggregatedDataUrl' => get_option(
            'fides_credential_catalog_use_case_aggregated_url',
            'https://raw.githubusercontent.com/FIDEScommunity/fides-use-case-catalog/main/data/aggregated.json'
        ),
        'askFidesAvailable' => has_action('fides_assistant_enqueue_headless') !== false,
        'askFidesPlaceholder' => __('Ask anything about credentials…', 'fides-credential-catalog'),
    ));
}
add_action('wp_enqueue_scripts', 'fides_credential_catalog_enqueue_assets');

/**
 * Register catalog deep-link query vars (helps SEO plugins and canonical URL handling).
 *
 * @param string[] $vars Public query variables.
 * @return string[]
 */
function fides_credential_catalog_query_vars($vars) {
    foreach (array('theme', 'sector', 'credential', 'credentials', 'catalog_page', 'fides_credential_share') as $q) {
        $vars[] = $q;
    }
    return $vars;
}
add_filter('query_vars', 'fides_credential_catalog_query_vars');

/**
 * /credential/{slug}/ is served by the detail template page. The segment stays in the credential query var.
 */
function fides_credential_catalog_rewrites(): void {
    if (! class_exists('Fides_Credential_Design') || Fides_Credential_Design::detail_page_id() < 1) {
        return;
    }
    add_rewrite_rule('^credential/([^/]+)/?$', 'index.php?fides_credential_share=1&credential=$matches[1]', 'top');
}
add_action('init', 'fides_credential_catalog_rewrites', 6);

/** Sitemap, canonical and structured-data addresses use /credential/{slug}/. */
add_filter('fides_catalog_detail_url_for', static function ($url, $type, $item) {
    if ($type === 'credential' && is_array($item) && ! empty($item['id']) && class_exists('Fides_Credential_Design')) {
        return Fides_Credential_Design::detail_url((string) $item['id']);
    }
    return $url;
}, 10, 3);

/**
 * /credential/open-checkout-mandate/ carries the catalog slug. The stored id is cred:fidoalliance:open-checkout-mandate.
 * Without this lookup the shared SEO core finds no record on the short address.
 */
add_filter('fides_catalog_find_item_fallback', static function ($item, $id, $type) {
    if ($item !== null || $type !== 'credential' || ! is_string($id) || ! class_exists('Fides_Credential_Design')) {
        return $item;
    }
    return Fides_Credential_Design::find($id);
}, 10, 3);

/** Maps the record route to the template page. Without that page the route is not registered. */
function fides_credential_catalog_map_share_request(array $query_vars): array {
    if (empty($query_vars['fides_credential_share']) || empty($query_vars['credential'])) {
        return $query_vars;
    }
    unset($query_vars['fides_credential_share'], $query_vars['pagename'], $query_vars['name']);
    $detail_page = class_exists('Fides_Credential_Design') ? Fides_Credential_Design::detail_page_id() : 0;
    if ($detail_page > 0) {
        $query_vars['page_id'] = $detail_page;
    } else {
        $query_vars['error'] = '404';
    }
    return $query_vars;
}
add_filter('request', 'fides_credential_catalog_map_share_request');

/** Flush once when the detail page exists so /credential/{id}/ is a real route. */
function fides_credential_catalog_maybe_flush_share_rewrites(): void {
    if (get_option('fides_credential_catalog_share_rewrite') === '1') {
        return;
    }
    if (! class_exists('Fides_Credential_Design') || Fides_Credential_Design::detail_page_id() < 1) {
        return;
    }
    fides_credential_catalog_rewrites();
    flush_rewrite_rules(false);
    update_option('fides_credential_catalog_share_rewrite', '1', true);
}
add_action('init', 'fides_credential_catalog_maybe_flush_share_rewrites', 20);

/**
 * Avoid redirect_canonical dropping FIDES catalog deep-link parameters (empty search in JS).
 *
 * @param string|false $redirect_url Computed canonical URL, or false.
 * @return string|false
 */
function fides_credential_catalog_preserve_redirect_canonical($redirect_url) {
    if (class_exists('Fides_Credential_Design') && Fides_Credential_Design::is_detail_route()) {
        return false;
    }
    $keys = array('theme', 'credential', 'credentials', 'catalog_page');
    foreach ($keys as $key) {
        if (isset($_GET[$key]) && (string) $_GET[$key] !== '') {
            return false;
        }
    }
    return $redirect_url;
}
add_filter('redirect_canonical', 'fides_credential_catalog_preserve_redirect_canonical', 10, 1);

/**
 * Resolve the page containing [fides_credential_update_form].
 */
function fides_credential_catalog_update_form_url($override = '') {
    $override = trim((string) $override);
    if ($override !== '') {
        return esc_url_raw($override);
    }
    $option = trim((string) get_option('fides_credential_catalog_update_form_url', ''));
    return $option !== '' ? esc_url_raw($option) : home_url(FIDES_CREDENTIAL_CATALOG_DEFAULT_UPDATE_FORM_PATH);
}

function fides_credential_catalog_shortcode($atts, $content = '') {
    $atts = shortcode_atts(array(
        'show_filters' => 'true',
        'show_search' => 'true',
        'columns' => '3',
        'theme' => 'fides',
        'sector' => '',
        'taxonomy_theme' => '',
        'update_form_url' => '',
        'design' => '',
        'title' => '',
        'intro' => '',
        'add_url' => '',
        'update_url' => '',
        'learn_url' => '',
    ), $atts, 'fides_credential_catalog');

    if ($atts['design'] === 'pilot'
        && class_exists('Fides_Credential_Design')
        && Fides_Credential_Design::available()) {
        Fides_Credential_Design::enqueue();
        if (has_action('fides_assistant_enqueue_headless') !== false) {
            do_action('fides_assistant_enqueue_headless');
        }
        return Fides_Credential_Overview::render(array(
            'title'      => (string) $atts['title'],
            'intro'      => (string) $atts['intro'],
            'add_url'    => (string) $atts['add_url'],
            'update_url' => (string) ($atts['update_url'] !== '' ? $atts['update_url'] : $atts['update_form_url']),
            'content'    => (string) $content,
            'learn_url'  => (string) $atts['learn_url'],
        ));
    }

    $show_filters = $atts['show_filters'] === 'true' ? 'true' : 'false';
    $show_search = $atts['show_search'] === 'true' ? 'true' : 'false';
    $columns = in_array($atts['columns'], array('2', '3', '4')) ? $atts['columns'] : '3';
    $theme = in_array($atts['theme'], array('dark', 'light', 'fides')) ? $atts['theme'] : 'fides';
    $sector = sanitize_text_field((string) $atts['sector']);
    $taxonomy_theme = sanitize_text_field((string) $atts['taxonomy_theme']);
    $update_form_url = fides_credential_catalog_update_form_url((string) $atts['update_form_url']);
    if (has_action('fides_assistant_enqueue_headless') !== false) {
        do_action('fides_assistant_enqueue_headless');
    }
    wp_add_inline_script(
        'fides-credential-catalog-script',
        'window.fidesCredentialCatalog = window.fidesCredentialCatalog || {}; window.fidesCredentialCatalog.updateFormUrl = ' . wp_json_encode($update_form_url) . ';',
        'before'
    );

    $initial_html = '';
    if (class_exists('Fides_Credential_Catalog_SSR')) {
        $initial_html = Fides_Credential_Catalog_SSR::build_initial_html(array(
            'show_filters'   => $show_filters,
            'show_search'    => $show_search,
            'columns'        => $columns,
            'theme'          => $theme,
            'sector'         => $sector,
            'taxonomy_theme' => $taxonomy_theme,
        ));
    }
    if ($initial_html === '') {
        $initial_html = '<div class="fides-loading">Loading credentials...</div>';
    }

    return sprintf(
        '<div id="fides-credential-catalog-root" class="fides-credential-catalog" data-show-filters="%s" data-show-search="%s" data-columns="%s" data-theme="%s" data-sector="%s" data-taxonomy-theme="%s">%s</div>',
        esc_attr($show_filters),
        esc_attr($show_search),
        esc_attr($columns),
        esc_attr($theme),
        esc_attr($sector),
        esc_attr($taxonomy_theme),
        $initial_html
    );
}
add_shortcode('fides_credential_catalog', 'fides_credential_catalog_shortcode');

function fides_credential_catalog_admin_menu() {
    add_options_page(
        'FIDES Credential Catalog',
        'FIDES Credential Catalog',
        'manage_options',
        'fides-credential-catalog',
        'fides_credential_catalog_settings_page'
    );
}
add_action('admin_menu', 'fides_credential_catalog_admin_menu');

function fides_credential_catalog_register_settings() {
    register_setting('fides_credential_catalog_settings', 'fides_credential_catalog_rp_data_url', array(
        'type' => 'string',
        'default' => 'https://raw.githubusercontent.com/FIDEScommunity/fides-rp-catalog/main/data/aggregated.json',
        'sanitize_callback' => 'esc_url_raw'
    ));

    register_setting('fides_credential_catalog_settings', 'fides_credential_catalog_rp_catalog_url', array(
        'type' => 'string',
        'default' => 'https://fides.community/community-tools/relying-party-catalog/',
        'sanitize_callback' => 'esc_url_raw'
    ));

    register_setting('fides_credential_catalog_settings', 'fides_credential_catalog_issuer_catalog_url', array(
        'type' => 'string',
        'default' => 'https://fides.community/ecosystem-explorer/issuer-catalog/',
        'sanitize_callback' => 'esc_url_raw'
    ));

    register_setting('fides_credential_catalog_settings', 'fides_credential_catalog_wallet_catalog_url', array(
        'type' => 'string',
        'default' => 'https://wallets.fides.community',
        'sanitize_callback' => 'esc_url_raw'
    ));

    register_setting('fides_credential_catalog_settings', 'fides_credential_catalog_organization_catalog_url', array(
        'type' => 'string',
        'default' => 'https://fides.community/ecosystem-explorer/organization-catalog/',
        'sanitize_callback' => 'esc_url_raw'
    ));

    register_setting('fides_credential_catalog_settings', 'fides_credential_catalog_update_form_url', array(
        'type' => 'string',
        'default' => '',
        'sanitize_callback' => 'esc_url_raw'
    ));

    register_setting('fides_credential_catalog_settings', 'fides_credential_catalog_trust_scheme_catalog_url', array(
        'type' => 'string',
        'default' => 'https://fides.community/ecosystem-explorer/trust-scheme-catalog/',
        'sanitize_callback' => 'esc_url_raw'
    ));
}
add_action('admin_init', 'fides_credential_catalog_register_settings');

function fides_credential_catalog_settings_page() {
    ?>
    <div class="wrap">
        <h1>FIDES Credential Catalog</h1>

        <form method="post" action="options.php">
            <?php settings_fields('fides_credential_catalog_settings'); ?>
            <h2>Settings</h2>
            <table class="form-table">
                <tr>
                    <th scope="row"><label for="fides_credential_catalog_rp_data_url">RP Aggregated Data URL</label></th>
                    <td>
                        <input type="url" id="fides_credential_catalog_rp_data_url" name="fides_credential_catalog_rp_data_url"
                               value="<?php echo esc_attr(get_option('fides_credential_catalog_rp_data_url', 'https://raw.githubusercontent.com/FIDEScommunity/fides-rp-catalog/main/data/aggregated.json')); ?>"
                               class="regular-text">
                    </td>
                </tr>
                <tr>
                    <th scope="row"><label for="fides_credential_catalog_rp_catalog_url">RP Catalog Base URL</label></th>
                    <td>
                        <input type="url" id="fides_credential_catalog_rp_catalog_url" name="fides_credential_catalog_rp_catalog_url"
                               value="<?php echo esc_attr(get_option('fides_credential_catalog_rp_catalog_url', 'https://fides.community/community-tools/relying-party-catalog/')); ?>"
                               class="regular-text">
                    </td>
                </tr>
                <tr>
                    <th scope="row"><label for="fides_credential_catalog_issuer_catalog_url">Issuer Catalog Base URL</label></th>
                    <td>
                        <input type="url" id="fides_credential_catalog_issuer_catalog_url" name="fides_credential_catalog_issuer_catalog_url"
                               value="<?php echo esc_attr(get_option('fides_credential_catalog_issuer_catalog_url', 'https://fides.community/ecosystem-explorer/issuer-catalog/')); ?>"
                               class="regular-text">
                        <p class="description">Base URL for issuer catalog deep links in the credential modal (e.g. issuer names and “Open in catalog”).</p>
                    </td>
                </tr>
                <tr>
                    <th scope="row"><label for="fides_credential_catalog_wallet_catalog_url">Wallet Catalog Base URL</label></th>
                    <td>
                        <input type="url" id="fides_credential_catalog_wallet_catalog_url" name="fides_credential_catalog_wallet_catalog_url"
                               value="<?php echo esc_attr(get_option('fides_credential_catalog_wallet_catalog_url', 'https://fides.community/community-tools/personal-wallets/')); ?>"
                               class="regular-text">
                    </td>
                </tr>
                <tr>
                    <th scope="row"><label for="fides_credential_catalog_organization_catalog_url">Organization Catalog Base URL</label></th>
                    <td>
                        <input type="url" id="fides_credential_catalog_organization_catalog_url" name="fides_credential_catalog_organization_catalog_url"
                               value="<?php echo esc_attr(get_option('fides_credential_catalog_organization_catalog_url', 'https://fides.community/ecosystem-explorer/organization-catalog/')); ?>"
                               class="regular-text">
                        <p class="description">Base URL for organization deep links in the credential modal (query <code>?org=</code> is appended). On local <code>.local</code> / <code>localhost</code> sites this setting is ignored; the plugin uses <code>/organizations/</code> on the same site instead.</p>
                    </td>
                </tr>
                <tr>
                    <th scope="row"><label for="fides_credential_catalog_update_form_url">Credential update form page URL</label></th>
                    <td>
                        <input type="url" id="fides_credential_catalog_update_form_url" name="fides_credential_catalog_update_form_url"
                               value="<?php echo esc_attr(get_option('fides_credential_catalog_update_form_url', '')); ?>"
                               class="regular-text" placeholder="<?php echo esc_attr(home_url(FIDES_CREDENTIAL_CATALOG_DEFAULT_UPDATE_FORM_PATH)); ?>">
                        <p class="description">Page with <code>[fides_credential_update_form]</code>. Eligible logged-in users see a “Suggest an update” link in credential modals.</p>
                    </td>
                </tr>
                <tr>
                    <th scope="row"><label for="fides_credential_catalog_trust_scheme_catalog_url">Trust Scheme Catalog Base URL</label></th>
                    <td>
                        <input type="url" id="fides_credential_catalog_trust_scheme_catalog_url" name="fides_credential_catalog_trust_scheme_catalog_url"
                               value="<?php echo esc_attr(get_option('fides_credential_catalog_trust_scheme_catalog_url', 'https://fides.community/ecosystem-explorer/trust-scheme-catalog/')); ?>"
                               class="regular-text">
                        <p class="description">Base URL for trust scheme deep links behind the trusted authorities of a credential (query <code>?scheme=</code> is appended). On local <code>.local</code> / <code>localhost</code> sites this setting is ignored; the plugin uses <code>/trust-schemes/</code> on the same site instead.</p>
                    </td>
                </tr>
            </table>
            <?php submit_button(); ?>
        </form>

        <hr>
        <h2>Shortcode</h2>
        <p><code>[fides_credential_catalog]</code>, <code>[fides_credential_submit_form]</code>, <code>[fides_credential_update_form]</code></p>
        <p>Catalog attributes: <code>show_filters</code>, <code>show_search</code>, <code>columns</code>, <code>theme</code> (UI color), <code>sector</code>, <code>taxonomy_theme</code> (preset taxonomy filter; URL uses <code>?theme=</code>), <code>update_form_url</code>.</p>
    </div>
    <?php
}
