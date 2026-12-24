<?php
/**
 * [fides_credential_detail] — server-rendered credential type (fides-cx detail).
 *
 * No hero logo, letter tile or media carousel. Header shows one VCT, docType or type identifier.
 * Sections: Overview, Use cases, Learn more, then Attributes (left) and
 * Formats & schemas (right on a wide screen), Issuers, Relying parties,
 * Trust & governance, Schema metadata, tags.
 *
 * @package fides-credential-catalog
 */

if (! defined('ABSPATH')) {
    exit;
}

final class Fides_Credential_Detail_Page {

    private const ICON_EDIT  = '<svg aria-hidden="true" focusable="false" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 20h9"/><path d="M16.5 3.5a2.1 2.1 0 0 1 3 3L7 19l-4 1 1-4z"/></svg>';
    private const ICON_SHARE = '<svg aria-hidden="true" focusable="false" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="18" cy="5" r="3"/><circle cx="6" cy="12" r="3"/><circle cx="18" cy="19" r="3"/><line x1="8.59" x2="15.42" y1="13.51" y2="17.49"/><line x1="15.41" x2="8.59" y1="6.51" y2="10.49"/></svg>';
    private const ICON_LINKEDIN = '<svg aria-hidden="true" focusable="false" width="16" height="16" viewBox="0 0 24 24" fill="currentColor"><path d="M20.45 20.45h-3.55v-5.57c0-1.33-.03-3.04-1.85-3.04-1.85 0-2.13 1.45-2.13 2.94v5.67H9.36V9h3.41v1.56h.05c.47-.9 1.63-1.85 3.36-1.85 3.59 0 4.26 2.36 4.26 5.43v6.31zM5.34 7.43a2.06 2.06 0 1 1 0-4.12 2.06 2.06 0 1 1 0 4.12zM7.11 20.45H3.56V9h3.55v11.45zM22.23 0H1.77C.79 0 0 .77 0 1.73v20.54C0 23.23.79 24 1.77 24h20.46c.98 0 1.77-.77 1.77-1.73V1.73C24 .77 23.21 0 22.23 0z"/></svg>';
    private const ICON_LINK = '<svg aria-hidden="true" focusable="false" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M10 13a5 5 0 0 0 7.54.54l3-3a5 5 0 0 0-7.07-7.07l-1.72 1.71"/><path d="M14 11a5 5 0 0 0-7.54-.54l-3 3a5 5 0 0 0 7.07 7.07l1.71-1.71"/></svg>';
    private const ATTR_PREVIEW = 8;
    private const REL_PREVIEW  = 4;

    public static function bootstrap(): void {
        add_shortcode('fides_credential_detail', array(__CLASS__, 'shortcode'));
    }

    /** @param array<string, string>|string $atts */
    public static function shortcode($atts = array()): string {
        $atts = shortcode_atts(
            array(
                'id'                  => '',
                'listing_url'         => '',
                'use_case_detail_url' => '',
            ),
            is_array($atts) ? $atts : array(),
            'fides_credential_detail'
        );
        if (! Fides_Credential_Design::available()) {
            return '';
        }
        Fides_Credential_Design::enqueue();
        if (has_action('fides_assistant_enqueue_headless') !== false) {
            do_action('fides_assistant_enqueue_headless');
        }

        $listing = trim((string) $atts['listing_url']);
        if ($listing === '') {
            $listing = Fides_Credential_Design::listing_url();
        } elseif ($listing[0] === '/' && strpos($listing, '//') !== 0) {
            $listing = home_url($listing);
        }
        $item = Fides_Credential_Design::find(Fides_Credential_Design::requested_id((string) $atts['id']));
        if ($item === null) {
            return '<div class="fides-ds fides-cx fides-cx-detail"><div class="fides-ds-page fides-cx-state fides-cx-state--missing">'
                . '<p class="fides-ds-kicker">Credential type</p>'
                . '<h1 class="fides-ds-heading-2 fides-ssr-detail__name">This credential type is not in the current FIDES catalog.</h1>'
                . '<p><a class="fides-ds-action-link" href="' . esc_url($listing) . '"><span aria-hidden="true">←</span> <span>All credential types</span></a></p>'
                . '</div></div>';
        }
        return self::render($item, $listing, trim((string) $atts['use_case_detail_url']));
    }

    /** @param array<string, mixed> $item */
    public static function render(array $item, string $listing_url, string $use_case_base = ''): string {
        if (class_exists('Fides_DS_Glossary')) {
            Fides_DS_Glossary::reset();
        }
        $id          = (string) $item['id'];
        $name        = (string) $item['displayName'];
        $authority   = Fides_Credential_Design::authority_name($item);
        $org_url     = Fides_Credential_Design::organization_url($item);
        $description = self::paragraphs(Fides_Credential_Design::description($item));
        $formats     = Fides_Credential_Design::formats($item);
        $tree        = Fides_Credential_Design::attribute_tree($item);
        $attr_total  = Fides_Credential_Design::attribute_count($item);
        $use_cases   = Fides_Credential_Design::use_cases_for($id);
        $issuers     = Fides_Credential_Design::issuers_for($id);
        $rps         = Fides_Credential_Design::relying_parties_for($id);
        $marker      = Fides_Credential_Design::has_ts11_marker($item);
        $ts11        = Fides_Credential_Design::ts11($item);
        $updated     = Fides_Credential_Design::updated_date($item);
        $page_url   = Fides_Credential_Design::detail_url($id);
        $update_url = Fides_Credential_Design::update_url($item);
        $likes    = Fides_Credential_Design::likes($id);
        $explorer = class_exists('Fides_DS_Site_Shell') ? Fides_DS_Site_Shell::url('/ecosystem-explorer/') : home_url('/ecosystem-explorer/');
        $rulebook = $ts11['rulebook'];

        // On a wide screen attributes sit left and formats sit right, so the page nav follows that order.
        $sections = array(
            'overview'        => Fides_Credential_Design::translated('Overview'),
            'use-cases'       => Fides_Credential_Design::translated('Use cases'),
            'attributes'      => Fides_Credential_Design::translated('Attributes'),
            'formats'         => Fides_Credential_Design::translated('Formats & schemas'),
            'issuers'         => Fides_Credential_Design::translated('Issuers'),
            'relying-parties' => Fides_Credential_Design::translated('Relying parties'),
            'wallets'         => Fides_Credential_Design::translated('Personal wallets'),
            'trust'           => Fides_Credential_Design::translated('Trust & governance'),
        );
        if ($marker) {
            $sections['schema-meta'] = Fides_Credential_Design::translated('Schema metadata');
        }

        ob_start();
        ?>
<div class="fides-ds fides-cx fides-cx-detail fides-cx-credential-detail" data-credential-id="<?php echo esc_attr($id); ?>"<?php echo Fides_Credential_Design::analytics_attrs($item); // phpcs:ignore WordPress.Security.EscapeOutput ?>>
  <div class="fides-ds-page fides-cx__page">
    <?php
    echo class_exists('Fides_DS_Detail_Top') ? Fides_DS_Detail_Top::render(array( // phpcs:ignore WordPress.Security.EscapeOutput
        'back_url'     => $listing_url,
        'back_label'   => 'Back',
        'back_attrs'   => array('data-fides-ds-back' => 'credential', 'data-fides-ds-back-id' => $id),
        'crumbs'       => array(array('Ecosystem Explorer', $explorer), array('Credential types', $listing_url), array($name, '')),
        'page_header'  => true,
        'return_label' => 'Back to results',
    )) : '';
    ?>

    <header class="fides-cx-hero fides-cx-hero--no-media">
      <div class="fides-cx-hero__identity">
        <h1 class="fides-cx-hero__title fides-ssr-detail__name"><?php echo esc_html($name); ?></h1>
        <?php if ($authority !== '') : ?>
          <p class="fides-cx-hero__provider"><?php
            if ($org_url !== '') {
                echo '<a class="fides-cx-hero__org" href="' . esc_url($org_url) . '">' . esc_html($authority) . '</a>';
            } else {
                echo esc_html($authority);
            }
          ?></p>
        <?php endif; ?>
        <?php echo self::hero_identifiers_html($item); // phpcs:ignore WordPress.Security.EscapeOutput ?>
        <?php if ($marker) : ?>
          <p class="fides-cx-hero__meta"><span class="fides-ds-status fides-credential-ts11-status">TS11 metadata</span></p>
        <?php endif; ?>
      </div>
    </header>

    <div class="fides-cx-actionsrow">
      <?php if ($rulebook !== '') : ?>
        <a class="fides-cx-btn fides-cx-btn--primary" href="<?php echo esc_url($rulebook); ?>" rel="noopener" target="_blank"><span>View rulebook</span> <span aria-hidden="true">↗</span><span class="fides-ds-visually-hidden"> (opens in a new tab)</span></a>
      <?php endif; ?>
      <?php if ($update_url !== '') : ?>
        <a class="fides-cx-btn fides-cx-btn--outline fides-cx-edit" href="<?php echo esc_url($update_url); ?>" data-cx-edit><?php echo self::ICON_EDIT; // phpcs:ignore WordPress.Security.EscapeOutput ?><span>Edit</span><span class="fides-ds-visually-hidden"> this listing</span></a>
      <?php endif; ?>
      <div class="fides-cx-actionsrow__end">
        <?php if (has_action('fides_assistant_enqueue_headless') !== false) : ?>
          <button type="button" class="fides-cx-btn fides-cx-btn--primary fides-cx-ask" data-cx-ask-fides="record" data-cx-ask-prefill="<?php echo esc_attr(sprintf(Fides_Credential_Design::translated('What is %s and which formats and attributes does it define?'), $name)); ?>" data-cx-ask-placeholder="<?php echo esc_attr(Fides_Credential_Design::translated('Ask anything about credentials…')); ?>"><span>Ask FIDES</span></button>
        <?php endif; ?>
        <?php echo self::likes_html($id, $likes, $page_url); // phpcs:ignore WordPress.Security.EscapeOutput ?>
        <?php echo self::share_html($page_url); // phpcs:ignore WordPress.Security.EscapeOutput ?>
      </div>
    </div>

    <nav class="fides-cx-tabs" aria-label="On this page" data-cx-tabs>
      <ul>
        <?php $first = true; foreach ($sections as $anchor => $label) : ?>
          <li><a href="#<?php echo esc_attr($anchor); ?>"<?php echo $first ? ' aria-current="true"' : ''; ?>><?php echo esc_html($label); ?></a></li>
        <?php $first = false; endforeach; ?>
      </ul>
    </nav>

    <div class="fides-cx-detail__body">
      <section class="fides-cx-section" id="overview" aria-labelledby="overview-title">
        <h2 class="fides-cx-h2" id="overview-title"><?php echo esc_html(Fides_Credential_Design::translated('Overview')); ?></h2>
        <div class="fides-cx-about fides-credential-overview">
          <div class="fides-cx-about__text">
            <?php if ($description) : ?>
              <div class="fides-cx-desc fides-cx-desc--full" data-cx-desc>
                <div class="fides-cx-desc__body fides-ds-prose" id="fides-cx-desc-body"><?php echo self::paragraphs_html($description); // phpcs:ignore WordPress.Security.EscapeOutput ?></div>
                <button type="button" class="fides-cx-desc__toggle" aria-controls="fides-cx-desc-body" aria-expanded="false" data-cx-desc-toggle hidden><span data-cx-desc-more>Show more</span><span data-cx-desc-less hidden>Show less</span></button>
              </div>
            <?php else : ?>
              <p class="fides-cx-muted">No description provided yet.</p>
            <?php endif; ?>
          </div>
          <?php echo self::credential_details_panel($item, $authority, $org_url); // phpcs:ignore WordPress.Security.EscapeOutput ?>
        </div>
      </section>

      <?php echo self::relation_section( // phpcs:ignore WordPress.Security.EscapeOutput
          'use-cases',
          Fides_Credential_Design::translated('Use cases'),
          $use_cases,
          static function ($uc) use ($use_case_base) {
              return self::map_use_case($uc, $use_case_base);
          },
          'No use cases have been linked to this credential type yet.',
          true
      ); ?>

      <aside class="fides-cx-learn fides-cx-learn--inline fides-credential-learn" aria-labelledby="fides-cx-learn-title">
        <h3 class="fides-cx-learn__title" id="fides-cx-learn-title"><?php echo esc_html(Fides_Credential_Design::translated('Learn more')); ?></h3>
        <ul class="fides-cx-learn__list">
          <?php foreach (Fides_Credential_Design::learn_links() as $link) : ?>
            <li><a class="fides-cx-learn__link" href="<?php echo esc_url($link[1]); ?>"><?php echo esc_html($link[0]); ?></a></li>
          <?php endforeach; ?>
        </ul>
      </aside>

      <div class="fides-credential-split">
      <section class="fides-cx-section" id="attributes" aria-labelledby="attributes-title">
        <h2 class="fides-cx-h2" id="attributes-title"><?php echo esc_html(Fides_Credential_Design::translated('Attributes')); ?></h2>
        <?php echo self::attributes_html($tree, $attr_total); // phpcs:ignore WordPress.Security.EscapeOutput ?>
      </section>

      <section class="fides-cx-section" id="formats" aria-labelledby="formats-title">
        <h2 class="fides-cx-h2" id="formats-title"><?php echo esc_html(Fides_Credential_Design::translated('Formats & schemas')); ?></h2>
        <?php echo self::formats_html($item, $formats); // phpcs:ignore WordPress.Security.EscapeOutput ?>
      </section>
      </div>

      <?php echo self::relation_section( // phpcs:ignore WordPress.Security.EscapeOutput
          'issuers',
          Fides_Credential_Design::translated('Issuers'),
          $issuers,
          static function ($issuer) {
              $iname = trim((string) ($issuer['displayName'] ?? '')) ?: (string) $issuer['id'];
              $org   = trim((string) ($issuer['organization']['name'] ?? ''));
              $env   = Fides_Credential_Design::issuer_environment($issuer);
              $meta  = $org;
              if ($env !== '') {
                  $meta = $meta !== '' ? $meta . ' · ' . $env : $env;
              }
              $org_logo = is_array($issuer['organization'] ?? null) ? (string) ($issuer['organization']['logo'] ?? '') : '';
              return array(
                  'name'  => $iname,
                  'url'   => Fides_Credential_Design::issuer_url((string) $issuer['id']),
                  'meta'  => $meta,
                  'image' => self::relation_image((string) ($issuer['logoUri'] ?? ''), $org_logo),
              );
          },
          'No issuers have been linked to this credential type yet.',
          true
      ); ?>

      <?php echo self::relation_section( // phpcs:ignore WordPress.Security.EscapeOutput
          'relying-parties',
          Fides_Credential_Design::translated('Relying parties'),
          $rps,
          static function ($rp) {
              $rname = trim((string) ($rp['name'] ?? '')) ?: (string) $rp['id'];
              $prov  = trim((string) ($rp['provider']['name'] ?? ''));
              $st    = Fides_Credential_Design::rp_status($rp);
              $meta  = $prov;
              if ($st !== '') {
                  $meta = $meta !== '' ? $meta . ' · ' . $st : $st;
              }
              $provider_logo = is_array($rp['provider'] ?? null) ? (string) ($rp['provider']['logo'] ?? '') : '';
              return array(
                  'name'  => $rname,
                  'url'   => Fides_Credential_Design::rp_url((string) $rp['id']),
                  'meta'  => $meta,
                  'image' => self::relation_image((string) ($rp['logo'] ?? ''), $provider_logo),
              );
          },
          'No relying parties have been linked to this credential type yet.',
          true
      ); ?>

      <?php echo self::relation_section( // phpcs:ignore WordPress.Security.EscapeOutput
          'wallets',
          Fides_Credential_Design::translated('Personal wallets'),
          Fides_Credential_Design::wallets_for($id),
          static function ($wallet) {
              return array(
                  'name'  => (string) $wallet['name'],
                  'url'   => Fides_Credential_Design::wallet_url((string) $wallet['id']),
                  'meta'  => $wallet['via'] ? Fides_Credential_Design::translated('Named by') . ' ' . implode(', ', $wallet['via']) : '',
                  'image' => '',
              );
          },
          'No personal wallets have been linked to this credential type yet.'
      ); ?>

      <section class="fides-cx-section" id="trust" aria-labelledby="trust-title">
        <h2 class="fides-cx-h2" id="trust-title"><?php echo esc_html(Fides_Credential_Design::translated('Trust & governance')); ?></h2>
        <?php echo self::trust_html($item, $ts11); // phpcs:ignore WordPress.Security.EscapeOutput ?>
      </section>

      <?php if ($marker) : ?>
      <section class="fides-cx-section" id="schema-meta" aria-labelledby="schema-meta-title">
        <h2 class="fides-cx-h2" id="schema-meta-title"><span class="fides-cx-termhead"><span><?php echo esc_html(Fides_Credential_Design::translated('Schema metadata')); ?></span><?php echo self::info_button(Fides_Credential_Design::TS11_TEMPLATE, 'About TS11 metadata'); // phpcs:ignore WordPress.Security.EscapeOutput ?></span></h2>
        <?php echo self::schema_meta_html($ts11); // phpcs:ignore WordPress.Security.EscapeOutput ?>
      </section>
      <?php endif; ?>
      <?php echo self::tags_html($item); // phpcs:ignore WordPress.Security.EscapeOutput ?>
      <?php if ($updated !== '') : ?>
        <p class="fides-cx-updated"><span><?php echo esc_html(Fides_Credential_Design::translated('Last updated')); ?></span> <time datetime="<?php echo esc_attr(gmdate('Y-m-d', Fides_Credential_Design::updated_ts($item))); ?>" data-no-translation><?php echo esc_html($updated); ?></time></p>
      <?php endif; ?>
    </div>
  </div>
  <?php if ($marker) { echo self::ts11_template($item, $ts11); } // phpcs:ignore WordPress.Security.EscapeOutput ?>
  <?php echo Fides_Credential_Design::attestations_template(); // phpcs:ignore WordPress.Security.EscapeOutput ?>
  <?php echo class_exists('Fides_DS_Glossary') ? Fides_DS_Glossary::templates() : ''; // phpcs:ignore WordPress.Security.EscapeOutput ?>
</div>
        <?php
        return (string) ob_get_clean();
    }

    private static function credential_details_panel(array $item, string $authority, string $org_url): string {
        $rows = array();
        if ($authority !== '') {
            $rows[ self::term('Authority', 'authority') ] = $org_url !== ''
                ? '<a href="' . esc_url($org_url) . '">' . esc_html($authority) . '</a>'
                : esc_html($authority);
        }
        $subject = trim((string) ($item['subjectType'] ?? ''));
        if ($subject !== '') {
            $rows[ self::term('Subject type', 'subjectType') ] = Fides_Credential_Design::term_html($subject, $subject);
        }
        $version = trim((string) ($item['version'] ?? ''));
        if ($version !== '') {
            $rows['Version'] = esc_html($version);
        }
        // Paper Credential details: Sectors / Ecosystems / Themes as ·-joined values.
        $taxonomy = array(
            'sectors'    => array('Sectors', 'sector'),
            'ecosystems' => array('Ecosystems', 'ecosystem'),
            'themes'     => array('Themes', 'credentialTheme'),
        );
        foreach ($taxonomy as $field => $meta) {
            $pairs = Fides_Credential_Design::taxonomy_pairs($item, $field);
            if (! $pairs) {
                continue;
            }
            $values = array();
            foreach ($pairs as $pair) {
                $values[] = Fides_Credential_Design::term_html($pair['code'], $pair['label']);
            }
            $rows[ self::term($meta[0], $meta[1]) ] = implode(' · ', $values);
        }

        $html = '<div class="fides-cx-spec fides-credential-details-panel"><h3 class="fides-cx-spec__title">Credential details</h3><dl class="fides-cx-spec__rows">';
        foreach ($rows as $label => $value) {
            $dt    = strpos((string) $label, '<') === 0 ? (string) $label : esc_html((string) $label);
            $html .= '<div class="fides-cx-spec__row"><dt>' . $dt . '</dt><dd>' . $value . '</dd></div>';
        }
        return $html . '</dl></div>';
    }

    /**
     * One VCT, docType or type identifier. The catalog id stays out of the header.
     *
     * @param array<string, mixed> $item
     */
    private static function hero_identifiers_html(array $item): string {
        $identifier = Fides_Credential_Design::primary_identifier($item);
        if ($identifier === null) {
            return '';
        }
        return '<p class="fides-cx-hero__ids"><span class="fides-cx-hero__id">'
            . '<code data-no-translation data-cx-copyable>' . esc_html($identifier['value']) . '</code></span></p>';
    }

    /** First usable http(s) image URL, otherwise an empty string. */
    private static function relation_image(string ...$candidates): string {
        foreach ($candidates as $candidate) {
            $url = class_exists('Fides_DS_Gallery') ? Fides_DS_Gallery::http_url($candidate) : trim($candidate);
            if ($url !== '') {
                return $url;
            }
        }
        return '';
    }

    private static function likes_html(string $id, array $likes, string $page_url): string {
        $n     = (int) ($likes['count'] ?? 0);
        $count = '<span class="fides-cx-likes__count"><span aria-hidden="true" data-cx-like-star>☆</span> <span data-no-translation data-cx-like-count>'
            . esc_html((string) $n) . '</span> <span data-cx-like-word>' . ($n === 1 ? 'like' : 'likes') . '</span></span>';
        $html  = '<div class="fides-cx-likes" data-cx-like="' . esc_attr($id) . '" data-cx-like-type="credential">';
        if (is_user_logged_in()) {
            $mine = ! empty($likes['mine']);
            $html .= '<button type="button" class="fides-cx-like" aria-pressed="' . ($mine ? 'true' : 'false') . '" data-cx-like-toggle'
                . ' data-api="' . esc_url(rest_url('fides-catalog/v1/')) . '" data-nonce="' . esc_attr(wp_create_nonce('wp_rest')) . '">'
                . $count . '<span class="fides-ds-visually-hidden"> Like this credential type</span></button>';
        } else {
            $html .= $count . '<a class="fides-cx-likes__note" href="' . esc_url(Fides_Credential_Design::like_login_url($page_url)) . '">Sign in to like</a>';
        }
        $html .= '<template data-cx-like-parts><span data-part="one">like</span><span data-part="many">likes</span>'
            . '<span data-part="error">Your like could not be saved. Please try again.</span></template>'
            . '<p class="fides-cx-likes__status fides-ds-visually-hidden" role="status" data-cx-like-status></p></div>';
        return $html;
    }

    private static function share_html(string $page_url): string {
        $shared = add_query_arg(array('utm_source' => 'linkedin', 'utm_medium' => 'social', 'utm_campaign' => 'credential-catalog'), $page_url);
        $li     = 'https://www.linkedin.com/sharing/share-offsite/?url=' . rawurlencode($shared);
        return '<div class="fides-cx-share" data-cx-share>'
            . '<button type="button" class="fides-cx-btn fides-cx-btn--ghost fides-cx-share__toggle" data-cx-share-toggle aria-expanded="false" aria-haspopup="true">' . self::ICON_SHARE . '<span class="fides-ds-visually-hidden">Share</span></button>'
            . '<div class="fides-cx-share__menu" hidden data-cx-share-menu>'
            . '<a class="fides-cx-share__item" href="' . esc_url($li) . '" rel="noopener" target="_blank">' . self::ICON_LINKEDIN . '<span>LinkedIn</span></a>'
            . '<button type="button" class="fides-cx-share__item" data-cx-copy-link data-url="' . esc_attr($page_url) . '">' . self::ICON_LINK . '<span>Copy link</span></button>'
            . '</div></div>';
    }

    /** Quiet tags line at the bottom of the record. */
    private static function tags_html(array $item): string {
        $tags = array_values(array_unique(array_filter(array_map(static function ($tag) {
            return is_string($tag) ? trim($tag) : '';
        }, (array) ($item['tags'] ?? array())), 'strlen')));
        if (! $tags) {
            return '';
        }
        return '<div class="fides-cx-meta"><p><strong>Tags:</strong> <span data-no-translation>'
            . esc_html(implode(' · ', $tags)) . '</span></p></div>';
    }

    /**
     * @param array<string, mixed> $uc
     * @return array{name:string,url:string,meta:string,image:string}
     */
    private static function map_use_case(array $uc, string $use_case_base): array {
        $title = trim((string) ($uc['title'] ?? '')) ?: (string) $uc['id'];
        $url   = Fides_Credential_Design::use_case_url((string) $uc['id'], $use_case_base);
        $image = '';
        if (class_exists('Fides_DS_Gallery')) {
            $image = Fides_DS_Gallery::http_url((string) ($uc['imageUrl'] ?? ''));
            if ($image === '' && ! empty($uc['imageUrls']) && is_array($uc['imageUrls'])) {
                foreach ($uc['imageUrls'] as $candidate) {
                    $image = Fides_DS_Gallery::http_url((string) $candidate);
                    if ($image !== '') {
                        break;
                    }
                }
            }
        }
        return array(
            'name'  => $title,
            'url'   => $url,
            'meta'  => trim((string) ($uc['organizationName'] ?? '')),
            'image' => $image,
        );
    }

    /**
     * Relation cards in the same fides-cx-wallets / fides-relation-card pattern as wallet & connector.
     *
     * @param list<array<string, mixed>> $items
     * @param callable $map
     */
    private static function relation_section(
        string $id,
        string $title,
        array $items,
        callable $map,
        string $empty,
        bool $media = false
    ): string {
        $count = count($items);
        if ($count === 0) {
            return '<section class="fides-cx-section" id="' . esc_attr($id) . '" aria-labelledby="' . esc_attr($id) . '-title">'
                . '<h2 class="fides-cx-h2" id="' . esc_attr($id) . '-title">' . esc_html($title) . '</h2>'
                . '<p class="fides-cx-wallets-empty">' . esc_html($empty) . '</p></section>';
        }

        $html  = '<section class="fides-cx-section" id="' . esc_attr($id) . '" aria-labelledby="' . esc_attr($id) . '-title">'
            . '<h2 class="fides-cx-h2 fides-cx-h2--sub" id="' . esc_attr($id) . '-title"><span>' . esc_html($title) . '</span>'
            . ' <span aria-hidden="true">·</span> <span data-no-translation>' . esc_html((string) $count) . '</span></h2>';

        $rows = array_map($map, $items);
        $html .= '<ul class="fides-cx-wallets" data-cx-wallets>';
        foreach ($rows as $row) {
            $html .= '<li>' . self::relation_card($row, $media) . '</li>';
        }
        $html .= '</ul>';
        if ($count > 2) {
            $html .= '<button type="button" class="fides-cx-wallets-more" data-cx-wallets-more hidden aria-expanded="false">'
                . '<span data-cx-wallets-more-label>' . esc_html(Fides_Credential_Design::translated('View all')) . '&nbsp;<span data-no-translation>' . esc_html((string) $count) . '</span>&nbsp;'
                . esc_html(function_exists('mb_strtolower') ? mb_strtolower($title) : strtolower($title)) . '&nbsp;<span aria-hidden="true">→</span></span>'
                . '<span data-cx-wallets-less-label hidden>' . esc_html(Fides_Credential_Design::translated('View less')) . '</span></button>';
        }
        return $html . '</section>';
    }

    /** @param array{name:string,url:string,meta:string,image:string} $row */
    private static function relation_card(array $row, bool $media): string {
        $initial = $row['name'] !== '' ? mb_strtoupper(mb_substr($row['name'], 0, 1)) : '?';
        if ($media && $row['image'] !== '') {
            $mark = '<img src="' . esc_url($row['image']) . '" alt="" loading="lazy" decoding="async" data-cx-logo>'
                . '<span class="fides-cx-logo-fallback" aria-hidden="true" hidden>' . esc_html($initial) . '</span>';
            $logo_class = 'fides-cx-wallet__logo fides-cx-wallet__logo--media';
        } else {
            $mark       = '<span class="fides-cx-logo-fallback" aria-hidden="true">' . esc_html($initial) . '</span>';
            $logo_class = 'fides-cx-wallet__logo';
        }
        $inner = '<span class="' . esc_attr($logo_class) . '">' . $mark . '</span>'
            . '<span class="fides-cx-wallet__text"><span class="fides-cx-wallet__name fides-relation-card__title">' . esc_html($row['name']) . '</span>'
            . ($row['meta'] !== '' ? '<span class="fides-cx-wallet__provider">' . esc_html($row['meta']) . '</span>' : '')
            . '</span><span class="fides-cx-wallet__arrow fides-relation-card__arrow" aria-hidden="true">→</span>';
        if ($row['url'] !== '') {
            return '<a class="fides-cx-wallet fides-relation-card" href="' . esc_url($row['url']) . '">' . $inner . '</a>';
        }
        return '<span class="fides-cx-wallet fides-relation-card fides-relation-card--plain">' . $inner . '</span>';
    }

    /** @param list<array<string, mixed>> $formats */
    private static function formats_html(array $item, array $formats): string {
        if (! $formats) {
            return '<p class="fides-cx-muted">No formats or schemas provided yet.</p>';
        }
        $html = '<div class="fides-cx-specs fides-credential-formats-cx">';
        foreach ($formats as $format) {
            $html .= '<article class="fides-cx-spec fides-credential-format-panel">'
                . '<h3 class="fides-cx-spec__title">' . self::term((string) $format['label'], (string) $format['code']) . '</h3>'
                . '<dl class="fides-cx-spec__rows">';
            $identifier = trim((string) ($format['identifier'] ?? ''));
            if ($identifier !== '') {
                $id_label = trim((string) ($format['identifier_label'] ?? '')) ?: 'Identifier';
                $html .= '<div class="fides-cx-spec__row"><dt>' . esc_html($id_label) . '</dt><dd><code data-no-translation data-cx-copyable>' . esc_html($identifier) . '</code></dd></div>';
            }
            if ($format['ts11'] !== '') {
                $html .= '<div class="fides-cx-spec__row"><dt>TS11 format code</dt><dd><code data-no-translation>' . esc_html($format['ts11']) . '</code></dd></div>';
            }
            $schema_links = array();
            foreach ($format['schemas'] as $schema) {
                $endpoint = Fides_Credential_Design::is_metadata_endpoint($schema['uri'], $schema['type']);
                $link_txt = $endpoint
                    ? 'View metadata'
                    : sprintf('View %s schema', $format['label']);
                $schema_links[] = self::external_link($schema['uri'], $link_txt);
            }
            if ($schema_links) {
                $html .= '<div class="fides-cx-spec__row fides-credential-format-panel__schema"><dt>Schema</dt><dd>'
                    . implode('', $schema_links) . '</dd></div>';
            } else {
                $html .= '<div class="fides-cx-spec__row"><dt>Schema</dt><dd><span class="fides-cx-muted">Not provided</span></dd></div>';
            }
            $html .= '</dl></article>';
        }

        $legacy = class_exists('Fides_DS_Gallery') ? Fides_DS_Gallery::http_url((string) ($item['schemaUrl'] ?? '')) : '';
        $seen   = array();
        foreach ($formats as $format) {
            foreach ($format['schemas'] as $schema) {
                $seen[ $schema['uri'] ] = true;
            }
        }
        if ($legacy !== '' && empty($seen[ $legacy ])) {
            $html .= '<article class="fides-cx-spec fides-credential-format-panel">'
                . '<h3 class="fides-cx-spec__title">Credential schema</h3>'
                . '<dl class="fides-cx-spec__rows"><div class="fides-cx-spec__row"><dt>Schema</dt><dd>'
                . self::external_link($legacy, Fides_Credential_Design::schema_link_label($legacy, (string) ($item['schemaType'] ?? '')))
                . '</dd></div></dl></article>';
        }
        return $html . '</div>';
    }

    /** @param list<array<string, mixed>> $tree */
    private static function attributes_html(array $tree, int $total): string {
        if ($total === 0) {
            return '<p class="fides-cx-muted">No attributes listed yet.</p>';
        }

        $rows = array();
        $walk = static function (array $nodes, int $depth) use (&$walk, &$rows): void {
            foreach ($nodes as $node) {
                $rows[] = array('node' => $node, 'depth' => $depth);
                if (! empty($node['children'])) {
                    $walk($node['children'], $depth + 1);
                }
            }
        };
        $walk($tree, 0);

        $html = '<div class="fides-cx-spec fides-credential-attrs-panel">'
            . '<h3 class="fides-credential-attrs__title">Credential attributes <span aria-hidden="true">·</span> <span data-no-translation>' . esc_html((string) $total) . '</span></h3>'
            . '<div class="fides-credential-attrs__wrap">'
            . '<table class="fides-credential-attrs" id="attributes-list">'
            . '<caption class="fides-ds-visually-hidden">Credential attributes, ' . esc_html((string) $total) . '</caption>'
            . '<colgroup><col class="fides-credential-attrs__name"><col class="fides-credential-attrs__type"><col class="fides-credential-attrs__req"><col class="fides-credential-attrs__desc"></colgroup>'
            . '<thead><tr>'
            . '<th scope="col">Field name</th>'
            . '<th scope="col">Type</th>'
            . '<th scope="col">Required</th>'
            . '<th scope="col">Description</th>'
            . '</tr></thead><tbody>';

        foreach ($rows as $index => $row) {
            $node   = $row['node'];
            $hidden = $index >= self::ATTR_PREVIEW ? ' hidden data-cx-attr-more' : '';
            $pad    = $row['depth'] > 0 ? ' style="--attr-depth:' . (int) $row['depth'] . '"' : '';
            if ($node['required'] === true) {
                $req = 'Yes';
            } elseif ($node['required'] === false) {
                $req = 'Optional';
            } else {
                $req = 'Unknown';
            }
            $type = $node['type'] !== ''
                ? '<span data-no-translation>' . esc_html($node['type']) . '</span>'
                : '<span aria-hidden="true">—</span><span class="fides-ds-visually-hidden">Not stated</span>';
            $desc = $node['description'] !== ''
                ? '<span class="fides-credential-attr__desc-text" data-cx-attr-desc>' . esc_html($node['description']) . '</span>'
                    . '<button type="button" class="fides-credential-attr__desc-toggle" data-cx-attr-desc-toggle aria-expanded="false" hidden>Show more</button>'
                : '<span aria-hidden="true">—</span><span class="fides-ds-visually-hidden">No description</span>';
            $html .= '<tr' . $hidden . '>'
                . '<th scope="row"' . $pad . '><span data-no-translation data-cx-copyable title="' . esc_attr((string) $node['path']) . '">' . esc_html($node['name']) . '</span></th>'
                . '<td class="fides-credential-attr__type">' . $type . '</td>'
                . '<td class="fides-credential-attr__req">' . $req . '</td>'
                . '<td class="fides-credential-attr__desc">' . $desc . '</td>'
                . '</tr>';
        }
        $html .= '</tbody></table></div>';
        if (count($rows) > self::ATTR_PREVIEW) {
            $html .= '<button type="button" class="fides-cx-wallets-more fides-credential-attrs__more" data-cx-attrs-toggle aria-expanded="false" aria-controls="attributes-list">'
                . '<span data-cx-attrs-more-label>' . esc_html(Fides_Credential_Design::translated('View all')) . '&nbsp;<span data-no-translation>' . esc_html((string) $total) . '</span>&nbsp;'
                . esc_html(Fides_Credential_Design::translated('attributes')) . '&nbsp;<span aria-hidden="true">→</span></span>'
                . '<span data-cx-attrs-less-label hidden>' . esc_html(Fides_Credential_Design::translated('View less')) . '</span></button>';
        }
        return $html . '</div>';
    }

    private static function trust_html(array $item, array $ts11): string {
        $trusted_rows = array();
        $trusted      = $ts11['trusted'];
        if ($trusted['resolved'] || $trusted['unresolved']) {
            foreach ($trusted['resolved'] as $authority) {
                $scheme = trim((string) ($authority['schemeId'] ?? ''));
                $fw     = (string) ($authority['frameworkType'] ?? '');
                $reg    = (string) ($authority['registryId'] ?? '');
                $trusted_rows[] = array(
                    'framework' => $fw !== '' ? $fw : '—',
                    'registry'  => $scheme !== '' && Fides_Credential_Design::scheme_url($scheme) !== ''
                        ? '<a href="' . esc_url(Fides_Credential_Design::scheme_url($scheme)) . '">' . esc_html($reg !== '' ? $reg : $scheme) . '</a>'
                        : esc_html($reg !== '' ? $reg : '—'),
                );
            }
            foreach ($trusted['unresolved'] as $authority) {
                $trusted_rows[] = array(
                    'framework' => '—',
                    'registry'  => '<code data-no-translation>' . esc_html((string) ($authority['registryId'] ?? '')) . '</code>',
                );
            }
        }

        $binding_rows = array();
        if ($ts11['binding'] !== '') {
            $binding_rows['Holder binding'] = esc_html(Fides_Credential_Design::binding_label($ts11['binding']));
        }
        if ($ts11['los'] !== '') {
            $binding_rows['Attestation level of security'] = esc_html(Fides_Credential_Design::los_label($ts11['los']));
        }

        $extends = array();
        foreach ((array) ($item['extends'] ?? array()) as $ref) {
            if (! is_array($ref)) {
                continue;
            }
            $ref_id = trim((string) ($ref['id'] ?? ''));
            $label  = trim((string) ($ref['displayName'] ?? '')) ?: $ref_id;
            if ($ref_id === '') {
                continue;
            }
            $extends[] = Fides_Credential_Design::find($ref_id) !== null
                ? '<a href="' . esc_url(Fides_Credential_Design::detail_url($ref_id)) . '">' . esc_html($label) . '</a>'
                : esc_html($label);
        }
        if (count($extends) === 1) {
            $binding_rows['Extends'] = $extends[0];
        } elseif (count($extends) > 1) {
            foreach ($extends as $i => $link) {
                $binding_rows[ 'Extends · ' . ($i + 1) ] = $link;
            }
        }

        $vocab_i = 0;
        foreach ((array) ($item['vocabularies'] ?? array()) as $vocab) {
            if (! is_array($vocab)) {
                continue;
            }
            $vname = trim((string) ($vocab['name'] ?? ''));
            $vurl  = class_exists('Fides_DS_Gallery') ? Fides_DS_Gallery::http_url((string) ($vocab['url'] ?? '')) : '';
            if ($vname === '') {
                continue;
            }
            $vocab_i++;
            $key = $vocab_i === 1 ? 'Vocabulary' : 'Vocabulary · ' . $vocab_i;
            $binding_rows[ $key ] = $vurl !== '' ? self::external_link($vurl, $vname) : esc_html($vname);
        }

        if (! $trusted_rows && ! $binding_rows) {
            return '<p class="fides-cx-wallets-empty">No trust or governance fields recorded for this credential type.</p>';
        }

        $html = '<div class="fides-cx-specs fides-credential-trust">';

        $html .= '<div class="fides-cx-spec"><h3 class="fides-cx-spec__title">Trusted authorities</h3>';
        if ($trusted_rows) {
            $html .= '<dl class="fides-cx-spec__rows">';
            foreach ($trusted_rows as $i => $row) {
                $html .= '<div class="fides-cx-spec__row"><dt>Trust framework' . ($i > 0 ? ' · ' . ($i + 1) : '') . '</dt><dd>' . esc_html($row['framework']) . '</dd></div>';
                $html .= '<div class="fides-cx-spec__row"><dt>Trust registry' . ($i > 0 ? ' · ' . ($i + 1) : '') . '</dt><dd>' . $row['registry'] . '</dd></div>';
            }
            $html .= '</dl>';
        } else {
            $html .= '<p class="fides-cx-muted">Not provided</p>';
        }
        $html .= '</div>';

        $html .= '<div class="fides-cx-spec"><h3 class="fides-cx-spec__title">Binding &amp; governance</h3>';
        if ($binding_rows) {
            $html .= '<dl class="fides-cx-spec__rows">';
            foreach ($binding_rows as $label => $value) {
                $html .= '<div class="fides-cx-spec__row"><dt>' . esc_html($label) . '</dt><dd>' . $value . '</dd></div>';
            }
            $html .= '</dl>';
            if ($ts11['los'] !== '') {
                $html .= '<p class="fides-ds-meta fides-credential-los-note">Attestation level of security values follow ISO/IEC 18045 attack potential. They are not eIDAS assurance levels.</p>';
            }
        } else {
            $html .= '<p class="fides-cx-muted">Not provided</p>';
        }
        $html .= '</div>';

        return $html . '</div>';
    }

    private static function schema_meta_html(array $ts11): string {
        $rows = array();
        if ($ts11['id'] !== '') {
            $rows['TS11 schema ID'] = '<code data-no-translation data-cx-copyable>' . esc_html($ts11['id']) . '</code>';
        }
        if ($ts11['version'] !== '') {
            $rows['Version'] = esc_html($ts11['version']);
        } elseif ($ts11['source_version'] !== '') {
            $rows['Version'] = esc_html($ts11['source_version']);
        }
        if ($ts11['supported_formats']) {
            $rows['Supported formats'] = '<code data-no-translation>' . esc_html(implode(' · ', $ts11['supported_formats'])) . '</code>';
        }
        if (! $rows) {
            return '<p class="fides-cx-wallets-empty">No schema metadata recorded for this credential type.</p>';
        }

        $html = '<div class="fides-cx-spec fides-credential-schema-meta"><dl class="fides-cx-spec__rows">';
        foreach ($rows as $label => $value) {
            $html .= '<div class="fides-cx-spec__row"><dt>' . esc_html($label) . '</dt><dd>' . $value . '</dd></div>';
        }
        return $html . '</dl></div>';
    }

    /** Field label with an (i) when the vocabulary has a definition for this key. */
    private static function term(string $label, string $key): string {
        if (! class_exists('Fides_DS_Glossary')) {
            return esc_html($label);
        }
        $entry = Fides_Credential_Design::vocabulary_entry_for($key);
        $info  = self::info_html($label, $key, $entry);
        return $info === '' ? esc_html($label) : '<span class="fides-cx-termhead"><span>' . esc_html($label) . '</span>' . $info . '</span>';
    }

    /** The small (i) button alone. Empty when the entry has no description. */
    private static function info_html(string $label, string $key, array $entry): string {
        if (! $entry || strpos(Fides_DS_Glossary::term($label, $key, $entry), '<button') !== 0) {
            return '';
        }
        $name = 'Definition of ' . (strlen($label) > 1 && ctype_upper($label[1]) ? $label : lcfirst($label));
        return self::info_button(Fides_DS_Glossary::template_id($key), $name);
    }

    /** The (i) that opens the shared glossary dialog for a template id. */
    public static function info_button(string $template_id, string $name): string {
        return '<button type="button" class="fides-cx-info" data-fides-ds-term="' . esc_attr($template_id) . '" aria-haspopup="dialog" aria-label="' . esc_attr($name) . '">'
            . '<svg viewBox="0 0 16 16" width="14" height="14" aria-hidden="true" focusable="false"><circle cx="8" cy="8" r="6.5" fill="none" stroke="currentColor" stroke-width="1.3"/><path d="M8 7v4.2M8 4.6v.1" stroke="currentColor" stroke-width="1.5" stroke-linecap="round"/></svg></button>';
    }

    private static function ts11_template(array $item, array $ts11): string {
        return '<template id="' . esc_attr(Fides_Credential_Design::TS11_TEMPLATE) . '" data-fides-ds-term-title="About TS11 metadata">'
            . '<p>TS11 describes catalogue interfaces and metadata for attestations. This record exposes the metadata available from its sources.</p>'
            . Fides_Credential_Design::ts11_marker_rule_html()
            . '</template>';
    }

    private static function external_link(string $url, string $text): string {
        return '<a href="' . esc_url($url) . '" rel="noopener" target="_blank">'
            . esc_html($text) . '<span aria-hidden="true"> ↗</span><span class="fides-ds-visually-hidden"> (opens in a new tab)</span></a>';
    }

    /** @return list<string> */
    private static function paragraphs(string $text): array {
        $text = trim(str_replace("\r\n", "\n", $text));
        return $text === '' ? array() : array_values(array_filter(array_map('trim', preg_split('/\n\s*\n/', $text))));
    }

    /** @param list<string> $paragraphs */
    private static function paragraphs_html(array $paragraphs): string {
        $html = '';
        foreach ($paragraphs as $paragraph) {
            $html .= '<p>' . nl2br(esc_html($paragraph), false) . '</p>';
        }
        return $html;
    }
}
