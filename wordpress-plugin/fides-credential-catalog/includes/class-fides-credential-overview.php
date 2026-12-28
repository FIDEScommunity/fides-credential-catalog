<?php
/**
 * Server-rendered credential type overview for the design pilot (fides-cx sidebar pattern).
 *
 * Desktop (1024px and wider): intro with Learn more / Add / Update, then one results panel with the filter sidebar
 * on the left and search, sort, view toggle, active chips, KPIs, cards or list rows and pagination on the right.
 * Below 1024px: the sidebar becomes a full-screen filter panel with draft choices; sorting opens a "Sort by" sheet.
 *
 * Credentials have no product image: cards and list rows use name, authority, credential ID and usage counts only.
 *
 * @package fides-credential-catalog
 */

if (! defined('ABSPATH')) {
    exit;
}

final class Fides_Credential_Overview {

    private const ICON_SEARCH  = '<svg aria-hidden="true" focusable="false" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="11" cy="11" r="8"/><path d="m21 21-4.3-4.3"/></svg>';
    private const ICON_CHEVRON = '<svg aria-hidden="true" focusable="false" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="m6 9 6 6 6-6"/></svg>';
    private const ICON_RIGHT   = '<svg aria-hidden="true" focusable="false" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="m9 18 6-6-6-6"/></svg>';
    private const ICON_X       = '<svg aria-hidden="true" focusable="false" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M18 6 6 18"/><path d="m6 6 12 12"/></svg>';
    private const ICON_GRID    = '<svg aria-hidden="true" focusable="false" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="3" width="7" height="7"/><rect x="14" y="3" width="7" height="7"/><rect x="14" y="14" width="7" height="7"/><rect x="3" y="14" width="7" height="7"/></svg>';
    private const ICON_LIST    = '<svg aria-hidden="true" focusable="false" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M8 6h13M8 12h13M8 18h13M3 6h.01M3 12h.01M3 18h.01"/></svg>';
    private const ICON_CHECK   = '<svg aria-hidden="true" focusable="false" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="M20 6 9 17l-5-5"/></svg>';

    /**
     * @param array<string, string> $atts title, intro, add_url, update_url, content
     */
    public static function render(array $atts): string {
        $items = Fides_Credential_Design::items();
        $state = Fides_Credential_Design::requested_state();
        $base  = self::base_url();
        $title = trim((string) ($atts['title'] ?? '')) ?: 'Credential types';
        $intro = trim((string) ($atts['intro'] ?? ''));
        $body  = trim((string) ($atts['content'] ?? ''));
        $add_attr = trim((string) ($atts['add_url'] ?? ''));
        $upd_attr = trim((string) ($atts['update_url'] ?? ''));
        $add   = $add_attr !== '' ? Fides_Credential_Design::form_url(self::local($add_attr)) : Fides_Credential_Design::submit_url();
        $upd   = $upd_attr !== '' ? Fides_Credential_Design::form_url(self::local($upd_attr)) : Fides_Credential_Design::update_form_url();
        $orgs  = Fides_Credential_Design::organization_catalog_url();
        if (class_exists('Fides_Catalog_Closing')) {
            Fides_Catalog_Closing::register('credential-types', array(
                'title'       => 'Add or update a listing',
                'about_title' => 'About this catalog',
            ));
            $closing_actions = array();
            if ($add !== '') {
                $closing_actions[] = array('url' => $add, 'label' => 'Add a credential type', 'form' => '1');
            }
            if ($upd !== '') {
                $closing_actions[] = array('url' => $upd, 'label' => 'Update a credential type', 'form' => '1');
            }
            if ($orgs !== '') {
                $closing_actions[] = array('url' => $orgs, 'label' => 'Organizations catalog');
            }
            Fides_Catalog_Closing::set_actions('credential-types', $closing_actions);
        }
        $learn_attr = trim((string) ($atts['learn_url'] ?? ''));
        // The old topics page is no longer the Learn destination for this catalog.
        if ($learn_attr !== '' && preg_match('#/topics/credentials/?$#', $learn_attr)) {
            $learn_attr = '';
        }
        $learn = $learn_attr !== '' ? self::local($learn_attr) : Fides_Credential_Design::learn_url();

        Fides_Credential_Design::prime_likes(array_map(static function ($item) {
            return (string) $item['id'];
        }, $items));

        $filtered    = Fides_Credential_Design::sort_items(Fides_Credential_Design::filter_items($items, $state), $state);
        $total       = count($filtered);
        $pages       = max(1, (int) ceil($total / Fides_Credential_Design::PAGE_SIZE));
        $page        = min($state['page'], $pages);
        $visible     = array_slice($filtered, ($page - 1) * Fides_Credential_Design::PAGE_SIZE, Fides_Credential_Design::PAGE_SIZE);
        $facets      = Fides_Credential_Design::facets($items, $state);
        $active      = Fides_Credential_Design::active_count($state);
        $chips       = self::chips($base, $state);
        $metrics     = Fides_Credential_Design::metrics($filtered);
        $clear_state = Fides_Credential_Design::default_state();
        $clear_state['q']    = $state['q'];
        $clear_state['sort'] = $state['sort'];
        $clear_state['view'] = $state['view'];
        $clear_url   = Fides_Credential_Design::url_for($base, $clear_state);
        $ask_fides   = has_action('fides_assistant_enqueue_headless') !== false;
        $explorer    = class_exists('Fides_DS_Site_Shell') ? Fides_DS_Site_Shell::url('/ecosystem-explorer/') : home_url('/ecosystem-explorer/');
        $index       = Fides_Credential_Design::client_index($items, $state);
        $tiers       = Fides_Credential_Design::tier_ui_enabled();

        ob_start();
        ?>
<div class="fides-ds fides-cx fides-cx-overview fides-cx-credentials-overview" data-cx-overview>
  <div class="fides-ds-page fides-cx__page">
    <?php
    echo class_exists('Fides_DS_Page_Header') ? Fides_DS_Page_Header::crumbs(array( // phpcs:ignore WordPress.Security.EscapeOutput
        array('label' => 'Ecosystem Explorer', 'url' => $explorer),
        array('label' => $title, 'url' => ''),
    ), 'fides-cx-crumbs') : '';
    ?>

    <header class="fides-cx-intro">
      <h1 class="fides-cx-title"><?php echo esc_html($title); ?></h1>
      <div class="fides-cx-intro__row">
      <div class="fides-cx-intro__text">
        <div class="fides-cx-intro__full fides-cx-wide-only">
          <?php if ($body !== '') : ?>
            <?php echo wp_kses_post(wpautop(do_shortcode(shortcode_unautop($body)))); ?>
          <?php else : ?>
          <p>The Credential Catalog lists credential types used with digital wallets: what information they carry, which formats and schemas they use, who defines them, and where they appear with issuers and relying parties.</p>
          <p>Use this catalog to compare credential types and find the ones that fit your use case.</p>
          <?php endif; ?>
          <?php if ($tiers) : ?>
          <details class="fides-cx-tiers">
            <summary><span>What is the difference between Community and Official Listings?</span><?php echo self::ICON_CHEVRON; // phpcs:ignore WordPress.Security.EscapeOutput ?></summary>
            <p>Official listings are managed by the provider through a linked FIDES account. Only the provider can update them.</p>
            <p>Community listings are contributed by the community. Anyone with a FIDES Community account can suggest an update, and every submission is reviewed before publication.</p>
          </details>
          <?php endif; ?>
        </div>
        <?php if ($intro !== '') : ?>
          <p class="fides-cx-intro__lead fides-cx-narrow-only"><?php echo esc_html($intro); ?></p>
        <?php else : ?>
          <p class="fides-cx-intro__lead fides-cx-narrow-only">Browse credential types used with digital wallets, including formats, schemas and where they are issued or accepted.</p>
        <?php endif; ?>
        <?php if ($learn !== '') : ?>
          <a class="fides-cx-intro__more fides-cx-narrow-only" href="<?php echo esc_url($learn); ?>"><span>Learn more</span><span class="fides-ds-visually-hidden"> about credentials</span><?php echo self::ICON_RIGHT; // phpcs:ignore WordPress.Security.EscapeOutput ?></a>
        <?php endif; ?>
      </div>
      <div class="fides-cx-intro__actions fides-cx-wide-only">
        <?php if ($learn !== '') : ?>
          <a class="fides-cx-btn fides-cx-btn--outline fides-cx-learn-link" href="<?php echo esc_url($learn); ?>"><span>Learn more</span><span class="fides-ds-visually-hidden"> about credentials</span> <span aria-hidden="true">→</span></a>
        <?php endif; ?>
        <?php if ($add !== '') : ?>
          <a class="fides-cx-btn fides-cx-btn--outline" href="<?php echo esc_url($add); ?>"><span>Add</span><span class="fides-ds-visually-hidden"> a credential type</span> <span aria-hidden="true">→</span></a>
        <?php endif; ?>
        <?php if ($upd !== '') : ?>
          <a class="fides-cx-btn fides-cx-btn--outline" href="<?php echo esc_url($upd); ?>"><span>Update</span><span class="fides-ds-visually-hidden"> a credential type</span> <span aria-hidden="true">→</span></a>
        <?php endif; ?>
      </div>
      </div>
    </header>

    <?php if (! $items) : ?>
      <div class="fides-cx-state fides-cx-state--error" role="status">
        <h2 class="fides-cx-state__title">The credential catalog could not be loaded right now.</h2>
        <p>Please try again in a few minutes. The catalog data is also available on <a href="<?php echo esc_url(Fides_Credential_Design::CATALOG_REPOSITORY); ?>">GitHub</a>.</p>
      </div>
    <?php else : ?>
    <form class="fides-cx-panel" method="get" action="<?php echo esc_url($base); ?>" data-cx-form>
      <button type="submit" class="fides-ds-visually-hidden" tabindex="-1">Search</button>
      <input type="hidden" name="view" value="<?php echo esc_attr($state['view']); ?>" data-cx-view-input<?php echo $state['view'] === 'list' ? '' : ' disabled'; ?>>
      <?php if ($state['ids']) : ?>
        <input type="hidden" name="credentials" data-cx-ids value="<?php echo esc_attr(implode(',', $state['ids'])); ?>">
      <?php endif; ?>

      <aside class="fides-cx-filters" id="fides-cx-filters" aria-labelledby="fides-cx-filters-title" data-cx-filters>
        <div class="fides-cx-filters__head">
          <h2 class="fides-cx-filters__title" id="fides-cx-filters-title"><span>Filters</span></h2>
          <span class="fides-cx-badge" data-cx-active-badge<?php echo $active > 0 ? '' : ' hidden'; ?>><span data-no-translation><?php echo esc_html((string) $active); ?></span><span class="fides-ds-visually-hidden"> active</span></span>
          <a class="fides-cx-clear fides-cx-wide-only" href="<?php echo esc_url($clear_url); ?>" data-cx-clear<?php echo $active > 0 ? '' : ' hidden'; ?>><span aria-hidden="true">×</span> <span>Clear</span><span class="fides-ds-visually-hidden"> filters</span></a>
          <button type="button" class="fides-cx-filters__close fides-cx-narrow-only" data-cx-close aria-label="Close filters"><?php echo self::ICON_X; // phpcs:ignore WordPress.Security.EscapeOutput ?></button>
        </div>
        <div class="fides-cx-filters__body" data-cx-filters-body>
          <?php echo self::quick_filters_html($facets, $state); // phpcs:ignore WordPress.Security.EscapeOutput ?>
          <?php echo self::groups_html($facets, $state); // phpcs:ignore WordPress.Security.EscapeOutput ?>
        </div>
        <div class="fides-cx-filters__foot fides-cx-narrow-only">
          <button type="button" class="fides-cx-btn fides-cx-btn--outline" data-cx-clear-draft>Clear all</button>
          <button type="submit" class="fides-cx-btn fides-cx-btn--primary" data-cx-apply>
            <span>Show</span> <span data-cx-draft-count data-no-translation><?php echo esc_html((string) $total); ?></span>
            <span data-cx-word-one<?php echo $total === 1 ? '' : ' hidden'; ?>>result</span><span data-cx-word-many<?php echo $total === 1 ? ' hidden' : ''; ?>>results</span>
          </button>
        </div>
        <noscript><button type="submit" class="fides-cx-btn fides-cx-btn--primary fides-cx-noscript-apply">Apply filters</button></noscript>
      </aside>

      <div class="fides-cx-results">
        <div class="fides-cx-controls">
        <div class="fides-cx-toolbar">
          <div class="fides-cx-search" role="search">
            <label class="fides-ds-visually-hidden" for="fides-cx-search-input">Search credential types</label>
            <span class="fides-cx-search__icon"><?php echo self::ICON_SEARCH; // phpcs:ignore WordPress.Security.EscapeOutput ?></span>
            <input id="fides-cx-search-input" class="fides-cx-search__input" type="search" name="q" value="<?php echo esc_attr($state['q']); ?>" placeholder="Search credential types" autocomplete="off">
          </div>
          <?php if ($ask_fides) : ?>
            <span class="fides-cx-or fides-cx-wide-only" aria-hidden="true">or</span>
            <button class="fides-cx-btn fides-cx-btn--primary fides-cx-toolbar__ask" id="fides-ask-fides-trigger" type="button" data-cx-ask-fides="search" data-cx-ask-placeholder="<?php echo esc_attr(Fides_Credential_Design::translated('Ask anything about credentials…')); ?>">Ask FIDES</button>
          <?php endif; ?>
          <label class="fides-cx-sort fides-cx-wide-only" for="fides-cx-sort-select">
            <span>Sort by:</span>
            <select id="fides-cx-sort-select" name="sort" data-cx-sort>
              <?php foreach (Fides_Credential_Design::SORTS as $value => $label) : ?>
                <option value="<?php echo esc_attr($value); ?>"<?php selected($state['sort'], $value); ?>><?php echo esc_html($label); ?></option>
              <?php endforeach; ?>
            </select>
          </label>
          <div class="fides-cx-views fides-cx-wide-only" role="group" aria-label="View">
            <button type="button" class="fides-cx-view" data-cx-view="grid" aria-pressed="<?php echo $state['view'] === 'grid' ? 'true' : 'false'; ?>"><?php echo self::ICON_GRID; // phpcs:ignore WordPress.Security.EscapeOutput ?><span class="fides-ds-visually-hidden">Card view</span></button>
            <button type="button" class="fides-cx-view" data-cx-view="list" aria-pressed="<?php echo $state['view'] === 'list' ? 'true' : 'false'; ?>"><?php echo self::ICON_LIST; // phpcs:ignore WordPress.Security.EscapeOutput ?><span class="fides-ds-visually-hidden">List view</span></button>
          </div>
        </div>

        <div class="fides-cx-mobilebar fides-cx-narrow-only">
          <button type="button" class="fides-cx-mobilebar__filters" data-cx-open aria-controls="fides-cx-filters" aria-expanded="false" aria-haspopup="dialog">
            <span>Filters</span>
            <span data-cx-swap="mobile-active" data-no-dynamic-translation><?php if ($active > 0) : ?><span aria-hidden="true">·</span> <span data-no-translation><?php echo esc_html((string) $active); ?></span><span class="fides-ds-visually-hidden"> active</span><?php endif; ?></span>
            <?php echo self::ICON_CHEVRON; // phpcs:ignore WordPress.Security.EscapeOutput ?>
          </button>
          <button type="button" class="fides-cx-mobilebar__sort" data-cx-sort-open aria-controls="fides-cx-sort-sheet" aria-expanded="false" aria-haspopup="dialog">
            <span class="fides-ds-visually-hidden">Sort by: </span><span data-cx-swap="mobile-sort" data-no-dynamic-translation><?php echo esc_html(Fides_Credential_Design::SORTS[ $state['sort'] ]); ?></span><?php echo self::ICON_CHEVRON; // phpcs:ignore WordPress.Security.EscapeOutput ?>
          </button>
        </div>

          <ul class="fides-cx-chips" aria-label="Active filters" data-cx-swap="chips" data-no-dynamic-translation<?php echo $chips ? '' : ' hidden'; ?>>
            <?php foreach ($chips as $chip) : ?>
              <li><a class="fides-cx-chip" href="<?php echo esc_url($chip['href']); ?>" data-cx-chip="<?php echo esc_attr($chip['key']); ?>"><span><?php echo $chip['html']; // phpcs:ignore WordPress.Security.EscapeOutput ?></span><span aria-hidden="true" class="fides-cx-chip__x">×</span><span class="fides-ds-visually-hidden"> (remove filter)</span></a></li>
            <?php endforeach; ?>
          </ul>

        <h2 class="fides-cx-count" id="fides-cx-count" tabindex="-1" data-cx-count data-cx-swap="count" data-no-dynamic-translation>
          <span data-no-translation><?php echo esc_html((string) $total); ?></span> <span><?php echo $total === 1 ? 'credential type' : 'credential types'; ?></span>
        </h2>
        </div>

        <div class="fides-cx-kpiblock fides-cx-wide-only">
        <ul class="fides-cx-kpis" data-cx-swap="kpis" data-no-dynamic-translation>
          <li><span class="fides-cx-kpis__value" data-no-translation data-cx-kpi="total"><?php echo esc_html((string) $metrics['total']); ?></span><span class="fides-cx-kpis__label">Credential types</span></li>
          <li><span class="fides-cx-kpis__value" data-no-translation data-cx-kpi="issuers"><?php echo esc_html((string) $metrics['issuers']); ?></span><span class="fides-cx-kpis__label">Issuers</span></li>
          <li><span class="fides-cx-kpis__value" data-no-translation data-cx-kpi="rps"><?php echo esc_html((string) $metrics['rps']); ?></span><span class="fides-cx-kpis__label">Used by relying parties</span></li>
          <?php if ($metrics['updated'] > 0) : ?>
            <li><span class="fides-cx-kpis__value" data-no-translation data-cx-kpi="updated"><?php echo esc_html((string) $metrics['updated']); ?></span><span class="fides-cx-kpis__label">Updated in the last 30 days</span></li>
          <?php elseif ($metrics['added'] > 0) : ?>
            <li><span class="fides-cx-kpis__value" data-no-translation data-cx-kpi="added"><?php echo esc_html((string) $metrics['added']); ?></span><span class="fides-cx-kpis__label">Added in the last 30 days</span></li>
          <?php endif; ?>
        </ul>
        </div>

        <div class="fides-cx-list" data-cx-swap="list" data-no-dynamic-translation>
        <?php if ($visible) : ?>
          <ul class="fides-cx-cards fides-cx-cards--no-media<?php echo $state['view'] === 'list' ? ' fides-cx-cards--list' : ''; ?>" data-cx-results>
            <?php if ($state['view'] === 'list') : ?>
              <li class="fides-cx-cards__head" aria-hidden="true"><span>Name</span><span>Identifier</span><span>Authority</span></li>
            <?php endif; ?>
            <?php foreach ($visible as $item) : ?>
              <li><?php echo self::card($item); // phpcs:ignore WordPress.Security.EscapeOutput ?></li>
            <?php endforeach; ?>
          </ul>
          <div class="fides-cx-pager">
            <p class="fides-cx-range"><span>Showing</span> <span data-no-translation><?php echo esc_html(((($page - 1) * Fides_Credential_Design::PAGE_SIZE) + 1) . '–' . (($page - 1) * Fides_Credential_Design::PAGE_SIZE + count($visible))); ?></span> <span>of</span> <span data-no-translation><?php echo esc_html((string) $total); ?></span></p>
            <?php echo self::pagination($base, $state, $page, $pages); // phpcs:ignore WordPress.Security.EscapeOutput ?>
          </div>
        <?php else : ?>
          <div class="fides-cx-state" role="status">
            <h3 class="fides-cx-state__title">No credential types match your search and filters.</h3>
            <p>Try another search term or remove a filter.</p>
            <?php if ($active > 0 || $state['q'] !== '') : ?>
              <?php
              $reset = Fides_Credential_Design::default_state();
              $reset['sort'] = $state['sort'];
              $reset['view'] = $state['view'];
              ?>
              <p><a class="fides-cx-btn fides-cx-btn--outline" href="<?php echo esc_url(Fides_Credential_Design::url_for($base, $reset)); ?>" data-cx-reset>Clear search and filters</a></p>
            <?php endif; ?>
          </div>
        <?php endif; ?>
        </div>
      </div>
    </form>

    <div class="fides-cx-sheet" id="fides-cx-sort-sheet" role="dialog" aria-modal="true" aria-labelledby="fides-cx-sort-title" hidden data-cx-sort-sheet>
      <div class="fides-cx-sheet__panel">
        <div class="fides-cx-sheet__head">
          <h2 class="fides-cx-sheet__title" id="fides-cx-sort-title">Sort by</h2>
          <button type="button" class="fides-cx-filters__close" data-cx-sort-close aria-label="Close sort options"><?php echo self::ICON_X; // phpcs:ignore WordPress.Security.EscapeOutput ?></button>
        </div>
        <ul class="fides-cx-sheet__options" data-cx-swap="sheet" data-no-dynamic-translation>
          <?php foreach (Fides_Credential_Design::SORTS as $value => $label) : ?>
            <?php
            $sorted         = $state;
            $sorted['sort'] = $value;
            $sorted['page'] = 1;
            $current        = $state['sort'] === $value;
            ?>
            <li><a data-cx-sort-option="<?php echo esc_attr($value); ?>" class="fides-cx-sheet__option<?php echo $current ? ' is-current' : ''; ?>" href="<?php echo esc_url(Fides_Credential_Design::url_for($base, $sorted)); ?>"<?php echo $current ? ' aria-current="true"' : ''; ?>><span><?php echo esc_html($label); ?></span><?php echo $current ? self::ICON_CHECK : ''; // phpcs:ignore WordPress.Security.EscapeOutput ?></a></li>
          <?php endforeach; ?>
        </ul>
      </div>
    </div>
    <?php endif; ?>

    <?php echo self::learn_block(); // phpcs:ignore WordPress.Security.EscapeOutput ?>

    <?php if (($add !== '' || $upd !== '') && ! (class_exists('Fides_Catalog_Closing') && Fides_Catalog_Closing::replaces('contribute', 'credential-types'))) : ?>
      <section class="fides-cx-contribute" aria-labelledby="fides-cx-contribute-title">
        <h2 class="fides-cx-contribute__title" id="fides-cx-contribute-title">Add or update a listing</h2>
        <p>The FIDES Credential Catalog aims to provide a clear and up-to-date overview of verifiable credential types. While FIDES Labs BV does not assume responsibility or liability for the completeness, accuracy, or timeliness of the information presented, we have made a best effort to compile a correct and representative overview. The data in this catalog is aggregated from publicly available sources, as well as information published by authorities themselves. Schema owner and authorities can manage and publish their credential types and schema information via a public <a href="<?php echo esc_url(Fides_Credential_Design::CATALOG_REPOSITORY . '/blob/main/README.md'); ?>">GitHub repository</a> or through service endpoints referenced in their DID documents. The FIDES catalog aggregates and presents this data. If a schema owner or authority is not yet able to manage a DID document, they may submit a JSON file directly to the credential catalog GitHub repository.</p>
        <p>Missing a credential type? Let us know at <a href="mailto:catalog@fides.community">catalog@fides.community</a>.</p>
        <p>You can submit a credential type or suggest changes to an existing listing. You need a FIDES Community account. Submissions are reviewed before publication.</p>
        <?php if ($add !== '' || $upd !== '') : ?><p class="fides-cx-contribute__note fides-cx-narrow-only">To add or update a listing, please use a desktop or laptop.</p><?php endif; ?>
        <div class="fides-cx-contribute__actions">
          <?php if ($add !== '') : ?><a class="fides-cx-btn fides-cx-btn--outline fides-cx-wide-only" href="<?php echo esc_url($add); ?>"><span>Add a credential type</span> <span aria-hidden="true">→</span></a><?php endif; ?>
          <?php if ($upd !== '') : ?><a class="fides-cx-btn fides-cx-btn--outline fides-cx-wide-only" href="<?php echo esc_url($upd); ?>"><span>Update a credential type</span> <span aria-hidden="true">→</span></a><?php endif; ?>
          <?php if ($orgs !== '') : ?><a class="fides-cx-btn fides-cx-btn--outline" href="<?php echo esc_url($orgs); ?>"><span>Organizations catalog</span> <span aria-hidden="true">→</span></a><?php endif; ?>
        </div>
      </section>
    <?php endif; ?>

    <p class="fides-ds-visually-hidden" aria-live="polite" data-cx-live></p>
    <span hidden data-cx-text-results>results</span><span hidden data-cx-text-result>result</span><span hidden data-cx-text-filters-applied>Filters applied.</span>
    <?php if ($items) : ?>
    <script type="application/json" data-cx-index data-cx-swap="index" data-no-dynamic-translation><?php echo wp_json_encode($index); // phpcs:ignore WordPress.Security.EscapeOutput ?></script>
    <?php echo self::client_templates($index); // phpcs:ignore WordPress.Security.EscapeOutput ?>
    <?php endif; ?>
    <?php echo Fides_Credential_Design::ts11_overview_template(); // phpcs:ignore WordPress.Security.EscapeOutput ?>
    <?php echo class_exists('Fides_DS_Glossary') ? Fides_DS_Glossary::templates() : ''; // phpcs:ignore WordPress.Security.EscapeOutput ?>
  </div>
</div>
        <?php
        return (string) ob_get_clean();
    }

    private static function client_templates(array $index): string {
        $cards = '';
        foreach ($index['items'] as $row) {
            $item = Fides_Credential_Design::find((string) $row['_']['id']);
            if ($item) {
                $cards .= '<li data-cx-card="' . esc_attr((string) $item['id']) . '">' . self::card($item) . '</li>';
            }
        }
        return '<template data-cx-cards data-cx-swap="cards" data-no-dynamic-translation>' . $cards . '</template>'
            . '<template data-cx-parts data-no-dynamic-translation>'
            . '<span data-cx-part="one">credential type</span><span data-cx-part="many">credential types</span>'
            . '<li class="fides-cx-cards__head" aria-hidden="true" data-cx-part="head"><span>Name</span><span>Identifier</span><span>Authority</span></li>'
            . '<span data-cx-part="showing">Showing</span><span data-cx-part="of">of</span>'
            . '<span data-cx-part="prev"><span aria-hidden="true">←</span> <span>Previous</span></span>'
            . '<span data-cx-part="next"><span>Next</span> <span aria-hidden="true">→</span></span>'
            . '<span data-cx-part="pages">Catalog pages</span>'
            . '<div data-cx-part="empty"><h3 class="fides-cx-state__title">No credential types match your search and filters.</h3><p>Try another search term or remove a filter.</p></div>'
            . '<a class="fides-cx-btn fides-cx-btn--outline" data-cx-part="reset">Clear search and filters</a>'
            . '<span data-cx-part="remove"> (remove filter)</span>'
            . '</template>';
    }

    public static function learn_block(): string {
        $links = Fides_Credential_Design::learn_links();
        if (! $links) {
            return '';
        }
        return '<aside class="fides-cx-learn" aria-labelledby="fides-cx-learn-title">'
            . '<h2 class="fides-cx-learn__title" id="fides-cx-learn-title">Learn more</h2>'
            . '<ul class="fides-cx-learn__list">' . implode('', array_map(static function ($link) {
                return '<li><a class="fides-cx-learn__link" href="' . esc_url($link[1]) . '">' . esc_html($link[0]) . '</a></li>';
            }, $links)) . '</ul>'
            . '</aside>';
    }

    /**
     * Card/list row without media. HTML order matches the card: name, identifier,
     * authority. The list columns are Name, Identifier, Authority. Format pills
     * stay only when no identifier exists, because both do not fit on the card.
     */
    public static function card(array $item): string {
        $id          = (string) $item['id'];
        $name        = (string) $item['displayName'];
        $authority   = Fides_Credential_Design::authority_name($item);
        $identifiers = self::card_identifiers($item);
        $formats     = Fides_Credential_Design::format_labels($item);
        $ts11        = Fides_Credential_Design::has_ts11_marker($item);
        $likes       = Fides_Credential_Design::like_count($id);
        $meta        = '';
        if ($identifiers || $formats || $ts11) {
            $meta = '<div class="fides-cx-card__meta fides-cx-card__meta--credential">';
            if ($identifiers) {
                $meta .= '<span class="fides-cx-card__ids">';
                foreach ($identifiers as $identifier) {
                    $meta .= '<span class="fides-cx-card__id" title="' . esc_attr($identifier['value']) . '">'
                        . '<span data-no-translation>' . esc_html($identifier['value']) . '</span></span>';
                }
                $meta .= '</span>';
            } elseif ($formats) {
                $meta .= '<span class="fides-cx-card__formats">';
                foreach ($formats as $label) {
                    $meta .= '<span class="fides-cx-card__format">' . esc_html($label) . '</span>';
                }
                $meta .= '</span>';
            }
            if ($ts11) {
                $meta .= '<span class="fides-cx-pill fides-cx-pill--ts11">TS11</span>';
            }
            $meta .= '</div>';
        }
        return '<article class="fides-cx-card fides-cx-card--no-media fides-cx-card--credential" data-credential-id="' . esc_attr($id) . '"' . Fides_Credential_Design::analytics_attrs($item) . '>'
            . '<div class="fides-cx-card__body">'
            . '<h3 class="fides-cx-card__title"><a class="fides-cx-card__link" href="' . esc_url(Fides_Credential_Design::detail_url($id)) . '">' . esc_html($name) . '</a></h3>'
            . $meta
            . ($authority !== '' ? '<p class="fides-cx-card__provider">' . esc_html($authority) . '</p>' : '')
            . '</div>'
            . '<p class="fides-cx-card__likes"' . ($likes > 0 ? '' : ' hidden') . '><span aria-hidden="true">★</span> <span data-no-translation>' . esc_html((string) $likes) . '</span><span class="fides-ds-visually-hidden"> likes</span></p>'
            . '</article>';
    }

    /**
     * The single identifier shown on the card: VCT, docType or type identifier.
     *
     * @param array<string, mixed> $item
     * @return list<array{label:string, value:string}>
     */
    private static function card_identifiers(array $item): array {
        $identifier = Fides_Credential_Design::primary_identifier($item);
        if ($identifier === null) {
            return array();
        }
        return array(
            array(
                'label' => $identifier['label'],
                'value' => $identifier['value'],
            ),
        );
    }

    private static function quick_filters_html(array $facets, array $state): string {
        $rows = '';
        foreach (Fides_Credential_Design::GROUPS as $group => $def) {
            if (empty($def['quick']) || ! isset($facets[ $group ])) {
                continue;
            }
            $selected = $state['filters'][ $group ];
            foreach ($facets[ $group ] as $option) {
                if ($option['hidden'] && ! in_array($option['value'], $selected, true)) {
                    continue;
                }
                $checked = in_array($option['value'], $selected, true);
                $rows   .= '<label class="fides-cx-option"' . ($option['hidden'] ? ' hidden' : '') . '>'
                    . '<input type="checkbox" name="' . esc_attr($group) . '[]" value="' . esc_attr($option['value']) . '"'
                    . checked($checked, true, false) . ' data-cx-filter="' . esc_attr($group) . '">'
                    . '<span class="fides-cx-option__label">' . esc_html($option['label']) . '</span>'
                    . '<span class="fides-cx-option__count" data-cx-option-count><span data-no-translation>' . esc_html((string) $option['count']) . '</span></span>'
                    . '</label>';
            }
        }
        if ($rows === '') {
            return '';
        }
        return '<div class="fides-cx-quick" data-cx-quick>'
            . '<p class="fides-cx-quick__title">Quick filters</p>'
            . $rows
            . '</div>';
    }

    private static function groups_html(array $facets, array $state): string {
        $html = '';
        foreach (Fides_Credential_Design::GROUPS as $group => $def) {
            if (! empty($def['quick']) || ! isset($facets[ $group ])) {
                continue;
            }
            $selected = $state['filters'][ $group ];
            // Every group starts closed and opens when a value is selected.
            $open     = (bool) $selected;
            $empty    = ! array_filter($facets[ $group ], static function ($option) {
                return ! $option['hidden'];
            });
            $info = class_exists('Fides_DS_Glossary') ? self::filter_info($group, (string) $def['label'], $facets[ $group ]) : '';
            $info = $info !== '' ? '<span class="fides-cx-grouphead__info"><span class="fides-cx-grouphead__ghost" aria-hidden="true">' . esc_html($def['label']) . '</span>' . $info . '</span>' : '';
            $html .= '<div class="fides-cx-grouphead' . ($info !== '' ? ' has-info' : '') . '">' . $info
                . '<details class="fides-cx-group"' . ($open ? ' open' : '') . ($empty ? ' hidden' : '') . ' data-cx-group="' . esc_attr($group) . '">'
                . '<summary class="fides-cx-group__title"><span>' . esc_html($def['label']) . '</span>'
                . '<span class="fides-cx-group__dot"' . ($selected ? '' : ' hidden') . ' aria-hidden="true"></span>' . self::ICON_CHEVRON . '</summary>'
                . '<fieldset class="fides-cx-group__options"><legend class="fides-ds-visually-hidden">' . esc_html($def['label']) . '</legend>';
            foreach ($facets[ $group ] as $option) {
                $checked = in_array($option['value'], $selected, true);
                $html   .= '<label class="fides-cx-option"' . ($option['hidden'] ? ' hidden' : '') . '>'
                    . '<input type="checkbox" name="' . esc_attr($group) . '[]" value="' . esc_attr($option['value']) . '"' . checked($checked, true, false) . ' data-cx-filter="' . esc_attr($group) . '">'
                    . '<span class="fides-cx-option__label">' . esc_html($option['label']) . '</span>'
                    . '<span class="fides-cx-option__count" data-cx-option-count><span data-no-translation>' . esc_html((string) $option['count']) . '</span></span>'
                    . '</label>';
            }
            $html .= '</fieldset></details></div>';
        }
        return $html;
    }

    /**
     * Filter group (i): the group definition, then every option that has a definition.
     *
     * @param list<array{value:string, label:string, count:int, hidden:bool}> $options
     */
    private static function filter_info(string $group, string $label, array $options): string {
        $vocab_group = (string) (Fides_Credential_Design::GROUPS[ $group ]['vocab'] ?? '');
        $items       = '';
        foreach ($options as $option) {
            $match       = Fides_Credential_Design::vocabulary_entry((string) $option['value']);
            $description = $match !== null ? trim((string) ($match['entry']['description'] ?? '')) : '';
            if ($description !== '') {
                $items .= '<li><strong>' . esc_html($option['label']) . '</strong>: ' . esc_html($description) . '</li>';
            }
        }
        $entry       = $vocab_group !== '' ? Fides_Credential_Design::vocabulary_entry_for($vocab_group) : array();
        $description = trim((string) ($entry['description'] ?? ''));
        if ($description === '' && $items === '') {
            return '';
        }
        $id = Fides_DS_Glossary::template_id('cx-filter-' . $group);
        return Fides_Credential_Detail_Page::info_button($id, 'Explain filter: ' . $label)
            . '<template id="' . esc_attr($id) . '" data-fides-ds-term-title="' . esc_attr($label) . '">'
            . ($description !== '' ? '<p>' . esc_html($description) . '</p>' : '')
            . ($items !== '' ? '<ul class="fides-cx-dialog-list">' . $items . '</ul>' : '')
            . '</template>';
    }

    private static function chips(string $base, array $state): array {
        $chips = array();
        foreach ($state['filters'] as $group => $values) {
            foreach ($values as $value) {
                $next                      = $state;
                $next['page']              = 1;
                $next['filters'][ $group ] = array_values(array_diff($values, array($value)));
                $label                     = Fides_Credential_Design::option_label($group, $value);
                $html                      = ! empty(Fides_Credential_Design::GROUPS[ $group ]['quick'])
                    ? esc_html($label)
                    : '<span>' . esc_html(Fides_Credential_Design::GROUPS[ $group ]['label']) . '</span>: <span>' . esc_html($label) . '</span>';
                $chips[] = array('html' => $html, 'href' => Fides_Credential_Design::url_for($base, $next), 'key' => $group . ':' . $value);
            }
        }
        if ($state['ids']) {
            $next         = $state;
            $next['ids']  = array();
            $next['page'] = 1;
            $chips[]      = array('html' => esc_html('Linked credentials'), 'href' => Fides_Credential_Design::url_for($base, $next), 'key' => 'credentials');
        }
        return $chips;
    }

    private static function pagination(string $base, array $state, int $page, int $pages): string {
        if ($pages < 2) {
            return '';
        }
        $link = static function (int $target) use ($base, $state): string {
            $next         = $state;
            $next['page'] = $target;
            return Fides_Credential_Design::url_for($base, $next);
        };
        $html = '<nav class="fides-cx-pagination" aria-label="Catalog pages"><ul>';
        if ($page > 1) {
            $html .= '<li><a class="fides-cx-pagination__edge" href="' . esc_url($link($page - 1)) . '" rel="prev"><span aria-hidden="true">←</span> <span>Previous</span></a></li>';
        }
        $numbers = array_unique(array_filter(array(1, $page - 1, $page, $page + 1, $pages), static function ($n) use ($pages) {
            return $n >= 1 && $n <= $pages;
        }));
        sort($numbers);
        $last = 0;
        foreach ($numbers as $n) {
            if ($last && $n > $last + 1) {
                $html .= '<li class="fides-cx-pagination__gap" aria-hidden="true">…</li>';
            }
            $html .= $n === $page
                ? '<li><span class="fides-cx-pagination__page is-current" aria-current="page" data-no-translation>' . $n . '</span></li>'
                : '<li><a class="fides-cx-pagination__page" href="' . esc_url($link($n)) . '" data-no-translation>' . $n . '</a></li>';
            $last = $n;
        }
        if ($page < $pages) {
            $html .= '<li><a class="fides-cx-pagination__edge" href="' . esc_url($link($page + 1)) . '" rel="next"><span>Next</span> <span aria-hidden="true">→</span></a></li>';
        }
        return $html . '</ul></nav>';
    }

    private static function base_url(): string {
        $uri  = isset($_SERVER['REQUEST_URI']) ? (string) wp_unslash($_SERVER['REQUEST_URI']) : '/';
        $path = (string) strtok($uri, '?');
        return $path !== '' ? $path : '/';
    }

    private static function local(string $url): string {
        $url = trim($url);
        return ($url !== '' && $url[0] === '/' && strpos($url, '//') !== 0) ? home_url($url) : $url;
    }
}
