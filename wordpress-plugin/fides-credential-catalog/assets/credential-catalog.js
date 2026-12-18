(function () {
  "use strict";

  const config = window.fidesCredentialCatalog || {};
  const RATINGS_API_BASE = config.ratingsApiBase ? String(config.ratingsApiBase).trim().replace(/\/$/, "") : "";
  const RATINGS_NONCE = config.ratingsNonce ? String(config.ratingsNonce) : "";
  const RATINGS_IS_LOGGED_IN = !!config.ratingsIsLoggedIn;
  const RATINGS_LOGIN_URL = config.ratingsLoginUrl ? String(config.ratingsLoginUrl) : "";
  const ASK_FIDES_AVAILABLE = !!config.askFidesAvailable;
  const ASK_FIDES_PLACEHOLDER = String(config.askFidesPlaceholder || "Ask anything about credentials…");
  const RATINGS_BATCH_LIMIT = 100;
  const ECOSYSTEM_EXPLORER_URL = config.ecosystemExplorerUrl
    ? String(config.ecosystemExplorerUrl).trim()
    : "https://fides.community/topics/ecosystem-explorer/";
  const root = document.getElementById("fides-credential-catalog-root");
  if (!root) return;

  const VC_FORMAT_LABELS = {
    sd_jwt_vc: "SD-JWT VC",
    mdoc: "ISO mDoc",
    jwt_vc: "JWT VC",
    vcdm_1_1: "VCDM1.1",
    vcdm_2_0: "VCDM2.0",
    anoncreds: "AnonCreds",
    idemix: "Idemix",
    apple_wallet_pass: "Apple Wallet Pass",
    google_wallet_pass: "Google Wallet Pass",
    acdc: "ACDC",
  };

  /** ARF TS11 attestationLoS, expressed as ISO/IEC 18045 attack potential. */
  const ATTESTATION_LOS_LABELS = {
    iso_18045_basic: "Basic (ISO/IEC 18045)",
    "iso_18045_enhanced-basic": "Enhanced basic (ISO/IEC 18045)",
    iso_18045_moderate: "Moderate (ISO/IEC 18045)",
    iso_18045_high: "High (ISO/IEC 18045)",
  };

  /** ARF TS11 bindingType. */
  const BINDING_TYPE_LABELS = {
    claim: "Claim-based",
    key: "Key-bound",
    biometric: "Biometric",
    none: "Not bound",
  };

  function attestationLoSLabel(code) {
    return ATTESTATION_LOS_LABELS[code] || String(code || "");
  }

  function bindingTypeLabel(code) {
    return BINDING_TYPE_LABELS[code] || String(code || "");
  }

  /**
   * FIDES vcFormat / formats[].formatIdentifier → TS11 formatIdentifier.
   * Formats without a TS11 counterpart are omitted from SchemaMeta checks.
   */
  /** FIDES vcFormat → TS11 formatIdentifier (and identity for already-TS11 codes). */
  const TS11_FORMAT_IDENTIFIERS = {
    sd_jwt_vc: "dc+sd-jwt",
    mdoc: "mso_mdoc",
    jwt_vc: "jwt_vc_json",
    vcdm_1_1: "ldp_vc",
    vcdm_2_0: "ldp_vc",
    "dc+sd-jwt": "dc+sd-jwt",
    mso_mdoc: "mso_mdoc",
    jwt_vc_json: "jwt_vc_json",
    "jwt_vc_json-ld": "jwt_vc_json-ld",
    ldp_vc: "ldp_vc",
  };

  /** Preferred FIDES vcFormat label for a TS11 formatIdentifier (tooltip only). */
  const TS11_TO_FIDES_FORMAT_LABEL = {
    "dc+sd-jwt": "SD-JWT VC",
    mso_mdoc: "ISO mDoc",
    jwt_vc_json: "JWT VC",
    "jwt_vc_json-ld": "JWT VC JSON-LD",
    ldp_vc: "LDP VC",
  };

  const TS11_BADGE_TITLE =
    "Has the required ARF TS11 SchemaMeta fields for a catalogue-of-attestations entry.";
  const TS11_SPEC_URL =
    "https://github.com/eu-digital-identity-wallet/eudi-doc-standards-and-technical-specifications/blob/main/docs/technical-specifications/ts11-interfaces-and-formats-for-catalogue-of-attributes-and-catalogue-of-schemes.md";

  function toTs11FormatIdentifier(formatIdentifier) {
    if (!formatIdentifier) return "";
    return TS11_FORMAT_IDENTIFIERS[formatIdentifier] || "";
  }

  function credentialFormatIdentifiers(credential) {
    if (!credential) return [];
    if (Array.isArray(credential.formats) && credential.formats.length > 0) {
      return credential.formats
        .map((format) => format && format.formatIdentifier)
        .filter(Boolean);
    }
    return credential.vcFormat ? [credential.vcFormat] : [];
  }

  /** TS11 SchemaMeta supportedFormats only (unmappable formats omitted — for badge / conformance). */
  function credentialTs11Formats(credential) {
    const seen = new Set();
    const out = [];
    for (const id of credentialFormatIdentifiers(credential)) {
      const ts11 = toTs11FormatIdentifier(id);
      if (!ts11 || seen.has(ts11)) continue;
      seen.add(ts11);
      out.push(ts11);
    }
    return out;
  }

  /**
   * Formats shown in Schema metadata: TS11 wire codes when available, otherwise the
   * FIDES vcFormat label (AnonCreds, ACDC, …) so non-TS11 credentials keep a format.
   */
  function credentialSupportedFormatsForDisplay(credential) {
    const seen = new Set();
    const out = [];
    for (const id of credentialFormatIdentifiers(credential)) {
      const ts11 = toTs11FormatIdentifier(id);
      const code = ts11 || id;
      if (seen.has(code)) continue;
      seen.add(code);
      out.push({
        code,
        label: ts11
          ? ts11
          : (VC_FORMAT_LABELS[id] || id),
        title: ts11
          ? (TS11_TO_FIDES_FORMAT_LABEL[ts11] ? `${ts11} (${TS11_TO_FIDES_FORMAT_LABEL[ts11]})` : ts11)
          : (VC_FORMAT_LABELS[id] || id),
        isTs11: Boolean(ts11),
      });
    }
    return out;
  }

  /** Short labels for the list Format column (avoid wrapping "SD-JWT VC"). */
  const LIST_FORMAT_SHORT_LABELS = {
    sd_jwt_vc: "SD-JWT",
    mdoc: "mDoc",
    jwt_vc: "JWT VC",
    vcdm_1_1: "VCDM1.1",
    vcdm_2_0: "VCDM2.0",
    anoncreds: "AnonCreds",
    idemix: "Idemix",
    apple_wallet_pass: "Apple Pass",
    google_wallet_pass: "Google Pass",
    acdc: "ACDC",
    "dc+sd-jwt": "SD-JWT",
    mso_mdoc: "mDoc",
    jwt_vc_json: "JWT VC",
    "jwt_vc_json-ld": "JWT VC",
    ldp_vc: "LDP VC",
  };

  function credentialFormatsForList(credential) {
    const seen = new Set();
    const out = [];
    for (const id of credentialFormatIdentifiers(credential)) {
      const ts11 = toTs11FormatIdentifier(id);
      const short = LIST_FORMAT_SHORT_LABELS[id]
        || (ts11 && LIST_FORMAT_SHORT_LABELS[ts11])
        || VC_FORMAT_LABELS[id]
        || id;
      if (!short || seen.has(short)) continue;
      seen.add(short);
      out.push({
        short,
        title: VC_FORMAT_LABELS[id]
          || (ts11 && TS11_TO_FIDES_FORMAT_LABEL[ts11])
          || short,
      });
    }
    return out;
  }

  function renderCredentialFormatCell(credential) {
    const formats = credentialFormatsForList(credential);
    if (!formats.length) {
      return `<div class="fides-row-format">—</div>`;
    }
    const title = formats.map((f) => f.title).join(", ");
    return `<div class="fides-row-format" title="${escapeHtml(title)}">${formats.map((f) =>
      `<span class="fides-tag credential-format fides-tag-format-list">${escapeHtml(f.short)}</span>`
    ).join("")}</div>`;
  }

  /**
   * Per-format schema links for Schema metadata (formats[].schemaURIs, then top-level).
   */
  function credentialSchemaLinksForDisplay(credential) {
    if (!credential) return [];
    const out = [];
    const seen = new Set();
    const add = (uri, schemaType, formatId) => {
      const u = trimStr(uri);
      if (!u || seen.has(u)) return;
      seen.add(u);
      const fid = trimStr(formatId);
      const ts11 = toTs11FormatIdentifier(fid);
      out.push({
        uri: u,
        schemaType: trimStr(schemaType) || "",
        formatCode: ts11 || fid,
        formatTitle: ts11
          ? (TS11_TO_FIDES_FORMAT_LABEL[ts11] ? `${ts11} (${TS11_TO_FIDES_FORMAT_LABEL[ts11]})` : ts11)
          : (VC_FORMAT_LABELS[fid] || fid),
      });
    };
    if (Array.isArray(credential.formats)) {
      for (const format of credential.formats) {
        if (!format || typeof format !== "object") continue;
        const fid = format.formatIdentifier || "";
        if (Array.isArray(format.schemaURIs)) {
          for (const entry of format.schemaURIs) {
            if (!entry || typeof entry !== "object") continue;
            add(entry.uri, entry.schemaType, entry.formatIdentifier || fid);
          }
        }
      }
    }
    if (Array.isArray(credential.schemaURIs)) {
      for (const entry of credential.schemaURIs) {
        if (!entry || typeof entry !== "object") continue;
        add(entry.uri, entry.schemaType, entry.formatIdentifier || credential.vcFormat);
      }
    }
    if (trimStr(credential.schemaUrl)) {
      add(credential.schemaUrl, credential.schemaType, credential.vcFormat);
    }
    return out;
  }

  /**
   * Supported formats + per-format schema links in one row.
   * Format stays a plain chip; "Schema" is a separate labeled link (clearer than
   * turning the chip itself into a deeplink).
   */
  function renderSupportedFormatsWithSchemasHtml(credential) {
    const formats = credentialSupportedFormatsForDisplay(credential);
    const schemas = credentialSchemaLinksForDisplay(credential);
    const schemaByCode = new Map();
    for (const schema of schemas) {
      if (schema.formatCode && !schemaByCode.has(schema.formatCode)) {
        schemaByCode.set(schema.formatCode, schema);
      }
    }
    const usedUris = new Set();
    const pairs = [];
    for (const format of formats) {
      const schema = schemaByCode.get(format.code) || null;
      if (schema) usedUris.add(schema.uri);
      pairs.push({ format, schema });
    }
    for (const schema of schemas) {
      if (usedUris.has(schema.uri)) continue;
      pairs.push({
        format: {
          code: schema.formatCode || "schema",
          label: schema.formatCode || "Schema",
          title: schema.formatTitle || schema.formatCode || "Schema",
          isTs11: Boolean(toTs11FormatIdentifier(schema.formatCode)),
        },
        schema,
      });
    }
    let html = "";
    if (pairs.length > 0) {
      const wide = pairs.length > 1;
      html += `
                  <div class="fides-kv-row${wide ? " fides-kv-row-wide" : ""}">
                    <span class="fides-kv-key">Supported formats</span>
                    <span class="fides-kv-val fides-kv-tags">${pairs.map(({ format, schema }) => {
                      const tagClass = `fides-tag credential-format${format.isTs11 ? "" : " credential-format--other"}`;
                      const chip = `<span class="${tagClass}" title="${escapeHtml(format.title)}">${escapeHtml(format.label)}</span>`;
                      if (!schema) return chip;
                      return `<span class="fides-format-with-schema">${chip}<a href="${escapeHtml(schema.uri)}" target="_blank" rel="noopener" class="fides-modal-link-inline fides-schema-link" title="${escapeHtml(`Open JSON Schema for ${format.title}`)}" onclick="event.stopPropagation();">${icons.externalLinkSmall} Schema</a></span>`;
                    }).join("")}</span>
                  </div>`;
    } else if (credential.schemaType) {
      html += `
                  <div class="fides-kv-row">
                    <span class="fides-kv-key">Schema type</span>
                    <span class="fides-kv-val">${escapeHtml(credential.schemaType)}</span>
                  </div>`;
    }
    return html;
  }

  function credentialHasSchemaUri(credential) {
    if (!credential) return false;
    if (trimStr(credential.schemaUrl)) return true;
    if (Array.isArray(credential.schemaURIs) && credential.schemaURIs.some((u) => u && trimStr(u.uri))) {
      return true;
    }
    if (Array.isArray(credential.formats)) {
      return credential.formats.some(
        (f) => Array.isArray(f.schemaURIs) && f.schemaURIs.some((u) => u && trimStr(u.uri))
      );
    }
    return false;
  }

  /** True when the credential has the required ARF TS11 SchemaMeta field set (plan §4.3 "full"). */
  function isTs11SchemaMetaComplete(credential) {
    if (!credential) return false;
    const rulebook = trimStr(credential.rulebookUrl || credential.rulebookURI);
    return !!(
      trimStr(credential.attestationLoS) &&
      trimStr(credential.bindingType) &&
      rulebook &&
      credentialTs11Formats(credential).length > 0 &&
      credentialHasSchemaUri(credential)
    );
  }

  function hasSchemaMetadataFields(credential) {
    if (!credential) return false;
    const ta = Array.isArray(credential.resolvedTrustedAuthorities)
      ? credential.resolvedTrustedAuthorities
      : Array.isArray(credential.trustedAuthorities)
        ? credential.trustedAuthorities
        : [];
    return !!(
      trimStr(credential.attestationLoS) ||
      trimStr(credential.bindingType) ||
      trimStr(credential.rulebookUrl || credential.rulebookURI) ||
      credentialHasSchemaUri(credential) ||
      credentialFormatIdentifiers(credential).length > 0 ||
      ta.length > 0
    );
  }

  function renderTs11BadgeHtml(credential, extraClass) {
    if (!isTs11SchemaMetaComplete(credential)) return "";
    const cls = extraClass ? ` fides-tag-ts11 ${extraClass}` : " fides-tag-ts11";
    return `<span class="fides-tag${cls}" role="img" aria-label="TS11" title="${escapeHtml(TS11_BADGE_TITLE)}">TS11</span>`;
  }

  /**
   * Same namespace + UUID v5 construction as lib/ts11SchemaMeta.ts (RFC 4122 §4.3).
   * Kept in sync so the modal Schema ID matches GET /schemas/{id}.
   */
  const FIDES_UUID_NAMESPACE = "b9f0f0e2-3f3a-4a4f-9a1a-2c2f6d5e7a10";

  function sha1Bytes(bytes) {
    // Compact SHA-1 (FIPS 180-1) for UUID v5 only — not for security use.
    const H = new Uint32Array([0x67452301, 0xefcdab89, 0x98badcfe, 0x10325476, 0xc3d2e1f0]);
    const ml = bytes.length;
    const bitLenHi = Math.floor(ml / 0x20000000);
    const bitLenLo = (ml << 3) >>> 0;
    const withOne = ml + 1;
    const padLen = (withOne % 64 <= 56 ? 56 : 120) - (withOne % 64);
    const total = withOne + padLen + 8;
    const buf = new Uint8Array(total);
    buf.set(bytes);
    buf[ml] = 0x80;
    const view = new DataView(buf.buffer);
    view.setUint32(total - 8, bitLenHi, false);
    view.setUint32(total - 4, bitLenLo, false);
    const w = new Uint32Array(80);
    const rotl = (x, n) => (x << n) | (x >>> (32 - n));
    for (let i = 0; i < total; i += 64) {
      for (let j = 0; j < 16; j++) w[j] = view.getUint32(i + j * 4, false);
      for (let j = 16; j < 80; j++) w[j] = rotl(w[j - 3] ^ w[j - 8] ^ w[j - 14] ^ w[j - 16], 1);
      let [a, b, c, d, e] = H;
      for (let j = 0; j < 80; j++) {
        const f =
          j < 20 ? (b & c) | (~b & d) :
          j < 40 ? b ^ c ^ d :
          j < 60 ? (b & c) | (b & d) | (c & d) :
          b ^ c ^ d;
        const k = j < 20 ? 0x5a827999 : j < 40 ? 0x6ed9eba1 : j < 60 ? 0x8f1bbcdc : 0xca62c1d6;
        const temp = (rotl(a, 5) + f + e + k + w[j]) >>> 0;
        e = d; d = c; c = rotl(b, 30); b = a; a = temp;
      }
      H[0] = (H[0] + a) >>> 0;
      H[1] = (H[1] + b) >>> 0;
      H[2] = (H[2] + c) >>> 0;
      H[3] = (H[3] + d) >>> 0;
      H[4] = (H[4] + e) >>> 0;
    }
    const out = new Uint8Array(20);
    const outView = new DataView(out.buffer);
    for (let i = 0; i < 5; i++) outView.setUint32(i * 4, H[i], false);
    return out;
  }

  function deterministicSchemaId(attestationTypeId) {
    const nsHex = FIDES_UUID_NAMESPACE.replace(/-/g, "");
    const ns = new Uint8Array(16);
    for (let i = 0; i < 16; i++) ns[i] = parseInt(nsHex.slice(i * 2, i * 2 + 2), 16);
    const name = new TextEncoder().encode(String(attestationTypeId || ""));
    const input = new Uint8Array(ns.length + name.length);
    input.set(ns, 0);
    input.set(name, ns.length);
    const hash = sha1Bytes(input);
    const bytes = hash.slice(0, 16);
    bytes[6] = (bytes[6] & 0x0f) | 0x50;
    bytes[8] = (bytes[8] & 0x3f) | 0x80;
    const hex = Array.from(bytes, (b) => b.toString(16).padStart(2, "0")).join("");
    return [hex.slice(0, 8), hex.slice(8, 12), hex.slice(12, 16), hex.slice(16, 20), hex.slice(20, 32)].join("-");
  }

  /** Attestation type id used for SchemaMeta.id (strip per-format segment when needed). */
  function credentialAttestationTypeId(credential) {
    if (!credential) return "";
    if (trimStr(credential.attestationTypeId)) return trimStr(credential.attestationTypeId);
    const parts = String(credential.id || "").split(":");
    return parts.length > 3 ? parts.slice(0, 3).join(":") : String(credential.id || "");
  }

  /** TS11 requires SemVer; authored "1" / "1.0" → "1.0.0". Same rules as crawler toSemVer(). */
  function toSemVer(version) {
    const match = /^v?(\d+)(?:\.(\d+))?(?:\.(\d+))?(?:[-+].*)?$/.exec(String(version || "").trim());
    if (!match) return "";
    return `${match[1]}.${match[2] ?? "0"}.${match[3] ?? "0"}`;
  }

  function credentialSchemaMetaVersion(credential) {
    if (!credential) return "";
    if (trimStr(credential.semverVersion)) return trimStr(credential.semverVersion);
    return toSemVer(credential.version);
  }

  function credentialSchemaMetaId(credential) {
    const typeId = credentialAttestationTypeId(credential);
    return typeId ? deterministicSchemaId(typeId) : "";
  }

  /** Same codes as organization catalog (English labels). */
  const SECTOR_LABELS = {
    public_sector: 'Public Sector',
    finance: 'Finance',
    trade: 'Trade',
    supply_chain: 'Supply Chain',
    manufacturing: 'Manufacturing',
    energy: 'Energy',
    agriculture: 'Agriculture',
    food: 'Food',
    retail: 'Retail',
    healthcare: 'Healthcare',
    education: 'Education',
    construction: 'Construction',
    mobility: 'Mobility',
    digital: 'Digital',
  };

  const SECTOR_CODES_ALPHABETIC = Object.keys(SECTOR_LABELS).sort((a, b) =>
    SECTOR_LABELS[a].localeCompare(SECTOR_LABELS[b], 'en', { sensitivity: 'base' }),
  );

  /** Legacy sector strings to canonical code (align with fides-rp-catalog rp-catalog.js). */
  const LEGACY_SECTOR_TO_CANONICAL = {
    government: 'public_sector',
    finance: 'finance',
    healthcare: 'healthcare',
    education: 'education',
    retail: 'retail',
    travel: 'mobility',
    hospitality: 'retail',
    employment: 'digital',
    telecom: 'digital',
    utilities: 'energy',
    insurance: 'finance',
    'real-estate': 'construction',
    automotive: 'mobility',
    entertainment: 'retail',
    other: 'digital',
  };

  function normalizeSectorFilterCode(code) {
    if (!code || typeof code !== 'string') return '';
    const t = code.trim();
    if (!t) return '';
    if (Object.prototype.hasOwnProperty.call(SECTOR_LABELS, t)) return t;
    return LEGACY_SECTOR_TO_CANONICAL[t] || '';
  }

  /** Canonical taxonomy theme code for ?theme= and data-taxonomy-theme (not UI color theme). */
  function normalizeCredentialThemeCode(code) {
    if (!code || typeof code !== 'string') return '';
    const t = code.trim();
    return Object.prototype.hasOwnProperty.call(THEME_LABELS, t) ? t : '';
  }

  const ECOSYSTEM_LABELS = {
    eudi_wallet: 'EUDI Wallet',
    uncefact: 'UN/CEFACT',
    gaia_x: 'Gaia-X',
    open_badges: 'Open Badges',
    iso_mdl: 'ISO mDL',
    india_stack: 'India Stack',
    swiyu: 'Swiyu',
    yivi: 'Yivi',
  };

  const ECOSYSTEM_CODES_ALPHABETIC = Object.keys(ECOSYSTEM_LABELS).sort((a, b) =>
    ECOSYSTEM_LABELS[a].localeCompare(ECOSYSTEM_LABELS[b], 'en', { sensitivity: 'base' }),
  );

  const THEME_LABELS = {
    person_identity: 'Person identity',
    organizational_identity: 'Organizational identity',
    payments: 'Payments',
    compliance_reporting: 'Compliance & reporting',
    trade_documents: 'Trade documents',
    education: 'Education',
    digital_product_passports: 'Digital product passports',
    dataspaces: 'Data spaces',
    agentic_ai: 'Agentic AI',
  };

  const THEME_CODES_ALPHABETIC = Object.keys(THEME_LABELS).sort((a, b) =>
    THEME_LABELS[a].localeCompare(THEME_LABELS[b], 'en', { sensitivity: 'base' }),
  );

  const CREDENTIAL_FILTER_TO_VOCAB = {
    sector:      'sector',
    ecosystem:   'ecosystem',
    theme:       'credentialTheme',
    vcFormat:    'vcFormat',
    subjectType: 'subjectType',
    authority:   'authority',
    schemaType:  'schemaType',
  };

  const settings = {
    showFilters: root.dataset.showFilters !== "false",
    showSearch: root.dataset.showSearch !== "false",
    columns: root.dataset.columns || "3",
    theme: root.dataset.theme || "fides"
  };
  const icons = {
    search: '<svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="11" cy="11" r="8"></circle><path d="m21 21-4.3-4.3"></path></svg>',
    filter: '<svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polygon points="22 3 2 3 10 12.46 10 19 14 21 14 12.46 22 3"></polygon></svg>',
    x: '<svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M18 6 6 18"></path><path d="m6 6 12 12"></path></svg>',
    xSmall: '<svg xmlns="http://www.w3.org/2000/svg" width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M18 6 6 18"></path><path d="m6 6 12 12"></path></svg>',
    xLarge: '<svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M18 6 6 18"></path><path d="m6 6 12 12"></path></svg>',
    chevronDown: '<svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="m6 9 6 6 6-6"></path></svg>',
    chevronDoubleDown: '<svg xmlns="http://www.w3.org/2000/svg" width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="m6 8 6 6 6-6"></path><path d="m6 14 6 6 6-6"></path></svg>',
    server: '<svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect width="20" height="8" x="2" y="2" rx="2" ry="2"/><rect width="20" height="8" x="2" y="14" rx="2" ry="2"/><line x1="6" x2="6.01" y1="6" y2="6"/><line x1="6" x2="6.01" y1="18" y2="18"/></svg>',
    chevronUp: '<svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="m18 15-6-6-6 6"></path></svg>',
    wallet: '<svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 12V7H5a2 2 0 0 1 0-4h14v4"/><path d="M3 5v14a2 2 0 0 0 2 2h16v-5"/><path d="M18 12a2 2 0 0 0 0 4h4v-4Z"/></svg>',
    eye: '<svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M2 12s3-7 10-7 10 7 10 7-3 7-10 7-10-7-10-7Z"/><circle cx="12" cy="12" r="3"/></svg>',
    share: '<svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="18" cy="5" r="3"/><circle cx="6" cy="12" r="3"/><circle cx="18" cy="19" r="3"/><line x1="8.59" x2="15.42" y1="13.51" y2="17.49"/><line x1="15.41" x2="8.59" y1="6.51" y2="10.49"/></svg>',
    pencil: '<svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21.174 6.812a1 1 0 0 0-3.986-3.987L3.842 16.174a2 2 0 0 0-.5.83l-1.321 4.352a.5.5 0 0 0 .623.622l4.353-1.32a2 2 0 0 0 .83-.497z"/><path d="m15 5 4 4"/></svg>',
    fileCheck: '<svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M15 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V7Z"/><path d="M14 2v4a2 2 0 0 0 2 2h4"/><path d="m9 15 2 2 4-4"/></svg>',
    shield: '<svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M20 13c0 5-3.5 7.5-7.66 8.95a1 1 0 0 1-.67-.01C7.5 20.5 4 18 4 13V6a1 1 0 0 1 1-1c2 0 4.5-1.2 6.24-2.72a1.17 1.17 0 0 1 1.52 0C14.51 3.81 17 5 19 5a1 1 0 0 1 1 1z"/></svg>',
    tag: '<svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12.586 2.586A2 2 0 0 0 11.172 2H4a2 2 0 0 0-2 2v7.172a2 2 0 0 0 .586 1.414l8.704 8.704a2.426 2.426 0 0 0 3.42 0l6.58-6.58a2.426 2.426 0 0 0 0-3.42z"/><circle cx="7.5" cy="7.5" r=".5" fill="currentColor"/></svg>',
    calendar: '<svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M8 2v4"/><path d="M16 2v4"/><rect width="18" height="18" x="3" y="4" rx="2"/><path d="M3 10h18"/></svg>',
    check: '<svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M20 6 9 17l-5-5"/></svg>',
    externalLinkSmall: '<svg xmlns="http://www.w3.org/2000/svg" width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M18 13v6a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h6"></path><polyline points="15 3 21 3 21 9"></polyline><line x1="10" x2="21" y1="14" y2="3"></line></svg>',
    building: '<svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect width="16" height="20" x="4" y="2" rx="2" ry="2"/><path d="M9 22v-4h6v4"/><path d="M8 6h.01"/><path d="M16 6h.01"/><path d="M12 6h.01"/><path d="M12 10h.01"/><path d="M12 14h.01"/><path d="M16 10h.01"/><path d="M16 14h.01"/><path d="M8 10h.01"/><path d="M8 14h.01"/></svg>',
    subjectPerson: '<svg xmlns="http://www.w3.org/2000/svg" width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="8" r="4"></circle><path d="M6 20c0-3.3 2.7-6 6-6s6 2.7 6 6"></path></svg>',
    subjectOrganization: '<svg xmlns="http://www.w3.org/2000/svg" width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect width="16" height="20" x="4" y="2" rx="2" ry="2"></rect><path d="M9 22v-4h6v4"></path><path d="M8 6h.01"></path><path d="M16 6h.01"></path><path d="M12 6h.01"></path><path d="M12 10h.01"></path><path d="M12 14h.01"></path><path d="M16 10h.01"></path><path d="M16 14h.01"></path><path d="M8 10h.01"></path><path d="M8 14h.01"></path></svg>',
    subjectProduct: '<svg xmlns="http://www.w3.org/2000/svg" width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><path d="m12 3 8 4-8 4-8-4 8-4"></path><path d="m4 12 8 4 8-4"></path><path d="m4 17 8 4 8-4"></path></svg>',
    subjectDataset: '<svg xmlns="http://www.w3.org/2000/svg" width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><ellipse cx="12" cy="5" rx="8" ry="3"></ellipse><path d="M4 5v6c0 1.7 3.6 3 8 3s8-1.3 8-3V5"></path><path d="M4 11v6c0 1.7 3.6 3 8 3s8-1.3 8-3v-6"></path></svg>',
    subjectSoftware: '<svg xmlns="http://www.w3.org/2000/svg" width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="4" width="18" height="13" rx="2"></rect><path d="M8 20h8"></path><path d="M12 17v3"></path></svg>',
    subjectDocument: '<svg xmlns="http://www.w3.org/2000/svg" width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><path d="M14 3H8a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h8a2 2 0 0 0 2-2V9z"></path><path d="M14 3v6h6"></path><path d="M10 13h6"></path><path d="M10 17h6"></path></svg>',
    viewGrid: '<svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="3" width="7" height="7"/><rect x="14" y="3" width="7" height="7"/><rect x="14" y="14" width="7" height="7"/><rect x="3" y="14" width="7" height="7"/></svg>',
    viewList: '<svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="8" y1="6" x2="21" y2="6"/><line x1="8" y1="12" x2="21" y2="12"/><line x1="8" y1="18" x2="21" y2="18"/><line x1="3" y1="6" x2="3.01" y2="6"/><line x1="3" y1="12" x2="3.01" y2="12"/><line x1="3" y1="18" x2="3.01" y2="18"/></svg>',
    useCases: '<svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12.83 2.18a2 2 0 0 0-1.66 0L2.6 6.08a1 1 0 0 0 0 1.83l8.58 3.91a2 2 0 0 0 1.66 0l8.58-3.9a1 1 0 0 0 0-1.83z"/><path d="M2 12a1 1 0 0 0 .58.91l8.6 3.91a2 2 0 0 0 1.65 0l8.58-3.9A1 1 0 0 0 22 12"/><path d="M2 17a1 1 0 0 0 .58.91l8.6 3.91a2 2 0 0 0 1.65 0l8.58-3.9A1 1 0 0 0 22 17"/></svg>'
  };

  root.setAttribute("data-theme", settings.theme);

  function isFidesLocalDevHost() {
    try {
      const h = window.location.hostname || "";
      const href = window.location.href || "";
      return h.includes(".local") || href.includes(".local");
    } catch {
      return false;
    }
  }

  let credentials = [];
  const LISTING_PAGE_PARAM = "catalog_page";
  const LISTING_PAGE_SIZE = 30;
  let listingPage = listingPageFromLocation();
  let useCasesByCredentialId = Object.create(null);
  let catalogLoadMeta = { showStaleNotice: false, remoteFailed: false, snapshotDate: "" };

  function applyStaleCatalogNotice() {
    if (!window.FidesCatalogUI || typeof window.FidesCatalogUI.mountStaleCatalogNotice !== "function") return;
    window.FidesCatalogUI.mountStaleCatalogNotice(root, {
      showStaleNotice: catalogLoadMeta.showStaleNotice,
      catalogType: "credential",
      snapshotDate: catalogLoadMeta.snapshotDate
    });
  }
  let rpUsageMap = new Map();
  let issuerUsageMap = new Map();
  let walletUsageMap = new Map();
  let selectedCredential = null;
  let sortBy = "rating";
  let ratingSummariesByCredentialId = Object.create(null);
  let ratingSummariesByIssuerId = Object.create(null);
  let ratingSummariesByRpId = Object.create(null);
  let ratingSummariesByUseCaseId = Object.create(null);

  /**
   * VIEW TOGGLE STATE
   * "grid" | "list" — persisted in localStorage key "fides-credential-view".
   * - Grid mode: cards rendered by renderCredentialCard().
   * - List mode: compact rows rendered by renderCredentialRow().
   * Toggle is hidden on screens < 1024 px (always grid on mobile/tablet).
   *
   * To reuse this pattern in another catalog:
   *  1. Copy renderViewToggle(), renderListHeader(), renderRow() and their CSS block.
   *  2. Replace the localStorage key and CSS class prefixes.
   *  3. Adjust the grid-template-columns to match your column count.
   */
  let viewMode = localStorage.getItem('fides-credential-view') || 'grid';
  const LIST_BREAKPOINT = 1024;
  let mobileFiltersController = null;
  function getMobileFilters() {
    if (mobileFiltersController) return mobileFiltersController;
    if (!window.FidesCatalogUI || typeof window.FidesCatalogUI.createMobileFiltersController !== 'function') {
      return null;
    }
    mobileFiltersController = window.FidesCatalogUI.createMobileFiltersController({
      root: () => root,
      breakpoint: LIST_BREAKPOINT,
    });
    return mobileFiltersController;
  }
  function effectiveView() {
    return window.innerWidth < LIST_BREAKPOINT ? 'grid' : viewMode;
  }

  let _lastEffective = effectiveView();
  window.addEventListener('resize', () => {
    getMobileFilters()?.onLeavingMobileViewport();
    const cur = effectiveView();
    if (cur !== _lastEffective) {
      _lastEffective = cur;
      renderCredentialGridOnly();
    }
  });

  let vocabulary = null;

  const filters = {
    search: "",
    vcFormat: [],
    subjectType: [],
    authority: [],
    schemaType: [],
    sector: [],
    ecosystem: [],
    theme: [],
    usedByRPsOnly: false,
    hasIssuersOnly: false,
    addedLast30Days: false,
    updatedLast30Days: false,
    /** Same practical SchemaMeta set as the TS11 list/card badge. */
    ts11CompliantOnly: false,
    ids: []
  };

  // IDs from ?credentials= URL param; preserved so the filter can be toggled back on
  let originalCredentialIds = [];
  /* Collapsible groups: false = collapsed by default. Sidebar order: Authority, Subject type, Sector, Ecosystem, Theme, VC Format, Schema type */
  const filterGroupState = {
    authority: true,
    subjectType: false,
    sector: false,
    ecosystem: false,
    theme: false,
    vcFormat: false,
    schemaType: false
  };

  function buildEcosystemExplainLinkHtml() {
    if (!ECOSYSTEM_EXPLORER_URL) return "";
    return (
      '<a href="' +
      escapeHtml(ECOSYSTEM_EXPLORER_URL) +
      '" class="fides-eco-explain-link" target="_blank" rel="noopener" onclick="event.stopPropagation();" aria-label="Explain the FIDES Ecosystem Model">Explain</a>'
    );
  }

  function buildTs11ExplainLinkHtml() {
    return (
      '<a href="' +
      escapeHtml(TS11_SPEC_URL) +
      '" class="fides-eco-explain-link" target="_blank" rel="noopener" onclick="event.stopPropagation();" aria-label="Explain ARF TS11 (catalogue of attributes and schemes)">Explain</a>'
    );
  }

  function escapeHtml(value) {
    return String(value ?? "")
      .replace(/&/g, "&amp;")
      .replace(/</g, "&lt;")
      .replace(/>/g, "&gt;")
      .replace(/"/g, "&quot;")
      .replace(/'/g, "&#39;");
  }

  /**
   * Attribute table label: drop the first path segment so the doc-type object is not repeated
   * (e.g. `eu…/iban` → `/iban`). Top-level fields stay unchanged. Full path remains in data for search.
   */
  function formatAttributeNameForDisplay(name) {
    const s = String(name ?? "");
    const i = s.indexOf("/");
    if (i === -1) return s;
    return `/${s.slice(i + 1)}`;
  }

  /** Trim string; empty string if missing. */
  function trimStr(value) {
    if (value == null) return "";
    const s = String(value).trim();
    return s;
  }

  /** Human-readable VC format label (plain text; use in list/grid rows). */
  function vcFormatDisplayLabel(vcFormat) {
    if (!vcFormat) return "—";
    return VC_FORMAT_LABELS[vcFormat] || vcFormat;
  }

  /** VC format pill HTML (detail modal only). */
  function vcFormatTagHtml(vcFormat) {
    return `<span class="fides-tag credential-format">${escapeHtml(vcFormatDisplayLabel(vcFormat))}</span>`;
  }

  function showToast(message, type, theme) {
    const toast = document.createElement("div");
    toast.className = "fides-toast";
    toast.setAttribute("data-theme", theme || "dark");
    toast.innerHTML =
      `<div class="fides-toast-icon">${type === "success" ? icons.check : icons.x}</div>` +
      `<div class="fides-toast-message">${escapeHtml(message)}</div>`;
    document.body.appendChild(toast);
    setTimeout(() => {
      toast.classList.add("fides-toast-out");
      setTimeout(() => toast.remove(), 300);
    }, 3000);
  }

  function copyCredentialLink() {
    const url = new URL(window.location.href);
    url.searchParams.set("credential", selectedCredential.id);
    const text = url.toString();
    const theme = root.getAttribute("data-theme") || "dark";
    if (navigator.clipboard && navigator.clipboard.writeText) {
      navigator.clipboard.writeText(text).then(() => {
        showToast("Link copied to clipboard", "success", theme);
      }).catch(() => {
        showToast("Failed to copy link", "error", theme);
      });
      return;
    }
    const textarea = document.createElement("textarea");
    textarea.value = text;
    textarea.style.position = "fixed";
    textarea.style.opacity = "0";
    document.body.appendChild(textarea);
    textarea.focus();
    textarea.select();
    const success = document.execCommand("copy");
    textarea.remove();
    showToast(success ? "Link copied to clipboard" : "Failed to copy link", success ? "success" : "error", theme);
  }

  function toDate(value) {
    if (!value) return null;
    const date = new Date(value);
    return Number.isNaN(date.getTime()) ? null : date;
  }

  function isWithinLastDays(value, days) {
    const date = toDate(value);
    if (!date) return false;
    const limit = Date.now() - days * 24 * 60 * 60 * 1000;
    return date.getTime() >= limit;
  }

  function formatDateLabel(value, prefix) {
    const date = toDate(value);
    if (!date) return "";
    return `${prefix} ${date.toLocaleDateString(undefined)}`;
  }

  function renderModalLastUpdatedHtml(item) {
    if (window.FidesCatalogUI && typeof window.FidesCatalogUI.buildModalLastUpdatedHtml === 'function') {
      return window.FidesCatalogUI.buildModalLastUpdatedHtml(item, ['updatedAt', 'updated', 'fetchedAt']);
    }
    const date = toDate(item && item.updatedAt);
    if (!date) return '';
    const label = date.toLocaleDateString(undefined, { year: 'numeric', month: 'long', day: 'numeric' });
    const iso = date.toISOString().slice(0, 10);
    return `<div class="fides-modal-last-updated">Last updated <time datetime="${escapeHtml(iso)}">${escapeHtml(label)}</time></div>`;
  }

  async function loadJson(url) {
    const response = await fetch(url);
    if (!response.ok) throw new Error(`HTTP ${response.status}`);
    return response.json();
  }

  function buildRatingsEndpoint(baseUrl, path, queryParams) {
    const rawBase = String(baseUrl || "").trim();
    const safePath = String(path || "").replace(/^\/+/, "");
    if (!rawBase) return "";
    try {
      const url = new URL(rawBase, window.location.origin);
      if (url.origin !== window.location.origin) {
        url.protocol = window.location.protocol;
        url.host = window.location.host;
      }
      if (url.searchParams.has("rest_route")) {
        const currentRoute = String(url.searchParams.get("rest_route") || "").replace(/\/+$/, "");
        url.searchParams.set("rest_route", currentRoute + "/" + safePath);
      } else {
        const basePath = url.pathname.replace(/\/+$/, "");
        url.pathname = basePath + "/" + safePath;
      }
      if (queryParams && typeof queryParams === "object") {
        Object.keys(queryParams).forEach((key) => {
          const value = queryParams[key];
          if (value === null || value === undefined || value === "") return;
          url.searchParams.set(key, String(value));
        });
      }
      return url.toString();
    } catch {
      return "";
    }
  }

  function setCredentialRatingSummary(credentialId, rawSummary) {
    if (!credentialId || !rawSummary) return;
    const likeCount = Number(rawSummary.likes);
    ratingSummariesByCredentialId[credentialId] = {
      count: isFinite(likeCount) ? likeCount : (Number(rawSummary.count) || 0),
      myRating: Number(rawSummary.my_like) > 0 || Number(rawSummary.my_rating) > 0 ? 1 : null
    };
  }

  function renderCredentialRatingSummary(credentialId) {
    const summary = ratingSummariesByCredentialId[credentialId];
    if (!summary || summary.count < 1) {
      return '<span class="fides-item-rating fides-item-rating-empty"><span class="fides-item-rating-text">No likes yet</span></span>';
    }
    const label = summary.count + " like" + (summary.count === 1 ? "" : "s");
    const likedClass = summary.myRating === 1 ? " is-liked" : "";
    return '<span class="fides-item-rating' + likedClass + '" title="Community likes">' +
      '<span class="fides-item-rating-star">★</span><span class="fides-item-rating-text">' + escapeHtml(label) + "</span>" +
      "</span>";
  }

  function renderCredentialListLikeSummary(credentialId) {
    const summary = ratingSummariesByCredentialId[credentialId];
    const count = summary ? (Number(summary.count) || 0) : 0;
    if (count < 1) return "";
    const likedClass = summary && summary.myRating === 1 ? " is-liked" : "";
    return '<span class="fides-list-like' + likedClass + '" title="Community likes">' +
      '<span class="fides-list-like-star">★</span><span class="fides-list-like-count">' + escapeHtml(count) + "</span>" +
      "</span>";
  }

  function credentialRatingSortValue(credential) {
    const summary = credential && credential.id ? ratingSummariesByCredentialId[credential.id] : null;
    return summary ? (Number(summary.count) || 0) : 0;
  }

  function ratingMapForType(type) {
    if (type === "credential") return ratingSummariesByCredentialId;
    if (type === "issuer") return ratingSummariesByIssuerId;
    if (type === "rp") return ratingSummariesByRpId;
    if (type === "usecase") return ratingSummariesByUseCaseId;
    return null;
  }

  function setRatingSummaryForType(type, itemId, rawSummary) {
    if (!type || !itemId || !rawSummary) return;
    const map = ratingMapForType(type);
    if (!map) return;
    const likeCount = Number(rawSummary.likes);
    map[itemId] = {
      count: isFinite(likeCount) ? likeCount : (Number(rawSummary.count) || 0),
      myRating: Number(rawSummary.my_like) > 0 || Number(rawSummary.my_rating) > 0 ? 1 : null
    };
  }

  function renderModalEntityLike(type, itemId) {
    const map = ratingMapForType(type);
    const summary = map && itemId ? map[itemId] : null;
    const count = summary ? (Number(summary.count) || 0) : 0;
    if (count < 1) return "";
    const likedClass = summary && summary.myRating === 1 ? " is-liked" : "";
    return '<span class="fides-modal-entity-like' + likedClass + '">' +
      '<span class="fides-modal-entity-like-star">★</span><span class="fides-modal-entity-like-count">' + escapeHtml(count) + "</span>" +
      "</span>";
  }

  function buildLoginUrlWithReturnTo(loginUrl, returnToUrl) {
    const base = String(loginUrl || "").trim();
    const returnTo = String(returnToUrl || "").trim();
    if (!base) return "";
    if (!returnTo) return base;
    try {
      const u = new URL(base, window.location.origin);
      u.searchParams.set("return_to", returnTo);
      return u.toString();
    } catch {
      const sep = base.indexOf("?") === -1 ? "?" : "&";
      return base + sep + "return_to=" + encodeURIComponent(returnTo);
    }
  }

  function credentialModalDeepLink(credentialId) {
    const url = new URL(window.location.href);
    url.searchParams.set("credential", credentialId);
    return url.toString();
  }

  function formatLikeCount(count) {
    const n = Number(count) || 0;
    if (n <= 0) return "No likes yet";
    return n + " like" + (n === 1 ? "" : "s");
  }

  async function fetchCredentialLikeSummary(credentialId) {
    const url = buildRatingsEndpoint(RATINGS_API_BASE, "ratings/batch", {
      type: "credential",
      ids: String(credentialId || "").slice(0, 512),
      _wpnonce: RATINGS_NONCE || ""
    });
    if (!url) throw new Error("ratings_url_invalid");
    const res = await fetch(url, {
      method: "GET",
      credentials: "same-origin",
      headers: { "X-WP-Nonce": RATINGS_NONCE || "" }
    });
    if (!res.ok) throw new Error("ratings_batch_failed");
    const data = await res.json();
    const result = data && data.results && data.results[credentialId]
      ? data.results[credentialId]
      : { likes: 0, count: 0, my_like: null, my_rating: null };
    const likes = Number(result.likes);
    return {
      count: isFinite(likes) ? likes : (Number(result.count) || 0),
      myRating: Number(result.my_like) > 0 || Number(result.my_rating) > 0 ? 1 : null
    };
  }

  async function submitCredentialLike(credentialId) {
    const url = buildRatingsEndpoint(RATINGS_API_BASE, "ratings", {
      _wpnonce: RATINGS_NONCE || ""
    });
    if (!url) throw new Error("ratings_url_invalid");
    const res = await fetch(url, {
      method: "POST",
      credentials: "same-origin",
      headers: {
        "Content-Type": "application/json",
        "X-WP-Nonce": RATINGS_NONCE || ""
      },
      body: JSON.stringify({
        type: "credential",
        item_id: credentialId,
        rating: 1
      })
    });
    const payload = await res.json().catch(() => null);
    if (!res.ok) {
      const reason = payload && (payload.error || payload.code || payload.message);
      throw new Error(reason || "like_submit_failed");
    }
    return payload || {};
  }

  async function deleteCredentialLike(credentialId) {
    const url = buildRatingsEndpoint(RATINGS_API_BASE, "ratings", {
      _wpnonce: RATINGS_NONCE || "",
      type: "credential",
      item_id: credentialId
    });
    if (!url) throw new Error("ratings_url_invalid");
    const res = await fetch(url, {
      method: "DELETE",
      credentials: "same-origin",
      headers: { "X-WP-Nonce": RATINGS_NONCE || "" }
    });
    const payload = await res.json().catch(() => null);
    if (!res.ok) {
      const reason = payload && (payload.error || payload.code || payload.message);
      throw new Error(reason || "like_delete_failed");
    }
    return payload || {};
  }

  function renderCredentialModalLike(slot, state) {
    if (!slot) return;
    const summaryLabel = formatLikeCount(state.count);
    const isLiked = state.myRating === 1;
    const deepLink = selectedCredential ? credentialModalDeepLink(selectedCredential.id) : "";
    const loginUrl = buildLoginUrlWithReturnTo(RATINGS_LOGIN_URL, deepLink);
    const starButton = RATINGS_IS_LOGGED_IN
      ? '<button type="button" class="fides-rating-star fides-rating-star-single' + (isLiked ? " is-filled" : "") + '" data-rating-toggle="1" ' + (state.saving ? "disabled" : "") + ' aria-label="' + (isLiked ? "Remove your like" : "Like this item") + '">★</button>'
      : '<button type="button" class="fides-rating-star fides-rating-star-single is-readonly' + (isLiked ? " is-filled" : "") + '" disabled aria-hidden="true">★</button>';
    const actionLine = RATINGS_IS_LOGGED_IN
      ? '<span class="fides-modal-rating-note fides-modal-rating-note-inline">' + (state.saving ? "Updating like..." : (isLiked ? "You like this item. Click again to remove." : "Click the star to like this item.")) + "</span>"
      : (loginUrl
          ? '<span class="fides-modal-rating-note fides-modal-rating-note-inline"><a href="' + escapeHtml(loginUrl) + '" class="fides-modal-rating-login">Sign in to like</a></span>'
          : '<span class="fides-modal-rating-note fides-modal-rating-note-inline">Sign in to like</span>');
    slot.innerHTML =
      '<div class="fides-modal-rating">' +
        '<div class="fides-modal-rating-summary">' +
          starButton +
          '<span class="fides-modal-rating-value">' + escapeHtml(summaryLabel) + "</span>" +
          actionLine +
        "</div>" +
      "</div>";
  }

  async function initCredentialModalLike(credentialId) {
    const slot = document.getElementById("fides-modal-rating-slot");
    if (!slot || !credentialId || !RATINGS_API_BASE) return;
    let state = { count: 0, myRating: null, saving: false };
    renderCredentialModalLike(slot, state);
    try {
      state = Object.assign(state, await fetchCredentialLikeSummary(credentialId));
      renderCredentialModalLike(slot, state);
    } catch (_) {
      renderCredentialModalLike(slot, state);
    }
    if (!RATINGS_IS_LOGGED_IN) return;
    slot.addEventListener("click", async (event) => {
      const btn = event.target && event.target.closest ? event.target.closest("[data-rating-toggle]") : null;
      if (!btn || state.saving) return;
      const previous = { count: state.count, myRating: state.myRating };
      const removing = state.myRating === 1;
      state = Object.assign(state, { saving: true, myRating: removing ? null : 1 });
      renderCredentialModalLike(slot, state);
      try {
        const data = removing ? await deleteCredentialLike(credentialId) : await submitCredentialLike(credentialId);
        const summary = data && data.summary ? data.summary : {};
        const likes = Number(summary.likes);
        state = {
          count: isFinite(likes) ? likes : (Number(summary.count) || 0),
          myRating: Number(data && data.my_like) > 0 || Number(data && data.my_rating) > 0 ? 1 : null,
          saving: false
        };
        ratingSummariesByCredentialId[credentialId] = {
          count: state.count,
          myRating: state.myRating
        };
        renderCredentialModalLike(slot, state);
        renderCredentialGridOnly();
      } catch (_) {
        state = Object.assign(state, { count: previous.count, myRating: previous.myRating, saving: false });
        renderCredentialModalLike(slot, state);
      }
    });
  }

  async function loadCredentialRatingSummaries(items) {
    ratingSummariesByCredentialId = Object.create(null);
    const ids = Array.from(new Set((items || []).map((credential) => credential && credential.id).filter(Boolean)));
    await loadRatingSummariesForType("credential", ids);
  }

  async function loadRatingSummariesForType(type, ids) {
    if (!RATINGS_API_BASE || !Array.isArray(ids) || ids.length === 0) return;
    const map = ratingMapForType(type);
    if (!map) return;
    for (let i = 0; i < ids.length; i += RATINGS_BATCH_LIMIT) {
      const chunk = ids.slice(i, i + RATINGS_BATCH_LIMIT);
      const url = buildRatingsEndpoint(RATINGS_API_BASE, "ratings/batch", {
        type: type,
        ids: chunk.join(","),
        _wpnonce: RATINGS_NONCE || ""
      });
      if (!url) continue;
      const response = await fetch(url, {
        method: "GET",
        credentials: "same-origin",
        headers: {
          "X-WP-Nonce": RATINGS_NONCE || ""
        }
      });
      if (!response.ok) continue;
      const data = await response.json();
      const results = data && data.results ? data.results : {};
      Object.keys(results).forEach((itemId) => setRatingSummaryForType(type, itemId, results[itemId]));
    }
  }

  async function loadCredentials() {
    const remote = config.githubDataUrl;
    const local = `${config.pluginUrl || ""}data/aggregated.json`;
    const ui = window.FidesCatalogUI;

    if (ui && typeof ui.loadCatalogAggregatedJson === "function") {
      const loaded = await ui.loadCatalogAggregatedJson({
        remoteUrl: remote,
        cacheUrl: config.cacheDataUrl,
        localUrl: local
      });
      catalogLoadMeta.showStaleNotice = !!loaded.showStaleNotice;
      catalogLoadMeta.remoteFailed = !!loaded.remoteFailed;
      catalogLoadMeta.snapshotDate = loaded.snapshotDate || "";
      if (loaded.ok && loaded.data) {
        credentials = Array.isArray(loaded.data.credentials) ? loaded.data.credentials : [];
      }
      return;
    }

    const sources = (isFidesLocalDevHost() ? [local, remote] : [remote, local]).filter(Boolean);
    for (const source of sources) {
      try {
        const data = await loadJson(source);
        credentials = Array.isArray(data.credentials) ? data.credentials : [];
        if (credentials.length > 0) return;
      } catch (_) {
        // Try next source.
      }
    }
  }

  function normalizeCredentialKey(value) {
    return String(value || "").toLowerCase().replace(/[^a-z0-9]+/g, "");
  }

  function extractNativeCredentialKey(nativeIdentifier) {
    const value = String(nativeIdentifier || "").trim();
    if (!value) return "";
    if (value.startsWith("urn:")) {
      const parts = value.split(":");
      return parts.length >= 4 ? parts[3] : "";
    }
    if (value.includes(".")) {
      const parts = value.split(".");
      return parts[parts.length - 1];
    }
    return value;
  }

  /** When labels/native keys collide (e.g. EU vs ISO mDL), prefer ISO catalog ids so RP label fallback does not double-count RPs on the EU duplicate row. */
  function pickCredentialIdForLookupKey(existingId, nextId) {
    if (!existingId) return nextId;
    if (!nextId) return existingId;
    const exIso = existingId.startsWith("cred:iso:");
    const nxIso = nextId.startsWith("cred:iso:");
    const exEu = existingId.startsWith("cred:eu:");
    const nxEu = nextId.startsWith("cred:eu:");
    if (nxIso && exEu) return nextId;
    if (exIso && nxEu) return existingId;
    return existingId;
  }

  /** All ids that resolve to this credential (canonical type id + legacy format aliases). */
  function credentialResolvableIds(credential) {
    if (!credential || typeof credential.id !== "string") return [];
    const ids = new Set([credential.id]);
    for (const alias of credential.aliasIds || []) {
      if (alias) ids.add(alias);
    }
    for (const format of credential.formats || []) {
      if (format && format.credentialId) ids.add(format.credentialId);
    }
    return [...ids];
  }

  function findCredentialByIdOrAlias(credentialId) {
    const wanted = String(credentialId || "").trim();
    if (!wanted) return null;
    return (
      credentials.find((credential) => credentialResolvableIds(credential).includes(wanted)) || null
    );
  }

  /** Map any catalog ref (type id or legacy format id) → canonical credential id. */
  function buildCredentialAliasResolutionMap() {
    const map = new Map();
    for (const credential of credentials) {
      if (!credential || typeof credential.id !== "string") continue;
      for (const id of credentialResolvableIds(credential)) {
        map.set(id, credential.id);
      }
    }
    return map;
  }

  function credentialFormatIdentifiersForFilter(credential) {
    if (!credential) return [];
    if (Array.isArray(credential.formats) && credential.formats.length > 0) {
      return credential.formats.map((format) => format && format.formatIdentifier).filter(Boolean);
    }
    return credential.vcFormat ? [credential.vcFormat] : [];
  }

  function buildCredentialLookupMap() {
    const lookup = new Map();
    for (const credential of credentials) {
      if (!credential || typeof credential.id !== "string") continue;
      const candidateKeys = [
        credential.id.split(":")[2],
        credential.displayName,
        credential.slug,
        extractNativeCredentialKey(credential.nativeIdentifier)
      ];
      for (const candidate of candidateKeys) {
        const key = normalizeCredentialKey(candidate);
        if (!key) continue;
        const chosen = pickCredentialIdForLookupKey(lookup.get(key), credential.id);
        lookup.set(key, chosen);
      }
    }
    return lookup;
  }

  function extractCredentialRefs(rp, credentialLookup) {
    const refs = new Set();
    if (Array.isArray(rp.acceptedCredentialRefs)) {
      for (const ref of rp.acceptedCredentialRefs) {
        if (ref && typeof ref === "object" && typeof ref.credentialCatalogId === "string") {
          refs.add(ref.credentialCatalogId);
        }
      }
    }
    // Backward-compatible fallback for catalogs that still use only acceptedCredentials labels.
    if (Array.isArray(rp.acceptedCredentials)) {
      for (const label of rp.acceptedCredentials) {
        const key = normalizeCredentialKey(label);
        const credentialId = credentialLookup.get(key);
        if (credentialId) {
          refs.add(credentialId);
        }
      }
    }
    return [...refs];
  }

  async function loadRPUsage() {
    const remote = config.rpAggregatedUrl;
    const local = `${config.pluginUrl || ""}data/rp-aggregated.json`;
    const sources = (isFidesLocalDevHost() ? [local, remote] : [remote, local]).filter(Boolean);
    if (!sources.length) return;
    let data = null;
    for (const url of sources) {
      try {
        data = await loadJson(url);
        break;
      } catch (_) {
        /* try next */
      }
    }
    if (!data) return;
    try {
      const relyingParties = Array.isArray(data.relyingParties) ? data.relyingParties : [];
      const credentialLookup = buildCredentialLookupMap();
      const aliasToCanonical = buildCredentialAliasResolutionMap();
      const rpMap = new Map();
      // Intermediate map: credentialId -> Map<walletCatalogId, {id, name}> to deduplicate wallets
      const walletMapIntermediate = new Map();
      for (const rp of relyingParties) {
        const refs = extractCredentialRefs(rp, credentialLookup);
        for (const credentialId of refs) {
          const canonicalId = aliasToCanonical.get(credentialId) || credentialId;
          // RP usage
          const existingRPs = rpMap.get(canonicalId) || [];
          if (existingRPs.some((row) => row.id === rp.id)) {
            // already counted via another legacy format alias
          } else {
            const rpOrg =
              trimStr(rp.organization?.name) ||
              trimStr(rp.provider?.name) ||
              "";
            existingRPs.push({
              id: rp.id,
              name: trimStr(rp.name) || rp.id,
              organization: rpOrg
            });
            rpMap.set(canonicalId, existingRPs);
          }
          // Wallet usage: collect unique wallets from this RP for this credential
          if (Array.isArray(rp.supportedWallets)) {
            const walletById = walletMapIntermediate.get(canonicalId) || new Map();
            for (const w of rp.supportedWallets) {
              if (w && w.walletCatalogId && !walletById.has(w.walletCatalogId)) {
                walletById.set(w.walletCatalogId, { id: w.walletCatalogId, name: w.name || w.walletCatalogId });
              }
            }
            walletMapIntermediate.set(canonicalId, walletById);
          }
        }
      }
      rpUsageMap = rpMap;
      walletUsageMap = new Map(
        Array.from(walletMapIntermediate.entries()).map(([credId, wMap]) => [credId, Array.from(wMap.values())])
      );
    } catch (_) {
      rpUsageMap = new Map();
      walletUsageMap = new Map();
    }
  }

  async function loadIssuerUsage() {
    const remote = config.issuerAggregatedUrl;
    const local = `${config.pluginUrl || ""}data/issuer-aggregated.json`;
    const issuerSources = (isFidesLocalDevHost() ? [local, remote] : [remote, local]).filter(Boolean);

    let data = null;
    for (const source of issuerSources) {
      try {
        data = await loadJson(source);
        if (data?.issuers?.length) break;
      } catch (_) {
        // Try next source.
      }
    }
    if (!data) return;

    try {
      const issuers = Array.isArray(data.issuers) ? data.issuers : [];

      // Build a lookup from nativeIdentifier → credential.id for vct-based fallback matching
      const aliasToCanonical = buildCredentialAliasResolutionMap();
      const vctToCredentialId = new Map();
      for (const cred of credentials) {
        const natives = new Set();
        if (cred.nativeIdentifier) natives.add(cred.nativeIdentifier);
        for (const format of cred.formats || []) {
          if (format && format.nativeIdentifier) natives.add(format.nativeIdentifier);
        }
        for (const native of natives) {
          const prev = vctToCredentialId.get(native);
          vctToCredentialId.set(native, pickCredentialIdForLookupKey(prev, cred.id));
        }
      }

      const map = new Map();
      const addToMap = (credentialId, issuer) => {
        const canonicalId = aliasToCanonical.get(credentialId) || credentialId;
        const existing = map.get(canonicalId) || [];
        if (!existing.some((e) => e.id === issuer.id)) {
          existing.push({
            id: issuer.id,
            name: trimStr(issuer.displayName) || issuer.id,
            organization: trimStr(issuer.organization?.name)
          });
        }
        map.set(canonicalId, existing);
      };

      for (const issuer of issuers) {
        const configs = Array.isArray(issuer.credentialConfigurations) ? issuer.credentialConfigurations : [];
        for (const cc of configs) {
          if (cc.credentialCatalogRef?.id) {
            addToMap(cc.credentialCatalogRef.id, issuer);
          } else if (cc.vct && vctToCredentialId.has(cc.vct)) {
            addToMap(vctToCredentialId.get(cc.vct), issuer);
          }
        }
      }
      issuerUsageMap = map;
    } catch (_) {
      issuerUsageMap = new Map();
    }
  }

  function uniqueValues(items, keyFn) {
    return [...new Set(items.map(keyFn).filter(Boolean))].sort((a, b) => String(a).localeCompare(String(b)));
  }

  function getSubjectTypeIcon(subjectType) {
    const key = String(subjectType || "").toLowerCase();
    if (key === "person") return icons.subjectPerson;
    if (key === "organization") return icons.subjectOrganization;
    if (key === "product") return icons.subjectProduct;
    if (key === "dataset") return icons.subjectDataset;
    if (key === "software") return icons.subjectSoftware;
    if (key === "document") return icons.subjectDocument;
    return icons.subjectDocument;
  }

  function computeFilterFacets(items) {
    const facets = {
      vcFormat: {},
      subjectType: {},
      authority: {},
      schemaType: {},
      sector: {},
      ecosystem: {},
      theme: {},
      usedByRPsOnly: 0,
      addedLast30Days: 0,
      updatedLast30Days: 0,
      ts11CompliantOnly: 0,
    };

    for (const credential of items) {
      for (const format of credentialFormatIdentifiersForFilter(credential)) {
        facets.vcFormat[format] = (facets.vcFormat[format] || 0) + 1;
      }
      facets.subjectType[credential.subjectType] = (facets.subjectType[credential.subjectType] || 0) + 1;
      const authorityName = credential.authority?.name || "Unknown";
      facets.authority[authorityName] = (facets.authority[authorityName] || 0) + 1;
      facets.schemaType[credential.schemaType] = (facets.schemaType[credential.schemaType] || 0) + 1;
      for (const s of credential.sectors || []) {
        if (typeof s === "string" && Object.prototype.hasOwnProperty.call(SECTOR_LABELS, s)) {
          facets.sector[s] = (facets.sector[s] || 0) + 1;
        }
      }
      for (const e of credential.ecosystems || []) {
        if (typeof e === "string" && Object.prototype.hasOwnProperty.call(ECOSYSTEM_LABELS, e)) {
          facets.ecosystem[e] = (facets.ecosystem[e] || 0) + 1;
        }
      }
      for (const t of credential.themes || []) {
        if (typeof t === "string" && Object.prototype.hasOwnProperty.call(THEME_LABELS, t)) {
          facets.theme[t] = (facets.theme[t] || 0) + 1;
        }
      }
      if ((rpUsageMap.get(credential.id) || []).length > 0) facets.usedByRPsOnly += 1;
      if (isWithinLastDays(credential.firstSeenAt, 30)) facets.addedLast30Days += 1;
      if (isWithinLastDays(credential.updatedAt, 30)) facets.updatedLast30Days += 1;
      if (isTs11SchemaMetaComplete(credential)) facets.ts11CompliantOnly += 1;
    }

    return facets;
  }

  function credentialIssuerCountForSort(credential) {
    return (issuerUsageMap.get(credential.id) || []).length;
  }

  function credentialRpCountForSort(credential) {
    return (rpUsageMap.get(credential.id) || []).length;
  }

  function compareCredentialDisplayName(a, b) {
    return (a.displayName || "").localeCompare(b.displayName || "");
  }

  function getFilteredCredentials() {
    let list = credentials.filter((credential) => {
      // ID pre-filter (from ?credentials= URL param)
      if (filters.ids.length > 0 && !filters.ids.includes(credential.id)) return false;

      const sectorLabels = (credential.sectors || [])
        .filter((s) => typeof s === "string" && SECTOR_LABELS[s])
        .map((s) => SECTOR_LABELS[s]);
      const ecosystemLabels = (credential.ecosystems || [])
        .filter((e) => typeof e === "string" && ECOSYSTEM_LABELS[e])
        .map((e) => ECOSYSTEM_LABELS[e]);
      const themeLabels = (credential.themes || [])
        .filter((t) => typeof t === "string" && THEME_LABELS[t])
        .map((t) => THEME_LABELS[t]);

      const searchTarget = [
        credential.displayName,
        credential.shortDescription || credential.schemaDescription,
        credential.nativeIdentifier,
        credential.authority?.name,
        ...(credential.tags || []),
        ...(credential.sectors || []),
        ...(credential.ecosystems || []),
        ...(credential.themes || []),
        ...sectorLabels,
        ...ecosystemLabels,
        ...themeLabels,
        ...(credential.attributes || []).map(a => a.name)
      ]
        .filter(Boolean)
        .join(" ")
        .toLowerCase();

      if (filters.search && !searchTarget.includes(filters.search.toLowerCase())) return false;
      if (
        filters.vcFormat.length > 0 &&
        !filters.vcFormat.some((format) => credentialFormatIdentifiersForFilter(credential).includes(format))
      ) {
        return false;
      }
      if (filters.subjectType.length > 0 && !filters.subjectType.includes(credential.subjectType)) return false;
      if (filters.authority.length > 0 && !filters.authority.includes(credential.authority?.name || "")) return false;
      if (filters.schemaType.length > 0 && !filters.schemaType.includes(credential.schemaType)) return false;
      if (filters.sector.length > 0 && !filters.sector.some((s) => (credential.sectors || []).includes(s))) return false;
      if (filters.ecosystem.length > 0 && !filters.ecosystem.some((e) => (credential.ecosystems || []).includes(e))) return false;
      if (filters.theme.length > 0 && !filters.theme.some((t) => (credential.themes || []).includes(t))) return false;
      if (filters.usedByRPsOnly && !(rpUsageMap.get(credential.id) || []).length) return false;
      if (filters.hasIssuersOnly && !(issuerUsageMap.get(credential.id) || []).length) return false;
      if (filters.addedLast30Days && !isWithinLastDays(credential.firstSeenAt, 30)) return false;
      if (filters.updatedLast30Days && !isWithinLastDays(credential.updatedAt, 30)) return false;
      if (filters.ts11CompliantOnly && !isTs11SchemaMetaComplete(credential)) return false;
      return true;
    });

    if (sortBy === "rating") {
      list = list.sort((a, b) => {
        const la = credentialRatingSortValue(a);
        const lb = credentialRatingSortValue(b);
        if (lb !== la) return lb - la;
        return compareCredentialDisplayName(a, b);
      });
    } else if (sortBy === "name") {
      list = list.sort((a, b) => compareCredentialDisplayName(a, b));
    } else if (sortBy === "issuers") {
      list = list.sort((a, b) => {
        const ia = credentialIssuerCountForSort(a);
        const ib = credentialIssuerCountForSort(b);
        if (ib !== ia) return ib - ia;
        return compareCredentialDisplayName(a, b);
      });
    } else if (sortBy === "relyingParties") {
      list = list.sort((a, b) => {
        const ra = credentialRpCountForSort(a);
        const rb = credentialRpCountForSort(b);
        if (rb !== ra) return rb - ra;
        return compareCredentialDisplayName(a, b);
      });
    } else {
      list = list.sort((a, b) => {
        const dateA = toDate(a.updatedAt)?.getTime() || 0;
        const dateB = toDate(b.updatedAt)?.getTime() || 0;
        return dateB - dateA;
      });
    }
    return list;
  }

  function computeMetrics() {
    const total = credentials.length;
    let recentActivity = 0;
    let usedByRPs = 0;
    const uniqueIssuerIds = new Set();
    for (const credential of credentials) {
      if (isWithinLastDays(credential.firstSeenAt, 30) || isWithinLastDays(credential.updatedAt, 30)) recentActivity += 1;
      if ((rpUsageMap.get(credential.id) || []).length > 0) usedByRPs += 1;
      for (const issuer of (issuerUsageMap.get(credential.id) || [])) {
        uniqueIssuerIds.add(issuer.id);
      }
    }
    return { total, recentActivity, usedByRPs, issuers: uniqueIssuerIds.size };
  }

  function renderKpiCards(metrics) {
    return `
      <div class="fides-kpi-row" role="group" aria-label="Catalog summary">
        <div class="fides-kpi-card">
          <span class="fides-kpi-value">${metrics.total}</span>
          <span class="fides-kpi-label">Credential types</span>
        </div>
        <div class="fides-kpi-card">
          <span class="fides-kpi-value">${metrics.issuers}</span>
          <span class="fides-kpi-label">Issuers</span>
        </div>
        <div class="fides-kpi-card">
          <span class="fides-kpi-value">${metrics.usedByRPs}</span>
          <span class="fides-kpi-label">Used by relying parties</span>
        </div>
        <div class="fides-kpi-card">
          <span class="fides-kpi-value">${metrics.recentActivity}</span>
          <span class="fides-kpi-label">Updated last 30 days</span>
        </div>
      </div>
    `;
  }

  function renderCheckboxGroup(title, key, options, facets, labelMap) {
    if (options.length === 0) return "";
    const selected = filters[key] || [];
    const expanded = filterGroupState[key] !== false;
    const groupClass = expanded ? "" : "collapsed";
    const hasActiveClass = selected.length > 0 ? "has-active" : "";
    const labels = labelMap || {};
    const optionLabel = (opt) => labels[opt] || VC_FORMAT_LABELS[opt] || opt;
    return `
      <div class="fides-filter-group collapsible ${groupClass} ${hasActiveClass}" data-filter-group="${escapeHtml(key)}">
        <button class="fides-filter-label-toggle" type="button" aria-expanded="${expanded}">
          <span class="fides-filter-label">${escapeHtml(title)}</span>
          <span class="fides-filter-active-indicator"></span>
          ${icons.chevronDown}
        </button>
        <div class="fides-filter-options">
        ${options
          .map(
            (option) => `
              <label class="fides-filter-checkbox">
                <input type="checkbox" data-filter-group="${escapeHtml(key)}" value="${escapeHtml(option)}" ${
                  selected.includes(option) ? "checked" : ""
                }>
                <span>${escapeHtml(optionLabel(option))}<span class="fides-filter-option-count">(${facets?.[key]?.[option] || 0})</span></span>
              </label>
            `
          )
          .join("")}
        </div>
      </div>
    `;
  }

  function renderFiltersPanel() {
    if (!settings.showFilters) return "";
    const formatOptions = uniqueValues(
      credentials.flatMap((c) => credentialFormatIdentifiersForFilter(c)),
      (format) => format
    );
    const subjectOptions = uniqueValues(credentials, (c) => c.subjectType);
    const authorityOptions = uniqueValues(credentials, (c) => c.authority?.name);
    const schemaTypeOptions = uniqueValues(credentials, (c) => c.schemaType);
    const filterFacets = computeFilterFacets(credentials);
    const activeFilterCount = getActiveFilterCount();

    return `
      <aside class="fides-sidebar">
        <div class="fides-sidebar-header">
          <div class="fides-sidebar-title">
            ${icons.filter}
            <span>Filters</span>
            <span class="fides-filter-count ${activeFilterCount > 0 ? "" : "hidden"}">${activeFilterCount || 0}</span>
          </div>
          <div class="fides-sidebar-actions">
            <button class="fides-clear-all ${activeFilterCount > 0 ? "" : "hidden"}" id="fides-clear" type="button">
              ${icons.x} Clear
            </button>
            <button class="fides-sidebar-close" id="fides-sidebar-close" aria-label="Close filters">
              ${icons.xLarge}
            </button>
          </div>
        </div>
        <div class="fides-sidebar-content">
        <div class="fides-quick-filters">
          <span class="fides-quick-filters-title">Quick filters</span>
          <label class="fides-filter-checkbox">
            <input type="checkbox" id="fides-added-last-30" ${filters.addedLast30Days ? "checked" : ""}>
            <span>Added last 30 days<span class="fides-filter-option-count">(${filterFacets.addedLast30Days})</span></span>
          </label>
          <label class="fides-filter-checkbox">
            <input type="checkbox" id="fides-used-by-rps" ${filters.usedByRPsOnly ? "checked" : ""}>
            <span>Used by relying parties<span class="fides-filter-option-count">(${filterFacets.usedByRPsOnly})</span></span>
          </label>
          <label class="fides-filter-checkbox" title="${escapeHtml(TS11_BADGE_TITLE)}">
            <input type="checkbox" id="fides-ts11-compliant" ${filters.ts11CompliantOnly ? "checked" : ""}>
            <span>TS11 compliant<span class="fides-filter-option-count">(${filterFacets.ts11CompliantOnly})</span></span>
          </label>
          ${originalCredentialIds.length > 0 ? `
          <label class="fides-filter-checkbox">
            <input type="checkbox" data-filter="linkedCredentials" ${filters.ids.length > 0 ? "checked" : ""}>
            <span>Linked credentials (${originalCredentialIds.length})</span>
          </label>` : ''}
        </div>
        ${renderCheckboxGroup("Authority", "authority", authorityOptions, filterFacets)}
        ${renderCheckboxGroup("Subject type", "subjectType", subjectOptions, filterFacets)}
        ${renderCheckboxGroup("Sector", "sector", SECTOR_CODES_ALPHABETIC, filterFacets, SECTOR_LABELS)}
        ${renderCheckboxGroup("Ecosystem", "ecosystem", ECOSYSTEM_CODES_ALPHABETIC, filterFacets, ECOSYSTEM_LABELS)}
        ${renderCheckboxGroup("Theme", "theme", THEME_CODES_ALPHABETIC, filterFacets, THEME_LABELS)}
        ${renderCheckboxGroup("VC Format", "vcFormat", formatOptions, filterFacets)}
        ${renderCheckboxGroup("Schema type", "schemaType", schemaTypeOptions, filterFacets)}
        </div>
      </aside>
    `;
  }

  /**
   * Shared display data for a credential item.
   * Used by both renderCredentialCard() and renderCredentialRow() so that
   * adding a new computed field only requires one change here.
   */
  function getCredentialDisplayData(credential) {
    const issuerCount = issuerUsageMap.get(credential.id)?.length ?? 0;
    const rpCount = rpUsageMap.get(credential.id)?.length ?? 0;
    const activityLabel = isWithinLastDays(credential.firstSeenAt, 30)
      ? formatDateLabel(credential.firstSeenAt, "Added")
      : formatDateLabel(credential.updatedAt, "Updated");
    let activityDateLabel = "";
    if (isWithinLastDays(credential.firstSeenAt, 30)) {
      activityDateLabel = toDate(credential.firstSeenAt)?.toLocaleDateString("en-US") || "";
    } else {
      activityDateLabel = toDate(credential.updatedAt)?.toLocaleDateString("en-US")
        || toDate(credential.firstSeenAt)?.toLocaleDateString("en-US")
        || "";
    }
    return { issuerCount, rpCount, activityLabel, activityDateLabel };
  }

  /**
   * Short label for the native type id on overview cards and list rows.
   * VCT (SD-JWT) and docType (mdoc) are named; other identifier kinds stay "ID".
   */
  function nativeIdentifierKindLabel(credential) {
    const type = trimStr(credential && credential.nativeIdentifierType);
    if (type === "vct") return "VCT";
    if (type === "docType") return "docType";
    return "ID";
  }

  function renderNativeIdentifierHtml(credential, variant) {
    const value = trimStr(credential && credential.nativeIdentifier);
    if (!value) return "";
    const label = nativeIdentifierKindLabel(credential);
    const title = label === "ID" ? value : `${label}: ${value}`;
    if (variant === "list") {
      return `<span class="fides-row-name-id" title="${escapeHtml(title)}"><span class="fides-row-name-id-label">${escapeHtml(label)}</span><span class="fides-row-name-id-value">${escapeHtml(value)}</span></span>`;
    }
    return `<p class="fides-credential-card-identifier" title="${escapeHtml(title)}"><span class="fides-credential-card-identifier-label">${escapeHtml(label)}</span><span class="fides-credential-card-identifier-value">${escapeHtml(value)}</span></p>`;
  }

  /**
   * Renders the sticky column-header row for list view.
   * Column order must stay in sync with the grid-template-columns in:
   *   .fides-credential-grid[data-view="list"] .fides-credential-card  (CSS)
   *   .fides-credential-list-header                                     (CSS)
   */
  function renderCredentialListHeader() {
    return `
      <div class="fides-credential-list-header" aria-hidden="true">
        <div></div>
        <div>Name</div>
        <div class="fides-list-col-likes"></div>
        <div>Authority</div>
        <div>VC Format</div>
        <div class="fides-list-col-right" title="Issuers">${icons.building}</div>
        <div class="fides-list-col-right" title="Relying parties">${icons.shield}</div>
        <div style="padding-left:0.75rem">Updated</div>
      </div>
    `;
  }

  /**
   * Renders a compact list-row for a credential (used in list / table view).
   * The outer element is the same .fides-credential-card as in grid mode so
   * that bindCredentialCardEvents() works without any changes.
   *
   * If you add or remove a column, also update:
   *  - renderCredentialListHeader()  — column header labels
   *  - style.css: grid-template-columns in .fides-credential-list-header
   *               and .fides-credential-grid[data-view="list"] .fides-credential-card
   */
  function renderCredentialRow(credential) {
    const { issuerCount, rpCount, activityDateLabel } = getCredentialDisplayData(credential);
    return `
      <article class="fides-credential-card" data-credential-id="${escapeHtml(credential.id)}">
        <a class="fides-catalog-card-link" href="${escapeHtml(credentialDetailHref(credential.id))}" aria-label="View ${escapeHtml(credential.displayName || credential.id)}"></a>
        <div class="fides-row-icon" aria-hidden="true" title="${escapeHtml(credential.subjectType || 'Document')}">
          ${getSubjectTypeIcon(credential.subjectType)}
        </div>
        <div class="fides-row-name">
          <span class="fides-row-name-title">
            <span class="fides-row-name-text" title="${escapeHtml(credential.displayName)}">${escapeHtml(credential.displayName)}</span>${renderTs11BadgeHtml(credential, "fides-tag-ts11--row")}
          </span>
          ${renderNativeIdentifierHtml(credential, "list")}
        </div>
        <div class="fides-row-likes">${renderCredentialListLikeSummary(credential.id)}</div>
        <div class="fides-row-authority" title="${escapeHtml(credential.authority?.name || '')}">${escapeHtml(credential.authority?.name || '—')}</div>
        ${renderCredentialFormatCell(credential)}
        <div class="fides-row-count" title="${issuerCount} ${issuerCount === 1 ? 'issuer' : 'issuers'}">${issuerCount}</div>
        <div class="fides-row-count" title="${rpCount} ${rpCount === 1 ? 'relying party' : 'relying parties'}">${rpCount}</div>
        <div class="fides-row-updated">${escapeHtml(activityDateLabel || '—')}</div>
      </article>
    `;
  }

  /**
   * Renders the grid/list toggle buttons for the results bar.
   * Generic: only depends on the module-level `viewMode` variable and `icons`.
   * The active button reflects the current viewMode.
   */
  function renderViewToggle() {
    return `
      <div class="fides-view-toggle" role="group" aria-label="View mode">
        <button class="fides-view-btn${viewMode === 'grid' ? ' active' : ''}" data-view="grid"
                aria-label="Grid view" aria-pressed="${viewMode === 'grid'}" title="Grid view">
          ${icons.viewGrid}
        </button>
        <button class="fides-view-btn${viewMode === 'list' ? ' active' : ''}" data-view="list"
                aria-label="List view" aria-pressed="${viewMode === 'list'}" title="List view">
          ${icons.viewList}
        </button>
      </div>
    `;
  }

  function renderCredentialModalTaxonomy(credential) {
    const sc = (credential.sectors || []).filter(
      (s) => typeof s === "string" && Object.prototype.hasOwnProperty.call(SECTOR_LABELS, s)
    );
    const ec = (credential.ecosystems || []).filter(
      (e) => typeof e === "string" && Object.prototype.hasOwnProperty.call(ECOSYSTEM_LABELS, e)
    );
    const th = (credential.themes || []).filter(
      (t) => typeof t === "string" && Object.prototype.hasOwnProperty.call(THEME_LABELS, t)
    );
    if (sc.length === 0 && ec.length === 0 && th.length === 0) return "";
    const sectorInner = sc
      .slice()
      .sort((a, b) => SECTOR_LABELS[a].localeCompare(SECTOR_LABELS[b], "en", { sensitivity: "base" }))
      .map((s) => `<span class="fides-tag">${escapeHtml(SECTOR_LABELS[s])}</span>`)
      .join("");
    const ecoInner = ec
      .slice()
      .sort((a, b) => ECOSYSTEM_LABELS[a].localeCompare(ECOSYSTEM_LABELS[b], "en", { sensitivity: "base" }))
      .map((e) => `<span class="fides-tag">${escapeHtml(ECOSYSTEM_LABELS[e])}</span>`)
      .join("");
    const themeInner = th
      .slice()
      .sort((a, b) => THEME_LABELS[a].localeCompare(THEME_LABELS[b], "en", { sensitivity: "base" }))
      .map((t) => `<span class="fides-tag fides-tag-theme">${escapeHtml(THEME_LABELS[t])}</span>`)
      .join("");
    return `
      <div class="fides-modal-taxonomy fides-modal-taxonomy--below-ecosystem">
        ${sectorInner ? `<div class="fides-modal-taxonomy-row"><span class="fides-modal-taxonomy-label">${icons.tag} Sectors</span><div class="fides-modal-taxonomy-tags">${sectorInner}</div></div>` : ""}
        ${ecoInner ? `<div class="fides-modal-taxonomy-row"><span class="fides-modal-taxonomy-label">${icons.wallet} Ecosystems</span><div class="fides-modal-taxonomy-tags">${ecoInner}</div></div>` : ""}
        ${themeInner ? `<div class="fides-modal-taxonomy-row"><span class="fides-modal-taxonomy-label">${icons.filter} Themes</span><div class="fides-modal-taxonomy-tags">${themeInner}</div></div>` : ""}
      </div>
    `;
  }

  function renderCredentialCard(credential) {
    const { issuerCount, rpCount } = getCredentialDisplayData(credential);

    return `
      <article class="fides-credential-card" data-credential-id="${escapeHtml(credential.id)}">
        <a class="fides-catalog-card-link" href="${escapeHtml(credentialDetailHref(credential.id))}" aria-label="View ${escapeHtml(credential.displayName || credential.id)}"></a>
        <header class="fides-credential-header">
          <div class="fides-credential-subject-icon" aria-hidden="true" title="${escapeHtml(credential.subjectType || "Document")}">
            ${getSubjectTypeIcon(credential.subjectType)}
          </div>
          <div class="fides-credential-header-text">
            <h3 class="fides-credential-name" title="${escapeHtml(credential.displayName)}"><span class="fides-credential-name-text">${escapeHtml(credential.displayName)}</span>${renderTs11BadgeHtml(credential, "fides-tag-ts11--card")}</h3>
            <div class="fides-credential-meta-row">
              <p class="fides-credential-provider">${escapeHtml(credential.authority?.name || "Unknown authority")}</p>
            </div>
          </div>
        </header>
        <div class="fides-credential-body">
          <div class="fides-credential-date-id">
            <p class="fides-credential-rating-summary">${renderCredentialRatingSummary(credential.id)}</p>
            ${renderNativeIdentifierHtml(credential, "card")}
          </div>
          <div class="fides-credential-counts">
            <div class="fides-credential-count-item">
              <span class="fides-credential-count-number">${issuerCount}</span>
              <span class="fides-credential-count-label">${issuerCount === 1 ? "Issuer" : "Issuers"}</span>
            </div>
            <div class="fides-credential-count-item">
              <span class="fides-credential-count-number">${rpCount}</span>
              <span class="fides-credential-count-label">${rpCount === 1 ? "Relying party" : "Relying parties"}</span>
            </div>
          </div>
        </div>
        <footer class="fides-credential-footer">
          <span class="fides-view-details">${icons.eye} View details</span>
        </footer>
      </article>
    `;
  }

  function buildCredentialEditActionHtml(credential) {
    const access = config.editAccess && typeof config.editAccess === "object" ? config.editAccess : {};
    const base = String(config.updateFormUrl || "").trim();
    const canEdit = window.FidesCatalogUI && typeof window.FidesCatalogUI.userCanEditCatalogItem === "function"
      ? window.FidesCatalogUI.userCanEditCatalogItem(access, credential && credential.orgId, credential)
      : Boolean(access.isLoggedIn);
    if (!canEdit || !base || !credential || !credential.id) return "";
    try {
      const url = new URL(base, window.location.origin);
      url.searchParams.set("credential", String(credential.id));
      return `<a href="${escapeHtml(url.toString())}" class="fides-modal-copy-link fides-modal-edit-link" aria-label="Suggest an update" title="Suggest an update">${icons.pencil}</a>`;
    } catch (_error) {
      return "";
    }
  }

  /**
   * Build credential id → use cases[] from use case catalog aggregated.json
   * (links.credentials[].refId). Runtime join — credential JSON has no use-case field.
   */
  async function loadUseCaseIndex() {
    useCasesByCredentialId = Object.create(null);
    const url = String(config.useCaseAggregatedDataUrl || "").trim()
      || "https://raw.githubusercontent.com/FIDEScommunity/fides-use-case-catalog/main/data/aggregated.json";
    try {
      const response = await fetch(url);
      if (!response.ok) return;
      const data = await response.json();
      const useCases = Array.isArray(data.useCases) ? data.useCases : [];
      const aliasToCanonical = buildCredentialAliasResolutionMap();
      const allUseCaseIds = [];
      useCases.forEach(function(uc) {
        if (!uc || typeof uc.id !== "string") return;
        const links = uc.links && typeof uc.links === "object" ? uc.links : {};
        const credentialLinks = Array.isArray(links.credentials) ? links.credentials : [];
        const entry = {
          id: uc.id,
          title: (uc.title || "").trim() || uc.id,
        };
        let linked = false;
        credentialLinks.forEach(function(link) {
          if (!link || typeof link !== "object") return;
          const credentialId = link.refId ? String(link.refId).trim() : "";
          if (!credentialId) return;
          const canonicalId = aliasToCanonical.get(credentialId) || credentialId;
          if (!useCasesByCredentialId[canonicalId]) useCasesByCredentialId[canonicalId] = [];
          if (!useCasesByCredentialId[canonicalId].some(function(e) { return e.id === entry.id; })) {
            useCasesByCredentialId[canonicalId].push(entry);
            linked = true;
          }
        });
        if (linked) allUseCaseIds.push(entry.id);
      });
      Object.keys(useCasesByCredentialId).forEach(function(credentialId) {
        useCasesByCredentialId[credentialId].sort(function(a, b) {
          return String(a.title || a.id).localeCompare(String(b.title || b.id), undefined, { sensitivity: "base" });
        });
      });
      ratingSummariesByUseCaseId = Object.create(null);
      await loadRatingSummariesForType("usecase", allUseCaseIds);
    } catch (e) {
      console.warn("Use case catalog index load failed:", e.message);
    }
  }

  function getDerivedUseCasesForCredential(credential) {
    if (!credential || !credential.id) return [];
    return useCasesByCredentialId[credential.id] || [];
  }

  function renderUseCasesAccordion(useCases, sourceCredential) {
    if (!Array.isArray(useCases) || useCases.length === 0) return "";
    const base = String(config.useCaseCatalogUrl || "https://fides.community/ecosystem-explorer/use-cases/").replace(/\/$/, "");
    let body = "";
    if (window.FidesCatalogUI && typeof window.FidesCatalogUI.buildUseCasesCardsHtml === "function") {
      body = window.FidesCatalogUI.buildUseCasesCardsHtml(useCases, base, {
        matomoSourceId: sourceCredential && sourceCredential.id ? String(sourceCredential.id) : "",
        renderUseCaseLikeHtml: function(itemId) {
          const like = renderModalEntityLike("usecase", itemId);
          return like ? `<span class="fides-modal-use-case-card__like">${like}</span>` : "";
        }
      });
    }
    if (!body) return "";
    return `
      <div class="fides-accordion" id="fides-accordion-use-cases">
        <div class="fides-accordion-header-bar">
          <button class="fides-accordion-header fides-accordion-toggle" type="button" aria-expanded="false">
            <span class="fides-accordion-title">${icons.useCases} Use cases <span class="fides-accordion-count">${useCases.length}</span></span>
          </button>
          <button type="button" class="fides-accordion-chevron-btn fides-accordion-toggle" aria-expanded="false" aria-label="Toggle use cases">
            <span class="fides-accordion-chevron">${icons.chevronDown}</span>
          </button>
        </div>
        <div class="fides-accordion-body">
          ${body}
        </div>
      </div>
    `;
  }

  function renderModal() {
    if (!selectedCredential) return "";
    const rpItems = rpUsageMap.get(selectedCredential.id) || [];
    const issuerItems = issuerUsageMap.get(selectedCredential.id) || [];
    const walletItems = walletUsageMap.get(selectedCredential.id) || [];
    const attributes = Array.isArray(selectedCredential.attributes) ? selectedCredential.attributes : [];
    const currentTheme = root.getAttribute("data-theme") || "dark";

    const issuerRowsSorted = [...issuerItems].sort((a, b) =>
      String(a.name || a.id).localeCompare(String(b.name || b.id), undefined, { sensitivity: "base" })
    );
    const rpRowsSorted = [...rpItems].sort((a, b) =>
      String(a.name || a.id).localeCompare(String(b.name || b.id), undefined, { sensitivity: "base" })
    );

    const showIssuerOrgCol = issuerRowsSorted.some((i) => trimStr(i.organization));
    const showRpOrgCol = rpRowsSorted.some((rp) => trimStr(rp.organization));

    const issuerCatalogBase = (config.issuerCatalogUrl || "https://fides.community/ecosystem-explorer/issuer-catalog/").replace(/\/$/, "");
    const ecosystemIssuerHref =
      issuerItems.length > 0 && issuerCatalogBase
        ? issuerItems.length === 1
          ? `${issuerCatalogBase}/?issuer=${encodeURIComponent(issuerItems[0].id)}`
          : `${issuerCatalogBase}/?issuers=${issuerItems.map((i) => encodeURIComponent(i.id)).join(",")}`
        : "";

    const rpCatalogBase = (config.rpCatalogUrl || "").replace(/\/$/, "");
    const ecosystemRpHref =
      rpItems.length > 0 && rpCatalogBase
        ? rpItems.length === 1
          ? `${rpCatalogBase}/?rp=${encodeURIComponent(rpItems[0].id)}`
          : `${rpCatalogBase}/?rps=${rpItems.map((rp) => encodeURIComponent(rp.id)).join(",")}`
        : "";

    const orgCatBase = (config.organizationCatalogUrl || "https://fides.community/ecosystem-explorer/organization-catalog/").replace(/\/$/, "");
    const credentialOrgId = String(selectedCredential.orgId || "").trim();
    const orgCatalogHref =
      orgCatBase && credentialOrgId.startsWith("org:")
        ? `${orgCatBase}/?org=${encodeURIComponent(credentialOrgId)}`
        : "";
    const trustSchemeBase = (config.trustSchemeCatalogUrl || "").replace(/\/$/, "");
    const trustedAuthorities = Array.isArray(selectedCredential.resolvedTrustedAuthorities)
      ? selectedCredential.resolvedTrustedAuthorities
      : [];
    const trustRegistryRowsHtml = trustedAuthorities
      .map((authority) => {
        const label = authority.registryName || authority.registryId || "";
        if (!label) return "";
        const schemeHref =
          trustSchemeBase && authority.schemeId
            ? `${trustSchemeBase}/?scheme=${encodeURIComponent(authority.schemeId)}`
            : "";
        const scheme = authority.schemeName || authority.schemeId || "";
        const schemeHtml = scheme
          ? schemeHref
            ? ` <a href="${escapeHtml(schemeHref)}" target="_blank" rel="noopener" class="fides-modal-link-inline" onclick="event.stopPropagation();">${escapeHtml(scheme)} ${icons.externalLinkSmall}</a>`
            : ` <span>${escapeHtml(scheme)}</span>`
          : "";
        const registryHtml = authority.registryUrl
          ? `<a href="${escapeHtml(authority.registryUrl)}" target="_blank" rel="noopener" class="fides-modal-link-inline" onclick="event.stopPropagation();">${icons.externalLinkSmall} ${escapeHtml(label)}</a>`
          : `<span>${escapeHtml(label)}</span>`;
        const badges = [
          authority.machineReadable ? "machine-readable" : "",
          authority.access && authority.access !== "public" ? String(authority.access).replace(/_/g, " ") : "",
          authority.isLoTE ? "LoTE" : ""
        ].filter(Boolean);
        const badgeHtml = badges.length
          ? ` ${badges.map((badge) => `<span class="fides-tag-chip">${escapeHtml(badge)}</span>`).join(" ")}`
          : "";
        return `<span class="fides-trust-registry-line">${registryHtml}${schemeHtml ? ` &middot;${schemeHtml}` : ""}${badgeHtml}</span>`;
      })
      .filter(Boolean)
      .join("");

    const authorityDisplay = selectedCredential.authority?.name || "Unknown authority";
    const modalAuthorityLine = orgCatalogHref
      ? `<p class="fides-modal-provider">${icons.building} <a href="${escapeHtml(orgCatalogHref)}" class="fides-modal-link-inline" aria-label="View organization in organization catalog" title="Organization catalog" onclick="event.stopPropagation();"><span>${escapeHtml(authorityDisplay)}</span></a></p>`
      : `<p class="fides-modal-provider">${icons.building} ${escapeHtml(authorityDisplay)}</p>`;

    return `
      <div class="fides-modal-overlay fides-modal-overlay--credential" id="fides-modal-overlay" data-theme="${currentTheme}">
        <div class="fides-modal" role="dialog" aria-modal="true" aria-labelledby="fides-modal-title">

          <div class="fides-modal-header">
            <div class="fides-modal-header-content">
              <div class="fides-modal-logo-placeholder">
                ${getSubjectTypeIcon(selectedCredential.subjectType)}
              </div>
              <div class="fides-modal-title-wrap">
                <h2 class="fides-modal-title" id="fides-modal-title">${escapeHtml(selectedCredential.displayName)}${renderTs11BadgeHtml(selectedCredential, "fides-tag-ts11--modal")}</h2>
                ${modalAuthorityLine}
              </div>
            </div>
            <div class="fides-modal-header-actions">
              ${buildCredentialEditActionHtml(selectedCredential)}
              <button type="button" class="fides-modal-copy-link" id="fides-modal-copy-link" aria-label="Copy link to this credential" title="Copy link to this credential">
                ${icons.share}
              </button>
              <button class="fides-modal-close" id="fides-modal-close" aria-label="Close modal">${icons.xLarge}</button>
            </div>
          </div>

          <div class="fides-modal-body">
            <div id="fides-modal-rating-slot"></div>

            <!-- Intro: description only -->
            ${(selectedCredential.shortDescription || selectedCredential.schemaDescription) ? `<div class="fides-modal-intro"><p class="fides-modal-description">${escapeHtml(selectedCredential.shortDescription || selectedCredential.schemaDescription)}</p></div>` : ""}

            ${renderUseCasesAccordion(getDerivedUseCasesForCredential(selectedCredential), selectedCredential)}

            <!-- Ecosystem flow -->
            <div class="fides-accordion fides-modal-section">
              <div class="fides-accordion-header fides-modal-section-header fides-modal-section-header--with-link">
                <span class="fides-accordion-title">${icons.wallet} FIDES Ecosystem Model</span>
                ${buildEcosystemExplainLinkHtml()}
              </div>
              <div class="fides-accordion-body fides-modal-ecosystem-body">

                <!-- Personal Wallets (top) -->
                <div class="fides-modal-ecosystem">
                  <div class="fides-eco-wallet-row">
                    ${walletItems.length > 0 && config.walletCatalogUrl
                      ? `<a href="${escapeHtml(config.walletCatalogUrl.replace(/\/$/, '') + '/?wallets=' + walletItems.map(w => encodeURIComponent(w.id)).join(','))}" class="fides-eco-wallet-box fides-eco-wallet-box--link" onclick="event.stopPropagation();">
                          <span class="fides-eco-wallet-count">${walletItems.length}</span>
                          <span class="fides-eco-wallet-label">${walletItems.length === 1 ? "Personal Wallet" : "Personal Wallets"}</span>
                        </a>`
                      : `<div class="fides-eco-wallet-box">
                          <span class="fides-eco-wallet-count">—</span>
                          <span class="fides-eco-wallet-label">Personal Wallets</span>
                        </div>`
                    }
                  </div>

                  <div class="fides-eco-wallet-connector">${icons.chevronUp}</div>

                  <!-- Main row: Issuers → Credential → Relying Parties (count + double-chevron; details in accordions below) -->
                  <div class="fides-eco-main-row">
                    <div class="fides-eco-col fides-eco-stat-wrap">
                      <div class="fides-eco-wallet-box fides-eco-stat-box fides-eco-stat-box--green${issuerItems.length > 0 ? "" : " fides-eco-stat-box--static"}"
                        ${issuerItems.length > 0 ? 'data-fides-eco-target="fides-accordion-issuers"' : ""}>
                        <div class="fides-eco-stat-box-main">
                          <span class="fides-eco-wallet-count">${issuerItems.length}</span>
                          <span class="fides-eco-wallet-label">${issuerItems.length === 1 ? "Issuer" : "Issuers"}</span>
                        </div>
                        ${issuerItems.length > 0 ? `<span class="fides-eco-stat-hint" aria-hidden="true">${icons.chevronDoubleDown}</span>` : ""}
                      </div>
                    </div>

                    <div class="fides-eco-arrow">${icons.chevronDown}</div>

                    <div class="fides-eco-col fides-eco-col-center">
                      <div class="fides-eco-center-card">
                        <div class="fides-eco-center-icon">${getSubjectTypeIcon(selectedCredential.subjectType)}</div>
                        <p class="fides-eco-center-name">${escapeHtml(selectedCredential.displayName)}</p>
                        <p class="fides-eco-center-authority">${escapeHtml(selectedCredential.authority?.name || "")}</p>
                      </div>
                    </div>

                    <div class="fides-eco-arrow fides-eco-arrow-right">${icons.chevronDown}</div>

                    <div class="fides-eco-col fides-eco-stat-wrap fides-eco-rp-col">
                      <div class="fides-eco-wallet-box fides-eco-stat-box fides-eco-stat-box--blue${rpItems.length > 0 ? "" : " fides-eco-stat-box--static"}"
                        ${rpItems.length > 0 ? 'data-fides-eco-target="fides-accordion-rps"' : ""}>
                        <div class="fides-eco-stat-box-main">
                          <span class="fides-eco-wallet-count">${rpItems.length}</span>
                          <span class="fides-eco-wallet-label">${rpItems.length === 1 ? "Relying party" : "Relying parties"}</span>
                        </div>
                        ${rpItems.length > 0 ? `<span class="fides-eco-stat-hint" aria-hidden="true">${icons.chevronDoubleDown}</span>` : ""}
                      </div>
                    </div>
                  </div>

                  <div class="fides-eco-wallet-connector">${icons.chevronDown}</div>

                  <!-- Business Wallets (bottom) -->
                  <div class="fides-eco-wallet-row">
                    <div class="fides-eco-wallet-box">
                      <span class="fides-eco-wallet-count">—</span>
                      <span class="fides-eco-wallet-label">Business Wallets</span>
                    </div>
                  </div>
                </div>

              </div>
            </div>

            ${renderCredentialModalTaxonomy(selectedCredential)}

            <!-- Attributes accordion -->
            <div class="fides-accordion" id="fides-accordion-data">
              <div class="fides-accordion-header-bar">
                <button class="fides-accordion-header fides-accordion-toggle" type="button" aria-expanded="false">
                  <span class="fides-accordion-title">${icons.fileCheck} Attributes${attributes.length > 0 ? ` <span class="fides-accordion-count">${attributes.length}</span>` : ""}</span>
                </button>
                <button type="button" class="fides-accordion-chevron-btn fides-accordion-toggle" aria-expanded="false" aria-label="Toggle attributes section">
                  <span class="fides-accordion-chevron">${icons.chevronDown}</span>
                </button>
              </div>
              <div class="fides-accordion-body">
                ${attributes.length > 0
                  ? `<div class="fides-attributes-table-wrap"><table class="fides-attributes-table">
                      <thead><tr><th>Field name</th><th class="fides-col-type">Type</th><th class="fides-col-required" title="Required">✓</th><th>Description</th></tr></thead>
                      <tbody>
                        ${attributes.map((attr) => `<tr>
                          <td class="fides-attr-name-cell" style="padding-left:${(Number(attr.depth) || 0) * 14}px" title="${escapeHtml(attr.name)}"><code>${escapeHtml(formatAttributeNameForDisplay(attr.name))}</code></td>
                          <td class="fides-col-type">${attr.type ? `<span class="fides-attr-type">${escapeHtml(attr.type)}</span>` : "—"}</td>
                          <td class="fides-col-required fides-attr-required">${attr.required ? "✓" : ""}</td>
                          <td>${escapeHtml(attr.description || "")}</td>
                        </tr>`).join("")}
                      </tbody>
                    </table></div>`
                  : `<p class="fides-modal-empty">No attributes available from linked schema.</p>`}
              </div>
            </div>

            <!-- Issuers (from issuer catalog linkage) -->
            <div class="fides-accordion" id="fides-accordion-issuers">
              <div class="fides-accordion-header-bar">
                <button class="fides-accordion-header fides-accordion-toggle" type="button" aria-expanded="false">
                  <span class="fides-accordion-title">${icons.server} Issuers <span class="fides-accordion-count">${issuerItems.length}</span></span>
                </button>
                ${ecosystemIssuerHref
                  ? `<a href="${escapeHtml(ecosystemIssuerHref)}" class="fides-accordion-explore-link" aria-label="Issuer catalog (filtered view)">Open in catalog</a>`
                  : ""}
                <button type="button" class="fides-accordion-chevron-btn fides-accordion-toggle" aria-expanded="false" aria-label="Toggle issuers section">
                  <span class="fides-accordion-chevron">${icons.chevronDown}</span>
                </button>
              </div>
              <div class="fides-accordion-body">
                ${issuerRowsSorted.length > 0
                  ? `<div class="fides-attributes-table-wrap"><table class="fides-attributes-table fides-modal-rp-table fides-modal-entity-table" aria-label="Issuers">
                      <thead><tr><th>Issuer</th><th class="fides-modal-entity-col-likes" title="Likes"><span aria-label="Likes">★</span></th>${showIssuerOrgCol ? "<th>Organization</th>" : ""}</tr></thead>
                      <tbody>
                        ${issuerRowsSorted.map((i) => {
                          const href = issuerCatalogBase ? `${issuerCatalogBase}/?issuer=${encodeURIComponent(i.id)}` : "";
                          const label = escapeHtml(i.name || i.id);
                          const likeCell = `<td class="fides-modal-entity-col-likes">${renderModalEntityLike("issuer", i.id)}</td>`;
                          const orgCell =
                            showIssuerOrgCol
                              ? `<td>${i.organization ? escapeHtml(i.organization) : "—"}</td>`
                              : "";
                          return `<tr><td>${
                            href
                              ? `<a href="${escapeHtml(href)}" class="fides-modal-link-inline" onclick="event.stopPropagation();">${label}</a>`
                              : `<span>${label}</span>`
                          }</td>${likeCell}${orgCell}</tr>`;
                        }).join("")}
                      </tbody>
                    </table></div>`
                  : `<p class="fides-modal-empty">No issuers found in the issuer catalog data for this credential.</p>`}
              </div>
            </div>

            <!-- Relying parties (from RP catalog linkage) -->
            <div class="fides-accordion" id="fides-accordion-rps">
              <div class="fides-accordion-header-bar">
                <button class="fides-accordion-header fides-accordion-toggle" type="button" aria-expanded="false">
                  <span class="fides-accordion-title">${icons.building} Relying parties <span class="fides-accordion-count">${rpItems.length}</span></span>
                </button>
                ${ecosystemRpHref
                  ? `<a href="${escapeHtml(ecosystemRpHref)}" class="fides-accordion-explore-link" aria-label="Relying party catalog (filtered view)">Open in catalog</a>`
                  : ""}
                <button type="button" class="fides-accordion-chevron-btn fides-accordion-toggle" aria-expanded="false" aria-label="Toggle relying parties section">
                  <span class="fides-accordion-chevron">${icons.chevronDown}</span>
                </button>
              </div>
              <div class="fides-accordion-body">
                ${rpRowsSorted.length > 0
                  ? `<div class="fides-attributes-table-wrap"><table class="fides-attributes-table fides-modal-rp-table fides-modal-entity-table" aria-label="Relying parties">
                      <thead><tr><th>Relying party</th><th class="fides-modal-entity-col-likes" title="Likes"><span aria-label="Likes">★</span></th>${showRpOrgCol ? "<th>Organization</th>" : ""}</tr></thead>
                      <tbody>
                        ${rpRowsSorted.map((rp) => {
                          const href = rpCatalogBase ? `${rpCatalogBase}/?rp=${encodeURIComponent(rp.id)}` : "";
                          const label = escapeHtml(rp.name || rp.id);
                          const likeCell = `<td class="fides-modal-entity-col-likes">${renderModalEntityLike("rp", rp.id)}</td>`;
                          const orgCell =
                            showRpOrgCol
                              ? `<td>${rp.organization ? escapeHtml(rp.organization) : "—"}</td>`
                              : "";
                          return `<tr><td>${
                            href
                              ? `<a href="${escapeHtml(href)}" class="fides-modal-link-inline" onclick="event.stopPropagation();">${label}</a>`
                              : `<span>${label}</span>`
                          }</td>${likeCell}${orgCell}</tr>`;
                        }).join("")}
                      </tbody>
                    </table></div>`
                  : `<p class="fides-modal-empty">No relying parties found in the RP catalog data for this credential.</p>`}
              </div>
            </div>

            <!-- Schema metadata + other details (one accordion; TS11 fields above a divider when present) -->
            <div class="fides-accordion is-open" id="fides-accordion-details">
              <div class="fides-accordion-header-bar">
                <button class="fides-accordion-header fides-accordion-toggle" type="button" aria-expanded="true">
                  <span class="fides-accordion-title">${hasSchemaMetadataFields(selectedCredential)
                    ? `${icons.fileCheck} Schema metadata${isTs11SchemaMetaComplete(selectedCredential) ? ` ${renderTs11BadgeHtml(selectedCredential, "fides-tag-ts11--accordion")}${buildTs11ExplainLinkHtml()}` : ""}`
                    : `${icons.shield} Other details`}</span>
                </button>
                <button type="button" class="fides-accordion-chevron-btn fides-accordion-toggle" aria-expanded="true" aria-label="${hasSchemaMetadataFields(selectedCredential) ? "Toggle schema metadata section" : "Toggle other details section"}">
                  <span class="fides-accordion-chevron">${icons.chevronDown}</span>
                </button>
              </div>
              <div class="fides-accordion-body">
                ${hasSchemaMetadataFields(selectedCredential) ? `
                <p class="fides-schema-metadata-intro">Machine-readable attestation catalogue fields (ARF TS11 SchemaMeta).</p>
                <div class="fides-details-kv">
                  <div class="fides-kv-row">
                    <span class="fides-kv-key">Schema ID</span>
                    <span class="fides-kv-val fides-modal-identifier" style="font-size:0.8125rem;" title="Deterministic UUID v5 for GET /schemas/{id}">${escapeHtml(credentialSchemaMetaId(selectedCredential) || "—")}</span>
                  </div>
                  <div class="fides-kv-row">
                    <span class="fides-kv-key">Version</span>
                    <span class="fides-kv-val" title="${credentialSchemaMetaVersion(selectedCredential) && credentialSchemaMetaVersion(selectedCredential) !== String(selectedCredential.version || "").trim() ? `Authored version: ${escapeHtml(String(selectedCredential.version || ""))}` : "SemVer (TS11)"}">${escapeHtml(credentialSchemaMetaVersion(selectedCredential) || "—")}</span>
                  </div>
                  ${selectedCredential.attestationLoS ? `
                  <div class="fides-kv-row">
                    <span class="fides-kv-key">Attestation LoS</span>
                    <span class="fides-kv-val">${escapeHtml(attestationLoSLabel(selectedCredential.attestationLoS))}</span>
                  </div>` : ""}
                  ${selectedCredential.bindingType ? `
                  <div class="fides-kv-row">
                    <span class="fides-kv-key">Holder binding</span>
                    <span class="fides-kv-val">${escapeHtml(bindingTypeLabel(selectedCredential.bindingType))}</span>
                  </div>` : ""}
                  ${renderSupportedFormatsWithSchemasHtml(selectedCredential)}
                  <div class="fides-kv-row">
                    <span class="fides-kv-key">Rulebook</span>
                    <span class="fides-kv-val">${selectedCredential.rulebookUrl || selectedCredential.rulebookURI
                      ? `<a href="${escapeHtml(selectedCredential.rulebookUrl || selectedCredential.rulebookURI)}" target="_blank" rel="noopener" class="fides-modal-link-inline" onclick="event.stopPropagation();">${icons.externalLinkSmall} View rulebook</a>`
                      : "—"}</span>
                  </div>
                  <div class="fides-kv-row">
                    <span class="fides-kv-key">${trustedAuthorities.length === 1 ? "Trusted Authority" : "Trusted Authorities"}</span>
                    ${trustRegistryRowsHtml
                      ? `<span class="fides-kv-val-stack">${trustRegistryRowsHtml}</span>`
                      : `<span class="fides-kv-val">—</span>`}
                  </div>
                </div>
                <hr class="fides-details-divider" aria-hidden="true" />
                ` : ""}
                <div class="fides-details-kv">
                  <div class="fides-kv-row">
                    <span class="fides-kv-key">Credential ID</span>
                    <span class="fides-kv-val fides-modal-identifier" style="font-size:0.8125rem;">${escapeHtml(selectedCredential.nativeIdentifier || selectedCredential.id)}</span>
                  </div>
                  <div class="fides-kv-row">
                    <span class="fides-kv-key">Authority</span>
                    <span class="fides-kv-val">${escapeHtml(selectedCredential.authority?.name || "—")}</span>
                  </div>
                  ${(selectedCredential.vocabularies?.length > 0) ? `
                  <div class="fides-kv-row fides-kv-row-wide">
                    <span class="fides-kv-key">${selectedCredential.vocabularies.length === 1 ? "Vocabulary" : "Vocabularies"}</span>
                    <span class="fides-kv-val-stack">
                      ${selectedCredential.vocabularies.map(v => {
                        const href = v.authority?.url || v.url;
                        return href
                          ? `<a href="${escapeHtml(href)}" target="_blank" rel="noopener" class="fides-modal-link-inline" onclick="event.stopPropagation();">${icons.externalLinkSmall} ${escapeHtml(v.name)}</a>`
                          : `<span>${escapeHtml(v.name)}</span>`;
                      }).join("")}
                    </span>
                  </div>` : ""}
                  ${(selectedCredential.extends?.length > 0) ? `
                  <div class="fides-kv-row fides-kv-row-wide">
                    <span class="fides-kv-key">Extends</span>
                    <span class="fides-kv-val">
                      ${selectedCredential.extends.map(ref => `<span class="fides-tag-chip">${escapeHtml(ref.displayName || ref.id)}</span>`).join(" ")}
                    </span>
                  </div>` : ""}
                  ${(selectedCredential.tags?.length > 0) ? `
                  <div class="fides-kv-row fides-kv-row-wide">
                    <span class="fides-kv-key">Tags</span>
                    <span class="fides-kv-val">
                      ${selectedCredential.tags.map(t => `<span class="fides-tag-chip">${escapeHtml(t)}</span>`).join(" ")}
                    </span>
                  </div>` : ""}
                </div>
              </div>
            </div>

            ${renderModalLastUpdatedHtml(selectedCredential)}

          </div>
        </div>
      </div>
    `;
  }

  function listingPageFromLocation() {
    const raw = Number.parseInt(new URLSearchParams(window.location.search).get(LISTING_PAGE_PARAM) || "1", 10);
    return Number.isFinite(raw) && raw > 0 ? raw : 1;
  }

  function credentialDetailHref(id) {
    const url = new URL(window.location.origin + window.location.pathname);
    url.searchParams.set("credential", id);
    return url.toString();
  }

  function listingHrefForPage(page) {
    const url = new URL(window.location.href);
    url.searchParams.delete("credential");
    if (page > 1) url.searchParams.set(LISTING_PAGE_PARAM, String(page));
    else url.searchParams.delete(LISTING_PAGE_PARAM);
    url.hash = "";
    return url.toString();
  }

  function pagedCredentials(filtered) {
    const totalPages = Math.max(1, Math.ceil(filtered.length / LISTING_PAGE_SIZE));
    listingPage = Math.min(Math.max(1, listingPage), totalPages);
    const start = (listingPage - 1) * LISTING_PAGE_SIZE;
    return filtered.slice(start, start + LISTING_PAGE_SIZE);
  }

  function renderPaginationBar(totalItems) {
    const totalPages = Math.ceil(totalItems / LISTING_PAGE_SIZE);
    if (totalPages <= 1) return "";
    const page = Math.min(listingPage, totalPages);
    const start = (page - 1) * LISTING_PAGE_SIZE + 1;
    const end = Math.min(page * LISTING_PAGE_SIZE, totalItems);
    const links = Array.from({ length: totalPages }, (_value, index) => index + 1)
      .map((number) => `<li><a class="fides-catalog-page-link${number === page ? " is-current" : ""}" href="${escapeHtml(listingHrefForPage(number))}" data-catalog-page="${number}"${number === page ? ' aria-current="page"' : ""}>${number}</a></li>`)
      .join("");
    const previous = page > 1
      ? `<a class="fides-catalog-pagination__prev" href="${escapeHtml(listingHrefForPage(page - 1))}" data-catalog-page="${page - 1}" rel="prev">Previous</a>`
      : "";
    const next = page < totalPages
      ? `<a class="fides-catalog-pagination__next" href="${escapeHtml(listingHrefForPage(page + 1))}" data-catalog-page="${page + 1}" rel="next">Next</a>`
      : "";
    return `<nav class="fides-catalog-pagination" aria-label="Catalog pages">
      <p class="fides-catalog-pagination__meta">Showing ${start}–${end} of ${totalItems}</p>
      <div class="fides-catalog-pagination__nav">${previous}<ol class="fides-catalog-pagination__pages">${links}</ol>${next}</div>
    </nav>`;
  }

  function bindPaginationLinks() {
    root.querySelectorAll("[data-catalog-page]").forEach((link) => {
      link.addEventListener("click", (event) => {
        if (event.button !== 0 || event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) return;
        event.preventDefault();
        listingPage = Number.parseInt(link.dataset.catalogPage || "1", 10) || 1;
        window.history.pushState({}, "", link.href);
        renderCredentialGridOnly();
        root.querySelector(".fides-results")?.scrollIntoView({ block: "start" });
      });
    });
  }

  /**
   * Standalone SSR detail is for no-JS / fetch-fail only. With live data, always
   * mount the interactive catalog + modal so ?credential= deep links match
   * in-catalog open (retaining SSR alone left an unstyled detail shell).
   */
  function retainStandaloneDetailPage() {
    return false;
  }

  function revealSsrFallback() {
    const fallback = root.querySelector('[data-fides-ssr="credential"]');
    if (!fallback) return false;
    fallback.style.display = "";
    fallback.removeAttribute("aria-hidden");
    root.querySelector('[data-fides-ssr-spinner="1"]')?.remove();
    return true;
  }

  function render() {
    const wasOpen = getMobileFilters()?.captureOpenState() ?? false;
    const filtered = getFilteredCredentials();
    const visibleCredentials = pagedCredentials(filtered);
    const metrics = computeMetrics();

    root.innerHTML = `
      <div class="fides-credential-layout">
        <div class="fides-main-layout fides-main ${settings.showFilters ? "" : "no-filters"}">
          ${renderFiltersPanel()}
          <section class="fides-main-content">
            <div class="fides-results-bar">
              ${settings.showSearch ? `
                <div class="fides-search-actions">
                  <div class="fides-topbar-search">
                    <div class="fides-search-wrapper">
                      <span class="fides-search-icon">${icons.search}</span>
                      <input id="fides-search-input" class="fides-search-input" type="text" placeholder="Search..." value="${escapeHtml(filters.search)}" autocomplete="off">
                      <button class="fides-search-clear ${filters.search ? "" : "hidden"}" id="fides-search-clear" type="button" aria-label="Clear search">${icons.xSmall}</button>
                    </div>
                  </div>
                  ${ASK_FIDES_AVAILABLE
                    ? '<div class="fides-ask-fides-option"><span class="fides-ask-fides-separator">or</span><button class="fides-ask-fides-trigger" id="fides-ask-fides-trigger" type="button">Ask <strong>FIDES</strong></button></div>'
                    : ""}
                </div>
              ` : ""}
              <div class="fides-results-bar-actions">
                ${settings.showFilters ? `
                  <button class="fides-mobile-filter-toggle" id="fides-mobile-filter-toggle">
                    ${icons.filter}
                    <span>Filters</span>
                    <span class="fides-filter-count ${getActiveFilterCount() > 0 ? "" : "hidden"}">${getActiveFilterCount() || 0}</span>
                  </button>
                ` : ""}
                <label class="fides-sort-label" for="fides-sort-select">
                  <span class="fides-sort-text">Sort by:</span>
                  <select id="fides-sort-select" class="fides-sort-select">
                    <option value="rating" ${sortBy === "rating" ? "selected" : ""}>Likes</option>
                    <option value="lastUpdated" ${sortBy === "lastUpdated" ? "selected" : ""}>Last updated</option>
                    <option value="name" ${sortBy === "name" ? "selected" : ""}>Name</option>
                    <option value="issuers" ${sortBy === "issuers" ? "selected" : ""}>Issuers</option>
                    <option value="relyingParties" ${sortBy === "relyingParties" ? "selected" : ""}>Relying parties</option>
                  </select>
                </label>
              </div>
              ${renderViewToggle()}
            </div>
            ${renderKpiCards(metrics)}
            <div class="fides-results">
              <div class="fides-credential-grid" data-view="${effectiveView()}" data-columns="${escapeHtml(settings.columns)}">
                ${effectiveView() === 'list' ? renderCredentialListHeader() : ''}
                ${visibleCredentials.length > 0
                  ? visibleCredentials.map(effectiveView() === 'list' ? renderCredentialRow : renderCredentialCard).join("")
                  : '<p class="fides-empty">No credentials found.</p>'}
              </div>
              <div class="fides-catalog-pagination-slot">${renderPaginationBar(filtered.length)}</div>
            </div>
          </section>
        </div>
      </div>
    `;

    bindEvents();
    bindPaginationLinks();
    getMobileFilters()?.applyAfterRender(wasOpen);
    applyStaleCatalogNotice();

    if (selectedCredential) {
      openModal();
    }
  }

  function openModal() {
    closeModal();
    const html = renderModal();
    if (!html) return;
    document.body.insertAdjacentHTML("beforeend", html);
    document.body.style.overflow = "hidden";
    bindModalBodyEvents();
    if (selectedCredential && selectedCredential.id) {
      initCredentialModalLike(selectedCredential.id);
    }
  }

  function closeModal() {
    const existing = document.getElementById("fides-modal-overlay");
    if (existing) existing.remove();
    if (window.FidesCatalogUI && typeof window.FidesCatalogUI.syncCatalogBodyScrollLock === "function") {
      window.FidesCatalogUI.syncCatalogBodyScrollLock({ root });
    } else {
      document.body.style.overflow = "";
    }
  }

  function renderCredentialGridOnly() {
    const grid = root.querySelector(".fides-credential-grid");
    if (!grid) {
      render();
      return;
    }
    const ev = effectiveView();
    grid.setAttribute('data-view', ev);
    const filtered = getFilteredCredentials();
    const visibleCredentials = pagedCredentials(filtered);
    const header = ev === 'list' ? renderCredentialListHeader() : '';
    const items = visibleCredentials.length > 0
      ? visibleCredentials.map(ev === 'list' ? renderCredentialRow : renderCredentialCard).join("")
      : '<p class="fides-empty">No credentials found.</p>';
    grid.innerHTML = header + items;
    const paginationSlot = root.querySelector(".fides-catalog-pagination-slot");
    if (paginationSlot) paginationSlot.innerHTML = renderPaginationBar(filtered.length);
    bindCredentialCardEvents();
    bindPaginationLinks();

    const metrics = computeMetrics();
    const kpiValues = root.querySelectorAll(".fides-kpi-card .fides-kpi-value");
    if (kpiValues.length >= 4) {
      kpiValues[0].textContent = String(metrics.total);
      kpiValues[1].textContent = String(metrics.issuers);
      kpiValues[2].textContent = String(metrics.usedByRPs);
      kpiValues[3].textContent = String(metrics.recentActivity);
    }
  }

  function updateVisibleUsageData() {
    const cards = root.querySelectorAll(".fides-credential-card[data-credential-id]");
    if (!cards.length) return;

    const credentialById = new Map(credentials.map((credential) => [credential.id, credential]));
    cards.forEach((card) => {
      const credentialId = card.getAttribute("data-credential-id") || "";
      const credential = credentialById.get(credentialId);
      if (!credential) return;

      const { issuerCount, rpCount } = getCredentialDisplayData(credential);

      const cardCountNumbers = card.querySelectorAll(".fides-credential-count-number");
      const cardCountLabels = card.querySelectorAll(".fides-credential-count-label");
      if (cardCountNumbers.length >= 2) {
        cardCountNumbers[0].textContent = String(issuerCount);
        cardCountNumbers[1].textContent = String(rpCount);
      }
      if (cardCountLabels.length >= 2) {
        cardCountLabels[0].textContent = issuerCount === 1 ? "Issuer" : "Issuers";
        cardCountLabels[1].textContent = rpCount === 1 ? "Relying party" : "Relying parties";
      }

      const rowCounts = card.querySelectorAll(".fides-row-count");
      if (rowCounts.length >= 2) {
        rowCounts[0].textContent = String(issuerCount);
        rowCounts[0].setAttribute("title", issuerCount + " " + (issuerCount === 1 ? "issuer" : "issuers"));
        rowCounts[1].textContent = String(rpCount);
        rowCounts[1].setAttribute("title", rpCount + " " + (rpCount === 1 ? "relying party" : "relying parties"));
      }
    });

    const metrics = computeMetrics();
    const kpiValues = root.querySelectorAll(".fides-kpi-card .fides-kpi-value");
    if (kpiValues.length >= 4) {
      kpiValues[0].textContent = String(metrics.total);
      kpiValues[1].textContent = String(metrics.issuers);
      kpiValues[2].textContent = String(metrics.usedByRPs);
      kpiValues[3].textContent = String(metrics.recentActivity);
    }
  }

  function getActiveFilterCount() {
    let count = 0;
    count += filters.vcFormat.length;
    count += filters.subjectType.length;
    count += filters.authority.length;
    count += filters.schemaType.length;
    count += filters.sector.length;
    count += filters.ecosystem.length;
    count += filters.theme.length;
    count += filters.ids.length;
    if (filters.usedByRPsOnly) count += 1;
    if (filters.hasIssuersOnly) count += 1;
    if (filters.addedLast30Days) count += 1;
    if (filters.updatedLast30Days) count += 1;
    if (filters.ts11CompliantOnly) count += 1;
    return count;
  }

  function bindEvents() {
    const searchInput = root.querySelector("#fides-search-input");
    const searchClear = root.querySelector("#fides-search-clear");
    const askFidesTrigger = root.querySelector("#fides-ask-fides-trigger");

    const syncMobileSearch = (value) => {
      const mobileInput = root.querySelector("#fides-mobile-search-input");
      const mobileClear = root.querySelector("#fides-mobile-search-clear");
      if (mobileInput) mobileInput.value = value;
      if (mobileClear) mobileClear.classList.toggle("hidden", !value);
    };

    const handleSearchInput = debounce((event) => {
      filters.search = event.target.value || "";
      if (searchClear) searchClear.classList.toggle("hidden", !filters.search);
      syncMobileSearch(filters.search);
      renderCredentialGridOnly();
    }, 300);

    if (searchInput) {
      searchInput.addEventListener("input", handleSearchInput);
    }

    if (searchClear) {
      searchClear.addEventListener("click", () => {
        filters.search = "";
        if (searchInput) searchInput.value = "";
        searchClear.classList.add("hidden");
        syncMobileSearch("");
        renderCredentialGridOnly();
      });
    }
    if (askFidesTrigger) {
      askFidesTrigger.addEventListener("click", () => {
        if (!window.FidesAssistant || typeof window.FidesAssistant.open !== "function") return;
        window.FidesAssistant.open({
          prefill: searchInput ? String(searchInput.value || "").trim() : filters.search,
          placeholder: ASK_FIDES_PLACEHOLDER,
        });
      });
    }

    const sortSelect = root.querySelector("#fides-sort-select");
    if (sortSelect) {
      sortSelect.addEventListener("change", (event) => {
        const v = event.target.value;
        const allowed = new Set(["rating", "lastUpdated", "name", "issuers", "relyingParties"]);
        sortBy = allowed.has(v) ? v : "rating";
        render();
      });
    }

    const clearBtn = root.querySelector("#fides-clear");
    if (clearBtn) {
      clearBtn.addEventListener("click", () => {
        filters.vcFormat = [];
        filters.subjectType = [];
        filters.authority = [];
        filters.schemaType = [];
        filters.sector = [];
        filters.ecosystem = [];
        filters.theme = [];
        filters.hasSchemaUrl = null;
        filters.usedByRPsOnly = false;
        filters.addedLast30Days = false;
        filters.updatedLast30Days = false;
        filters.ts11CompliantOnly = false;
        filters.ids = [];
        originalCredentialIds = [];
        const url = new URL(window.location.href);
        url.searchParams.delete('credentials');
        url.searchParams.delete('theme');
        history.replaceState(null, '', url.toString());
        render();
      });
    }

    root.querySelectorAll("[data-filter-group]").forEach((input) => {
      input.addEventListener("change", (event) => {
        const group = event.target.dataset.filterGroup;
        const value = event.target.value;
        if (!filters[group]) filters[group] = [];
        if (event.target.checked) {
          if (!filters[group].includes(value)) filters[group].push(value);
        } else {
          filters[group] = filters[group].filter((item) => item !== value);
        }
        render();
      });
    });

    const usedByRpsInput = root.querySelector("#fides-used-by-rps");
    if (usedByRpsInput) {
      usedByRpsInput.addEventListener("change", (event) => {
        filters.usedByRPsOnly = event.target.checked;
        render();
      });
    }

    const linkedCredentialsInput = root.querySelector('[data-filter="linkedCredentials"]');
    if (linkedCredentialsInput) {
      linkedCredentialsInput.addEventListener("change", (event) => {
        filters.ids = event.target.checked ? [...originalCredentialIds] : [];
        render();
      });
    }

    const addedLast30Input = root.querySelector("#fides-added-last-30");
    if (addedLast30Input) {
      addedLast30Input.addEventListener("change", (event) => {
        filters.addedLast30Days = event.target.checked;
        render();
      });
    }

    const ts11CompliantInput = root.querySelector("#fides-ts11-compliant");
    if (ts11CompliantInput) {
      ts11CompliantInput.addEventListener("change", (event) => {
        filters.ts11CompliantOnly = event.target.checked;
        render();
      });
    }

    getMobileFilters()?.bindCollapsibleToggles(filterGroupState);

    getMobileFilters()?.bindShell();

    // Mobile search input — synced bidirectionally with sidebar search
    const mobileSearchInput = root.querySelector("#fides-mobile-search-input");
    const mobileSearchClear = root.querySelector("#fides-mobile-search-clear");

    const syncSearchInputs = (value) => {
      const sidebarInput = root.querySelector("#fides-search-input");
      const sidebarClear = root.querySelector("#fides-search-clear");
      if (sidebarInput) sidebarInput.value = value;
      if (sidebarClear) sidebarClear.classList.toggle("hidden", !value);
      if (mobileSearchInput) mobileSearchInput.value = value;
      if (mobileSearchClear) mobileSearchClear.classList.toggle("hidden", !value);
    };

    const handleMobileSearch = debounce((event) => {
      filters.search = event.target.value || "";
      syncSearchInputs(filters.search);
      renderCredentialGridOnly();
    }, 300);
    if (mobileSearchInput) {
      mobileSearchInput.addEventListener("input", handleMobileSearch);
    }
    if (mobileSearchClear) {
      mobileSearchClear.addEventListener("click", () => {
        filters.search = "";
        syncSearchInputs("");
        renderCredentialGridOnly();
      });
    }

    // View toggle — targeted update to avoid rebuilding the full results bar
    root.querySelectorAll('.fides-view-btn').forEach((btn) => {
      btn.addEventListener('click', () => {
        const newView = btn.getAttribute('data-view') || 'grid';
        if (newView === viewMode) return;
        viewMode = newView;
        localStorage.setItem('fides-credential-view', viewMode);
        root.querySelectorAll('.fides-view-btn').forEach((b) => {
          const active = b.getAttribute('data-view') === viewMode;
          b.classList.toggle('active', active);
          b.setAttribute('aria-pressed', String(active));
        });
        const grid = root.querySelector('.fides-credential-grid');
        if (grid) grid.setAttribute('data-view', viewMode);
        renderCredentialGridOnly();
      });
    });

    bindCredentialCardEvents();

    initVocabularyInfo(root);
  }

  function bindModalBodyEvents() {
    const closeButton = document.getElementById("fides-modal-close");
    if (closeButton) {
      closeButton.addEventListener("click", () => {
        selectedCredential = null;
        const url = new URL(window.location.href);
        url.searchParams.delete("credential");
        window.history.replaceState({}, "", url.toString());
        closeModal();
      });
    }

    const copyLinkButton = document.getElementById("fides-modal-copy-link");
    if (copyLinkButton && selectedCredential) {
      copyLinkButton.addEventListener("click", (e) => {
        e.stopPropagation();
        copyCredentialLink();
      });
    }

    const modalOverlay = document.getElementById("fides-modal-overlay");
    if (modalOverlay) {
      modalOverlay.addEventListener("click", (event) => {
        if (event.target.id === "fides-modal-overlay") {
          selectedCredential = null;
          const url = new URL(window.location.href);
          url.searchParams.delete("credential");
          window.history.replaceState({}, "", url.toString());
          closeModal();
        }
      });
    }

    // Ecosystem stat boxes: scroll to matching accordion and open it
    function openEcoTargetAccordionCred(accordionId) {
      const acc = document.getElementById(accordionId);
      if (!acc) return;
      acc.classList.add("is-open");
      acc.querySelectorAll('.fides-accordion-toggle[type="button"]').forEach((b) => {
        b.setAttribute("aria-expanded", "true");
      });
      requestAnimationFrame(() => {
        acc.scrollIntoView({ behavior: "smooth", block: "start" });
      });
    }
    document.querySelectorAll("#fides-modal-overlay [data-fides-eco-target]").forEach((el) => {
      el.addEventListener("click", (e) => {
        if (e.target.closest("a")) return;
        const id = el.getAttribute("data-fides-eco-target");
        if (id) openEcoTargetAccordionCred(id);
      });
    });

    document.querySelectorAll('#fides-modal-overlay .fides-accordion-toggle[type="button"]').forEach((btn) => {
      btn.addEventListener("click", () => {
        const accordion = btn.closest(".fides-accordion");
        if (!accordion) return;
        const isOpen = accordion.classList.toggle("is-open");
        accordion.querySelectorAll('.fides-accordion-toggle[type="button"]').forEach((b) => {
          b.setAttribute("aria-expanded", isOpen ? "true" : "false");
        });
      });
    });

    if (window.FidesCatalogUI && typeof window.FidesCatalogUI.bindModalUseCasesScroll === "function") {
      window.FidesCatalogUI.bindModalUseCasesScroll(modalOverlay);
    }
  }

  function bindCredentialCardEvents() {
    root.querySelectorAll(".fides-credential-card").forEach((card) => {
      const open = () => {
        const id = card.dataset.credentialId;
        selectedCredential = findCredentialByIdOrAlias(id);
        const url = new URL(window.location.href);
        url.searchParams.set("credential", selectedCredential ? selectedCredential.id : id || "");
        window.history.replaceState({}, "", url.toString());
        openModal();
      };

      card.addEventListener("click", (event) => {
        const link = event.target.closest(".fides-catalog-card-link");
        if (link && (event.button !== 0 || event.metaKey || event.ctrlKey || event.shiftKey || event.altKey)) return;
        if (event.target.closest("a") && !link) return;
        if (link) event.preventDefault();
        open();
      });

      card.addEventListener("keydown", (event) => {
        if (event.key === "Enter" || event.key === " ") {
          event.preventDefault();
          open();
        }
      });
    });
  }

  function debounce(func, wait) {
    let timeout;
    return function executedFunction(...args) {
      const later = () => {
        clearTimeout(timeout);
        func(...args);
      };
      clearTimeout(timeout);
      timeout = setTimeout(later, wait);
    };
  }

  function openFromQueryParam() {
    const params = new URLSearchParams(window.location.search);
    const credentialId = params.get("credential");
    if (credentialId) {
      selectedCredential = findCredentialByIdOrAlias(credentialId);
      // Canonicalize the URL to the type-level id when an alias was used.
      if (selectedCredential && selectedCredential.id !== credentialId) {
        const url = new URL(window.location.href);
        url.searchParams.set("credential", selectedCredential.id);
        window.history.replaceState({}, "", url.toString());
      }
    }
    const credentialsParam = params.get("credentials");
    if (credentialsParam) {
      const aliasToCanonical = buildCredentialAliasResolutionMap();
      const ids = credentialsParam
        .split(",")
        .map((id) => decodeURIComponent(id.trim()))
        .filter(Boolean)
        .map((id) => aliasToCanonical.get(id) || id);
      originalCredentialIds = [...new Set(ids)];
      filters.ids = [...originalCredentialIds];
    }
    const sectorFromUrl = normalizeSectorFilterCode(params.get("sector"));
    const sectorFromData = normalizeSectorFilterCode(root.dataset.sector || "");
    const sectorCode = sectorFromUrl || sectorFromData;
    if (sectorCode && Object.prototype.hasOwnProperty.call(SECTOR_LABELS, sectorCode)) {
      filters.sector = [sectorCode];
    }
    const themeCode =
      normalizeCredentialThemeCode(params.get("theme") || "") ||
      normalizeCredentialThemeCode(root.dataset.taxonomyTheme || "");
    if (themeCode) {
      filters.theme = [themeCode];
    }
  }

  async function loadVocabulary(primaryUrl, fallbackUrl) {
    let first = primaryUrl;
    let second = fallbackUrl;
    if (isFidesLocalDevHost() && primaryUrl && fallbackUrl) {
      first = fallbackUrl;
      second = primaryUrl;
    }
    const tryLoad = async (url) => {
      const res = await fetch(url);
      if (!res.ok) throw new Error('HTTP ' + res.status);
      const data = await res.json();
      return data.terms || null;
    };
    if (first) {
      try { return await tryLoad(first); } catch (e) { console.warn('Vocabulary load failed (first):', e.message); }
    }
    if (second) {
      try {
        const terms = await tryLoad(second);
        if (terms) console.log('Vocabulary loaded from second source');
        return terms;
      } catch (e) { console.warn('Vocabulary load failed (second):', e.message); }
    }
    return null;
  }

  function hideVocabularyPopup() {
    const overlay = document.querySelector('.fides-vocab-overlay');
    const popup = document.querySelector('.fides-vocab-popup');
    if (overlay) overlay.remove();
    if (popup) popup.remove();
  }

  /** Label text for a filter row, without the facet count span. */
  function filterCheckboxLabelTextWithoutCount(label) {
    const span = label.querySelector('span');
    if (!span) return label.textContent.trim();
    const clone = span.cloneNode(true);
    clone.querySelectorAll('.fides-filter-option-count').forEach((el) => el.remove());
    return clone.textContent.trim();
  }

  function showVocabularyPopup(button, groupEl, vocabKey) {
    hideVocabularyPopup();
    const groupTerm = vocabulary[vocabKey];
    const categoryName = (groupEl.querySelector('.fides-filter-label') || {}).textContent?.trim() || '';
    let html = '';
    if (categoryName) html += '<p class="fides-vocab-popup-title"><strong>' + escapeHtml(categoryName) + '</strong></p>';
    if (groupTerm && groupTerm.description) html += '<p class="fides-vocab-popup-intro">' + escapeHtml(groupTerm.description) + '</p>';
    const optionsEl = groupEl.querySelector('.fides-filter-options');
    if (optionsEl) {
      const labels = optionsEl.querySelectorAll('label.fides-filter-checkbox');
      if (labels.length > 0) {
        const listItems = [];
        labels.forEach((label) => {
          const input = label.querySelector('input');
          const value = input ? (input.dataset.value || input.value) : '';
          const labelText = filterCheckboxLabelTextWithoutCount(label);
          const term = vocabulary[value] || null;
          const desc = term && term.description ? escapeHtml(term.description) : '';
          listItems.push({ labelText, desc });
        });
        const hasAnyOptionDesc = listItems.some((item) => item.desc);
        if (hasAnyOptionDesc) {
          html += '<ul class="fides-vocab-popup-list">';
          listItems.forEach((item) => {
            html += '<li><strong>' + escapeHtml(item.labelText) + '</strong>' + (item.desc ? ': ' + item.desc : '') + '</li>';
          });
          html += '</ul>';
        }
      }
    }
    if (!html) html = '<p>No description available.</p>';
    const popup = document.createElement('div');
    popup.className = 'fides-vocab-popup';
    popup.setAttribute('role', 'dialog');
    popup.setAttribute('aria-label', 'Filter explanation');
    popup.innerHTML = html;
    const overlay = document.createElement('div');
    overlay.className = 'fides-vocab-overlay';
    document.body.appendChild(overlay);
    document.body.appendChild(popup);
    const margin = 20;
    const rect = button.getBoundingClientRect();
    const w = window.innerWidth;
    const h = window.innerHeight;
    const pw = popup.offsetWidth;
    const ph = popup.offsetHeight;
    const left = Math.max(margin, Math.min(rect.right + 40, w - pw - margin));
    const top = Math.max(margin, Math.min((h - ph) / 2, h - ph - margin));
    popup.style.left = left + 'px';
    popup.style.top = top + 'px';
    setTimeout(() => { overlay.classList.add('visible'); popup.classList.add('visible'); }, 10);
    const close = (e) => {
      if (e && e.target.closest && e.target.closest('.fides-vocab-popup')) return;
      hideVocabularyPopup();
      document.removeEventListener('click', close, true);
      document.removeEventListener('keydown', onKeydown);
    };
    function onKeydown(e) { if (e.key === 'Escape') close(); }
    document.addEventListener('keydown', onKeydown);
    setTimeout(() => document.addEventListener('click', close, true), 0);
  }

  function initVocabularyInfo(containerEl) {
    if (!vocabulary) return;
    hideVocabularyPopup();
    containerEl.querySelectorAll('.fides-vocab-info').forEach((btn) => btn.remove());
    containerEl.querySelectorAll('.fides-filter-group').forEach((groupEl) => {
      const toggle = groupEl.querySelector('.fides-filter-label-toggle');
      const labelSpan = toggle && toggle.querySelector('.fides-filter-label');
      if (!toggle || !labelSpan) return;
      const filterGroup = groupEl.dataset.filterGroup;
      const vocabKey = CREDENTIAL_FILTER_TO_VOCAB[filterGroup] || filterGroup;
      const infoBtn = document.createElement('button');
      infoBtn.type = 'button';
      infoBtn.className = 'fides-vocab-info';
      infoBtn.dataset.group = vocabKey;
      infoBtn.setAttribute('aria-label', 'Explain filter');
      infoBtn.textContent = 'i';
      infoBtn.addEventListener('click', function (e) {
        e.preventDefault();
        e.stopPropagation();
        showVocabularyPopup(e.currentTarget, groupEl, vocabKey);
      });
      const parent = labelSpan.parentNode;
      if (parent.classList && parent.classList.contains('fides-filter-label-with-info')) {
        parent.appendChild(infoBtn);
        return;
      }
      const wrapper = document.createElement('div');
      wrapper.className = 'fides-filter-label-with-info';
      parent.insertBefore(wrapper, labelSpan);
      wrapper.appendChild(labelSpan);
      wrapper.appendChild(infoBtn);
      const spacer = document.createElement('span');
      spacer.className = 'fides-filter-toggle-spacer';
      spacer.setAttribute('aria-hidden', 'true');
      parent.insertBefore(spacer, wrapper.nextSibling);
    });
  }

  async function init() {
    if (window.FidesCatalogUI && window.FidesCatalogUI.initMatomoLinkTracking) {
      window.FidesCatalogUI.initMatomoLinkTracking({
        category: "Credential Catalog",
        containerSelector: "#fides-credential-catalog-root",
        modalOverlayId: "fides-modal-overlay"
      });
    }
    await loadCredentials();
    if (credentials.length === 0 && revealSsrFallback()) return;
    openFromQueryParam();
    try {
      await loadCredentialRatingSummaries(credentials);
    } catch (ratingsError) {
      console.warn("Failed to load credential likes:", ratingsError.message);
    }
    if (retainStandaloneDetailPage()) return;
    render();

    Promise.all([loadRPUsage(), loadIssuerUsage(), loadUseCaseIndex()])
      .then(async () => {
        const requiresReorder =
          sortBy === "issuers"
          || sortBy === "relyingParties"
          || filters.usedByRPsOnly
          || filters.hasIssuersOnly;

        if (requiresReorder) renderCredentialGridOnly();
        else updateVisibleUsageData();

        if (selectedCredential && document.getElementById("fides-modal-overlay")) {
          openModal();
        }

        try {
          ratingSummariesByIssuerId = Object.create(null);
          const issuerIds = Array.from(new Set(
            Array.from(issuerUsageMap.values()).flatMap((rows) => (rows || []).map((item) => item && item.id).filter(Boolean))
          ));
          await loadRatingSummariesForType("issuer", issuerIds);
        } catch (issuerRatingsError) {
          console.warn("Failed to load issuer likes for credential modal:", issuerRatingsError.message);
        }
        try {
          ratingSummariesByRpId = Object.create(null);
          const rpIds = Array.from(new Set(
            Array.from(rpUsageMap.values()).flatMap((rows) => (rows || []).map((item) => item && item.id).filter(Boolean))
          ));
          await loadRatingSummariesForType("rp", rpIds);
        } catch (rpRatingsError) {
          console.warn("Failed to load RP likes for credential modal:", rpRatingsError.message);
        }
      })
      .catch((usageError) => {
        console.warn("Failed to load credential usage data:", usageError.message);
      });

    const primaryVocabUrl = config.vocabularyUrl || "https://raw.githubusercontent.com/FIDEScommunity/fides-interop-profiles/main/data/vocabulary.json";
    const fallbackVocabUrl = config.vocabularyFallbackUrl || (config.pluginUrl ? config.pluginUrl + "assets/vocabulary.json" : null);
    loadVocabulary(primaryVocabUrl, fallbackVocabUrl)
      .then((terms) => {
        vocabulary = terms;
        if (vocabulary) {
          initVocabularyInfo(root);
        }
      })
      .catch((vocabError) => {
        console.warn("Vocabulary load failed:", vocabError.message);
      });
  }

  window.addEventListener("popstate", () => {
    listingPage = listingPageFromLocation();
    if (!retainStandaloneDetailPage()) renderCredentialGridOnly();
  });

  init();
})();
