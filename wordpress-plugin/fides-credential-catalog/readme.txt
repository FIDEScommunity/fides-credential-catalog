=== FIDES Credential Catalog ===
Contributors: fidescommunity
Requires at least: 5.0
Tested up to: 6.7
Stable tag: 1.7.9
License: Apache-2.0
License URI: https://www.apache.org/licenses/LICENSE-2.0

Interactive credential catalog with search, filters, and optional SSR/SEO via fides-community-tools-tiles.

== Changelog ==

= 1.7.9 =
* Shared catalog UI library synced with FIDES Community Tools Tiles (outbound utm_source on modal links and newer modal code).

= 1.7.8 =
* A page number past the end of the overview now has the last page as its canonical and og:url. Needs FIDES Community Tools Tiles 1.13.90.

= 1.7.7 =
* Logged-out Add and Update forms show a compact sign-in card with a visible heading and button.

= 1.7.6 =
* Below 1024px the overview hides Add a credential type and Update a credential type and shows a short note to use a desktop or laptop. Organizations catalog stays available. Contribute buttons stay on one row when they fit and otherwise stack at the same width.

= 1.7.5 =
* The overview hides its generated Add or update card when the page has [fides_catalog_contribute catalog="credential-types"]. The TS11 note is unchanged.

= 1.7.4 =
* Learn more keeps the credential-type anchor on the current Learn page about credentials.

= 1.7.3 =
* Learn more no longer follows the old /topics/credentials/ destination. It uses the current Learn page about credentials.

= 1.7.2 =
* Credential overview, record and forms use the same 1440px frame and white content area as the wallet, organization and use case views.

= 1.7.1 =
* Sort by issuers and relying parties, personal wallets on the record page and the Yivi ecosystem filter are back.
* Records are listed in the Yoast sitemap.
* Related links stay on this site and only appear when the destination exists.
* Form sections are H2 headings; forms and the sign-in card have their own white surface on coloured themes.
* Search covers identifiers, taxonomy labels and attribute names again.
* The record page without a record is noindex and left out of the sitemap.

= 1.7.0 =
* Design pilot (fides-cx): server-rendered overview and detail for design="pilot", no letter/media tiles on credential cards.

= 1.6.9 =
* Sync shared catalog UI so full listing fields stay visible when open listing fields is on. Community and Official badges are unchanged (tiles ≥ 1.13.33).

= 1.6.8 =
* Show linked use cases for merged credential types by resolving legacy format IDs, including on direct modal deep links.

= 1.6.7 =
* Add the Yivi ecosystem so Privacy by Design Foundation Idemix credentials can be filtered and submitted.

= 1.6.6 =
* Add a “TS11 compliant” quick filter (same SchemaMeta field set as the TS11 badge).

= 1.6.5 =
* Credential submit/update forms: add ARF TS11 Schema metadata (attestationLoS, bindingType, rulebook URL/integrity, Trusted Authorities), grouped in a dedicated section.

= 1.6.4 =
* Rename Trust registries to Trusted Authorities (ARF TS11 wording).
* Merge Schema metadata and Other details into one accordion, separated by a divider.
* Keep the TS11 list/card badge fully visible (no longer clipped by the name ellipsis).
* Add an Explain link next to the TS11 accordion badge (ARF TS11 specification on GitHub).

= 1.6.3 =
* Deep links use the listing spinner shell again (no visible SSR detail flash before the modal).
* Schema metadata: plain format chips with a separate “Schema” link per format (clearer than chip-as-link).
* List Format column uses compact short-label chips (e.g. mDoc, SD-JWT).

= 1.6.2 =
* Credential deep links (?credential=) open the interactive catalog modal again instead of retaining the standalone SSR shell (fixes broken layout on direct open).
* Schema metadata lists every per-format schema URI (e.g. both PID mdoc and SD-JWT JSON Schema files).
* List view Format column shows all formats from formats[], not only primary vcFormat.

= 1.6.1 =
* Align pagination structure and styling with the wallet catalog, including result range and Previous/Next links.

= 1.6.0 =
* Add crawlable detail links and stable 30-item pagination to the JavaScript catalog.
* Keep standalone SSR detail content visible after JavaScript loads (requires fides-community-tools-tiles ≥ 1.13.32 and respects the fides_catalog_ssr_enabled switch).

= 1.5.13 =
* Make the shared mobile filter drawer modal and keyboard-accessible (tiles ≥ 1.13.31).

= 1.5.0 =
* Add an “or Ask FIDES” button beside credential search when FIDES Assistant
  0.6.1 or newer is active.

= 1.4.1 =
* Preserve the published credential slug when submitting an update.

= 1.4.0 =
* ARF TS11 alignment: credential modal and SSR show resolved trust registries (trustedAuthorities[]), level of assurance and holder binding when known.
* Add Trust Scheme Catalog Base URL for ?scheme= deep links; on .local sites /trust-schemes/ is used.
* Add logged-in create and update forms for moderated credential catalog submissions.
* Data: aggregated.json schemaVersion 2.0.0 with attestationTypes[] projection.

= 1.3.13 =
* Enqueue assets only when the credential catalog shortcode is present (wallet/trust-scheme pattern), so other catalog pages are not affected by the shared FidesCatalogUI singleton.

= 1.3.12 =
* Mobile filters: keep the drawer open when expanding groups or selecting options; keep body scroll lock in sync. Bundle and enqueue shared fides-catalog-ui (tiles ≥ 1.8.28).

= 1.3.11 =
* Credential detail modal: restore subtle Last updated footer; dates use the browser locale.

= 1.3.10 =
* Ecosystem model modal section: add Explain link to the FIDES Ecosystem Explorer (same as RP catalog).

= 1.3.9 =
* Mobile detail modal and filter overlay aligned with the shared FIDES catalog mobile pattern (inline CSS; no bundled fides-catalog-ui library).
