# Axis Blueprint — AI customization specification

Status: Draft, proposed contract; not implemented yet.
Baseline: Axis 00.0.021 Beta.

## Purpose
Axis is a design-first, reader-centered WordPress theme for human–AI collaboration. It must work without AI, API keys, subscriptions or external services. Axis Studio and external AI use the same declarative JSON configuration. Most ordinary visual and layout customization should require no PHP, CSS or JavaScript editing.

## Workflow
1. Export the current Blueprint and matching versioned specification/schema from Axis Studio.
2. Give those files and a natural-language design request to an AI of your choice. A GitHub URL works only when the AI can access it; otherwise attach downloaded files.
3. Ask for a JSON configuration or partial patch.
4. Paste/import into Studio; validate and display a human-readable diff and responsive preview.
5. Apply only after administrator confirmation; retain a revision for rollback.

## Proposed configuration domains
- identity: logo, brand colors, site identity
- typography: separate Japanese/Latin heading and body fonts, size, weight, spacing, line height
- layout: content width, density, spacing, responsive overrides
- home: ordered registered sections, featured content, visibility
- archive: registered layouts, filters, topic shelves
- article: title wrapping, metadata, table of contents, related articles
- ambient: time-dependent light/dark palettes, opt-out
- motion: optional one-time scroll reveal, duration, reduced-motion support
- navigation: header, menus, footer, search
- preferences: administrator-approved visitor controls
- components: registered component variants
- performance: safe lazy-loading and rendering options

## Illustrative JSON (not an accepted runtime schema)
```json
{
  "schemaVersion": 1,
  "typography": {
    "bodyFont": "Noto Sans JP",
    "headingFont": "Noto Serif JP",
    "lineHeight": 1.85
  },
  "layout": {
    "articleWidthPx": 740,
    "density": "comfortable"
  },
  "ambient": {
    "enabled": true,
    "palette": "warm"
  },
  "motion": {
    "scrollReveal": true,
    "durationMs": 200
  }
}
```

## Contract requirements
- Publish a versioned machine-readable JSON Schema, defaults, examples, and a concise AI guide alongside this document. Exact keys, enums, ranges and defaults are TBD until implementation.
- Reject unknown keys, unsupported schema versions, invalid values and unsafe URLs. Never execute arbitrary PHP, JS, HTML or CSS from a Blueprint.
- Define partial updates explicitly: omitted fields remain unchanged; arrays replace as a whole; resets must be explicit. Validate the complete merged configuration before applying. No silent coercion or partial application on failure.
- Use registered component types and validated design tokens, not arbitrary executable templates.
- Keep credentials, personal information, analytics records and private content out of exported settings. Require appropriate WordPress capabilities and nonce checks for writes.
- Preserve accessible contrast, semantic structure, keyboard operation, responsive layout and reduced-motion preferences. Visitor accessibility preferences override experiments and administrator motion defaults.
- Maintain migration paths, versioned revisions, atomic application and rollback. No changes to posts, users, plugins or production content through Blueprint import.
- Keep AI integration model-agnostic; no automatic remote transmission or code execution. Future API/MCP integration must use explicit authorization and preview/approval.
- Keep optional analytics and A/B testing in companion plugins; expose documented hooks and stable setting IDs for future integration.

## Instructions for customizing AI
Read the specification, actual schema, defaults and current exported Blueprint before generating changes. Use only documented keys and allowed values; preserve unrelated settings. Return valid JSON, without comments, and describe intended changes separately if requested. Do not invent settings or claim that an unsupported design is possible. If schema or current settings are unavailable, request them rather than guessing. Never include secrets, executable code, or unrelated content. The administrator reviews and applies the result.

## Implementation sequence
1. Define the actual schema, defaults, design tokens and migration policy.
2. Implement shared configuration storage, validation and rendering.
3. Build Studio import/export, diff, preview and rollback.
4. Test AI-generated configurations, invalid inputs, accessibility, responsive behavior and performance.
5. Publish version-matched documentation and examples; consider optional API/MCP and experiment integration later.

This document is a design proposal, not evidence that any of the above features already exist.
