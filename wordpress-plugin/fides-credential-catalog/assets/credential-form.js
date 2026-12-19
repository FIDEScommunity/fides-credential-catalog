(function () {
  "use strict";

  const config = window.FIDES_CREDENTIAL_FORM_CONFIG || {};
  const mode = config.mode === "update" ? "update" : "create";
  const root =
    document.getElementById(
      mode === "update" ? "fides-credential-update-form-root" : "fides-credential-submit-form-root"
    ) || document.querySelector(".fides-credential-submission-root");
  if (!root) return;

  const apiBase = String(config.apiBase || "").replace(/\/$/, "");
  const nonce = String(config.restNonce || "");
  const contactEmail = String(config.contactEmail || "");
  let selectedCredentialId = mode === "update" ? String(config.preselectCredentialId || "") : "";
  let selectedOrg = null;
  let extendedCredentials = [];
  let vocabularies = [];
  let trustedAuthorities = [];

  const FALLBACKS = {
    subjectTypes: ["Person", "Organization", "Product", "Dataset", "Software", "Document"],
    vcFormats: [
      "sd_jwt_vc",
      "mdoc",
      "jwt_vc",
      "vcdm_1_1",
      "vcdm_2_0",
      "anoncreds",
      "idemix",
      "apple_wallet_pass",
      "google_wallet_pass",
      "acdc",
    ],
    nativeIdentifierTypes: ["vct", "docType", "type", "schema_said", "other"],
    schemaTypes: ["JSON Schema", "JSON-LD Context", "ISO Data Model", "ACDC Schema", "Other"],
    attestationLoS: [
      "iso_18045_basic",
      "iso_18045_enhanced-basic",
      "iso_18045_moderate",
      "iso_18045_high",
    ],
    bindingTypes: ["claim", "key", "biometric", "none"],
    frameworkTypes: ["aki", "etsi_tl", "openid_federation"],
    sectors: [
      "public_sector", "finance", "trade", "supply_chain", "manufacturing", "energy", "agriculture",
      "food", "retail", "healthcare", "education", "construction", "mobility", "digital",
    ],
    ecosystems: ["eudi_wallet", "uncefact", "gaia_x", "open_badges", "iso_mdl", "india_stack", "swiyu", "vlei", "verana", "yivi"],
    themes: [
      "person_identity", "organizational_identity", "payments", "compliance_reporting", "trade_documents",
      "education", "digital_product_passports", "dataspaces", "agentic_ai",
    ],
    categories: ["identity", "business", "finance", "health", "travel", "professional", "compliance", "trade"],
  };

  const VALUE_LABELS = {
    sd_jwt_vc: "SD-JWT VC",
    mdoc: "ISO mDoc",
    jwt_vc: "JWT VC",
    vcdm_1_1: "W3C VCDM 1.1",
    vcdm_2_0: "W3C VCDM 2.0",
    anoncreds: "AnonCreds",
    idemix: "Idemix",
    apple_wallet_pass: "Apple Wallet Pass",
    google_wallet_pass: "Google Wallet Pass",
    acdc: "ACDC",
    iso_18045_basic: "Basic (ISO/IEC 18045)",
    "iso_18045_enhanced-basic": "Enhanced basic (ISO/IEC 18045)",
    iso_18045_moderate: "Moderate (ISO/IEC 18045)",
    iso_18045_high: "High (ISO/IEC 18045)",
    claim: "Claim-based",
    key: "Key-bound",
    biometric: "Biometric",
    none: "Not bound",
    aki: "Authority Key Identifier (AKI)",
    etsi_tl: "ETSI Trust List",
    openid_federation: "OpenID Federation",
    eudi_wallet: "EUDI Wallet",
    uncefact: "UN/CEFACT",
    gaia_x: "Gaia-X",
    open_badges: "Open Badges",
    iso_mdl: "ISO mDL",
    india_stack: "India Stack",
    swiyu: "Swiyu",
    yivi: "Yivi",
    vlei: "vLEI",
    verana: "Verana",
    vct: "VCT",
    docType: "docType",
    type: "Type",
    schema_said: "Schema SAID",
    other: "Other",
    public_sector: "Public Sector",
    supply_chain: "Supply Chain",
    person_identity: "Person identity",
    organizational_identity: "Organizational identity",
    compliance_reporting: "Compliance & reporting",
    trade_documents: "Trade documents",
    digital_product_passports: "Digital product passports",
    dataspaces: "Data spaces",
    agentic_ai: "Agentic AI",
  };

  const escapeHtml = (value) =>
    String(value ?? "")
      .replaceAll("&", "&amp;")
      .replaceAll("<", "&lt;")
      .replaceAll(">", "&gt;")
      .replaceAll('"', "&quot;")
      .replaceAll("'", "&#039;");

  function configuredValues(name) {
    return Array.isArray(config[name]) && config[name].length ? config[name] : FALLBACKS[name];
  }

  function optionValue(item) {
    return typeof item === "object" && item !== null ? String(item.value ?? item.code ?? item.id ?? "") : String(item);
  }

  function optionLabel(item) {
    if (typeof item === "object" && item !== null) return String(item.label ?? item.name ?? optionValue(item));
    if (VALUE_LABELS[item]) return VALUE_LABELS[item];
    return String(item)
      .replaceAll("_", " ")
      .replace(/\b\w/g, (letter) => letter.toUpperCase());
  }

  function options(values, selected = "", includeEmpty = false) {
    const first = includeEmpty ? '<option value="">Select…</option>' : "";
    return first + configuredValues(values)
      .map((item) => {
        const value = optionValue(item);
        return `<option value="${escapeHtml(value)}"${value === selected ? " selected" : ""}>${escapeHtml(optionLabel(item))}</option>`;
      })
      .join("");
  }

  function checkboxOptions(name, group) {
    return configuredValues(name)
      .map((item) => {
        const value = optionValue(item);
        return `<label class="fides-form-choice"><input type="checkbox" name="${group}" value="${escapeHtml(value)}" /> <span>${escapeHtml(optionLabel(item))}</span></label>`;
      })
      .join("");
  }

  const overviewUrl = String(config.overviewUrl || config.backHref || "").trim();
  const explorerUrl = String(config.explorerUrl || "").trim();
  const pageTitle = String(config.pageTitle || (mode === "update" ? "Update credential type" : "Add a credential type")).trim();
  const pageLead = String(config.pageLead || (mode === "update"
    ? "Propose changes to an existing catalog listing. Every change is reviewed before publication."
    : "Submit a new credential type for review before it appears in the catalog.")).trim();
  const backHref = String(config.backHref || overviewUrl).trim();
  const backLabel = "Back to Credential types";
  const contactHtml = contactEmail
    ? `<div class="fides-form-row">
        <label for="fides-credential-contact">Contact email *</label>
        <p class="fides-help">Taken from your account for review purposes. It will not be published.</p>
        <input id="fides-credential-contact" class="fides-input-locked" type="email" value="${escapeHtml(contactEmail)}"
          readonly aria-readonly="true" tabindex="-1" />
      </div>`
    : `<p class="fides-form-message is-error">Your WordPress profile must have a valid email address before you can submit.</p>`;
  const crumbsHtml = explorerUrl && overviewUrl
    ? `<nav class="fides-ph__crumbs fides-cxf-crumbs" aria-label="Breadcrumb"><ol><li><a href="${escapeHtml(explorerUrl)}">Ecosystem Explorer</a></li><li><a href="${escapeHtml(overviewUrl)}">Credential types</a></li><li><span aria-current="page">${escapeHtml(pageTitle)}</span></li></ol></nav>`
    : "";
  const NAV = [
    ["overview", "Overview"],
    ["authority", "Authority and schema"],
    ["ts11", "TS11 Schema metadata"],
    ["classification", "Classification"],
    ["relationships", "Relationships"],
  ];

  function formSection(key, title, summary, bodyHtml, open) {
    return `
      <details class="fides-form-section fides-form-accordion fides-cxf-section" id="fides-cxf-section-${key}" data-cxf-section="${key}"${open ? " open" : ""}>
        <summary class="fides-form-accordion-summary fides-cxf-section__summary">
          <span class="fides-cxf-section__heading">
            <span class="fides-form-section-title fides-cxf-section__title" id="fides-cxf-section-${key}-title">${escapeHtml(title)}</span>
            <span class="fides-cxf-section__summary-text">${escapeHtml(summary)}</span>
          </span>
          <span class="fides-form-accordion-chevron" aria-hidden="true"></span>
        </summary>
        <div class="fides-form-accordion-panel fides-cxf-section__panel">${bodyHtml}</div>
      </details>`;
  }

  const pickerHtml = `
    <div class="fides-linked-field fides-lookup-field" id="fides-credential-primary-lookup">
      <label for="fides-credential-primary-search">${mode === "update" ? "Find credential" : "Organization"} *</label>
      <p class="fides-help">${mode === "update" ? "Search by credential name or stable credential ID." : "Start typing the organization name or ID."}</p>
      <input id="fides-credential-primary-search" type="search" autocomplete="off"
        placeholder="${mode === "update" ? "Start typing credential name or ID…" : "Start typing organization name…"}" />
      <p class="fides-lookup-hint" hidden></p>
      <ul class="fides-lookup-results" role="listbox" aria-label="Search results"></ul>
    </div>
    <div id="fides-credential-selection" class="fides-update-banner-row fides-cxf-editing" hidden>
      <div class="fides-update-banner">
        <span class="fides-update-banner-label">${mode === "update" ? "Editing" : "Organization"}</span>
        <strong id="fides-credential-selection-label"></strong>
      </div>
      <div class="fides-cxf-editing__actions">
        <button type="button" class="fides-secondary-btn" id="fides-credential-change">Choose different</button>
      </div>
    </div>`;

  const coreFieldsHtml = `
    <div id="fides-credential-fields" class="fides-form-section-body fides-credential-fields" hidden>
      <div class="fides-form-row">
        <label for="fides-credential-display-name">Display name *</label>
        <p class="fides-help">The clear, human-readable catalog name. The stable credential key is generated automatically from this name.</p>
        <input id="fides-credential-display-name" required maxlength="200" placeholder="Name shown in the catalog" />
      </div>
      <input id="fides-credential-key" type="hidden" />
      <input id="fides-credential-id" type="hidden" />
      <input id="fides-credential-slug" type="hidden" />
      <div class="fides-form-row">
        <label for="fides-credential-description">Short description</label>
        <p class="fides-help">The authored catalog description. Leave it unchanged to keep the published text. An empty field is left out of the proposal, so it does not erase text that only comes from the schema file. Clearing text that is stored here is reviewed as a removal.</p>
        <textarea id="fides-credential-description" rows="4" maxlength="2000"></textarea>
        <p class="fides-help" id="fides-credential-description-source" hidden></p>
        <div class="fides-field-meta">
          <p class="fides-description-counter" id="fides-credential-description-counter" aria-live="polite"></p>
        </div>
      </div>
    </div>`;

  root.classList.add("fides-cxf", `fides-cxf--${mode}`);
  root.innerHTML = `
    <div class="fides-cxf-small" role="note">
      <h1 class="fides-cxf-small__title">${escapeHtml(pageTitle)}</h1>
      <p>Adding and updating a credential type works on a larger screen (tablet in landscape, laptop or desktop). Open this page on a wider screen to continue.</p>
      ${backHref ? `<p><a href="${escapeHtml(backHref)}">${escapeHtml(backLabel)}</a></p>` : ""}
    </div>
    <div class="fides-cxf-page">
      <div class="fides-cxf-top">
        ${backHref ? `<p class="fides-cxf-back"><a href="${escapeHtml(backHref)}">${escapeHtml(backLabel)}</a></p>` : ""}
        ${crumbsHtml}
      </div>
      <header class="fides-cxf-intro">
        <h1 class="fides-cxf-intro__title">${escapeHtml(pageTitle)}</h1>
        <p class="fides-cxf-intro__lead">${escapeHtml(pageLead)}</p>
      </header>
      <section id="fides-cxf-done" class="fides-cxf-done" tabindex="-1" aria-labelledby="fides-cxf-done-title" hidden>
        <span class="fides-cxf-done__icon" aria-hidden="true">&#10003;</span>
        <h1 class="fides-cxf-done__title" id="fides-cxf-done-title"></h1>
        <p class="fides-cxf-done__text" id="fides-cxf-done-text"></p>
        <div class="fides-cxf-done__actions">
          ${overviewUrl ? `<a class="fides-cxf-done__primary" id="fides-cxf-done-overview" href="${escapeHtml(overviewUrl)}">Back to Credential types</a>` : ""}
          <button type="button" class="fides-cxf-cancel" id="fides-cxf-done-again">${mode === "update" ? "Update another credential type" : "Add another credential type"}</button>
        </div>
      </section>
      <form id="fides-credential-form" class="fides-use-case-form fides-credential-form" novalidate>
        ${
          mode === "update"
            ? `<div id="fides-credential-update-picker" class="fides-cxf-picker fides-org-update-picker-body">
          <h2 class="fides-cxf-picker__title">Find a credential type</h2>
          <p class="fides-form-section-intro">Find the credential you want to update. You can review its current catalog information before submitting your proposal.</p>
          ${pickerHtml}
        </div>`
            : ""
        }
        <div class="fides-cxf-layout">
          <nav class="fides-cxf-nav" aria-label="Form sections">
            <ul>
              ${NAV.map(([key, label]) => `<li${key === "overview" ? "" : " data-cxf-optional"}><a href="#fides-cxf-section-${key}" class="fides-cxf-nav__link" data-cxf-nav="${key}">${escapeHtml(label)}</a></li>`).join("")}
            </ul>
          </nav>
          <div class="fides-cxf-main">
            <section class="fides-form-section fides-cxf-section fides-cxf-section--static" id="fides-cxf-section-overview" data-cxf-section="overview" aria-labelledby="fides-cxf-section-overview-title">
              <h2 class="fides-form-section-title fides-cxf-section__title fides-cxf-overview__title" id="fides-cxf-section-overview-title" tabindex="-1">Overview</h2>
              <p class="fides-cxf-required">Fields marked * are required.</p>
              ${
                mode === "update"
                  ? coreFieldsHtml
                  : `<p class="fides-form-section-intro">First select the organization responsible for this credential. You can then add the credential details.</p>
              <div class="fides-form-section-body fides-credential-picker-body">${pickerHtml}</div>
              ${coreFieldsHtml}`
              }
            </section>
            <div id="fides-credential-additional-sections" class="fides-credential-additional-sections fides-credential-optional-sections" hidden>
            ${formSection(
              "authority",
              "Authority and schema",
              "Authority, format, native identifier, and schema",
              `<div class="fides-form-section-body">
              <div class="fides-form-grid fides-form-grid-pair">
                <div class="fides-form-row">
                  <label for="fides-credential-authority-name">Authority name *</label>
                  <p class="fides-help">The organization, body, or standardization authority responsible for this credential.${mode === "update"
                    ? " Updating this name does not change the stable credential ID."
                    : ""}</p>
                  <input id="fides-credential-authority-name" required maxlength="200" />
                </div>
                <div class="fides-form-row">
                  <label for="fides-credential-authority-url">Authority URL</label>
                  <p class="fides-help">The official website of the organization, body, or standardization authority responsible for this credential.</p>
                  <input id="fides-credential-authority-url" type="url" placeholder="https://…" />
                </div>
              </div>
              <div class="fides-form-grid fides-form-grid-pair">
                <div class="fides-form-row">
                  <label for="fides-credential-subject-type">Subject type *</label>
                  <p class="fides-help">The kind of entity or object described by this credential.</p>
                  <select id="fides-credential-subject-type" required>${options("subjectTypes", "", true)}</select>
                </div>
                <div class="fides-form-row">
                  <label for="fides-credential-vc-format">VC format *</label>
                  <p class="fides-help">The primary credential representation format for this attestation type.</p>
                  <select id="fides-credential-vc-format" required>
                    ${options("vcFormats", "", true)}
                  </select>
                </div>
              </div>
              <div class="fides-form-grid fides-form-grid-pair">
                <div class="fides-form-row">
                  <label for="fides-credential-native-identifier">Native identifier</label>
                  <p class="fides-help">The format-native identifier, such as a VCT, document type, or schema SAID.</p>
                  <input id="fides-credential-native-identifier" maxlength="500" placeholder="Credential-native identifier" />
                </div>
                <div class="fides-form-row" id="fides-credential-native-type-row">
                  <label for="fides-credential-native-identifier-type">Native identifier type</label>
                  <p class="fides-help">Select how the native identifier is expressed by the credential format.</p>
                  <select id="fides-credential-native-identifier-type">${options("nativeIdentifierTypes", "", true)}</select>
                </div>
              </div>
              <div class="fides-form-grid fides-form-grid-pair">
                <div class="fides-form-row">
                  <label for="fides-credential-schema-url">Schema URL *</label>
                  <p class="fides-help">A public URL where the machine-readable credential schema can be retrieved.</p>
                  <input id="fides-credential-schema-url" type="url" required placeholder="https://…" />
                </div>
                <div class="fides-form-row">
                  <label for="fides-credential-schema-type">Schema type *</label>
                  <p class="fides-help">The specification or data-model family used by the linked schema.</p>
                  <select id="fides-credential-schema-type" required>${options("schemaTypes", "", true)}</select>
                </div>
              </div>
              <div class="fides-form-row">
                <label for="fides-credential-version">Version *</label>
                <p class="fides-help">The version assigned to this credential definition or schema. Prefer SemVer (e.g. 1.0.0) for TS11.</p>
                <input id="fides-credential-version" required maxlength="80" placeholder="1.0.0" />
              </div>
            </div>`,
              true
            )}
            ${formSection(
              "ts11",
              "TS11 Schema metadata",
              "Optional ARF TS11 fields for SchemaMeta",
              `<div class="fides-form-section-body">
              <div class="fides-form-subsection">
                <h3 class="fides-form-subsection-title">Assurance and binding</h3>
                <div class="fides-form-grid fides-form-grid-pair">
                  <div class="fides-form-row">
                    <label for="fides-credential-attestation-los">Attestation level of assurance</label>
                    <p class="fides-help">TS11 attestationLoS using ISO/IEC 18045 attack potential — not eIDAS LoA.</p>
                    <select id="fides-credential-attestation-los">${options("attestationLoS", "", true)}</select>
                  </div>
                  <div class="fides-form-row">
                    <label for="fides-credential-binding-type">Holder binding</label>
                    <p class="fides-help">TS11 bindingType: how the attestation binds to its holder.</p>
                    <select id="fides-credential-binding-type">${options("bindingTypes", "", true)}</select>
                  </div>
                </div>
              </div>
              <div class="fides-form-subsection">
                <h3 class="fides-form-subsection-title">Attestation Rulebook</h3>
                <div class="fides-form-grid fides-form-grid-pair">
                  <div class="fides-form-row">
                    <label for="fides-credential-rulebook-url">Rulebook URL</label>
                    <p class="fides-help">Public URL of the human-readable Attestation Rulebook (TS11 rulebookURI).</p>
                    <input id="fides-credential-rulebook-url" type="url" placeholder="https://…" />
                  </div>
                  <div class="fides-form-row">
                    <label for="fides-credential-rulebook-integrity">Rulebook integrity</label>
                    <p class="fides-help">Optional Subresource Integrity hash, for example sha256- followed by a base64 digest.</p>
                    <input id="fides-credential-rulebook-integrity" maxlength="200" placeholder="sha256-…" spellcheck="false" />
                  </div>
                </div>
              </div>
              <div class="fides-form-subsection">
                <div class="fides-repeatable-heading">
                  <div>
                    <h3 class="fides-form-subsection-title">Trusted Authorities</h3>
                    <p class="fides-help">Trust registries a verifier can use (treg: ids from the FIDES trust scheme catalog). Only add factual anchors.</p>
                  </div>
                  <button type="button" class="fides-secondary-btn" id="fides-credential-add-trusted-authority">Add trusted authority</button>
                </div>
                <div id="fides-credential-trusted-authorities" class="fides-repeatable-list"></div>
              </div>
            </div>`
            )}
            ${formSection(
              "classification",
              "Classification",
              "Sector, ecosystem, theme, category, and tags",
              `<div class="fides-form-section-body">
              <div class="fides-form-row fides-checkbox-field" id="fides-credential-sectors-row">
                <span class="fides-form-label" id="fides-credential-sectors-label">Sectors *</span>
                <p class="fides-help">Select only the sectors that directly apply. Keep the selection as narrow as possible.</p>
                <div class="fides-form-choices" role="group" aria-labelledby="fides-credential-sectors-label">${checkboxOptions("sectors", "sectors")}</div>
              </div>
              <div class="fides-form-row fides-checkbox-field" id="fides-credential-ecosystems-row">
                <span class="fides-form-label" id="fides-credential-ecosystems-label">Ecosystems *</span>
                <p class="fides-help">Select only the ecosystems this credential is genuinely part of. Keep the selection as narrow as possible.</p>
                <div class="fides-form-choices" role="group" aria-labelledby="fides-credential-ecosystems-label">${checkboxOptions("ecosystems", "ecosystems")}</div>
              </div>
              <div class="fides-form-row fides-checkbox-field">
                <span class="fides-form-label" id="fides-credential-themes-label">Themes</span>
                <p class="fides-help">Select only directly relevant cross-sector themes. Keep the optional selection as narrow as possible.</p>
                <div class="fides-form-choices" role="group" aria-labelledby="fides-credential-themes-label">${checkboxOptions("themes", "themes")}</div>
              </div>
              <div class="fides-form-grid fides-form-grid-pair">
                <div class="fides-form-row">
                  <label for="fides-credential-category">Category</label>
                  <p class="fides-help">Choose the primary catalog category that best describes this credential.</p>
                  <select id="fides-credential-category">${options("categories", "", true)}</select>
                </div>
                <div class="fides-form-row">
                  <label for="fides-credential-tags">Tags</label>
                  <p class="fides-help">Separate tags with commas.</p>
                  <input id="fides-credential-tags" maxlength="500" placeholder="identity, public sector" />
                </div>
              </div>
            </div>`,
              true
            )}
            ${formSection(
              "relationships",
              "Relationships",
              "Extends and vocabularies",
              `<p class="fides-form-section-intro">Link credentials this credential extends and add the vocabularies it uses.</p>
            <div class="fides-form-section-body">
              <div class="fides-form-row fides-reference-picker" id="fides-credential-extends-picker">
                <label for="fides-credential-extends-search">Extends</label>
                <p class="fides-help">Search and select credentials extended by this credential.</p>
                <input id="fides-credential-extends-search" type="search" autocomplete="off" placeholder="Start typing credential name or ID…" />
                <p class="fides-lookup-hint" hidden></p>
                <ul class="fides-lookup-results" role="listbox" aria-label="Credential search results"></ul>
                <div id="fides-credential-extends-chips" class="fides-reference-chips"></div>
              </div>
              <div class="fides-form-row">
                <div class="fides-repeatable-heading">
                  <div>
                    <label>Vocabularies</label>
                    <p class="fides-help">Add a vocabulary name and URL, with optional authority details.</p>
                  </div>
                  <button type="button" class="fides-secondary-btn" id="fides-credential-add-vocabulary">Add vocabulary</button>
                </div>
                <div id="fides-credential-vocabularies" class="fides-repeatable-list"></div>
              </div>
            </div>`
            )}
            </div>

            <div id="fides-credential-submit-block" class="fides-org-submit-block fides-cxf-submit" hidden>
              ${contactHtml}
              <div class="fides-consent">
                <label><input type="checkbox" id="fides-credential-consent" required /> I confirm this information may be published *</label>
              </div>
              <div class="fides-form-actions fides-cxf-actions">
                ${backHref ? `<a class="fides-cxf-cancel" href="${escapeHtml(backHref)}">Cancel</a>` : ""}
                <button type="submit">${mode === "update" ? "Submit update proposal" : "Submit credential"}</button>
              </div>
            </div>
            <p id="fides-credential-message" class="fides-form-message" aria-live="polite"></p>
          </div>
        </div>
      </form>
    </div>`;

  const form = root.querySelector("#fides-credential-form");
  const fields = root.querySelector("#fides-credential-fields");
  const additionalSections = root.querySelector("#fides-credential-additional-sections");
  const selection = root.querySelector("#fides-credential-selection");
  const selectionLabel = root.querySelector("#fides-credential-selection-label");
  const primary = root.querySelector("#fides-credential-primary-lookup");
  const primarySearch = root.querySelector("#fides-credential-primary-search");
  const credentialKey = root.querySelector("#fides-credential-key");
  const credentialId = root.querySelector("#fides-credential-id");
  const credentialSlug = root.querySelector("#fides-credential-slug");
  const displayName = root.querySelector("#fides-credential-display-name");
  const authorityName = root.querySelector("#fides-credential-authority-name");
  const vcFormat = root.querySelector("#fides-credential-vc-format");
  const description = root.querySelector("#fides-credential-description");
  const descriptionCounter = root.querySelector("#fides-credential-description-counter");
  const message = root.querySelector("#fides-credential-message");
  const submitBlock = root.querySelector("#fides-credential-submit-block");
  const submitButton = form.querySelector('button[type="submit"]');

  function setMessage(text, type = "") {
    message.textContent = text || "";
    message.className = `fides-form-message${type ? ` is-${type}` : ""}`;
  }

  function clearValidation() {
    root.querySelectorAll(".fides-form-row--invalid").forEach((row) => row.classList.remove("fides-form-row--invalid"));
    root.querySelectorAll(".fides-consent--invalid").forEach((row) => row.classList.remove("fides-consent--invalid"));
    root.querySelectorAll(".fides-form-field-invalid").forEach((control) => {
      control.classList.remove("fides-form-field-invalid");
      control.removeAttribute("aria-invalid");
    });
  }

  function highlightInvalid(control) {
    if (!control) return;
    const accordion = control.closest("details.fides-form-accordion");
    if (accordion) accordion.open = true;
    control.classList.add("fides-form-field-invalid");
    control.setAttribute("aria-invalid", "true");
    const row = control.closest(".fides-form-row, .fides-consent");
    if (row) row.classList.add(row.classList.contains("fides-consent") ? "fides-consent--invalid" : "fides-form-row--invalid");
  }

  function headers(json = false) {
    const value = {};
    if (nonce) value["X-WP-Nonce"] = nonce;
    if (json) value["Content-Type"] = "application/json";
    return value;
  }

  /** WP REST item_id route allows [a-zA-Z0-9:._-]+; encoded colons do not match that route. */
  function itemIdPathSegment(itemId) {
    const id = String(itemId || "").trim();
    // Canonical attestation type id is three segments; optional fourth for legacy aliases.
    return /^cred:[a-z0-9]+:[a-z0-9-]+(?::[a-z0-9-]+)?$/.test(id) ? id : "";
  }

  function submissionItemUrl(itemId) {
    const segment = itemIdPathSegment(itemId);
    return segment ? `${apiBase}/submissions/credential/${segment}` : "";
  }

  async function fetchLookup(type, query) {
    const response = await fetch(`${apiBase}/lookups/${type}?q=${encodeURIComponent(query)}`, {
      credentials: "same-origin",
      headers: headers(),
    });
    const json = await response.json().catch(() => ({}));
    if (!response.ok) throw new Error(json.message || "Lookup failed.");
    return Array.isArray(json.content) ? json.content : [];
  }

  function renderLookupResults(list, results, onSelect) {
    results.innerHTML = list
      .map((item, index) => `
        <li><button type="button" data-index="${index}" class="fides-lookup-option">
          <span class="fides-lookup-option-main"><strong>${escapeHtml(item.label || item.id)}</strong>${item.subtitle ? `<small>${escapeHtml(item.subtitle)}</small>` : ""}</span>
          <span class="fides-lookup-option-action">Select</span>
        </button></li>`)
      .join("");
    results.querySelectorAll("[data-index]").forEach((button) => {
      button.addEventListener("click", () => onSelect(list[Number(button.dataset.index)]));
    });
  }

  function wireLookup(input, type, onSelect) {
    const row = input.closest(".fides-lookup-field, .fides-reference-picker");
    const results = row.querySelector(".fides-lookup-results");
    const hint = row.querySelector(".fides-lookup-hint");
    let timer;
    input.addEventListener("input", () => {
      clearTimeout(timer);
      const query = input.value.trim();
      results.innerHTML = "";
      hint.hidden = true;
      if (query.length < 2) return;
      timer = setTimeout(async () => {
        try {
          const items = await fetchLookup(type, query);
          hint.hidden = false;
          hint.textContent = items.length ? `${items.length} match${items.length === 1 ? "" : "es"} — click to select` : "No matches.";
          renderLookupResults(items, results, (item) => {
            results.innerHTML = "";
            hint.hidden = true;
            input.value = "";
            onSelect(item);
          });
        } catch (error) {
          hint.hidden = false;
          hint.textContent = error.message || "Lookup failed.";
        }
      }, 250);
    });
  }

  function normalizeAuthority(value) {
    return String(value || "")
      .normalize("NFKD")
      .replace(/[\u0300-\u036f]/g, "")
      .toLowerCase()
      .replace(/[^a-z0-9]+/g, "");
  }

  function normalizeKey(value) {
    return String(value || "")
      .toLowerCase()
      .replace(/[^a-z0-9-]+/g, "-")
      .replace(/-+/g, "-")
      .replace(/^-+|-+$/g, "");
  }

  function slugify(value) {
    return String(value || "")
      .normalize("NFKD")
      .replace(/[\u0300-\u036f]/g, "")
      .toLowerCase()
      .replace(/[^a-z0-9]+/g, "-")
      .replace(/-+/g, "-")
      .replace(/^-+|-+$/g, "");
  }

  function updateGeneratedFields() {
    if (mode === "update") return;
    credentialSlug.value = slugify(displayName.value);
    const key = normalizeKey(displayName.value);
    credentialKey.value = key;
    const authority = normalizeAuthority(authorityName.value);
    // Canonical catalog id is the attestation type (no format segment).
    credentialId.value = authority && key ? `cred:${authority}:${key}` : "";
  }

  function updateDescriptionCounter() {
    const maxLength = Number(description.maxLength) || 2000;
    descriptionCounter.textContent =
      `${String(description.value || "").length.toLocaleString("en-US")} / ${maxLength.toLocaleString("en-US")} characters`;
  }

  function updateNativeIdentifierUi() {
    const nativeIdentifier = root.querySelector("#fides-credential-native-identifier");
    const nativeType = root.querySelector("#fides-credential-native-identifier-type");
    nativeType.required = Boolean(nativeIdentifier.value.trim());
  }

  function renderExtendedCredentials() {
    const mount = root.querySelector("#fides-credential-extends-chips");
    mount.innerHTML = extendedCredentials
      .map((item) => `<span class="fides-reference-chip">${escapeHtml(item.displayName || item.id)}
        <button type="button" data-ref-id="${escapeHtml(item.id)}" aria-label="Remove ${escapeHtml(item.displayName || item.id)}">×</button>
      </span>`)
      .join("");
    mount.querySelectorAll("[data-ref-id]").forEach((button) => {
      button.addEventListener("click", () => {
        extendedCredentials = extendedCredentials.filter((item) => item.id !== button.dataset.refId);
        renderExtendedCredentials();
      });
    });
  }

  function addExtendedCredential(item) {
    const ref = { id: String(item.id || "").trim() };
    if (!itemIdPathSegment(ref.id) || ref.id === credentialId.value) return;
    const label = String(item.label || "").trim();
    if (label && label !== ref.id) ref.displayName = label;
    if (!extendedCredentials.some((value) => value.id === ref.id)) extendedCredentials.push(ref);
    renderExtendedCredentials();
  }

  function renderVocabularies() {
    const mount = root.querySelector("#fides-credential-vocabularies");
    mount.innerHTML = vocabularies
      .map((vocabulary, index) => `
        <div class="fides-repeatable-item" data-vocabulary-index="${index}">
          <div class="fides-repeatable-item-heading">
            <strong>Vocabulary ${index + 1}</strong>
            <button type="button" class="fides-repeatable-remove" data-remove-vocabulary="${index}">Remove</button>
          </div>
          <div class="fides-form-grid fides-form-grid-pair">
            <div class="fides-form-row">
              <label for="fides-vocabulary-name-${index}">Name *</label>
              <p class="fides-help">The recognizable name of the vocabulary or data model.</p>
              <input id="fides-vocabulary-name-${index}" data-vocabulary-field="name" required maxlength="200" value="${escapeHtml(vocabulary.name || "")}" />
            </div>
            <div class="fides-form-row">
              <label for="fides-vocabulary-url-${index}">URL</label>
              <p class="fides-help">A public link to the vocabulary or its documentation.</p>
              <input id="fides-vocabulary-url-${index}" data-vocabulary-field="url" type="url" value="${escapeHtml(vocabulary.url || "")}" placeholder="https://…" />
            </div>
          </div>
          <div class="fides-form-grid fides-form-grid-pair">
            <div class="fides-form-row">
              <label for="fides-vocabulary-authority-name-${index}">Authority name</label>
              <p class="fides-help">The organization or standards body maintaining this vocabulary.</p>
              <input id="fides-vocabulary-authority-name-${index}" data-vocabulary-field="authorityName" maxlength="200" value="${escapeHtml(vocabulary.authority?.name || "")}" />
            </div>
            <div class="fides-form-row">
              <label for="fides-vocabulary-authority-url-${index}">Authority URL</label>
              <p class="fides-help">The official website of the vocabulary authority.</p>
              <input id="fides-vocabulary-authority-url-${index}" data-vocabulary-field="authorityUrl" type="url" value="${escapeHtml(vocabulary.authority?.url || "")}" placeholder="https://…" />
            </div>
          </div>
        </div>`)
      .join("");
    mount.querySelectorAll("[data-remove-vocabulary]").forEach((button) => {
      button.addEventListener("click", () => {
        collectVocabularies();
        vocabularies.splice(Number(button.dataset.removeVocabulary), 1);
        renderVocabularies();
      });
    });
  }

  function collectVocabularies() {
    vocabularies = Array.from(root.querySelectorAll("[data-vocabulary-index]")).map((item) => {
      const value = (field) => item.querySelector(`[data-vocabulary-field="${field}"]`).value.trim();
      const authority = {};
      if (value("authorityName")) authority.name = value("authorityName");
      if (value("authorityUrl")) authority.url = value("authorityUrl");
      return {
        name: value("name"),
        ...(value("url") ? { url: value("url") } : {}),
        ...(Object.keys(authority).length ? { authority } : {}),
      };
    });
  }

  function renderTrustedAuthorities() {
    const mount = root.querySelector("#fides-credential-trusted-authorities");
    if (!trustedAuthorities.length) {
      mount.innerHTML = '<p class="fides-form-empty-hint">No trusted authorities added yet.</p>';
      return;
    }
    mount.innerHTML = trustedAuthorities
      .map((entry, index) => `
        <div class="fides-repeatable-item" data-trusted-index="${index}">
          <div class="fides-repeatable-item-heading">
            <strong>Trusted Authority ${index + 1}</strong>
            <button type="button" class="fides-repeatable-remove" data-remove-trusted="${index}">Remove</button>
          </div>
          <div class="fides-form-grid fides-form-grid-pair">
            <div class="fides-form-row">
              <label for="fides-trusted-framework-${index}">Framework type *</label>
              <p class="fides-help">TS11 frameworkType for this trust anchor.</p>
              <select id="fides-trusted-framework-${index}" data-trusted-field="frameworkType" required>
                ${options("frameworkTypes", entry.frameworkType || "", true)}
              </select>
            </div>
            <div class="fides-form-row">
              <label for="fides-trusted-registry-${index}">Registry id *</label>
              <p class="fides-help">Trust scheme catalog id, e.g. treg:aamva-mdl:dts-vical.</p>
              <input id="fides-trusted-registry-${index}" data-trusted-field="registryId" required maxlength="200"
                value="${escapeHtml(entry.registryId || "")}" placeholder="treg:scheme:registry" spellcheck="false" />
            </div>
          </div>
          <div class="fides-form-grid fides-form-grid-pair">
            <div class="fides-form-row">
              <label for="fides-trusted-scheme-${index}">Scheme id</label>
              <p class="fides-help">Optional. Derived from the registry when omitted.</p>
              <input id="fides-trusted-scheme-${index}" data-trusted-field="schemeId" maxlength="120"
                value="${escapeHtml(entry.schemeId || "")}" placeholder="scheme:…" spellcheck="false" />
            </div>
            <div class="fides-form-row">
              <label for="fides-trusted-values-${index}">Anchor values</label>
              <p class="fides-help">Optional public anchor values (comma-separated), e.g. an AKI.</p>
              <input id="fides-trusted-values-${index}" data-trusted-field="values" maxlength="500"
                value="${escapeHtml(Array.isArray(entry.values) ? entry.values.join(", ") : "")}"
                placeholder="optional, comma-separated" spellcheck="false" />
            </div>
          </div>
        </div>`)
      .join("");
    mount.querySelectorAll("[data-remove-trusted]").forEach((button) => {
      button.addEventListener("click", () => {
        collectTrustedAuthorities();
        trustedAuthorities.splice(Number(button.dataset.removeTrusted), 1);
        renderTrustedAuthorities();
      });
    });
  }

  function collectTrustedAuthorities() {
    trustedAuthorities = Array.from(root.querySelectorAll("[data-trusted-index]")).map((item) => {
      const value = (field) => item.querySelector(`[data-trusted-field="${field}"]`)?.value.trim() || "";
      const values = value("values")
        .split(",")
        .map((part) => part.trim())
        .filter((part, index, all) => part && all.indexOf(part) === index);
      return {
        frameworkType: value("frameworkType"),
        registryId: value("registryId"),
        ...(value("schemeId") ? { schemeId: value("schemeId") } : {}),
        ...(values.length ? { values } : {}),
      };
    });
  }

  async function prefillAuthorityFromOrganization(item) {
    authorityName.value = String(item.label || item.id || "");
    root.querySelector("#fides-credential-authority-url").value = "";
    updateGeneratedFields();
    const orgId = String(item.id || "").trim();
    if (!/^org:[a-z0-9]+(?:-[a-z0-9]+)*$/.test(orgId)) return;
    try {
      const response = await fetch(`${apiBase}/submissions/organization/${orgId}`, {
        credentials: "same-origin",
        headers: headers(),
      });
      const json = await response.json().catch(() => ({}));
      if (!response.ok) return;
      const payload = json.payload || {};
      authorityName.value = String(payload.name || payload.legalName || item.label || item.id || "");
      root.querySelector("#fides-credential-authority-url").value = String(payload.website || "");
      updateGeneratedFields();
    } catch (_error) {
      // The selected organization label remains a valid authority default.
    }
  }

  function selectedValues(name) {
    return Array.from(root.querySelectorAll(`input[name="${name}"]:checked`)).map((input) => input.value);
  }

  function setSelectedValues(name, values) {
    const selected = new Set(Array.isArray(values) ? values.map(String) : []);
    root.querySelectorAll(`input[name="${name}"]`).forEach((input) => {
      input.checked = selected.has(input.value);
    });
  }

  function showSelection(label) {
    selection.hidden = false;
    primary.hidden = true;
    fields.hidden = false;
    additionalSections.hidden = false;
    submitBlock.hidden = false;
    selectionLabel.textContent = label;
    root.classList.add("fides-cxf--revealed");
  }

  function showDone() {
    const doneEl = root.querySelector("#fides-cxf-done");
    const intro = root.querySelector(".fides-cxf-intro");
    if (!doneEl) return;
    doneEl.querySelector("#fides-cxf-done-title").textContent =
      mode === "update" ? "Update received" : "Listing received";
    doneEl.querySelector("#fides-cxf-done-text").textContent =
      mode === "update"
        ? "Your update proposal was received. It will be reviewed before publication."
        : "Your submission was received. It will be reviewed before publication.";
    doneEl.hidden = false;
    if (intro) intro.hidden = true;
    form.hidden = true;
    doneEl.focus();
  }

  function fill(payload) {
    selectedOrg = { id: String(payload.orgId || ""), label: String(payload.orgId || "") };
    credentialId.value = String(payload.id || selectedCredentialId);
    const parts = credentialId.value.split(":");
    credentialKey.value = parts[2] || "";
    displayName.value = payload.displayName || "";
    credentialSlug.value = payload.slug || slugify(displayName.value);
    description.value = payload.shortDescription || "";
    const sourceNote = root.querySelector("#fides-credential-description-source");
    const schemaText = !description.value && config.schemaNotes ? String(config.schemaNotes[String(payload.id || "")] || "") : "";
    if (sourceNote) {
      sourceNote.hidden = schemaText === "";
      sourceNote.textContent = schemaText === ""
        ? ""
        : `Shown on the detail page, from the schema file: ${schemaText} This is not the authored short description. Leaving this field empty keeps that text.`;
    }
    authorityName.value = payload.authority?.name || "";
    root.querySelector("#fides-credential-authority-url").value = payload.authority?.url || "";
    root.querySelector("#fides-credential-subject-type").value = payload.subjectType || "";
    vcFormat.value = payload.vcFormat || (parts[3] || "").replaceAll("-", "_");
    root.querySelector("#fides-credential-version").value = payload.version || "";
    root.querySelector("#fides-credential-native-identifier").value = payload.nativeIdentifier || "";
    root.querySelector("#fides-credential-native-identifier-type").value = payload.nativeIdentifierType || "";
    root.querySelector("#fides-credential-schema-url").value = payload.schemaUrl || "";
    root.querySelector("#fides-credential-schema-type").value = payload.schemaType || "";
    root.querySelector("#fides-credential-rulebook-url").value = payload.rulebookUrl || "";
    root.querySelector("#fides-credential-rulebook-integrity").value = payload.rulebookIntegrity || "";
    root.querySelector("#fides-credential-attestation-los").value = payload.attestationLoS || "";
    root.querySelector("#fides-credential-binding-type").value = payload.bindingType || "";
    root.querySelector("#fides-credential-category").value = payload.category || "";
    root.querySelector("#fides-credential-tags").value = Array.isArray(payload.tags) ? payload.tags.join(", ") : "";
    setSelectedValues("sectors", payload.sectors);
    setSelectedValues("ecosystems", payload.ecosystems);
    setSelectedValues("themes", payload.themes);
    extendedCredentials = Array.isArray(payload.extends) ? payload.extends : [];
    vocabularies = Array.isArray(payload.vocabularies) ? payload.vocabularies : [];
    trustedAuthorities = Array.isArray(payload.trustedAuthorities)
      ? payload.trustedAuthorities.map((entry) => ({
          frameworkType: String(entry?.frameworkType || ""),
          registryId: String(entry?.registryId || ""),
          ...(entry?.schemeId ? { schemeId: String(entry.schemeId) } : {}),
          ...(Array.isArray(entry?.values) && entry.values.length
            ? { values: entry.values.map(String) }
            : {}),
        }))
      : [];
    renderExtendedCredentials();
    renderVocabularies();
    renderTrustedAuthorities();
    updateDescriptionCounter();
    updateNativeIdentifierUi();
  }

  async function loadCredential(id) {
    setMessage("Loading credential details…");
    const url = submissionItemUrl(id);
    if (!url) throw new Error("The selected credential has an invalid ID.");
    const response = await fetch(url, { credentials: "same-origin", headers: headers() });
    const json = await response.json().catch(() => ({}));
    if (!response.ok) throw new Error(json.message || "Could not load credential details.");
    fill(json.payload || {});
    showSelection(`${json.payload?.displayName || id} (${id})`);
    setMessage("");
  }

  function buildPayload() {
    collectVocabularies();
    collectTrustedAuthorities();
    const authority = { name: authorityName.value.trim() };
    const authorityUrl = root.querySelector("#fides-credential-authority-url").value.trim();
    if (authorityUrl) authority.url = authorityUrl;
    const tags = root.querySelector("#fides-credential-tags").value
      .split(",")
      .map((tag) => tag.trim())
      .filter((tag, index, all) => tag && all.indexOf(tag) === index);
    const payload = {
      orgId: String(selectedOrg?.id || ""),
      id: credentialId.value.trim(),
      slug: credentialSlug.value.trim(),
      displayName: displayName.value.trim(),
      shortDescription: description.value.trim(),
      authority,
      subjectType: root.querySelector("#fides-credential-subject-type").value,
      vcFormat: vcFormat.value,
      version: root.querySelector("#fides-credential-version").value.trim(),
      nativeIdentifier: root.querySelector("#fides-credential-native-identifier").value.trim(),
      nativeIdentifierType: root.querySelector("#fides-credential-native-identifier-type").value,
      schemaUrl: root.querySelector("#fides-credential-schema-url").value.trim(),
      schemaType: root.querySelector("#fides-credential-schema-type").value,
      rulebookUrl: root.querySelector("#fides-credential-rulebook-url").value.trim(),
      rulebookIntegrity: root.querySelector("#fides-credential-rulebook-integrity").value.trim(),
      attestationLoS: root.querySelector("#fides-credential-attestation-los").value,
      bindingType: root.querySelector("#fides-credential-binding-type").value,
      sectors: selectedValues("sectors"),
      ecosystems: selectedValues("ecosystems"),
      themes: selectedValues("themes"),
      category: root.querySelector("#fides-credential-category").value,
      tags,
      extends: extendedCredentials,
      vocabularies,
      trustedAuthorities,
    };
    return payload;
  }

  wireLookup(primarySearch, mode === "update" ? "credential" : "organization", async (item) => {
    if (mode === "create") {
      selectedOrg = { id: String(item.id || ""), label: String(item.label || item.id || "") };
      showSelection(`${selectedOrg.label} (${selectedOrg.id})`);
      await prefillAuthorityFromOrganization(item);
    } else {
      selectedCredentialId = String(item.id || "");
      try {
        await loadCredential(selectedCredentialId);
      } catch (error) {
        setMessage(error.message, "error");
      }
    }
  });
  wireLookup(root.querySelector("#fides-credential-extends-search"), "credential", addExtendedCredential);

  root.querySelector("#fides-credential-add-vocabulary").addEventListener("click", () => {
    collectVocabularies();
    vocabularies.push({ name: "", url: "" });
    renderVocabularies();
    root.querySelector("[data-vocabulary-index]:last-child input")?.focus();
  });

  root.querySelector("#fides-credential-add-trusted-authority").addEventListener("click", () => {
    collectTrustedAuthorities();
    trustedAuthorities.push({ frameworkType: "", registryId: "" });
    renderTrustedAuthorities();
    root.querySelector("[data-trusted-index]:last-child select, [data-trusted-index]:last-child input")?.focus();
  });

  root.querySelector("#fides-credential-change").addEventListener("click", () => {
    selectedCredentialId = "";
    selectedOrg = null;
    extendedCredentials = [];
    vocabularies = [];
    trustedAuthorities = [];
    form.reset();
    credentialId.value = "";
    credentialSlug.value = "";
    renderExtendedCredentials();
    renderVocabularies();
    renderTrustedAuthorities();
    updateDescriptionCounter();
    selection.hidden = true;
    primary.hidden = false;
    fields.hidden = true;
    additionalSections.hidden = true;
    submitBlock.hidden = true;
    root.classList.remove("fides-cxf--revealed");
    primarySearch.focus();
    setMessage("");
  });

  displayName.addEventListener("input", updateGeneratedFields);
  authorityName.addEventListener("input", updateGeneratedFields);
  vcFormat.addEventListener("change", updateGeneratedFields);
  description.addEventListener("input", updateDescriptionCounter);
  root.querySelector("#fides-credential-native-identifier").addEventListener("input", updateNativeIdentifierUi);
  form.addEventListener("input", (event) => {
    const control = event.target;
    if (!(control instanceof HTMLElement)) return;
    control.classList.remove("fides-form-field-invalid");
    control.removeAttribute("aria-invalid");
    const row = control.closest(".fides-form-row, .fides-consent");
    if (row) row.classList.remove("fides-form-row--invalid", "fides-consent--invalid");
  });
  updateDescriptionCounter();
  updateNativeIdentifierUi();
  renderTrustedAuthorities();

  form.addEventListener("submit", async (event) => {
    event.preventDefault();
    clearValidation();
    setMessage("");
    updateGeneratedFields();
    updateNativeIdentifierUi();
    if (!form.checkValidity()) {
      const invalid = form.querySelector(":invalid");
      highlightInvalid(invalid);
      setMessage("Please complete all required fields.", "error");
      invalid?.focus();
      form.reportValidity();
      return;
    }
    if (!contactEmail) {
      setMessage("Your account needs a valid email address.", "error");
      return;
    }
    if (!selectedValues("sectors").length) {
      const firstSector = root.querySelector('input[name="sectors"]');
      highlightInvalid(firstSector);
      setMessage("Select at least one sector.", "error");
      firstSector?.focus();
      return;
    }
    if (!selectedValues("ecosystems").length) {
      const firstEcosystem = root.querySelector('input[name="ecosystems"]');
      highlightInvalid(firstEcosystem);
      setMessage("Select at least one ecosystem.", "error");
      firstEcosystem?.focus();
      return;
    }
    const payload = buildPayload();
    if (!payload.orgId || !itemIdPathSegment(payload.id)) {
      setMessage("Select an organization and enter valid credential identity fields.", "error");
      return;
    }
    if (!payload.slug) {
      setMessage("Enter a display name that can be used as a slug.", "error");
      highlightInvalid(displayName);
      displayName.focus();
      return;
    }
    const incompleteVocabularyAuthority = Array.from(root.querySelectorAll("[data-vocabulary-index]")).find((item) => {
      const name = item.querySelector('[data-vocabulary-field="authorityName"]')?.value.trim();
      const url = item.querySelector('[data-vocabulary-field="authorityUrl"]')?.value.trim();
      return url && !name;
    });
    if (incompleteVocabularyAuthority) {
      const control = incompleteVocabularyAuthority.querySelector('[data-vocabulary-field="authorityName"]');
      highlightInvalid(control);
      setMessage("Enter an authority name when an authority URL is provided.", "error");
      control?.focus();
      return;
    }
    const url = mode === "update" ? submissionItemUrl(selectedCredentialId) : `${apiBase}/submissions/credential`;
    if (!url) {
      setMessage("Select a valid credential before submitting the update.", "error");
      return;
    }
    setMessage("Submitting…");
    submitButton.disabled = true;
    form.setAttribute("aria-busy", "true");
    try {
      const response = await fetch(url, {
        method: "POST",
        credentials: "same-origin",
        headers: headers(true),
        body: JSON.stringify(payload),
      });
      const json = await response.json().catch(() => ({}));
      if (!response.ok) throw new Error(json.message || "Submission failed.");
      setMessage("");
      showDone();
    } catch (error) {
      setMessage(error.message || "Submission failed due to a network error.", "error");
    } finally {
      submitButton.disabled = false;
      form.removeAttribute("aria-busy");
    }
  });

  const navLinks = Array.from(root.querySelectorAll("[data-cxf-nav]"));
  function setCurrentNav(key) {
    navLinks.forEach((link) => {
      if (link.getAttribute("data-cxf-nav") === key) link.setAttribute("aria-current", "true");
      else link.removeAttribute("aria-current");
    });
  }
  if (navLinks[0]) setCurrentNav(navLinks[0].getAttribute("data-cxf-nav"));
  navLinks.forEach((link) => {
    link.addEventListener("click", (event) => {
      const key = link.getAttribute("data-cxf-nav");
      const target = root.querySelector(`#fides-cxf-section-${key}`);
      if (!target) return;
      event.preventDefault();
      setCurrentNav(key);
      target.scrollIntoView({ behavior: "smooth", block: "start" });
      if (target instanceof HTMLDetailsElement && !target.open) target.open = true;
      const heading = target.querySelector("h3, summary");
      if (heading instanceof HTMLElement) heading.focus({ preventScroll: true });
    });
  });
  if ("IntersectionObserver" in window) {
    const sections = Array.from(root.querySelectorAll("[data-cxf-section]"));
    const observer = new IntersectionObserver(
      (entries) => {
        const visible = entries
          .filter((entry) => entry.isIntersecting)
          .sort((a, b) => b.intersectionRatio - a.intersectionRatio)[0];
        if (visible && visible.target.getAttribute("data-cxf-section")) {
          setCurrentNav(visible.target.getAttribute("data-cxf-section"));
        }
      },
      { rootMargin: "-20% 0px -55% 0px", threshold: [0.1, 0.35, 0.6] }
    );
    sections.forEach((section) => observer.observe(section));
  }

  const doneAgain = root.querySelector("#fides-cxf-done-again");
  if (doneAgain) {
    doneAgain.addEventListener("click", () => {
      window.location.reload();
    });
  }

  if (mode === "update" && selectedCredentialId) {
    loadCredential(selectedCredentialId).catch((error) => setMessage(error.message, "error"));
  }
})();
