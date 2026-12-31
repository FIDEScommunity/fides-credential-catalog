<?php
/**
 * Shared data, labels, relations and access rules for the credential design
 * pilot (overview rows and [fides_credential_detail]).
 *
 * Every rule mirrors the existing code so a visitor sees the same facts on
 * the pilot and on the listing modal:
 *  - TS11 marker: isTs11SchemaMetaComplete() in assets/credential-catalog.js;
 *  - TS11 projection (SchemaMeta id/version, conformance.missing):
 *    lib/ts11SchemaMeta.ts and toSemVer() in src/crawler/index.ts;
 *  - relations: loadIssuerUsage(), loadRPUsage() and loadUseCaseIndex();
 *  - edit access: userCanEditCatalogItem() in assets/lib/fides-catalog-ui.js.
 * Nothing is inferred from descriptions; missing source fields stay missing.
 *
 * @package fides-credential-catalog
 */

if (! defined('ABSPATH')) {
    exit;
}

final class Fides_Credential_Design {

    public const STYLE_HANDLE  = 'fides-credential-design';
    public const SCRIPT_HANDLE = 'fides-credential-design';
    public const PAGE_SIZE     = 18;
    public const PAGE_PARAM    = 'catalog_page';

    private const USE_CASE_DATA_URL = 'https://raw.githubusercontent.com/FIDEScommunity/fides-use-case-catalog/main/data/aggregated.json';

    public const CATALOG_REPOSITORY = 'https://github.com/FIDEScommunity/fides-credential-catalog';

    /** @var array<string, array<string, mixed>>|null */
    private static $vocabulary = null;

    /** Template id of the "About TS11 metadata" explanation (shared glossary dialog). */
    public const TS11_TEMPLATE = 'fides-credential-ts11-about';

    /** Public read-only API (fides-api-gateway); records live under /credentialtype/{id}. */
    public const PUBLIC_API_BASE = 'https://api.fides.community/api/public';
    public const ATTESTATIONS_TEMPLATE = 'fides-credential-attestations-about';
    public const EIDAS_REGULATION_URL  = 'https://eur-lex.europa.eu/legal-content/EN/TXT/?uri=CELEX%3A32024R1183';
    public const TS11_SPEC_URL = 'https://github.com/eu-digital-identity-wallet/eudi-doc-standards-and-technical-specifications/blob/main/docs/technical-specifications/ts11-interfaces-and-formats-for-catalogue-of-attributes-and-catalogue-of-schemes.md';

    /** Sort keys and labels for the CX overview. */
    public const SORTS = array(
        'explore'     => 'Explore',
        'lastUpdated' => 'Last updated',
        'rating'      => 'Likes',
        'az'          => 'A-Z',
        'issuers'        => 'Issuers',
        'relyingParties' => 'Relying parties',
    );

    /**
     * Filter groups (URL parameter => definition).
     * kind: "flags" = independent on/off; "list" = OR within the group, AND between groups.
     * quick: flat checkboxes under “Quick filters”.
     */
    public const GROUPS = array(
        'added'       => array('label' => 'Added last 30 days', 'kind' => 'flags', 'quick' => true),
        'usedbyrps'   => array('label' => 'Used by relying parties', 'kind' => 'flags', 'quick' => true),
        'ts11'        => array('label' => 'TS11 metadata', 'kind' => 'flags', 'quick' => true),
        'authority'   => array('label' => 'Authority', 'kind' => 'list', 'vocab' => 'authority'),
        'subjectType' => array('label' => 'Subject type', 'kind' => 'list', 'vocab' => 'subjectType'),
        'sector'      => array('label' => 'Sector', 'kind' => 'list', 'vocab' => 'sector'),
        'ecosystem'   => array('label' => 'Ecosystem', 'kind' => 'list', 'vocab' => 'ecosystem'),
        'theme'       => array('label' => 'Theme', 'kind' => 'list', 'vocab' => 'credentialTheme'),
        'vcformat'    => array('label' => 'Format', 'kind' => 'list', 'vocab' => 'vcFormat'),
        'schematype'  => array('label' => 'Schema type', 'kind' => 'list', 'vocab' => 'schemaType'),
    );

    private const OPTION_LABELS = array(
        'added'     => array('30' => 'Added last 30 days'),
        'usedbyrps' => array('yes' => 'Used by relying parties'),
        'ts11'      => array('yes' => 'TS11 metadata'),
    );

    private const LEARN_LINKS = array(
        array('What is a credential?', '/learn/topics/the-big-picture/what-is-a-credential/#what-is-a-credential-type'),
        array('How do credentials connect?', '/learn/topics/the-big-picture/how-credentials-connect/'),
        array('What should a service check when receiving a credential?', '/learn/topics/for-businesses/what-should-a-service-check-when-receiving-a-credential/'),
    );

    /** Same namespace as lib/ts11SchemaMeta.ts, so SchemaMeta.id matches GET /schemas/{id}. */
    private const UUID_NAMESPACE = 'b9f0f0e2-3f3a-4a4f-9a1a-2c2f6d5e7a10';

    /** TS11_FORMAT_IDENTIFIERS in credential-catalog.js (UI marker, also accepts TS11 codes). */
    private const UI_TS11_FORMATS = array(
        'sd_jwt_vc'        => 'dc+sd-jwt',
        'mdoc'             => 'mso_mdoc',
        'jwt_vc'           => 'jwt_vc_json',
        'vcdm_1_1'         => 'ldp_vc',
        'vcdm_2_0'         => 'ldp_vc',
        'dc+sd-jwt'        => 'dc+sd-jwt',
        'mso_mdoc'         => 'mso_mdoc',
        'jwt_vc_json'      => 'jwt_vc_json',
        'jwt_vc_json-ld'   => 'jwt_vc_json-ld',
        'ldp_vc'           => 'ldp_vc',
    );

    /** TS11_FORMAT_IDENTIFIERS in src/crawler/index.ts (API projection). */
    private const API_TS11_FORMATS = array(
        'sd_jwt_vc' => 'dc+sd-jwt',
        'mdoc'      => 'mso_mdoc',
        'jwt_vc'    => 'jwt_vc_json',
        'vcdm_1_1'  => 'ldp_vc',
        'vcdm_2_0'  => 'ldp_vc',
    );

    /** Short format labels (LIST_FORMAT_SHORT_LABELS, with the full SD-JWT VC name of the design). */
    public const FORMAT_LABELS = array(
        'sd_jwt_vc'          => 'SD-JWT VC',
        'mdoc'               => 'mDoc',
        'jwt_vc'             => 'JWT VC',
        'vcdm_1_1'           => 'VCDM1.1',
        'vcdm_2_0'           => 'VCDM2.0',
        'anoncreds'          => 'AnonCreds',
        'idemix'             => 'Idemix',
        'apple_wallet_pass'  => 'Apple Wallet Pass',
        'google_wallet_pass' => 'Google Wallet Pass',
        'acdc'               => 'ACDC',
    );

    private const IDENTIFIER_LABELS = array(
        'vct'     => 'VCT',
        'docType' => 'docType',
        'type'    => 'Type identifier',
        'other'   => 'Identifier',
    );

    /** ATTESTATION_LOS_LABELS (ISO/IEC 18045 attack potential, not an eIDAS assurance level). */
    public const LOS_LABELS = array(
        'iso_18045_basic'          => 'Basic · ISO/IEC 18045',
        'iso_18045_enhanced-basic' => 'Enhanced basic · ISO/IEC 18045',
        'iso_18045_moderate'       => 'Moderate · ISO/IEC 18045',
        'iso_18045_high'           => 'High · ISO/IEC 18045',
    );

    public const BINDING_LABELS = array(
        'claim'     => 'Claim-based',
        'key'       => 'Key-bound',
        'biometric' => 'Biometric',
        'none'      => 'Not bound',
    );

    public const SECTOR_LABELS = array(
        'public_sector' => 'Public Sector',
        'finance'       => 'Finance',
        'trade'         => 'Trade',
        'supply_chain'  => 'Supply Chain',
        'manufacturing' => 'Manufacturing',
        'energy'        => 'Energy',
        'agriculture'   => 'Agriculture',
        'food'          => 'Food',
        'retail'        => 'Retail',
        'healthcare'    => 'Healthcare',
        'education'     => 'Education',
        'construction'  => 'Construction',
        'mobility'      => 'Mobility',
        'digital'       => 'Digital',
    );

    public const ECOSYSTEM_LABELS = array(
        'eudi_wallet' => 'EUDI Wallet',
        'uncefact'    => 'UN/CEFACT',
        'gaia_x'      => 'Gaia-X',
        'open_badges' => 'Open Badges',
        'iso_mdl'     => 'ISO mDL',
        'india_stack' => 'India Stack',
        'swiyu'       => 'Swiyu',
        'yivi'        => 'Yivi',
    );

    /** Sector codes of old links, as the classic listing read them. */
    private const LEGACY_SECTORS = array(
        'government'    => 'public_sector',
        'travel'        => 'mobility',
        'hospitality'   => 'retail',
        'employment'    => 'digital',
        'telecom'       => 'digital',
        'utilities'     => 'energy',
        'insurance'     => 'finance',
        'real-estate'   => 'construction',
        'automotive'    => 'mobility',
        'entertainment' => 'retail',
        'other'         => 'digital',
    );

    public const THEME_LABELS = array(
        'person_identity'           => 'Person identity',
        'organizational_identity'   => 'Organizational identity',
        'payments'                  => 'Payments',
        'compliance_reporting'      => 'Compliance & reporting',
        'trade_documents'           => 'Trade documents',
        'education'                 => 'Education',
        'digital_product_passports' => 'Digital product passports',
        'dataspaces'                => 'Data spaces',
        'agentic_ai'                => 'Agentic AI',
    );

    private const ISSUER_ENVIRONMENTS = array(
        'production' => 'Production',
        'test'       => 'Test',
        'demo'       => 'Demo',
        'sandbox'    => 'Sandbox',
        'staging'    => 'Staging',
    );

    /** Relying-party readiness as recorded in the RP catalog, with the short labels of Paper 20.36. */
    private const RP_READINESS = array(
        'production'       => 'Production',
        'production-pilot' => 'Pilot',
        'use-case-demo'    => 'Demo',
        'technical-demo'   => 'Technical demo',
    );

    /** @var list<array<string, mixed>>|null */
    private static ?array $items = null;

    /** @var array<string, string>|null resolvable id => canonical id */
    private static ?array $aliases = null;

    /** @var array<string, list<array<string, mixed>>>|null */
    private static ?array $issuers = null;

    /** @var array{rps: array<string, list<array<string, mixed>>>, wallets: array<string, list<array<string, string>>>}|null */
    private static ?array $rp_usage = null;

    /** @var array<string, list<array<string, mixed>>>|null */
    private static ?array $use_cases = null;

    /** @var array<string, array{count:int, mine:bool}> */
    private static array $likes = array();

    private static ?string $pilot_detail_base = null;

    private static ?int $detail_page_id = null;

    /** @var array<string, string>|null slug => canonical id, '' when the slug is used by more than one record */
    private static ?array $slug_index = null;

    /** Public record path: /credential/{slug}/. */
    public const DETAIL_PATH = '/credential/';

    /** Overview document title. The WordPress page title keeps "(design pilot)" out of search results. */
    private const OVERVIEW_TITLE = 'Credential types';

    /** Same text as the overview intro. */
    private const OVERVIEW_DESCRIPTION = 'The Credential Catalog lists credential types used with digital wallets: what information they carry, which formats and schemas they use, who defines them, and where they appear with issuers and relying parties.';

    /**
     * Dutch interface text. TranslatePress covers strings already in its dictionary; these catalog labels are
     * printed from PHP and stay English unless this map supplies them.
     */
    private const NL = array(
        'Overview'              => 'Overzicht',
        'Use cases'             => 'Usecases',
        'Attributes'            => 'Attributen',
        'Formats & schemas'     => 'Formaten en schema’s',
        'Issuers'               => 'Uitgevers',
        'Relying parties'       => 'Vertrouwende partijen',
        'Personal wallets'      => 'Persoonlijke wallets',
        'Named by'              => 'Genoemd door',
        'Trust & governance'    => 'Vertrouwen en governance',
        'Schema metadata'       => 'Schemametadata',
        'Learn more'            => 'Meer informatie',
        'Last updated'          => 'Laatst bijgewerkt',
        'View all'              => 'Alles bekijken',
        'View less'             => 'Minder tonen',
        'attributes'            => 'attributen',
        'Credential types'      => 'Credentialtypen',
        'Credentials'           => 'Credentials',
        'Credential catalog'    => 'Credentialcatalogus',
        'Credential type not found' => 'Credentialtype niet gevonden',
    );

    public static function bootstrap(): void {
        add_action('wp_enqueue_scripts', array(__CLASS__, 'register_assets'), 24);
        add_action('wp_enqueue_scripts', array(__CLASS__, 'enqueue_for_current_post'), 25);
        add_action('template_redirect', array(__CLASS__, 'redirect_to_detail_route'), 5);
        add_action('template_redirect', array(__CLASS__, 'prepare_canonical'), 20);
        add_filter('get_canonical_url', array(__CLASS__, 'filter_canonical_url'), 20, 2);
        add_filter('wpseo_frontend_presenters', array(__CLASS__, 'filter_yoast_presenters'), 20);
        add_filter('document_title_parts', array(__CLASS__, 'filter_title_parts'), 20);
        add_filter('pre_get_document_title', array(__CLASS__, 'filter_document_title'), 30);
        add_filter('wp_robots', array(__CLASS__, 'filter_robots'), 20);
        add_filter('fides_catalog_seo_description_for', array(__CLASS__, 'filter_seo_description'), 20, 3);
        add_filter('wpseo_robots_array', array(__CLASS__, 'filter_yoast_robots'), 20);
        add_action('wp_head', array(__CLASS__, 'render_share_meta'), 99);
        add_action('wp_head', array(__CLASS__, 'render_og_locale'), 100);
        // Yoast prints no rel=canonical when its robots are noindex. The catalog
        // still names the record or overview URL, without a second canonical.
        add_action('wp_head', array(__CLASS__, 'render_canonical'), 1);
        add_action('wp_head', array(__CLASS__, 'render_record_jsonld'), 30);
        // Yoast prints the template page unless these run. They do not change robots:
        // the design-review guard keeps noindex, and production uses the site setting.
        foreach (array(
            'wpseo_title'               => 'filter_document_title',
            'wpseo_canonical'           => 'filter_yoast_canonical',
            'wpseo_metadesc'            => 'filter_yoast_description',
            'wpseo_opengraph_desc'      => 'filter_yoast_description',
            'wpseo_twitter_description' => 'filter_yoast_description',
            'wpseo_opengraph_title'     => 'filter_yoast_og_title',
            'wpseo_twitter_title'       => 'filter_yoast_og_title',
            'wpseo_opengraph_url'       => 'filter_yoast_canonical',
            'wpseo_twitter_url'         => 'filter_yoast_canonical',
            'wpseo_schema_webpage'      => 'filter_yoast_schema_webpage',
            'wpseo_schema_breadcrumb'   => 'filter_yoast_schema_breadcrumb',
        ) as $hook => $method) {
            add_filter($hook, array(__CLASS__, $method), 100);
        }
    }

    /** Drop per-request caches (tests switch fixtures and users between calls). */
    public static function flush_cache(): void {
        self::$items             = null;
        self::$aliases           = null;
        self::$issuers           = null;
        self::$rp_usage          = null;
        self::$use_cases         = null;
        self::$likes             = array();
        self::$pilot_detail_base = null;
        self::$detail_page_id    = null;
        self::$slug_index        = null;
    }

    /** True when the shared design system and CX shell are loaded. */
    public static function available(): bool {
        return class_exists('Fides_DS_Detail_Top') && class_exists('Fides_DS_Gallery') && class_exists('Fides_CX_Shell');
    }

    /** Register credential CX styles/scripts after the shared shell. */
    public static function register_assets(): void {
        $css = FIDES_CREDENTIAL_CATALOG_PLUGIN_DIR . 'assets/credential-design.css';
        $js  = FIDES_CREDENTIAL_CATALOG_PLUGIN_DIR . 'assets/credential-design.js';
        if (class_exists('Fides_CX_Shell')) {
            Fides_CX_Shell::register();
        }
        $style_deps  = wp_style_is('fides-cx-shell', 'registered') ? array('fides-cx-shell') : array();
        $script_deps = wp_script_is('fides-cx-shell', 'registered') ? array('fides-cx-shell') : array();
        wp_register_style(
            self::STYLE_HANDLE,
            FIDES_CREDENTIAL_CATALOG_PLUGIN_URL . 'assets/credential-design.css',
            $style_deps,
            file_exists($css) ? (string) filemtime($css) : FIDES_CREDENTIAL_CATALOG_VERSION
        );
        wp_register_script(
            self::SCRIPT_HANDLE,
            FIDES_CREDENTIAL_CATALOG_PLUGIN_URL . 'assets/credential-design.js',
            $script_deps,
            file_exists($js) ? (string) filemtime($js) : FIDES_CREDENTIAL_CATALOG_VERSION,
            true
        );
    }

    /** Styles in <head> for pilot pages so the first paint has the final layout. */
    public static function enqueue_for_current_post(): void {
        if (! is_singular()) {
            return;
        }
        $post = get_post();
        if ($post instanceof WP_Post && self::is_pilot_content((string) $post->post_content)) {
            self::enqueue();
        }
    }

    public static function is_pilot_content(string $content): bool {
        return has_shortcode($content, 'fides_credential_detail')
            || (has_shortcode($content, 'fides_credential_catalog') && strpos($content, 'design="pilot"') !== false);
    }

    public static function enqueue(): void {
        if (! wp_style_is(self::STYLE_HANDLE, 'registered')) {
            self::register_assets();
        }
        wp_enqueue_style('fides-design-system');
        wp_enqueue_script('fides-design-system');
        if (class_exists('Fides_CX_Shell')) {
            Fides_CX_Shell::enqueue();
        }
        wp_enqueue_style(self::STYLE_HANDLE);
        wp_enqueue_script(self::SCRIPT_HANDLE);
    }

    /** True when the page is shown in Dutch (TranslatePress switches the locale on /nl/). */
    public static function is_dutch(): bool {
        foreach (array(function_exists('determine_locale') ? (string) determine_locale() : '', (string) get_locale()) as $locale) {
            if ($locale !== '' && stripos($locale, 'nl') === 0) {
                return true;
            }
        }
        return false;
    }

    /** A UI string in the current language: the PHP map first, then the TranslatePress dictionary. */
    public static function translated(string $text, string $source = ''): string {
        $key = $source !== '' ? $source : $text;
        if (self::is_dutch() && isset(self::NL[ $key ])) {
            return self::NL[ $key ];
        }
        if (self::is_dutch() && isset(self::NL[ $text ])) {
            return self::NL[ $text ];
        }
        return class_exists('Fides_CX_Shell') ? Fides_CX_Shell::translated($text, $source) : $text;
    }

    /** og:locale of the page language on a record page; Yoast prints its own when it owns the Open Graph tags. */
    public static function render_og_locale(): void {
        if (defined('WPSEO_VERSION') || self::routed_record() === null) {
            return;
        }
        $locale = (string) get_locale();
        if (preg_match('/^[a-z]{2,3}_[A-Z]{2}$/', $locale)) {
            echo '<meta property="og:locale" content="' . esc_attr($locale) . "\" />\n";
        }
    }

    /** True on the page that hosts [fides_credential_detail] when it is reached through /credential/{id}/. */
    private static function on_detail_route(): bool {
        return self::is_detail_route() && is_page() && (int) get_queried_object_id() === self::detail_page_id();
    }

    /** The design overview, not the classic catalog shortcode. */
    private static function on_overview_page(): bool {
        if (! is_singular()) {
            return false;
        }
        $post = get_post();
        return $post instanceof WP_Post
            && has_shortcode((string) $post->post_content, 'fides_credential_catalog')
            && strpos((string) $post->post_content, 'design="pilot"') !== false;
    }

    /** Number of pages of the unfiltered overview; 0 when the catalog data is not available. */
    private static function last_overview_page(): int {
        return (int) ceil(count(self::filter_items(self::items(), self::requested_state())) / self::PAGE_SIZE);
    }

    private static function overview_url(): string {
        $post = get_post();
        return $post instanceof WP_Post ? (string) get_permalink($post) : '';
    }

    private static function overview_document_title(): string {
        $blog = trim((string) get_bloginfo('name'));
        return self::OVERVIEW_TITLE . ($blog !== '' ? ' - ' . $blog : '');
    }

    /** Search snippet: authored short description, else the schema text shown on the page. */
    public static function meta_description(array $item): string {
        $raw = preg_replace('/\s+/', ' ', wp_strip_all_tags(self::description($item)));
        $raw = trim((string) $raw);
        return mb_strlen($raw) > 160 ? rtrim(mb_substr($raw, 0, 157)) . '…' : $raw;
    }

    /** The shared SEO core already prints this request, so this class must not print a second set. */
    private static function core_prints_detail(): bool {
        if (! function_exists('fides_catalog_ssr_enabled') || ! fides_catalog_ssr_enabled() || ! class_exists('Fides_Catalog_Registry')) {
            return false;
        }
        $detected = Fides_Catalog_Registry::detect_current_detail_request();
        return is_array($detected) && ($detected['type'] ?? '') === 'credential';
    }

    private static function print_share_tags(string $title, string $description, string $url, string $type): void {
        echo "\n<!-- FIDES credential catalog -->\n";
        if ($description !== '') {
            echo '<meta name="description" content="' . esc_attr($description) . "\" />\n";
            echo '<meta property="og:description" content="' . esc_attr($description) . "\" />\n";
            echo '<meta name="twitter:description" content="' . esc_attr($description) . "\" />\n";
        }
        echo '<meta property="og:type" content="' . esc_attr($type) . "\" />\n";
        echo '<meta property="og:title" content="' . esc_attr($title) . "\" />\n";
        echo '<meta name="twitter:title" content="' . esc_attr($title) . "\" />\n";
        echo '<meta name="twitter:card" content="summary" />' . "\n";
        if ($url !== '') {
            echo '<meta property="og:url" content="' . esc_url($url) . "\" />\n";
        }
        echo "<!-- /FIDES credential catalog -->\n";
    }

    /** @return array<string, mixed>|null */
    private static function routed_record(): ?array {
        if (! self::on_detail_route()) {
            return null;
        }
        $id = self::requested_id();
        return $id !== '' ? self::find($id) : null;
    }

    /**
     * The record URL is the canonical, never the page that hosts the shortcode.
     * An unknown id gets none.
     *
     * @param string       $canonical_url
     * @param WP_Post|null $post
     * @return string
     */
    public static function filter_canonical_url($canonical_url, $post = null) {
        unset($post);
        if (self::on_detail_route()) {
            $item = self::routed_record();
            return $item !== null ? self::detail_url((string) $item['id']) : '';
        }
        if (self::on_overview_page()) {
            $plain = self::overview_url();
            if ($plain === '') {
                return $canonical_url;
            }
            return class_exists('Fides_CX_Shell') ? Fides_CX_Shell::overview_canonical_url($plain, self::PAGE_PARAM, self::last_overview_page()) : $plain;
        }
        return $canonical_url;
    }

    /** @param array<string, string> $parts */
    public static function filter_title_parts($parts) {
        if (! is_array($parts)) {
            return $parts;
        }
        if (self::on_overview_page()) {
            $parts['title'] = self::OVERVIEW_TITLE;
            return $parts;
        }
        if (! self::on_detail_route()) {
            return $parts;
        }
        $item           = self::routed_record();
        $parts['title'] = $item !== null
            ? (string) $item['displayName'] . ' - ' . self::translated('Credentials', 'Credential catalog')
            : self::translated('Credential type not found');
        return $parts;
    }

    /**
     * TranslatePress translates the document title as one string, so "{name} - Credentials" would need a row per
     * record. The catalog label is therefore looked up in the TranslatePress dictionary of the current language.
     *
     * @param mixed $title
     * @return mixed
     */
    public static function filter_document_title($title) {
        if (self::on_overview_page()) {
            return self::overview_document_title();
        }
        if (! self::on_detail_route() || ! is_string($title) || $title === '') {
            return $title;
        }
        $item = self::routed_record();
        if ($item === null) {
            return $title;
        }
        $sep   = apply_filters('document_title_separator', '-');
        $parts = array((string) $item['displayName'], self::translated('Credentials', 'Credential catalog'));
        $blog  = trim((string) get_bloginfo('name'));
        if ($blog !== '') {
            $parts[] = $blog;
        }
        return implode(' ' . $sep . ' ', $parts);
    }

    /** Yoast canonical and Open Graph URL. The template page is not the record. */
    public static function filter_yoast_canonical($url) {
        return (string) self::filter_canonical_url($url);
    }

    /** Yoast description. Falls back to the schema text the detail page shows. */
    public static function filter_yoast_description($desc) {
        if (self::on_detail_route()) {
            $item = self::routed_record();
            if ($item === null) {
                return $desc;
            }
            $built = self::meta_description($item);
            return $built !== '' ? $built : $desc;
        }
        return self::on_overview_page() ? self::OVERVIEW_DESCRIPTION : $desc;
    }

    /** Open Graph and Twitter title: the product name, not the template page title. */
    public static function filter_yoast_og_title($title) {
        if (self::on_detail_route()) {
            $item = self::routed_record();
            return $item !== null ? (string) $item['displayName'] : $title;
        }
        return self::on_overview_page() ? self::OVERVIEW_TITLE : $title;
    }

    /**
     * Yoast describes the WordPress template page. Point the WebPage node at the
     * credential record or the overview, and keep one graph.
     *
     * @param mixed $data
     * @return mixed
     */
    public static function filter_yoast_schema_webpage($data) {
        if (! is_array($data)) {
            return $data;
        }
        $seo = self::seo_page();
        if ($seo === null) {
            return $data;
        }
        $url = $seo['url'];
        if (isset($data['@id'])) {
            $data['@id'] = $url . '#webpage';
        }
        $data['url']  = $url;
        $data['name'] = $seo['name'];
        if ($seo['description'] !== '') {
            $data['description'] = $seo['description'];
        } else {
            unset($data['description']);
        }
        unset($data['primaryImageOfPage'], $data['image'], $data['thumbnailUrl']);
        if (isset($data['breadcrumb']) && is_array($data['breadcrumb'])) {
            $data['breadcrumb']['@id'] = $url . '#breadcrumb';
        }
        if ($seo['record']) {
            $data['@type']      = 'ItemPage';
            $data['mainEntity'] = array('@id' => $url . '#entity');
        }
        if (isset($data['potentialAction']) && is_array($data['potentialAction'])) {
            foreach ($data['potentialAction'] as $i => $action) {
                if (! is_array($action) || ! isset($action['target'])) {
                    continue;
                }
                $data['potentialAction'][ $i ]['target'] = is_array($action['target']) ? array($url) : $url;
            }
        }
        return $data;
    }

    /**
     * The last Yoast crumb is the template page. Replace it with the record or overview.
     *
     * @param mixed $data
     * @return mixed
     */
    public static function filter_yoast_schema_breadcrumb($data) {
        if (! is_array($data)) {
            return $data;
        }
        $seo = self::seo_page();
        if ($seo === null) {
            return $data;
        }
        $data['@id'] = $seo['url'] . '#breadcrumb';
        if (! empty($data['itemListElement']) && is_array($data['itemListElement'])) {
            $last = count($data['itemListElement']) - 1;
            if (is_array($data['itemListElement'][ $last ])) {
                $data['itemListElement'][ $last ]['name'] = $seo['name'];
                unset($data['itemListElement'][ $last ]['item']);
            }
        }
        return $data;
    }

    /**
     * Canonical URL for the current overview or known record. Empty when this
     * request is not one of those pages, or the record is unknown.
     */
    private static function seo_canonical_url(): string {
        $seo = self::seo_page();
        return $seo !== null ? $seo['url'] : '';
    }

    /**
     * @return array{url:string,name:string,description:string,record:bool}|null
     */
    private static function seo_page(): ?array {
        if (self::on_detail_route()) {
            $item = self::routed_record();
            if ($item === null) {
                return null;
            }
            return array(
                'url'         => self::detail_url((string) $item['id']),
                'name'        => (string) $item['displayName'],
                'description' => self::meta_description($item),
                'record'      => true,
            );
        }
        if (self::on_overview_page()) {
            $plain = self::overview_url();
            if ($plain === '') {
                return null;
            }
            $url = class_exists('Fides_CX_Shell') ? Fides_CX_Shell::overview_canonical_url($plain, self::PAGE_PARAM, self::last_overview_page()) : $plain;
            return array(
                'url'         => $url,
                'name'        => self::OVERVIEW_TITLE,
                'description' => self::OVERVIEW_DESCRIPTION,
                'record'      => false,
            );
        }
        return null;
    }

    /** Keep one canonical owner: WordPress core when Yoast is absent, this plugin when Yoast is present. */
    public static function prepare_canonical(): void {
        if (! defined('WPSEO_VERSION') || self::seo_canonical_url() === '') {
            return;
        }
        remove_action('wp_head', 'rel_canonical');
    }

    /**
     * Yoast drops its canonical presenter output on noindex. The catalog prints the URL itself.
     *
     * @param mixed $presenters
     * @return mixed
     */
    public static function filter_yoast_presenters($presenters) {
        if (! is_array($presenters) || self::seo_canonical_url() === '') {
            return $presenters;
        }
        return array_values(array_filter($presenters, static function ($presenter) {
            return ! is_object($presenter) || ! is_a($presenter, 'Yoast\\WP\\SEO\\Presenters\\Canonical_Presenter');
        }));
    }

    /** One canonical for the overview or a known record when Yoast owns the head. */
    public static function render_canonical(): void {
        if (! defined('WPSEO_VERSION')) {
            return;
        }
        $url = self::seo_canonical_url();
        if ($url === '') {
            return;
        }
        echo '<link rel="canonical" href="' . esc_url($url) . "\" />\n";
    }

    /**
     * DigitalDocument JSON-LD for a known credential when the shared SEO core did not
     * already print it. Yoast keeps the WebPage graph; this node is the record.
     */
    public static function render_record_jsonld(): void {
        if (! self::on_detail_route() || self::core_prints_detail()) {
            return;
        }
        $item = self::routed_record();
        if ($item === null) {
            return;
        }
        $url  = self::detail_url((string) $item['id']);
        $data = array(
            '@context'         => 'https://schema.org',
            '@type'            => 'DigitalDocument',
            '@id'              => $url . '#entity',
            'name'             => (string) $item['displayName'],
            'url'              => $url,
            'mainEntityOfPage' => array('@type' => 'WebPage', '@id' => $url . '#webpage'),
        );
        $description = self::meta_description($item);
        if ($description !== '') {
            $data['description'] = $description;
        }
        $authority = is_array($item['authority'] ?? null) ? $item['authority'] : array();
        if (! empty($authority['name'])) {
            $publisher = array('@type' => 'Organization', 'name' => (string) $authority['name']);
            if (! empty($authority['url'])) {
                $publisher['url'] = (string) $authority['url'];
            }
            $data['publisher'] = $publisher;
        }
        $formats = self::format_labels($item);
        if ($formats) {
            $data['encodingFormat'] = count($formats) === 1 ? $formats[0] : $formats;
        }
        if (! empty($item['nativeIdentifier'])) {
            $data['identifier'] = (string) $item['nativeIdentifier'];
        }
        echo '<script type="application/ld+json">' . wp_json_encode($data, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) . "</script>\n";
    }

    /**
     * Description used by the shared SEO core. shortDescription wins; the schema
     * file text is the same fallback the detail page uses.
     *
     * @param mixed                $desc
     * @param string               $type
     * @param array<string, mixed> $item
     * @return mixed
     */
    public static function filter_seo_description($desc, $type = '', $item = array()) {
        if ($type !== 'credential' || ! is_array($item)) {
            return $desc;
        }
        $built = self::meta_description($item);
        return $built !== '' ? $built : $desc;
    }

    /**
     * Tags for a record or the overview when Yoast is absent and the shared
     * core did not already print them. Robots are left to the site.
     */
    public static function render_share_meta(): void {
        if (defined('WPSEO_VERSION')) {
            return;
        }
        if (self::on_detail_route()) {
            $item = self::routed_record();
            if ($item === null || self::core_prints_detail()) {
                return;
            }
            self::print_share_tags((string) $item['displayName'], self::meta_description($item), self::detail_url((string) $item['id']), 'article');
            return;
        }
        if (self::on_overview_page()) {
            $plain = self::overview_url();
            $url   = ($plain !== '' && class_exists('Fides_CX_Shell'))
                ? Fides_CX_Shell::overview_canonical_url($plain, self::PAGE_PARAM, self::last_overview_page())
                : $plain;
            self::print_share_tags(self::OVERVIEW_TITLE, self::OVERVIEW_DESCRIPTION, $url, 'website');
        }
    }

    /** @param array<string, bool|string> $robots */
    public static function filter_robots($robots) {
        if (! is_array($robots)) {
            return $robots;
        }
        if (self::is_empty_record_view()) {
            $robots['noindex'] = true;
        }
        if (self::on_overview_page() && class_exists('Fides_CX_Shell')) {
            $robots = Fides_CX_Shell::robots_for_overview($robots, true);
        }
        return $robots;
    }

    /** An unknown record, or the record page opened without a record. */
    private static function is_empty_record_view(): bool {
        $page     = self::detail_page_id();
        $template = $page > 0 && is_page() && (int) get_queried_object_id() === $page;
        return ($template || self::on_detail_route()) && self::routed_record() === null;
    }

    /**
     * Yoast prints its own robots tag. An empty record view must not be indexed.
     *
     * @param mixed $robots
     * @return mixed
     */
    public static function filter_yoast_robots($robots) {
        if (is_array($robots) && self::is_empty_record_view()) {
            $robots['index'] = 'noindex';
        }
        return $robots;
    }

    // ---------- Data ----------

    /**
     * Credential types from the shared catalog source (the listing's data).
     *
     * @return list<array<string, mixed>>
     */
    public static function items(): array {
        if (self::$items !== null) {
            return self::$items;
        }
        $items = array();
        if (class_exists('Fides_Catalog_Source')) {
            $source = Fides_Catalog_Source::for('credential');
            if ($source) {
                $items = $source->all();
            }
        }
        /** Filters the credential types used by the design views. */
        $items       = apply_filters('fides_credential_design_items', $items);
        self::$items = array_values(array_filter(is_array($items) ? $items : array(), static function ($item) {
            return is_array($item) && ! empty($item['id']) && is_string($item['id']) && ! empty($item['displayName']);
        }));
        return self::$items;
    }

    /**
     * Type id plus legacy aliases and per-format ids (credentialResolvableIds).
     *
     * @param array<string, mixed> $item
     * @return list<string>
     */
    public static function resolvable_ids(array $item): array {
        $ids = array((string) $item['id']);
        foreach ((array) ($item['aliasIds'] ?? array()) as $alias) {
            if (is_string($alias) && $alias !== '') {
                $ids[] = $alias;
            }
        }
        foreach ((array) ($item['formats'] ?? array()) as $format) {
            if (is_array($format) && ! empty($format['credentialId']) && is_string($format['credentialId'])) {
                $ids[] = $format['credentialId'];
            }
        }
        return array_values(array_unique($ids));
    }

    /** Canonical type id for any catalog ref (buildCredentialAliasResolutionMap); the ref itself when unknown. */
    public static function canonical_id(string $ref): string {
        if (self::$aliases === null) {
            self::$aliases = array();
            foreach (self::items() as $item) {
                foreach (self::resolvable_ids($item) as $id) {
                    self::$aliases[ $id ] = (string) $item['id'];
                }
            }
        }
        $ref = trim($ref);
        return self::$aliases[ $ref ] ?? $ref;
    }

    /**
     * Credential by canonical id or alias (findCredentialByIdOrAlias).
     *
     * @return array<string, mixed>|null
     */
    public static function find(string $id): ?array {
        $id = trim($id);
        if ($id === '') {
            return null;
        }
        $canonical = self::canonical_id($id);
        foreach (self::items() as $item) {
            if ((string) $item['id'] === $canonical) {
                return $item;
            }
        }
        $mapped = self::slug_index()[ strtolower($id) ] ?? '';
        if ($mapped !== '' && $mapped !== $id) {
            return self::find($mapped);
        }
        return null;
    }

    /**
     * Path segment or ?credential= value, percent-decoded, before slug resolution.
     */
    public static function request_segment(): string {
        $id = (string) get_query_var('credential', '');
        // phpcs:ignore WordPress.Security.NonceVerification.Recommended
        if ($id === '' && isset($_GET['credential']) && is_string($_GET['credential'])) {
            $id = (string) wp_unslash($_GET['credential']); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
        }
        return trim(rawurldecode($id));
    }

    /**
     * Requested credential id from /credential/{slug}/ (query var) or ?credential=, else the fallback.
     * A catalog slug resolves to the canonical id. A cred: id or alias is returned as given.
     */
    public static function requested_id(string $fallback = ''): string {
        $id = self::request_segment();
        if ($id === '' || strlen($id) > 200 || ! preg_match('/^[A-Za-z0-9][A-Za-z0-9._~:+-]*$/', $id)) {
            return trim($fallback);
        }
        $mapped = self::slug_index()[ strtolower($id) ] ?? '';
        return $mapped !== '' ? $mapped : $id;
    }

    /**
     * Address segment for /credential/{segment}/. The catalog slug when it is unique, otherwise the id.
     *
     * @param array<string, mixed> $item
     */
    public static function public_segment(array $item): string {
        $id   = (string) ($item['id'] ?? '');
        $slug = strtolower(trim((string) ($item['slug'] ?? '')));
        if ($id !== '' && self::detail_page_id() > 0 && preg_match('/^[a-z0-9]+(?:-[a-z0-9]+)*$/', $slug)) {
            if ((self::slug_index()[ $slug ] ?? '') === $id) {
                return $slug;
            }
        }
        return $id;
    }

    /** @return array<string, string> */
    private static function slug_index(): array {
        if (self::$slug_index !== null) {
            return self::$slug_index;
        }
        $index = array();
        foreach (self::items() as $item) {
            $slug = strtolower(trim((string) ($item['slug'] ?? '')));
            $id   = (string) ($item['id'] ?? '');
            if ($id === '' || ! preg_match('/^[a-z0-9]+(?:-[a-z0-9]+)*$/', $slug)) {
                continue;
            }
            if (! isset($index[ $slug ])) {
                $index[ $slug ] = $id;
            } elseif ($index[ $slug ] !== $id) {
                $index[ $slug ] = '';
            }
        }
        self::$slug_index = $index;
        return self::$slug_index;
    }

    /**
     * Published pilot page that contains [fides_credential_detail]. 0 when there is none, which
     * leaves records on the classic ?credential= address. The filter may return a page ID (0 = off).
     */
    public static function detail_page_id(): int {
        if (self::$detail_page_id !== null) {
            return self::$detail_page_id;
        }
        $filtered = apply_filters('fides_credential_detail_page_id', null);
        if (is_int($filtered)) {
            self::$detail_page_id = $filtered;
            return self::$detail_page_id;
        }
        self::pilot_detail_base();
        if (self::$detail_page_id === null) {
            self::$detail_page_id = 0;
        }
        return self::$detail_page_id;
    }

    /**
     * Permalink of the detail template page. A string from the fides_credential_pilot_detail_base filter wins.
     * The public record address is /credential/{id}/, not this permalink.
     */
    public static function pilot_detail_base(): string {
        if (self::$pilot_detail_base !== null) {
            return self::$pilot_detail_base;
        }
        $filtered = apply_filters('fides_credential_pilot_detail_base', null);
        if (is_string($filtered)) {
            self::$pilot_detail_base = $filtered;
            if (self::$detail_page_id === null) {
                self::$detail_page_id = $filtered !== '' ? (int) url_to_postid($filtered) : 0;
            }
            return self::$pilot_detail_base;
        }
        self::$pilot_detail_base = '';
        self::$detail_page_id    = 0;
        $posts = get_posts(array(
            'post_type'        => 'page',
            'post_status'      => 'publish',
            'posts_per_page'   => 20,
            'meta_key'         => '_fides_design_pilot',
            'meta_value'       => '1',
            'suppress_filters' => true,
        ));
        foreach ($posts as $post) {
            if ($post instanceof WP_Post && has_shortcode((string) $post->post_content, 'fides_credential_detail')) {
                self::$detail_page_id    = (int) $post->ID;
                self::$pilot_detail_base = (string) get_permalink($post);
                break;
            }
        }
        return self::$pilot_detail_base;
    }

    /** True when the request path is /credential/{id}/ (with or without a language prefix). */
    public static function is_detail_route(): bool {
        $path = (string) wp_parse_url(isset($_SERVER['REQUEST_URI']) ? (string) wp_unslash($_SERVER['REQUEST_URI']) : '', PHP_URL_PATH);
        return (bool) preg_match('#(^|/)credential/[^/]+/?$#', $path);
    }

    /**
     * Every record has one address, /credential/{slug}/, once a detail template page exists:
     * - ?credential={id} on any front-end page moves there (301), except on the submit and update form pages;
     * - an encoded id, alias or per-format id moves to the slug;
     * - an unknown segment on /credential/{segment}/ answers 404.
     */
    public static function redirect_to_detail_route(): void {
        if (is_admin() || wp_doing_ajax() || (defined('REST_REQUEST') && REST_REQUEST) || is_feed()) {
            return;
        }
        $post    = is_singular() ? get_post() : null;
        $content = $post instanceof WP_Post ? (string) $post->post_content : '';
        // phpcs:ignore WordPress.Security.NonceVerification.Recommended
        if (! isset($_GET['credential']) && ! has_shortcode($content, 'fides_credential_detail')) {
            return;
        }
        if (self::detail_page_id() === 0) {
            return;
        }
        $is_detail = $post instanceof WP_Post && (int) $post->ID === self::detail_page_id();
        $id        = self::requested_id();
        if ($is_detail && self::is_detail_route()) {
            $item = $id !== '' ? self::find($id) : null;
            if ($item === null) {
                status_header(404);
                nocache_headers();
                return;
            }
            if (self::request_segment() !== self::public_segment($item)) {
                wp_safe_redirect(self::detail_url((string) $item['id']), 301);
                exit;
            }
            return;
        }
        if ($content !== '' && (has_shortcode($content, 'fides_credential_update_form') || has_shortcode($content, 'fides_credential_submit_form'))) {
            return;
        }
        // phpcs:ignore WordPress.Security.NonceVerification.Recommended
        $from_query = isset($_GET['credential']);
        if (! $from_query) {
            $id = '';
        }
        if ($is_detail && $id === '' && preg_match('/\[fides_credential_detail[^\]]*\bid="([^"]+)"/', $content, $m)) {
            $id = $m[1];
        }
        $item = $id !== '' ? self::find($id) : null;
        if ($item === null) {
            if ($from_query && $id !== '') {
                status_header(404);
                nocache_headers();
            }
            return;
        }
        wp_safe_redirect(self::detail_url((string) $item['id']), 301);
        exit;
    }

    /**
     * Root-relative addresses from shortcode attributes ("/fides-design-pilot/credential/") go through home_url(), so the
     * Dutch (TranslatePress) site keeps visitors on /nl/ instead of sending them to the English page. Absolute
     * addresses and anything else stay as they are.
     */
    public static function local_url(string $url): string {
        $url = trim($url);
        return ($url !== '' && $url[0] === '/' && strpos($url, '//') !== 0) ? home_url($url) : $url;
    }

    /**
     * Public record URL. With a detail template page that is /credential/{slug}/ (home_url keeps /nl/ on the Dutch site).
     * Without one, the classic listing deeplink. $detail_base is ignored: the record has one address.
     */
    public static function detail_url(string $id, string $detail_base = ''): string {
        unset($detail_base);
        $item = self::find($id);
        if (self::detail_page_id() > 0) {
            $segment = is_array($item) ? self::public_segment($item) : $id;
            return home_url(self::DETAIL_PATH . rawurlencode($segment) . '/');
        }
        $canonical = is_array($item) ? (string) $item['id'] : $id;
        return add_query_arg('credential', rawurlencode($canonical), self::listing_url());
    }

    /** Classic credential catalog listing (the registered SSR main page). */
    /**
     * Public catalog overview URL. Prefer the design-pilot page that hosts
     * [fides_credential_catalog design="pilot"], then the registry path, then
     * the classic ecosystem-explorer listing.
     */
    public static function listing_url(): string {
        static $cached = null;
        if ($cached !== null) {
            return $cached;
        }
        $posts = get_posts(array(
            'post_type'        => 'page',
            'post_status'      => 'publish',
            'posts_per_page'   => 40,
            's'                => 'fides_credential_catalog',
            'suppress_filters' => true,
        ));
        foreach ($posts as $post) {
            if (! $post instanceof WP_Post) {
                continue;
            }
            $content = (string) $post->post_content;
            if (has_shortcode($content, 'fides_credential_catalog') && strpos($content, 'design="pilot"') !== false) {
                $cached = (string) get_permalink($post);
                return $cached;
            }
        }
        $path = '/ecosystem-explorer/credential-catalog/';
        if (class_exists('Fides_Catalog_Registry') && method_exists('Fides_Catalog_Registry', 'get')) {
            $config = Fides_Catalog_Registry::get('credential');
            if (is_array($config) && ! empty($config['pages']['main']) && is_string($config['pages']['main'])) {
                $path = $config['pages']['main'];
            }
        }
        $cached = class_exists('Fides_DS_Site_Shell') ? Fides_DS_Site_Shell::url($path) : home_url($path);
        return $cached;
    }

    // ---------- Labels ----------

    public static function format_label(string $code): string {
        return self::FORMAT_LABELS[ $code ] ?? $code;
    }

    public static function identifier_label(string $type): string {
        return self::IDENTIFIER_LABELS[ $type ] ?? 'Identifier';
    }

    /**
     * One native identifier for the record. The top-level value wins, so a
     * credential with both a VCT and a docType still shows a single identifier.
     *
     * @param array<string, mixed> $item
     * @return array{type:string, value:string, label:string}|null
     */
    public static function primary_identifier(array $item): ?array {
        $candidates = array(
            array(
                trim((string) ($item['nativeIdentifierType'] ?? '')),
                trim((string) ($item['nativeIdentifier'] ?? '')),
            ),
        );
        foreach (self::formats($item) as $format) {
            $candidates[] = array(
                trim((string) ($format['identifier_type'] ?? '')),
                trim((string) ($format['identifier'] ?? '')),
            );
        }
        foreach ($candidates as $candidate) {
            $type  = $candidate[0];
            $value = $candidate[1];
            if ($value === '') {
                continue;
            }
            return array(
                'type'  => $type,
                'value' => $value,
                'label' => self::identifier_label($type),
            );
        }
        return null;
    }

    public static function los_label(string $code): string {
        return self::LOS_LABELS[ $code ] ?? $code;
    }

    public static function binding_label(string $code): string {
        return self::BINDING_LABELS[ $code ] ?? $code;
    }

    /**
     * Known labels for sector/ecosystem/theme codes; unknown codes are left out (computeFilterFacets).
     *
     * @param array<string, mixed> $item
     * @return list<string>
     */
    public static function taxonomy_labels(array $item, string $field): array {
        return array_column(self::taxonomy_pairs($item, $field), 'label');
    }

    /**
     * Sector, ecosystem or theme codes with their display labels.
     *
     * @param array<string, mixed> $item
     * @return list<array{code:string, label:string}>
     */
    public static function taxonomy_pairs(array $item, string $field): array {
        $map   = $field === 'sectors' ? self::SECTOR_LABELS : ($field === 'ecosystems' ? self::ECOSYSTEM_LABELS : self::THEME_LABELS);
        $pairs = array();
        $seen  = array();
        foreach ((array) ($item[ $field ] ?? array()) as $code) {
            if (! is_string($code) || ! isset($map[ $code ]) || isset($seen[ $code ])) {
                continue;
            }
            $seen[ $code ] = true;
            $pairs[]       = array('code' => $code, 'label' => $map[ $code ]);
        }
        return $pairs;
    }

    // ---------- Vocabulary ----------

    /** @return array<string, mixed> vocabulary entry for an exact glossary key, or an empty array. */
    public static function vocabulary_entry_for(string $key): array {
        $entry = self::vocabulary()[ $key ] ?? null;
        return is_array($entry) ? $entry : array();
    }

    /** @return array<string, array<string, mixed>> */
    public static function vocabulary(): array {
        if (self::$vocabulary !== null) {
            return self::$vocabulary;
        }
        $path    = FIDES_CREDENTIAL_CATALOG_PLUGIN_DIR . 'assets/vocabulary.json';
        $decoded = file_exists($path) ? json_decode((string) file_get_contents($path), true) : null;
        $terms   = is_array($decoded) && isset($decoded['terms']) && is_array($decoded['terms']) ? $decoded['terms'] : array();
        self::$vocabulary = $terms;
        return self::$vocabulary;
    }

    /**
     * Vocabulary entry for a filter or record value. The option value is the glossary key
     * (subject type, sector, ecosystem, theme, format code, schema type).
     *
     * @return array{key:string, entry:array<string, mixed>}|null
     */
    public static function vocabulary_entry(string $raw): ?array {
        $raw   = trim($raw);
        $entry = $raw !== '' ? (self::vocabulary()[ $raw ] ?? null) : null;
        if (! is_array($entry) || trim((string) ($entry['description'] ?? '')) === '') {
            return null;
        }
        return array('key' => $raw, 'entry' => $entry);
    }

    /** Inline glossary term for a value that has a definition, otherwise escaped text. */
    public static function term_html(string $raw, string $label): string {
        $match = self::vocabulary_entry($raw);
        if ($match === null || ! class_exists('Fides_DS_Glossary')) {
            return esc_html($label);
        }
        return Fides_DS_Glossary::term($label, $match['key'], $match['entry']);
    }

    /** @param array<string, mixed> $item */
    public static function authority_name(array $item): string {
        return trim((string) ($item['authority']['name'] ?? ''));
    }

    /** @param array<string, mixed> $item */
    public static function description(array $item): string {
        foreach (array('shortDescription', 'schemaDescription') as $field) {
            $text = trim((string) ($item[ $field ] ?? ''));
            if ($text !== '') {
                return $text;
            }
        }
        return '';
    }

    /**
     * Schema description from the schema file, shown verbatim when it adds to
     * the overview text (e.g. "Schema generated from issuer metadata.").
     *
     * @param array<string, mixed> $item
     */
    public static function schema_description(array $item): string {
        $schema = trim((string) ($item['schemaDescription'] ?? ''));
        $short  = trim((string) ($item['shortDescription'] ?? ''));
        return ($schema !== '' && $short !== '' && $schema !== $short) ? $schema : '';
    }

    /**
     * `$comment` of the record's schema file as captured by the crawler
     * (schemaComment), verbatim; e.g. a provisional-schema warning.
     *
     * @param array<string, mixed> $item
     */
    public static function schema_comment(array $item): string {
        return is_string($item['schemaComment'] ?? null) ? trim($item['schemaComment']) : '';
    }

    /** @param array<string, mixed> $item */
    public static function updated_raw(array $item): string {
        foreach (array('updatedAt', 'fetchedAt') as $field) {
            $value = trim((string) ($item[ $field ] ?? ''));
            if ($value !== '') {
                return $value;
            }
        }
        return '';
    }

    /**
     * Formats in source order with their own identifier and schema links.
     *
     * @param array<string, mixed> $item
     * @return list<array{code:string, label:string, ts11:string, identifier:string, identifier_type:string, identifier_label:string, schemas:list<array{uri:string, type:string}>}>
     */
    public static function formats(array $item): array {
        $rows = array();
        foreach ((array) ($item['formats'] ?? array()) as $format) {
            if (! is_array($format) || empty($format['formatIdentifier'])) {
                continue;
            }
            $code    = (string) $format['formatIdentifier'];
            $schemas = array();
            foreach ((array) ($format['schemaURIs'] ?? array()) as $schema) {
                $uri = is_array($schema) ? Fides_DS_Gallery::http_url((string) ($schema['uri'] ?? '')) : '';
                if ($uri !== '' && ! in_array($uri, array_column($schemas, 'uri'), true)) {
                    $schemas[] = array('uri' => $uri, 'type' => trim((string) ($schema['schemaType'] ?? '')));
                }
            }
            $type   = trim((string) ($format['nativeIdentifierType'] ?? ''));
            $rows[] = array(
                'code'             => $code,
                'label'            => self::format_label($code),
                'ts11'             => self::API_TS11_FORMATS[ $code ] ?? '',
                'identifier'       => trim((string) ($format['nativeIdentifier'] ?? '')),
                'identifier_type'  => $type,
                'identifier_label' => self::identifier_label($type),
                'schemas'          => $schemas,
            );
        }
        if (! $rows && ! empty($item['vcFormat'])) {
            $code   = (string) $item['vcFormat'];
            $uri    = Fides_DS_Gallery::http_url((string) ($item['schemaUrl'] ?? ''));
            $type   = trim((string) ($item['nativeIdentifierType'] ?? ''));
            $rows[] = array(
                'code'             => $code,
                'label'            => self::format_label($code),
                'ts11'             => self::API_TS11_FORMATS[ $code ] ?? '',
                'identifier'       => trim((string) ($item['nativeIdentifier'] ?? '')),
                'identifier_type'  => $type,
                'identifier_label' => self::identifier_label($type),
                'schemas'          => $uri !== '' ? array(array('uri' => $uri, 'type' => trim((string) ($item['schemaType'] ?? '')))) : array(),
            );
        }
        return $rows;
    }

    /** @param array<string, mixed> $item @return list<string> */
    public static function format_labels(array $item): array {
        return array_values(array_unique(array_column(self::formats($item), 'label')));
    }

    /** OpenID credential issuer metadata instead of a downloadable schema (schemaType Other). */
    public static function is_metadata_endpoint(string $uri, string $type): bool {
        return strcasecmp($type, 'Other') === 0 && strpos($uri, '/.well-known/openid-credential-issuer') !== false;
    }

    /** endpoint (issuer metadata), schema (typed schema) or source (no established schema type). */
    public static function source_uri_kind(string $uri, string $type): string {
        if (self::is_metadata_endpoint($uri, $type)) {
            return 'endpoint';
        }
        return $type === '' || strcasecmp($type, 'Other') === 0 ? 'source' : 'schema';
    }

    /**
     * Source URIs by kind, e.g. "1 issuer metadata endpoint; not an
     * attribute-schema link" or "2 schema links"; '' when there are none.
     *
     * @param array{endpoint:int, schema:int, source:int} $kinds
     */
    public static function source_uris_label(array $kinds): string {
        $nouns = array(
            'endpoint' => array('issuer metadata endpoint', 'issuer metadata endpoints'),
            'schema'   => array('schema link', 'schema links'),
            'source'   => array('source link', 'source links'),
        );
        $parts = array();
        foreach ($nouns as $kind => $noun) {
            $count = (int) ($kinds[ $kind ] ?? 0);
            if ($count > 0) {
                $parts[] = $count . ' ' . $noun[ $count === 1 ? 0 : 1 ];
            }
        }
        if (! $parts) {
            return '';
        }
        $only_endpoints = (int) $kinds['endpoint'] > 0 && count($parts) === 1;
        return implode(' · ', $parts) . ($only_endpoints ? '; not an attribute-schema link' : '');
    }

    /** Display labels for the recorded category codes; source values stay unchanged. */
    const CATEGORY_LABELS = array(
        'identity'     => 'Identity',
        'business'     => 'Business',
        'finance'      => 'Finance',
        'health'       => 'Health',
        'travel'       => 'Travel',
        'professional' => 'Professional',
        'compliance'   => 'Compliance',
        'trade'        => 'Trade',
    );

    /** Display label for a category code; unknown codes are shown as recorded. */
    public static function category_label(string $code): string {
        return self::CATEGORY_LABELS[ strtolower(trim($code)) ] ?? trim($code);
    }

    /** Link text for a schema URI: the file name, or the metadata endpoint label. */
    public static function schema_link_label(string $uri, string $type): string {
        if (self::is_metadata_endpoint($uri, $type)) {
            return 'OpenID credential issuer metadata';
        }
        $path = (string) wp_parse_url($uri, PHP_URL_PATH);
        $file = $path !== '' ? rawurldecode(basename($path)) : '';
        return $file !== '' ? $file : (string) preg_replace('~^https?://~i', '', $uri);
    }

    /**
     * Attribute index as a tree: top-level rows with nested children by path.
     * Required stays as recorded (it applies within the parent object).
     *
     * @param array<string, mixed> $item
     * @return list<array{name:string, path:string, type:string, required:?bool, description:string, children:list<array<string, mixed>>}>
     */
    public static function attribute_tree(array $item): array {
        $nodes = array();
        $roots = array();
        foreach ((array) ($item['attributes'] ?? array()) as $attribute) {
            if (! is_array($attribute) || trim((string) ($attribute['name'] ?? '')) === '') {
                continue;
            }
            $path           = trim((string) $attribute['name']);
            $nodes[ $path ] = array(
                'name'        => (string) substr($path, (int) strrpos('/' . $path, '/')),
                'path'        => $path,
                'type'        => trim((string) ($attribute['type'] ?? '')),
                'required'    => isset($attribute['required']) && is_bool($attribute['required']) ? $attribute['required'] : null,
                'description' => trim((string) ($attribute['description'] ?? '')),
                'children'    => array(),
            );
        }
        // Array members are indexed as "parent/item/child" without a "parent/item"
        // row, so a field belongs to its nearest indexed ancestor.
        $children = array();
        foreach (array_keys($nodes) as $path) {
            $parent = null;
            $probe  = $path;
            while (($cut = strrpos($probe, '/')) !== false) {
                $probe = substr($probe, 0, $cut);
                if (isset($nodes[ $probe ])) {
                    $parent = $probe;
                    break;
                }
            }
            if ($parent === null) {
                $roots[] = $path;
            } else {
                $children[ $parent ][] = $path;
            }
            // Label: the path below the parent, without the array marker segments.
            $relative = $parent === null ? $path : substr($path, strlen($parent) + 1);
            $segments = array_values(array_filter(explode('/', $relative), static function ($segment) {
                return $segment !== '' && $segment !== 'item';
            }));
            if ($segments) {
                $nodes[ $path ]['name'] = implode('/', $segments);
            }
        }
        $build = static function (string $path) use (&$build, $nodes, $children): array {
            $node = $nodes[ $path ];
            foreach ($children[ $path ] ?? array() as $child) {
                $node['children'][] = $build($child);
            }
            return $node;
        };
        return array_map($build, $roots);
    }

    /** @param array<string, mixed> $item */
    public static function attribute_count(array $item): int {
        return count(array_filter((array) ($item['attributes'] ?? array()), static function ($attribute) {
            return is_array($attribute) && trim((string) ($attribute['name'] ?? '')) !== '';
        }));
    }

    /**
     * GitHub URL for the catalog record; the crawler stores a CI checkout
     * path, which is never shown.
     *
     * @param array<string, mixed> $item
     * @return array{url:string, label:string}|null
     */
    public static function catalog_record(array $item): ?array {
        $raw = str_replace('\\', '/', trim((string) ($item['catalogUrl'] ?? '')));
        $at  = strpos($raw, 'community-catalogs/');
        if ($at === false) {
            return null;
        }
        $relative = substr($raw, $at);
        if (! preg_match('~^community-catalogs/[A-Za-z0-9._-]+(/[A-Za-z0-9._-]+)*\.json$~', $relative)) {
            return null;
        }
        $parts = explode('/', $relative);
        return array(
            'url'   => self::CATALOG_REPOSITORY . '/blob/main/' . implode('/', array_map('rawurlencode', $parts)),
            'label' => 'FIDEScommunity / fides-credential-catalog / ' . $parts[1],
        );
    }

    // ---------- TS11 (mirrors credential-catalog.js and lib/ts11SchemaMeta.ts) ----------

    /** @param array<string, mixed> $item @return list<string> */
    private static function format_codes(array $item): array {
        $codes = array();
        foreach ((array) ($item['formats'] ?? array()) as $format) {
            if (is_array($format) && ! empty($format['formatIdentifier'])) {
                $codes[] = (string) $format['formatIdentifier'];
            }
        }
        if (! $codes && ! empty($item['vcFormat'])) {
            $codes[] = (string) $item['vcFormat'];
        }
        return $codes;
    }

    /** credentialHasSchemaUri(): any schema URI, also on an unmapped format. */
    private static function has_any_schema_uri(array $item): bool {
        if (trim((string) ($item['schemaUrl'] ?? '')) !== '') {
            return true;
        }
        foreach ((array) ($item['schemaURIs'] ?? array()) as $uri) {
            if (is_array($uri) && trim((string) ($uri['uri'] ?? '')) !== '') {
                return true;
            }
        }
        foreach ((array) ($item['formats'] ?? array()) as $format) {
            foreach (is_array($format) ? (array) ($format['schemaURIs'] ?? array()) : array() as $uri) {
                if (is_array($uri) && trim((string) ($uri['uri'] ?? '')) !== '') {
                    return true;
                }
            }
        }
        return false;
    }

    /**
     * The "TS11 metadata" marker and quick filter: isTs11SchemaMetaComplete()
     * (rulebook, attestationLoS, bindingType, a mapped format and a schema URI).
     *
     * @param array<string, mixed> $item
     */
    public static function has_ts11_marker(array $item): bool {
        $rulebook = trim((string) ($item['rulebookUrl'] ?? ''));
        if ($rulebook === '') {
            $rulebook = trim((string) ($item['rulebookURI'] ?? ''));
        }
        $mapped   = array_filter(self::format_codes($item), static function ($code) {
            return isset(self::UI_TS11_FORMATS[ $code ]);
        });
        return trim((string) ($item['attestationLoS'] ?? '')) !== ''
            && trim((string) ($item['bindingType'] ?? '')) !== ''
            && $rulebook !== ''
            && $mapped
            && self::has_any_schema_uri($item);
    }

    /** toSemVer() from the crawler: "1" and "1.0" become "1.0.0"; '' when not numeric. */
    public static function semver(string $version): string {
        if (! preg_match('/^v?(\d+)(?:\.(\d+))?(?:\.(\d+))?(?:[-+].*)?$/', trim($version), $m)) {
            return '';
        }
        return $m[1] . '.' . (isset($m[2]) && $m[2] !== '' ? $m[2] : '0') . '.' . (isset($m[3]) && $m[3] !== '' ? $m[3] : '0');
    }

    /** credentialAttestationTypeId(): the type id SchemaMeta.id is derived from. */
    public static function attestation_type_id(array $item): string {
        $type = trim((string) ($item['attestationTypeId'] ?? ''));
        if ($type !== '') {
            return $type;
        }
        $parts = explode(':', (string) $item['id']);
        return count($parts) > 3 ? implode(':', array_slice($parts, 0, 3)) : (string) $item['id'];
    }

    /** Deterministic UUID v5 (RFC 4122 §4.3), same construction as deterministicSchemaId(). */
    public static function schema_meta_id(array $item): string {
        $name = self::attestation_type_id($item);
        if ($name === '') {
            return '';
        }
        $hash    = sha1((string) hex2bin(str_replace('-', '', self::UUID_NAMESPACE)) . $name, true);
        $bytes   = substr($hash, 0, 16);
        $bytes[6] = chr((ord($bytes[6]) & 0x0f) | 0x50);
        $bytes[8] = chr((ord($bytes[8]) & 0x3f) | 0x80);
        $hex      = bin2hex($bytes);
        return substr($hex, 0, 8) . '-' . substr($hex, 8, 4) . '-' . substr($hex, 12, 4) . '-' . substr($hex, 16, 4) . '-' . substr($hex, 20, 12);
    }

    /**
     * Trusted authority references: the recorded refs and the ones the
     * crawler resolved against the trust scheme catalog.
     *
     * @param array<string, mixed> $item
     * @return array{resolved:list<array<string, mixed>>, unresolved:list<array<string, mixed>>}
     */
    public static function trusted_authorities(array $item): array {
        $resolved = array_values(array_filter((array) ($item['resolvedTrustedAuthorities'] ?? array()), static function ($authority) {
            return is_array($authority) && trim((string) ($authority['frameworkType'] ?? '')) !== '' && trim((string) ($authority['registryId'] ?? '')) !== '';
        }));
        $known      = array_map(static function ($authority) {
            return (string) $authority['registryId'];
        }, $resolved);
        $unresolved = array();
        foreach ((array) ($item['trustedAuthorities'] ?? array()) as $authority) {
            $registry = is_array($authority) ? trim((string) ($authority['registryId'] ?? '')) : '';
            if ($registry !== '' && ! in_array($registry, $known, true)) {
                $unresolved[] = $authority;
            }
        }
        return array('resolved' => $resolved, 'unresolved' => $unresolved);
    }

    /**
     * SchemaMeta fields as the TS11 API projects them, plus conformance.missing
     * (toTs11SchemaMeta). The marker above checks fewer fields; see readme.
     *
     * @param array<string, mixed> $item
     * @return array{id:string, version:string, source_version:string, supported_formats:list<string>, schema_uris:int, rulebook:string, los:string, binding:string, trusted:array{resolved:list<array<string, mixed>>, unresolved:list<array<string, mixed>>}, missing:list<string>, level:string}
     */
    public static function ts11(array $item): array {
        $formats = array();
        foreach (self::format_codes($item) as $code) {
            if (isset(self::API_TS11_FORMATS[ $code ]) && ! in_array(self::API_TS11_FORMATS[ $code ], $formats, true)) {
                $formats[] = self::API_TS11_FORMATS[ $code ];
            }
        }
        $uris = array();
        foreach (array_merge((array) ($item['schemaURIs'] ?? array()), ...array_map(static function ($format) {
            return is_array($format) ? (array) ($format['schemaURIs'] ?? array()) : array();
        }, (array) ($item['formats'] ?? array()))) as $uri) {
            $code = is_array($uri) ? (string) ($uri['formatIdentifier'] ?? '') : '';
            $link = is_array($uri) ? trim((string) ($uri['uri'] ?? '')) : '';
            if ($link !== '' && isset(self::API_TS11_FORMATS[ $code ])) {
                $uris[ self::API_TS11_FORMATS[ $code ] . '|' . $link ] = self::source_uri_kind($link, trim((string) ($uri['schemaType'] ?? '')));
            }
        }
        $source   = trim((string) ($item['version'] ?? ''));
        $version  = trim((string) ($item['semverVersion'] ?? ''));
        $version  = $version !== '' ? $version : self::semver($source);
        $rulebook = Fides_DS_Gallery::http_url((string) ($item['rulebookUrl'] ?? ''));
        $los      = trim((string) ($item['attestationLoS'] ?? ''));
        $binding  = trim((string) ($item['bindingType'] ?? ''));
        $trusted  = self::trusted_authorities($item);
        $missing  = array();
        if ($version === '') {
            $missing[] = 'version';
        }
        if (trim((string) ($item['rulebookUrl'] ?? '')) === '') {
            $missing[] = 'rulebookURI';
        }
        if ($los === '') {
            $missing[] = 'attestationLoS';
        }
        if ($binding === '') {
            $missing[] = 'bindingType';
        }
        if (! $uris) {
            $missing[] = 'schemaURIs';
        }
        if (! $trusted['resolved']) {
            $missing[] = 'trustedAuthorities';
        }
        return array(
            'id'                => self::schema_meta_id($item),
            'version'           => $version,
            'source_version'    => $source,
            'supported_formats' => $formats,
            'schema_uris'       => count($uris),
            'source_kinds'      => array_merge(array('endpoint' => 0, 'schema' => 0, 'source' => 0), array_count_values($uris)),
            'rulebook'          => $rulebook,
            'los'               => $los,
            'binding'           => $binding,
            'trusted'           => $trusted,
            'missing'           => $missing,
            'level'             => ! $formats ? 'compatible' : (! $missing ? 'full' : 'partial'),
        );
    }

    // ---------- Relations (mirror the listing loaders) ----------

    /**
     * Issuers whose credential configuration references this type
     * (credentialCatalogRef.id, else the vct fallback), alphabetical.
     *
     * @return list<array<string, mixed>>
     */
    public static function issuers_for(string $id): array {
        if (self::$issuers === null) {
            self::$issuers = array();
            $vct           = array();
            foreach (self::items() as $item) {
                $natives = array_filter(array_merge(
                    array((string) ($item['nativeIdentifier'] ?? '')),
                    array_map(static function ($format) {
                        return is_array($format) ? (string) ($format['nativeIdentifier'] ?? '') : '';
                    }, (array) ($item['formats'] ?? array()))
                ));
                foreach (array_unique($natives) as $native) {
                    $vct[ $native ] = self::pick_lookup_id($vct[ $native ] ?? '', (string) $item['id']);
                }
            }
            foreach (self::source_items('issuer') as $issuer) {
                if (empty($issuer['id'])) {
                    continue;
                }
                foreach ((array) ($issuer['credentialConfigurations'] ?? array()) as $config) {
                    if (! is_array($config)) {
                        continue;
                    }
                    $ref = trim((string) ($config['credentialCatalogRef']['id'] ?? ''));
                    if ($ref === '' && ! empty($config['vct']) && isset($vct[ (string) $config['vct'] ])) {
                        $ref = $vct[ (string) $config['vct'] ];
                    }
                    if ($ref !== '') {
                        self::$issuers[ self::canonical_id($ref) ][ (string) $issuer['id'] ] = $issuer;
                    }
                }
            }
            foreach (self::$issuers as $key => $list) {
                self::$issuers[ $key ] = self::sorted(array_values($list), 'displayName');
            }
        }
        return self::$issuers[ $id ] ?? array();
    }

    /** @return list<array<string, mixed>> Relying parties that accept this type (loadRPUsage). */
    public static function relying_parties_for(string $id): array {
        return self::rp_usage()['rps'][ $id ] ?? array();
    }

    /**
     * Wallets named by those relying parties (walletUsageMap): supportedWallets
     * with a walletCatalogId, one entry per wallet id; via lists the naming
     * relying parties alphabetically.
     *
     * @return list<array{id:string, name:string, via:list<string>}>
     */
    public static function wallets_for(string $id): array {
        return self::rp_usage()['wallets'][ $id ] ?? array();
    }

    /** @return array{rps: array<string, list<array<string, mixed>>>, wallets: array<string, list<array{id:string, name:string, via:list<string>}>>} */
    private static function rp_usage(): array {
        if (self::$rp_usage !== null) {
            return self::$rp_usage;
        }
        $lookup = array();
        foreach (self::items() as $item) {
            $parts = explode(':', (string) $item['id']);
            foreach (array($parts[2] ?? '', (string) $item['displayName'], (string) ($item['slug'] ?? ''), self::native_key((string) ($item['nativeIdentifier'] ?? ''))) as $candidate) {
                $key = self::lookup_key($candidate);
                if ($key !== '') {
                    $lookup[ $key ] = self::pick_lookup_id($lookup[ $key ] ?? '', (string) $item['id']);
                }
            }
        }
        $rps     = array();
        $wallets = array();
        foreach (self::source_items('rp') as $rp) {
            if (empty($rp['id'])) {
                continue;
            }
            $refs = array();
            foreach ((array) ($rp['acceptedCredentialRefs'] ?? array()) as $ref) {
                if (is_array($ref) && ! empty($ref['credentialCatalogId']) && is_string($ref['credentialCatalogId'])) {
                    $refs[] = $ref['credentialCatalogId'];
                }
            }
            foreach ((array) ($rp['acceptedCredentials'] ?? array()) as $label) {
                $key = is_string($label) ? self::lookup_key($label) : '';
                if ($key !== '' && isset($lookup[ $key ])) {
                    $refs[] = $lookup[ $key ];
                }
            }
            foreach (array_unique($refs) as $ref) {
                $canonical = self::canonical_id($ref);
                $rps[ $canonical ][ (string) $rp['id'] ] = $rp;
                foreach ((array) ($rp['supportedWallets'] ?? array()) as $wallet) {
                    $wallet_id = is_array($wallet) ? trim((string) ($wallet['walletCatalogId'] ?? '')) : '';
                    if ($wallet_id === '') {
                        continue;
                    }
                    if (! isset($wallets[ $canonical ][ $wallet_id ])) {
                        $wallets[ $canonical ][ $wallet_id ] = array('id' => $wallet_id, 'name' => trim((string) ($wallet['name'] ?? '')) ?: $wallet_id, 'via' => array());
                    }
                    $wallets[ $canonical ][ $wallet_id ]['via'][ (string) $rp['id'] ] = array('name' => trim((string) ($rp['name'] ?? '')) ?: (string) $rp['id']);
                }
            }
        }
        foreach ($rps as $key => $list) {
            $rps[ $key ] = self::sorted(array_values($list), 'name');
        }
        foreach ($wallets as $key => $list) {
            foreach ($list as $wallet_id => $wallet) {
                $list[ $wallet_id ]['via'] = array_column(self::sorted(array_values($wallet['via']), 'name'), 'name');
            }
            $wallets[ $key ] = self::sorted(array_values($list), 'name');
        }
        self::$rp_usage = array('rps' => $rps, 'wallets' => $wallets);
        return self::$rp_usage;
    }

    /**
     * Published use cases that link this type in links.credentials[].refId,
     * legacy per-format ids included, alphabetical by title.
     *
     * @return list<array<string, mixed>>
     */
    public static function use_cases_for(string $id): array {
        if (self::$use_cases === null) {
            self::$use_cases = array();
            foreach (self::use_case_items() as $use_case) {
                foreach ((array) ($use_case['links']['credentials'] ?? array()) as $link) {
                    $ref = is_array($link) ? trim((string) ($link['refId'] ?? '')) : '';
                    if ($ref !== '') {
                        self::$use_cases[ self::canonical_id($ref) ][ (string) $use_case['id'] ] = $use_case;
                    }
                }
            }
            foreach (self::$use_cases as $key => $list) {
                self::$use_cases[ $key ] = self::sorted(array_values($list), 'title');
            }
        }
        return self::$use_cases[ $id ] ?? array();
    }

    /** @return list<array<string, mixed>> Published use cases, also when the use case plugin has no design class. */
    private static function use_case_items(): array {
        if (class_exists('Fides_Use_Case_Design')) {
            return Fides_Use_Case_Design::items();
        }
        $items = get_transient('fides_credential_use_cases');
        if (! is_array($items)) {
            $response = wp_remote_get(self::USE_CASE_DATA_URL, array('timeout' => 8));
            $data     = ! is_wp_error($response) && wp_remote_retrieve_response_code($response) === 200
                ? json_decode((string) wp_remote_retrieve_body($response), true) : null;
            $items    = is_array($data['useCases'] ?? null) ? $data['useCases'] : array();
            set_transient('fides_credential_use_cases', $items, $items ? HOUR_IN_SECONDS : MINUTE_IN_SECONDS);
        }
        return array_values(array_filter($items, static function ($item) {
            return is_array($item) && ! empty($item['id']);
        }));
    }

    /** Use case record address: its own page with the new plugin, the ?usecase= link with the old one. */
    public static function use_case_url(string $id, string $detail_base = ''): string {
        if (class_exists('Fides_Use_Case_Design')) {
            return $detail_base !== ''
                ? Fides_Use_Case_Design::detail_url($id, $detail_base)
                : Fides_Use_Case_Design::detail_url($id);
        }
        return add_query_arg('usecase', rawurlencode($id), home_url('/ecosystem-explorer/use-cases/'));
    }

    /** True when a record of another catalog is published in that catalog's data. */
    private static function listed_in(string $type, string $id): bool {
        foreach (self::source_items($type) as $item) {
            if ((string) ($item['id'] ?? '') === $id) {
                return true;
            }
        }
        return false;
    }

    /** @return list<array<string, mixed>> Items of another registered catalog type. */
    private static function source_items(string $type): array {
        $items = array();
        if (class_exists('Fides_Catalog_Source')) {
            $source = Fides_Catalog_Source::for($type);
            if ($source) {
                $items = $source->all();
            }
        }
        /** Filters the related catalog rows (issuer, rp) used for credential relations. */
        $items = apply_filters('fides_credential_design_related_items', $items, $type);
        return array_values(array_filter(is_array($items) ? $items : array(), 'is_array'));
    }

    private static function lookup_key(string $value): string {
        return (string) preg_replace('/[^a-z0-9]+/', '', strtolower($value));
    }

    /** extractNativeCredentialKey(). */
    private static function native_key(string $native): string {
        $native = trim($native);
        if ($native === '') {
            return '';
        }
        if (strpos($native, 'urn:') === 0) {
            $parts = explode(':', $native);
            return count($parts) >= 4 ? $parts[3] : '';
        }
        if (strpos($native, '.') !== false) {
            $parts = explode('.', $native);
            return (string) end($parts);
        }
        return $native;
    }

    /** pickCredentialIdForLookupKey(): ISO ids win over EU duplicates. */
    private static function pick_lookup_id(string $existing, string $next): string {
        if ($existing === '') {
            return $next;
        }
        if (strpos($next, 'cred:iso:') === 0 && strpos($existing, 'cred:eu:') === 0) {
            return $next;
        }
        return $existing;
    }

    /**
     * @param list<array<string, mixed>> $list
     * @return list<array<string, mixed>>
     */
    private static function sorted(array $list, string $field): array {
        $collator = class_exists('Collator') ? new Collator('en') : null;
        if ($collator) {
            $collator->setStrength(Collator::PRIMARY);
        }
        usort($list, static function ($a, $b) use ($collator, $field) {
            $x = (string) ($a[ $field ] ?? $a['id']);
            $y = (string) ($b[ $field ] ?? $b['id']);
            return $collator ? (int) $collator->compare($x, $y) : strcasecmp($x, $y);
        });
        return $list;
    }

    public static function issuer_environment(array $issuer): string {
        $env = strtolower(trim((string) ($issuer['environment'] ?? '')));
        return self::ISSUER_ENVIRONMENTS[ $env ] ?? ($env !== '' ? ucfirst($env) : '');
    }

    /** Recorded readiness of a relying party ('' when none is recorded). */
    public static function rp_status(array $rp): string {
        $readiness = strtolower(trim((string) ($rp['readiness'] ?? '')));
        return self::RP_READINESS[ $readiness ] ?? ($readiness !== '' ? ucfirst(str_replace('-', ' ', $readiness)) : '');
    }

    /** Issuer pilot detail when present, else the classic issuer catalog deep link (?issuer=). */
    public static function issuer_url(string $id): string {
        if (class_exists('Fides_Issuer_Design') && Fides_Issuer_Design::find($id) !== null && Fides_Issuer_Design::pilot_detail_base() !== '') {
            return Fides_Issuer_Design::detail_url($id, Fides_Issuer_Design::pilot_detail_base());
        }
        return add_query_arg('issuer', rawurlencode($id), self::issuer_catalog_base());
    }

    /** Issuer catalog filtered to these issuers (?issuers=a,b), as in the listing modal. */
    public static function issuers_catalog_url(array $ids): string {
        if (count($ids) > 1 && class_exists('Fides_Issuer_Design') && Fides_Issuer_Design::pilot_overview_base() !== '') {
            return self::id_list_url(Fides_Issuer_Design::pilot_overview_base(), 'issuers', $ids);
        }
        return count($ids) === 1 ? self::issuer_url((string) reset($ids)) : self::id_list_url(self::issuer_catalog_base(), 'issuers', $ids);
    }

    /** Relying-party pilot detail when present, else the classic relying-party catalog deep link (?rp=). */
    public static function rp_url(string $id): string {
        if (class_exists('Fides_RP_Design') && Fides_RP_Design::find($id) !== null && Fides_RP_Design::pilot_detail_base() !== '') {
            return Fides_RP_Design::detail_url($id, Fides_RP_Design::pilot_detail_base());
        }
        return add_query_arg('rp', rawurlencode($id), self::rp_catalog_base());
    }

    /** Relying-party catalog filtered to these relying parties (?rps=a,b), as in the listing modal. */
    public static function rps_catalog_url(array $ids): string {
        if (count($ids) > 1 && class_exists('Fides_RP_Design') && Fides_RP_Design::pilot_overview_base() !== '') {
            return self::id_list_url(Fides_RP_Design::pilot_overview_base(), 'rps', $ids);
        }
        return count($ids) === 1 ? self::rp_url((string) reset($ids)) : self::id_list_url(self::rp_catalog_base(), 'rps', $ids);
    }

    /** Wallet pilot detail when present, else the wallet record in the wallet catalog. */
    public static function wallet_url(string $id): string {
        if (class_exists('Fides_Wallet_Design') && Fides_Wallet_Design::find($id) !== null) {
            return Fides_Wallet_Design::detail_url($id, Fides_Wallet_Design::pilot_detail_base());
        }
        return self::listed_in('wallet', $id) ? self::wallet_catalog_record_url($id) : '';
    }

    /** Wallet catalog deep link (?wallet=), which opens that wallet's record; ?wallets= only filters the list. */
    public static function wallet_catalog_record_url(string $id): string {
        return add_query_arg('wallet', rawurlencode($id), self::wallet_catalog_base());
    }

    /** Wallet catalog filtered to these wallets (?wallets=a,b), as in the listing modal. */
    public static function wallets_catalog_url(array $ids): string {
        return count($ids) === 1 ? self::wallet_url((string) reset($ids)) : self::id_list_url(self::wallet_catalog_base(), 'wallets', $ids);
    }

    private static function issuer_catalog_base(): string {
        return self::catalog_base('fides_credential_catalog_issuer_catalog_url', FIDES_CREDENTIAL_CATALOG_DEFAULT_ISSUER_CATALOG_URL);
    }

    private static function rp_catalog_base(): string {
        return self::catalog_base('fides_credential_catalog_rp_catalog_url', FIDES_CREDENTIAL_CATALOG_DEFAULT_RP_CATALOG_URL);
    }

    private static function wallet_catalog_base(): string {
        if (function_exists('fides_credential_catalog_is_local_site') && fides_credential_catalog_is_local_site()) {
            return home_url('/community-tools/personal-wallets/');
        }
        return self::catalog_base('fides_credential_catalog_wallet_catalog_url', FIDES_CREDENTIAL_CATALOG_DEFAULT_WALLET_CATALOG_URL);
    }

    /** Catalog base with a trailing slash on its path; a query in the stored base is kept for add_query_arg. */
    private static function catalog_base(string $option, string $default): string {
        $url  = fides_credential_catalog_url_option($option, $default);
        $host = (string) wp_parse_url($url, PHP_URL_HOST);
        if (in_array($host, array('fides.community', 'www.fides.community'), true)) {
            $url = home_url((string) wp_parse_url($default, PHP_URL_PATH));
        }
        $hash = strpos($url, '#');
        if ($hash !== false) {
            $url = substr($url, 0, $hash);
        }
        $parts = explode('?', $url, 2);
        return trailingslashit($parts[0]) . (isset($parts[1]) && $parts[1] !== '' ? '?' . $parts[1] : '');
    }

    /** Comma-joined id list, each id encoded, as the catalogs read it back with split(','). */
    private static function id_list_url(string $base, string $param, array $ids): string {
        return add_query_arg($param, implode(',', array_map('rawurlencode', array_map('strval', array_values($ids)))), $base);
    }

    /** Trust scheme catalog deep link (?scheme=), as in the listing modal. */
    public static function scheme_url(string $scheme_id): string {
        $page = get_page_by_path('ecosystem-explorer/trust-scheme-catalog');
        if (! $page || $page->post_status !== 'publish') {
            return '';
        }
        $base = function_exists('fides_credential_catalog_is_local_site') && fides_credential_catalog_is_local_site()
            ? home_url('/trust-schemes/')
            : (string) get_permalink($page);
        return add_query_arg('scheme', rawurlencode($scheme_id), trailingslashit($base));
    }

    /** Organization profile for the record's org:… anchor, '' when that organization is not listed. */
    public static function organization_url(array $item): string {
        $org = trim((string) ($item['orgId'] ?? ''));
        if (strpos($org, 'org:') !== 0) {
            return '';
        }
        if (class_exists('Fides_Organization_Design')) {
            return Fides_Organization_Design::find($org) === null
                ? '' : Fides_Organization_Design::detail_url($org, Fides_Organization_Design::pilot_detail_base());
        }
        return self::listed_in('organization', $org) ? add_query_arg('org', rawurlencode($org), home_url('/organizations/')) : '';
    }

    /** Learn article links for overview and detail (current-env Learn base). */
    public static function learn_links(): array {
        $out = array();
        foreach (self::LEARN_LINKS as $link) {
            $fragment = '';
            $path     = $link[1];
            $hash     = strpos($path, '#');
            if ($hash !== false) {
                $fragment = substr($path, $hash);
                $path     = substr($path, 0, $hash);
            }
            $url = class_exists('Fides_DS_Site_Shell') ? Fides_DS_Site_Shell::url($path) : home_url($path);
            $out[] = array($link[0], $url . $fragment);
        }
        return $out;
    }

    public static function learn_url(): string {
        $links = self::learn_links();
        return $links ? $links[0][1] : '';
    }

    public static function submit_url(): string {
        $option = trim((string) get_option('fides_credential_catalog_submit_form_url', ''));
        if ($option !== '') {
            return esc_url_raw($option);
        }
        // Discover a published page that hosts the submit form shortcode.
        $posts = get_posts(array(
            'post_type'        => 'page',
            'post_status'      => 'publish',
            'posts_per_page'   => 20,
            's'                => 'fides_credential_submit_form',
            'suppress_filters' => true,
        ));
        foreach ($posts as $post) {
            if ($post instanceof WP_Post && has_shortcode((string) $post->post_content, 'fides_credential_submit_form')) {
                return (string) get_permalink($post);
            }
        }
        return '';
    }

    public static function update_form_url(): string {
        return function_exists('fides_credential_catalog_update_form_url')
            ? (string) fides_credential_catalog_update_form_url()
            : home_url(FIDES_CREDENTIAL_CATALOG_DEFAULT_UPDATE_FORM_PATH);
    }

    public static function organization_catalog_url(): string {
        // /organizations/ is the route the design-review shell maps to the pilot overview.
        // /ecosystem-explorer/organizations/ is the old path and only arrives there after a redirect.
        $path = '/organizations/';
        return class_exists('Fides_DS_Site_Shell') ? Fides_DS_Site_Shell::url($path) : home_url($path);
    }

    public static function form_url(string $url, string $shortcode = ''): string {
        return self::local_url($url);
    }

    public static function tier_ui_enabled(): bool {
        return function_exists('fides_catalog_tier_ui_enabled') && fides_catalog_tier_ui_enabled();
    }

    public static function analytics_attrs(array $item): string {
        if (! class_exists('Fides_CX_Shell')) {
            return '';
        }
        return Fides_CX_Shell::analytics_attrs(
            'credential',
            trim((string) ($item['orgId'] ?? '')),
            self::authority_name($item),
            (string) ($item['id'] ?? ''),
            (string) ($item['displayName'] ?? '')
        );
    }

    public static function updated_ts(array $item): int {
        $raw = self::updated_raw($item);
        if ($raw === '') {
            return 0;
        }
        $ts = strtotime($raw);
        return $ts !== false ? (int) $ts : 0;
    }

    public static function updated_recently(array $item): bool {
        $ts = self::updated_ts($item);
        return $ts > 0 && $ts >= time() - 30 * DAY_IN_SECONDS;
    }

    public static function added_recently(array $item): bool {
        $raw = trim((string) ($item['firstSeenAt'] ?? ''));
        if ($raw === '') {
            return false;
        }
        $ts = strtotime($raw);
        return $ts !== false && $ts >= time() - 30 * DAY_IN_SECONDS;
    }

    public static function updated_date(array $item): string {
        $ts = self::updated_ts($item);
        if ($ts <= 0) {
            return '';
        }
        $month = (int) gmdate('n', $ts);
        $nl    = strpos((string) determine_locale(), 'nl') === 0;
        $names = $nl
            ? array('januari', 'februari', 'maart', 'april', 'mei', 'juni', 'juli', 'augustus', 'september', 'oktober', 'november', 'december')
            : array('January', 'February', 'March', 'April', 'May', 'June', 'July', 'August', 'September', 'October', 'November', 'December');
        return gmdate('j', $ts) . ' ' . $names[ $month - 1 ] . ' ' . gmdate('Y', $ts);
    }

    public static function like_count(string $id): int {
        return (int) (self::likes($id)['count'] ?? 0);
    }

    /** @return list<string> */
    public static function schema_types(array $item): array {
        $types = array();
        $push  = static function ($type) use (&$types): void {
            $type = trim((string) $type);
            if ($type !== '' && ! in_array($type, $types, true)) {
                $types[] = $type;
            }
        };
        $push($item['schemaType'] ?? '');
        foreach ((array) ($item['schemaURIs'] ?? array()) as $uri) {
            if (is_array($uri)) {
                $push($uri['schemaType'] ?? '');
            }
        }
        foreach (self::formats($item) as $format) {
            foreach ($format['schemas'] as $schema) {
                $push($schema['type'] ?? '');
            }
        }
        return $types;
    }

    /** @return list<string> */
    private static function taxonomy_codes(array $item, string $field): array {
        $out = array();
        foreach ((array) ($item[ $field ] ?? array()) as $code) {
            if (is_string($code) && $code !== '' && ! in_array($code, $out, true)) {
                $out[] = $code;
            }
        }
        return $out;
    }

    // ---------- Filters / facets / sort (CX overview) ----------

    /** @return list<string> values of one filter group for a record */
    public static function group_values(array $item, string $group): array {
        switch ($group) {
            case 'added':
                return self::added_recently($item) ? array('30') : array();
            case 'usedbyrps':
                return self::relying_parties_for((string) $item['id']) ? array('yes') : array();
            case 'ts11':
                return self::has_ts11_marker($item) ? array('yes') : array();
            case 'authority':
                $name = self::authority_name($item);
                return $name !== '' ? array($name) : array();
            case 'subjectType':
                $subject = trim((string) ($item['subjectType'] ?? ''));
                return $subject !== '' ? array($subject) : array();
            case 'sector':
                return self::taxonomy_codes($item, 'sectors');
            case 'ecosystem':
                return self::taxonomy_codes($item, 'ecosystems');
            case 'theme':
                return self::taxonomy_codes($item, 'themes');
            case 'vcformat':
                return self::format_codes($item);
            case 'schematype':
                return self::schema_types($item);
        }
        return array();
    }

    public static function option_label(string $group, string $value): string {
        if (isset(self::OPTION_LABELS[ $group ][ $value ])) {
            return self::OPTION_LABELS[ $group ][ $value ];
        }
        if ($group === 'sector') {
            return self::SECTOR_LABELS[ $value ] ?? $value;
        }
        if ($group === 'ecosystem') {
            return self::ECOSYSTEM_LABELS[ $value ] ?? $value;
        }
        if ($group === 'theme') {
            return self::THEME_LABELS[ $value ] ?? $value;
        }
        if ($group === 'vcformat') {
            return self::format_label($value);
        }
        return $value;
    }

    /** @return array{q:string, sort:string, view:string, page:int, ids:list<string>, filters:array<string, list<string>>} */
    public static function default_state(): array {
        return array(
            'q'       => '',
            'sort'    => 'explore',
            'view'    => 'grid',
            'page'    => 1,
            'ids'     => array(),
            'filters' => array_fill_keys(array_keys(self::GROUPS), array()),
        );
    }

    public static function requested_state(): array {
        $state = self::default_state();
        // phpcs:disable WordPress.Security.NonceVerification.Recommended
        $get = wp_unslash($_GET);
        // phpcs:enable
        $state['q']    = isset($get['q']) && is_string($get['q']) ? trim($get['q']) : '';
        $sort          = isset($get['sort']) && is_string($get['sort']) ? $get['sort'] : '';
        $state['sort'] = isset(self::SORTS[ $sort ]) ? $sort : 'explore';
        $state['view'] = (isset($get['view']) && $get['view'] === 'list') ? 'list' : 'grid';
        $page          = isset($get[ self::PAGE_PARAM ]) && is_string($get[ self::PAGE_PARAM ]) ? (int) $get[ self::PAGE_PARAM ] : 1;
        $state['page'] = $page > 0 ? $page : 1;
        $ids           = isset($get['credentials']) && is_string($get['credentials']) ? $get['credentials'] : '';
        $state['ids']  = array_values(array_unique(array_filter(array_map('trim', explode(',', $ids)), 'strlen')));
        foreach (array_keys(self::GROUPS) as $group) {
            if (! isset($get[ $group ])) {
                continue;
            }
            $raw = is_array($get[ $group ]) ? $get[ $group ] : explode(',', (string) $get[ $group ]);
            $state['filters'][ $group ] = array_values(array_unique(array_filter(array_map(static function ($value) {
                return is_string($value) ? trim($value) : '';
            }, $raw), static function ($value) {
                return $value !== '' && $value !== 'none';
            })));
        }
        $state['filters']['sector'] = array_values(array_unique(array_map(static function ($code) {
            return self::LEGACY_SECTORS[ $code ] ?? $code;
        }, $state['filters']['sector'])));
        return $state;
    }

    public static function query_args(array $state): array {
        $args = array();
        if ($state['q'] !== '') {
            $args['q'] = $state['q'];
        }
        foreach ($state['filters'] as $group => $values) {
            if ($values) {
                $args[ $group ] = implode(',', $values);
            }
        }
        if ($state['ids']) {
            $args['credentials'] = implode(',', $state['ids']);
        }
        if ($state['sort'] !== 'explore') {
            $args['sort'] = $state['sort'];
        }
        if ($state['view'] === 'list') {
            $args['view'] = 'list';
        }
        if ($state['page'] > 1) {
            $args[ self::PAGE_PARAM ] = $state['page'];
        }
        return $args;
    }

    public static function url_for(string $base, array $state): string {
        $args = self::query_args($state);
        return $args ? $base . '?' . str_replace('%2C', ',', http_build_query($args)) : $base;
    }

    public static function active_count(array $state): int {
        $count = $state['ids'] ? 1 : 0;
        foreach ($state['filters'] as $values) {
            $count += count($values);
        }
        return $count;
    }

    private static function matches_search(array $item, string $q): bool {
        if ($q === '') {
            return true;
        }
        $haystack = implode(' ', array_merge(
            array(
                (string) ($item['displayName'] ?? ''),
                (string) ($item['id'] ?? ''),
                self::authority_name($item),
                self::description($item),
                (string) ($item['orgId'] ?? ''),
                (string) ($item['subjectType'] ?? ''),
            ),
            self::format_codes($item),
            self::taxonomy_codes($item, 'sectors'),
            self::taxonomy_codes($item, 'ecosystems'),
            self::taxonomy_codes($item, 'themes'),
            array_map('strval', (array) ($item['tags'] ?? array())),
            // Identifiers, taxonomy labels and attribute names, as the classic listing searched them.
            array(
                (string) ($item['nativeIdentifier'] ?? ''),
                (string) ($item['shortDescription'] ?? ($item['schemaDescription'] ?? '')),
            ),
            array_map(static function ($format) {
                return is_array($format) ? (string) ($format['nativeIdentifier'] ?? '') : '';
            }, (array) ($item['formats'] ?? array())),
            self::taxonomy_labels($item, 'sectors'),
            self::taxonomy_labels($item, 'ecosystems'),
            self::taxonomy_labels($item, 'themes'),
            array_map(static function ($attribute) {
                return is_array($attribute) && is_string($attribute['name'] ?? null) ? $attribute['name'] : '';
            }, (array) ($item['attributes'] ?? array()))
        ));
        return mb_stripos($haystack, $q) !== false;
    }

    public static function matches(array $item, array $state, string $skip = ''): bool {
        if ($state['ids'] && ! in_array((string) $item['id'], $state['ids'], true)) {
            return false;
        }
        if (! self::matches_search($item, $state['q'])) {
            return false;
        }
        foreach ($state['filters'] as $group => $selected) {
            if (! $selected || $group === $skip) {
                continue;
            }
            $own = self::group_values($item, $group);
            if ((self::GROUPS[ $group ]['kind'] ?? 'list') === 'flags') {
                if (array_diff($selected, $own)) {
                    return false;
                }
            } elseif (! array_intersect($selected, $own)) {
                return false;
            }
        }
        return true;
    }

    public static function filter_items(array $items, array $state): array {
        return array_values(array_filter($items, static function ($item) use ($state) {
            return self::matches($item, $state);
        }));
    }

    /**
     * @return array<string, list<array{value:string,label:string,count:int,hidden:bool}>>
     */
    public static function facets(array $items, array $state): array {
        $out = array();
        foreach (array_keys(self::GROUPS) as $group) {
            $all    = array();
            $counts = array();
            foreach ($items as $item) {
                $values = self::group_values($item, $group);
                foreach ($values as $value) {
                    $all[ $value ] = true;
                }
                if (! self::matches($item, $state, $group)) {
                    continue;
                }
                foreach ($values as $value) {
                    $counts[ $value ] = ($counts[ $value ] ?? 0) + 1;
                }
            }
            if (isset(self::OPTION_LABELS[ $group ])) {
                $all = array_fill_keys(array_keys(self::OPTION_LABELS[ $group ]), true);
            }
            $options = array();
            foreach (array_keys($all) as $value) {
                $count    = (int) ($counts[ $value ] ?? 0);
                $selected = in_array((string) $value, $state['filters'][ $group ], true);
                $options[] = array(
                    'value'  => (string) $value,
                    'label'  => self::option_label($group, (string) $value),
                    'count'  => $count,
                    // A quick filter with nothing behind it (Added last 30 days at 0) is not offered.
                    'hidden' => $count === 0 && ! $selected,
                );
            }
            if (! isset(self::OPTION_LABELS[ $group ])) {
                usort($options, static function ($a, $b) {
                    return strcasecmp($a['label'], $b['label']);
                });
            }
            if ($options) {
                $out[ $group ] = $options;
            }
        }
        return $out;
    }

    private static function explore_band(array $item): int {
        if (! self::tier_ui_enabled()) {
            return 1;
        }
        return self::is_pro($item) ? 0 : 1;
    }

    private static function explore_score(array $item): int {
        $seed = gmdate('Y-m-d') . '|' . (string) $item['id'];
        $hash = 2166136261;
        $len  = strlen($seed);
        for ($i = 0; $i < $len; $i++) {
            $hash ^= ord($seed[ $i ]);
            $hash  = ($hash * 16777619) & 0xFFFFFFFF;
        }
        return $hash;
    }

    public static function sort_items(array $items, array $state): array {
        return self::sorted_catalog($items, $state['sort']);
    }

    /** @return list<array<string, mixed>> */
    private static function sorted_catalog(array $items, string $sort): array {
        usort($items, static function ($a, $b) use ($sort) {
            $name = strcasecmp((string) ($a['displayName'] ?? ''), (string) ($b['displayName'] ?? ''));
            if ($sort === 'rating') {
                $diff = self::like_count((string) $b['id']) - self::like_count((string) $a['id']);
                return $diff !== 0 ? $diff : $name;
            }
            if ($sort === 'az') {
                return $name;
            }
            if ($sort === 'issuers') {
                $diff = count(self::issuers_for((string) $b['id'])) - count(self::issuers_for((string) $a['id']));
                return $diff !== 0 ? $diff : $name;
            }
            if ($sort === 'relyingParties') {
                $diff = count(self::relying_parties_for((string) $b['id'])) - count(self::relying_parties_for((string) $a['id']));
                return $diff !== 0 ? $diff : $name;
            }
            if ($sort === 'lastUpdated') {
                $diff = self::updated_ts($b) - self::updated_ts($a);
                return $diff !== 0 ? $diff : $name;
            }
            $band = self::explore_band($a) - self::explore_band($b);
            if ($band !== 0) {
                return $band;
            }
            $score = self::explore_score($a) <=> self::explore_score($b);
            return $score !== 0 ? $score : $name;
        });
        return $items;
    }

    public static function metrics(array $items): array {
        $issuer_ids = array();
        $used_by_rps = 0;
        foreach ($items as $item) {
            $id = (string) $item['id'];
            foreach (self::issuers_for($id) as $issuer) {
                $issuer_ids[ (string) $issuer['id'] ] = true;
            }
            if (self::relying_parties_for($id)) {
                $used_by_rps++;
            }
        }
        return array(
            'total'   => count($items),
            'issuers' => count($issuer_ids),
            'rps'     => $used_by_rps,
            'added'   => count(array_filter($items, array(__CLASS__, 'added_recently'))),
            'updated' => count(array_filter($items, array(__CLASS__, 'updated_recently'))),
            'ts11'    => count(array_filter($items, array(__CLASS__, 'has_ts11_marker'))),
        );
    }

    /**
     * @return array{kinds:array<string,string>,q:string,ids:bool,pageSize:int,items:list<array<string,mixed>>}
     */
    public static function client_index(array $items, array $state): array {
        $base            = $state;
        $base['filters'] = array_fill_keys(array_keys(self::GROUPS), array());
        $kept            = array_values(array_filter($items, static function ($item) use ($base) {
            return self::matches($item, $base);
        }));
        $ranks = array();
        foreach (array_keys(self::SORTS) as $sort) {
            foreach (self::sorted_catalog($kept, $sort) as $pos => $item) {
                $ranks[ (string) $item['id'] ][ $sort ] = $pos;
            }
        }
        $rows = array();
        foreach ($kept as $item) {
            $id     = (string) $item['id'];
            $values = array();
            foreach (array_keys(self::GROUPS) as $group) {
                $values[ $group ] = self::group_values($item, $group);
            }
            $values['_'] = array(
                'id'   => $id,
                'logo' => false,
                'add'  => self::added_recently($item),
                'upd'  => self::updated_recently($item),
                'rank' => $ranks[ $id ],
            );
            $rows[] = $values;
        }
        return array(
            'kinds'    => array_map(static function ($def) {
                return $def['kind'];
            }, self::GROUPS),
            'q'        => $state['q'],
            'ids'      => (bool) $state['ids'],
            'pageSize' => self::PAGE_SIZE,
            'items'    => $rows,
        );
    }


    /**
     * Public TS11 API record, only when an API base is configured: the repo
     * does not document a public host, so none is assumed.
     */
    public static function api_record_url(array $item): string {
        /** Filters the base URL of the public credential API (…/api/public). */
        $base = trim((string) apply_filters('fides_credential_design_api_base', (string) get_option('fides_credential_catalog_public_api_base', self::PUBLIC_API_BASE)));
        $base = Fides_DS_Gallery::http_url($base);
        return $base !== '' ? untrailingslashit($base) . '/credentialtype/' . rawurlencode((string) $item['id']) : '';
    }

    // ---------- Access (mirrors fides-catalog-ui.js) ----------

    /** @return array<string, mixed> */
    private static function edit_access(): array {
        if (class_exists('Fides_Organization_Design') && method_exists('Fides_Organization_Design', 'edit_access')) {
            $access = Fides_Organization_Design::edit_access();
            return is_array($access) ? $access : array();
        }
        return array();
    }

    /** @return list<string> */
    private static function access_ids(string $key): array {
        $ids = self::edit_access()[ $key ] ?? array();
        return is_array($ids) ? array_map('strval', $ids) : array();
    }

    /** catalogListingIsPro(): explicit tier, or a linked Pro account when the tier field is absent. */
    public static function is_pro(array $item): bool {
        $tier = strtolower(trim((string) ($item['catalogTier'] ?? '')));
        if ($tier !== '') {
            return $tier !== 'gratis' && $tier !== 'community';
        }
        $org = trim((string) ($item['orgId'] ?? ''));
        return $org !== '' && in_array($org, self::access_ids('proOrgIds'), true);
    }

    /** userCanEditCatalogItem(editAccess, credential.orgId, credential). */
    public static function can_edit(array $item): bool {
        $access = self::edit_access();
        if (empty($access['isLoggedIn']) && ! is_user_logged_in()) {
            return false;
        }
        if (! empty($access['isAdmin'])) {
            return true;
        }
        $org = trim((string) ($item['orgId'] ?? ''));
        if ($org === '' || ! self::is_pro($item)) {
            return true;
        }
        return in_array($org, self::access_ids('ownedOrgIds'), true);
    }

    /** Update form link for this visitor (buildCredentialEditActionHtml), '' when denied. */
    public static function update_url(array $item): string {
        if (! is_user_logged_in() || ! self::can_edit($item) || ! function_exists('fides_credential_catalog_update_form_url')) {
            return '';
        }
        return add_query_arg('credential', rawurlencode((string) $item['id']), fides_credential_catalog_update_form_url());
    }

    /** Sign-in route for guests, only where signing in alone grants the update form. */
    public static function sign_in_update_url(array $item): string {
        if (is_user_logged_in() || self::is_pro($item) || ! class_exists('Fides_Credential_Catalog_Submission_Forms')) {
            return '';
        }
        return Fides_Credential_Catalog_Submission_Forms::form_login_url();
    }

    /** Sign-in route for guests on Pro listings, addressed to profile managers; grants nothing by itself. */
    public static function manager_sign_in_url(array $item): string {
        if (is_user_logged_in() || ! self::is_pro($item) || ! class_exists('Fides_Credential_Catalog_Submission_Forms')) {
            return '';
        }
        return Fides_Credential_Catalog_Submission_Forms::form_login_url();
    }

    /**
     * Sign-in link for the like control, with the record as return target
     * (ratingsLoginUrl + return_to, as the listing modal).
     */
    public static function like_login_url(string $return_to): string {
        $options = get_option('universal_openid4vp_options', array());
        $login   = is_array($options) && ! empty($options['loginUrl']) ? esc_url_raw((string) $options['loginUrl']) : wp_login_url($return_to);
        return add_query_arg('return_to', rawurlencode($return_to), $login);
    }

    // ---------- Likes ----------

    /**
     * Like counts (and the visitor's own like) for many ids, one batch
     * request per 100 ids through the shared ratings route.
     *
     * @param list<string> $ids
     */
    public static function prime_likes(array $ids): void {
        $ids = array_values(array_diff(array_unique(array_filter($ids)), array_keys(self::$likes)));
        if (! $ids || ! function_exists('rest_do_request')) {
            return;
        }
        foreach (array_chunk($ids, 100) as $chunk) {
            foreach ($chunk as $id) {
                self::$likes[ $id ] = array('count' => 0, 'mine' => false);
            }
            $request = new WP_REST_Request('GET', '/fides-catalog/v1/ratings/batch');
            $request->set_query_params(array('type' => 'credential', 'ids' => implode(',', $chunk)));
            $response = rest_do_request($request);
            if ($response->is_error()) {
                continue;
            }
            $data = $response->get_data();
            foreach (is_array($data['results'] ?? null) ? $data['results'] : array() as $id => $row) {
                if (isset(self::$likes[ $id ]) && is_array($row)) {
                    $likes = isset($row['likes']) ? (int) $row['likes'] : (int) ($row['count'] ?? 0);
                    self::$likes[ $id ] = array('count' => max(0, $likes), 'mine' => (int) ($row['my_like'] ?? 0) > 0 || (int) ($row['my_rating'] ?? 0) > 0);
                }
            }
        }
    }

    /** @return array{count:int, mine:bool} */
    public static function likes(string $id): array {
        self::prime_likes(array($id));
        return self::$likes[ $id ] ?? array('count' => 0, 'mine' => false);
    }

    public static function like_label(int $count): string {
        return $count <= 0 ? 'No likes yet' : ($count === 1 ? '1 like' : $count . ' likes');
    }

    // ---------- Overview bands ----------

    /** Dark "Contribute" band closing the overview (Paper 20.7). */
    public static function contribute_band_html(string $add_url, string $update_url): string {
        $actions = array();
        if ($add_url !== '') {
            $actions[] = array('Add credential type', $add_url);
        }
        if ($update_url !== '') {
            $actions[] = array('Suggest an update', $update_url);
        }
        return Fides_Use_Case_Design::contribute_band(array(
            'id'      => 'fides-credential-contribute-title',
            'class'   => 'fides-credential-contribute',
            'actions' => $actions,
            'text'    => 'Submit a credential type or suggest an update through the forms. Submissions are reviewed before publication.',
            'note'    => 'Catalog data and schemas are available on GitHub. Metadata reflects the information supplied by its sources.',
            'data'    => self::CATALOG_REPOSITORY,
        ));
    }

    /**
     * "About TS11 metadata" for the overview: what the marker checks and how
     * it differs from the API completeness check. Same template id as the
     * detail page, so one Explain pattern opens the shared dialog.
     */
    public static function ts11_overview_template(): string {
        return '<template id="' . esc_attr(self::TS11_TEMPLATE) . '" data-fides-ds-term-title="About TS11 metadata">'
            . '<p>TS11 describes catalogue interfaces and metadata for attestations. A record shows the metadata available from its sources.</p>'
            . self::ts11_marker_rule_html()
            . '</template>';
    }

    /**
     * "Credentials & attestations" (Paper 20.35), opened from the overview
     * and from Credential details through the shared term dialog. It explains
     * the terms only; no record is classified as EAA, QEAA or PID.
     */
    public static function attestations_template(): string {
        return '<template id="' . esc_attr(self::ATTESTATIONS_TEMPLATE) . '" data-fides-ds-term-title="Credentials &amp; attestations">'
            . '<p>Credential is the broad term used in this catalog. European EUDI documentation refers to attestations of attributes. A credential type describes the information and schema; its legal status depends on the issuing service and the applicable requirements.</p>'
            . '<p>EAA: electronic attestation of attributes. QEAA: a qualified EAA, issued by a qualified trust service provider and meeting the applicable requirements. Public-sector attestations from an authentic source form a distinct category. PID is also treated separately.</p>'
            . '<p>TS11 metadata and VC format do not establish qualified status. Where recorded, show eIDAS attestation status for the specific issuing service, with supporting source. Missing information is “Not specified”; it does not mean “non-qualified”.</p>'
            . self::learn_more_html('credential-explain')
            . '<h3 class="fides-ds-dialog__label">Source</h3>'
            . '<p><a href="' . esc_url(self::EIDAS_REGULATION_URL) . '" rel="noopener" target="_blank">Regulation (EU) 2024/1183 · Article 3(44–46), Annex V<span aria-hidden="true"> ↗</span><span class="fides-ds-visually-hidden"> (opens in a new tab)</span></a></p>'
            . '</template>';
    }

    /**
     * Editorial link to a Learn article (shared editorial links, context chosen by the caller).
     * Empty without the shared module, without an entry or when the target page is not published, so the
     * explanation never shows a dead link and nothing is derived from record content.
     */
    public static function learn_more_html(string $context): string {
        if (! class_exists('Fides_DS_Editorial_Links')) {
            return '';
        }
        $link = Fides_DS_Editorial_Links::resolved($context);
        if ($link === null) {
            return '';
        }
        return '<h3 class="fides-ds-dialog__label">Learn more</h3>'
            . '<p><a href="' . esc_url($link['url']) . '" data-fides-learn-link="' . esc_attr($context) . '">' . esc_html($link['label']) . '</a></p>';
    }

    /** Shared explanation of the marker and the API check (overview and detail). */
    public static function ts11_marker_rule_html(): string {
        return '<h3 class="fides-ds-dialog__label">The TS11 metadata marker</h3>'
            . '<p>Shown when a record provides a rulebook, attestationLoS, binding type, a format with a TS11 identifier and a schema URI. The card label, the quick filter and the detail status use this same check.</p>'
            . '<p>A TS11 format code, such as dc+sd-jwt, is only the name TS11 uses for that format. A record can list the code without having the metadata marker. The schema metadata block is shown only when the marker applies. Its schema ID is derived for that case; it is not stored on the record.</p>'
            . '<h3 class="fides-ds-dialog__label">TS11 API</h3>'
            . '<p>The API also reports a semantic version and trusted authorities as missing when they are not provided. A record can carry the marker while the API lists missing fields.</p>'
            . '<p>The marker describes metadata coverage. It does not certify the credential or its issuer.</p>'
            . '<p>High and the other levels refer to ISO/IEC 18045. They are separate from eIDAS assurance levels.</p>'
            . '<p><a href="' . esc_url(self::TS11_SPEC_URL) . '" rel="noopener" target="_blank">TS11 specification<span aria-hidden="true"> ↗</span><span class="fides-ds-visually-hidden"> (opens in a new tab)</span></a></p>';
    }
}
