<?php
/**
 * Public credential create and update forms.
 *
 * @package fides-credential-catalog
 */

if (! defined('ABSPATH')) {
    exit;
}

if (! class_exists('Fides_Credential_Catalog_Submission_Forms')) {
    class Fides_Credential_Catalog_Submission_Forms {
        const VERSION = '1.4.0';

        public static function bootstrap(): void {
            add_action('wp_enqueue_scripts', array(__CLASS__, 'register_assets'));
            add_shortcode('fides_credential_submit_form', array(__CLASS__, 'render_submit_shortcode'));
            add_shortcode('fides_credential_update_form', array(__CLASS__, 'render_update_shortcode'));
        }

        public static function register_assets(): void {
            $base = plugin_dir_path(dirname(__FILE__));
            $url  = plugin_dir_url(dirname(__FILE__));
            $css  = $base . 'assets/credential-form.css';
            $js   = $base . 'assets/credential-form.js';
            wp_register_style('fides-credential-form', $url . 'assets/credential-form.css', array(), file_exists($css) ? (string) filemtime($css) : self::VERSION);
            wp_register_script('fides-credential-form', $url . 'assets/credential-form.js', array(), file_exists($js) ? (string) filemtime($js) : self::VERSION, true);
        }

        public static function render_submit_shortcode($atts = array()): string {
            unset($atts);
            return self::render_form('create');
        }

        public static function render_update_shortcode($atts = array()): string {
            $atts = shortcode_atts(array('credential' => ''), $atts, 'fides_credential_update_form');
            $credential = self::normalize_credential_id((string) $atts['credential']);
            if ($credential === '' && isset($_GET['credential'])) {
                // phpcs:ignore WordPress.Security.NonceVerification.Recommended
                $credential = self::normalize_credential_id((string) wp_unslash($_GET['credential']));
            }
            return self::render_form('update', array('preselectCredentialId' => $credential));
        }

        /**
         * @param string               $mode create|update.
         * @param array<string, mixed> $extra Additional client config.
         */
        private static function render_form($mode, array $extra = array()): string {
            if (! class_exists('Fides_Catalog_Submission_Registry')
                || ! Fides_Catalog_Submission_Registry::exists('credential')) {
                return '<div class="fides-use-case-card"><p>' . esc_html__(
                    'Credential submissions are unavailable (missing submission core or adapter).',
                    'fides-credential-catalog'
                ) . '</p></div>';
            }
            if (! is_user_logged_in()) {
                wp_enqueue_style('fides-credential-form');
                $overview = class_exists('Fides_Credential_Design')
                    ? Fides_Credential_Design::listing_url()
                    : home_url('/fides-design-pilot/credentials/');
                $explorer = class_exists('Fides_DS_Site_Shell')
                    ? Fides_DS_Site_Shell::url('/ecosystem-explorer/')
                    : home_url('/ecosystem-explorer/');
                $title    = $mode === 'update'
                    ? __('Update credential type', 'fides-credential-catalog')
                    : __('Add a credential type', 'fides-credential-catalog');
                $crumbs   = class_exists('Fides_DS_Page_Header')
                    ? Fides_DS_Page_Header::crumbs(array(
                        array('label' => 'Ecosystem Explorer', 'url' => $explorer),
                        array('label' => 'Credential types', 'url' => $overview),
                        array('label' => $title, 'url' => ''),
                    ), 'fides-cx-crumbs fides-cxf-crumbs')
                    : '';
                return '<div class="fides-use-case-card fides-cxf-signin">'
                    . $crumbs
                    . '<h1 class="fides-cxf-intro__title">' . esc_html($title) . '</h1>'
                    . '<p>' . esc_html__('You must be signed in to submit credential catalog changes.', 'fides-credential-catalog') . '</p>'
                    . '<p><a class="fides-credential-form-login-link" href="' . esc_url(self::form_login_url()) . '">' . esc_html__('Sign in to continue', 'fides-credential-catalog') . '</a></p>'
                    . '<p><a class="fides-cxf-cancel" href="' . esc_url($overview) . '">' . esc_html__('Cancel', 'fides-credential-catalog') . '</a></p>'
                    . '</div>';
            }
            $preselect = (string) ($extra['preselectCredentialId'] ?? '');
            if ($mode === 'update' && $preselect !== '' && class_exists('Fides_Catalog_Org_Tier')) {
                $item = class_exists('Fides_Catalog_Submission_Lookups')
                    ? Fides_Catalog_Submission_Lookups::find_item_by_id('credential', $preselect)
                    : null;
                if (! Fides_Catalog_Org_Tier::user_can_edit_item(
                    'credential',
                    $preselect,
                    get_current_user_id(),
                    is_array($item) ? $item : null
                )) {
                    wp_enqueue_style('fides-credential-form');
                    return '<div class="fides-use-case-card"><p>' . esc_html__(
                        'This credential can only be updated by a linked organization owner.',
                        'fides-credential-catalog'
                    ) . '</p></div>';
                }
            }

            wp_enqueue_style('fides-credential-form');
            wp_enqueue_script('fides-credential-form');
            if (wp_style_is('fides-design-system', 'registered')) {
                wp_enqueue_style('fides-design-system');
            }
            $user     = wp_get_current_user();
            $overview = class_exists('Fides_Credential_Design')
                ? Fides_Credential_Design::listing_url()
                : home_url('/fides-design-pilot/credentials/');
            $explorer = class_exists('Fides_DS_Site_Shell')
                ? Fides_DS_Site_Shell::url('/ecosystem-explorer/')
                : home_url('/ecosystem-explorer/');
            $detail_base = class_exists('Fides_Credential_Design')
                ? trailingslashit(Fides_Credential_Design::pilot_detail_base() ?: $overview)
                : trailingslashit(home_url('/fides-design-pilot/credential/'));
            $config = array_merge(
                array(
                    'mode'                      => $mode === 'update' ? 'update' : 'create',
                    'apiBase'                   => esc_url_raw(rest_url('fides-catalog/v1')),
                    'restNonce'                 => wp_create_nonce('wp_rest'),
                    'contactEmail'              => sanitize_email((string) $user->user_email),
                    'preselectCredentialId'     => '',
                    'subjectTypes'              => Fides_Credential_Catalog_Submission_Adapter::SUBJECT_TYPES,
                    'vcFormats'                 => Fides_Credential_Catalog_Submission_Adapter::VC_FORMATS,
                    'nativeIdentifierTypes'     => Fides_Credential_Catalog_Submission_Adapter::NATIVE_IDENTIFIER_TYPES,
                    'schemaTypes'               => Fides_Credential_Catalog_Submission_Adapter::SCHEMA_TYPES,
                    'attestationLoS'            => Fides_Credential_Catalog_Submission_Adapter::ATTESTATION_LOS,
                    'bindingTypes'              => Fides_Credential_Catalog_Submission_Adapter::BINDING_TYPES,
                    'frameworkTypes'            => Fides_Credential_Catalog_Submission_Adapter::FRAMEWORK_TYPES,
                    'sectors'                   => Fides_Credential_Catalog_Submission_Adapter::SECTORS,
                    'ecosystems'                => Fides_Credential_Catalog_Submission_Adapter::ECOSYSTEMS,
                    'themes'                    => Fides_Credential_Catalog_Submission_Adapter::THEMES,
                    'categories'                => Fides_Credential_Catalog_Submission_Adapter::CATEGORIES,
                    'explorerUrl'               => esc_url_raw($explorer),
                    'overviewUrl'               => esc_url_raw($overview),
                    'listingUrlBase'            => esc_url_raw($detail_base),
                    'backHref'                  => esc_url_raw($overview),
                    'pageTitle'                 => $mode === 'update'
                        ? __('Update credential type', 'fides-credential-catalog')
                        : __('Add a credential type', 'fides-credential-catalog'),
                    'pageLead'                  => $mode === 'update'
                        ? __('Suggest an update to an existing credential type. Help keep information about organizations and services that issue verifiable credentials accurate and up to date. Every change is reviewed before publication.', 'fides-credential-catalog')
                        : __('Add a verifiable credential type. Your submission helps the community discover who issues trusted credentials and how they can be used across digital wallet ecosystems. Every submission is reviewed before publication.', 'fides-credential-catalog'),
                    'schemaNotes'               => self::schema_notes(),
                ),
                $extra
            );
            wp_add_inline_script(
                'fides-credential-form',
                'window.FIDES_CREDENTIAL_FORM_CONFIG = ' . wp_json_encode($config) . ';',
                'before'
            );
            $id = $mode === 'update' ? 'fides-credential-update-form-root' : 'fides-credential-submit-form-root';
            return '<div id="' . esc_attr($id) . '" class="fides-credential-submission-root fides-cxf fides-cxf--' . esc_attr($mode === 'update' ? 'update' : 'create') . '"></div>';
        }

        public static function form_login_url(): string {
            $uri  = isset($_SERVER['REQUEST_URI']) ? wp_unslash($_SERVER['REQUEST_URI']) : '';
            $host = isset($_SERVER['HTTP_HOST']) ? sanitize_text_field(wp_unslash($_SERVER['HTTP_HOST'])) : '';
            $current = $host !== '' ? ((is_ssl() ? 'https://' : 'http://') . $host . $uri) : home_url('/');
            $options = get_option('universal_openid4vp_options', array());
            if (is_array($options) && ! empty($options['loginUrl'])) {
                return esc_url_raw(add_query_arg('return_to', $current, (string) $options['loginUrl']));
            }
            return wp_login_url($current);
        }

        /**
         * Detail text that comes from the schema file when no authored short description is stored.
         * Shown on the update form so the field is not mistaken for a blank listing. Not submitted.
         *
         * @return array<string, string>
         */
        private static function schema_notes(): array {
            if (! class_exists('Fides_Credential_Design')) {
                return array();
            }
            $notes = array();
            foreach (Fides_Credential_Design::items() as $item) {
                $short  = trim((string) ($item['shortDescription'] ?? ''));
                $schema = trim((string) ($item['schemaDescription'] ?? ''));
                if ($short === '' && $schema !== '' && ! empty($item['id'])) {
                    $notes[ (string) $item['id'] ] = $schema;
                }
            }
            return $notes;
        }

        private static function normalize_credential_id($raw): string {
            $id = sanitize_text_field(trim((string) $raw));
            return $id !== '' && preg_match(Fides_Credential_Catalog_Submission_Adapter::ID_PATTERN, $id) ? $id : '';
        }
    }
}
