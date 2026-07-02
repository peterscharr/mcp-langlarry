# LangLarry — schlanke DE/EN Sprach-Schicht (`mcp-langlarry`)

**Design v1 · 2026-07-02** · Ziel: peter-scharr.de (WP-Multisite, Twenty Twenty-Four) · Test: schmalzschnitte-TST-Netzwerk

## 0. Zweck & Prinzip

Die Inhalte sind bereits vollständig zweisprachig (DE/EN als **duplizierte Seiten** + Posts in Kategorien
`DE`/`EN` + parallele Menüs). Was fehlt, ist eine **dünne Sprach-Schicht**. LangLarry ergänzt genau diese
Schicht, **ohne** die Inhalte zu migrieren:

1. **Sprache pro Inhalt** bestimmen (Posts aus Kategorie, Seiten aus Meta).
2. **Übersetzungspaare** (DE↔EN) verknüpfen.
3. Korrektes **`<html lang>`** pro Seite.
4. **hreflang**-Tags je Paar (+ `x-default`) → internationales SEO.
5. **Sprachumschalter** (Shortcode/Block/Menü) auf das Pendant.
6. Optionaler **Erstbesuch-Redirect** nach Browser-Sprache (funktional, Default AUS).
7. Zentrale **`current_lang()`-API**, die auch **CookieCarl** konsumiert (kein separater Cookie-Sprach-Mechanismus).

Kein Voll-Rebuild, kein URL-Routing-Umbau, keine String-Übersetzungs-Engine (Polylang-Ersatz wäre
Overkill). ~600–800 LOC.

## 1. Naming (Fleet-Konvention, wie Persona-Plugins)

| Ebene | Wert |
|---|---|
| Verzeichnis/Datei | `mcp-langlarry` / `mcp-langlarry.php` |
| Namespace | `MCP\LangLarry` (Backslash, wie `MCP\NerdNorbert`) |
| Prefix (Meta/Options/Hooks) | `mcp_langlarry_` |
| Plugin-Titel/Menü | **LangLarry** |

## 2. Datenmodell (nur Post-Meta, keine eigene Tabelle)

| Meta-Key | Wert | Quelle |
|---|---|---|
| `_mcp_langlarry_lang` | `de` \| `en` | Posts: Backfill aus Kategorie (194/196); Seiten: Metabox |
| `_mcp_langlarry_pair` | Post-ID des Pendants | Metabox (bidirektional gesetzt) |

Einstellungen (Option `mcp_langlarry_settings`): `de_home_id`, `en_home_id`, `cat_de_id`, `cat_en_id`,
`browser_redirect` (bool, Default false), `hreflang` (bool, Default true).

## 3. Sprachbestimmung (`Lang::current()`) — Priorität

1. `is_singular()` → Post-Meta `_mcp_langlarry_lang`.
2. `is_singular()` Post ohne Meta → DE/EN-Kategorie.
3. Startseite / sonstige → Meta der Front-Page, sonst `mcp_langlarry_lang`-Cookie, sonst Default `de`.

Exponiert als `mcp_langlarry_current_lang()` **und** Filter `mcp_langlarry_current_lang` (Default-Wert
durchgereicht) → stabile Integrationspunkte für CookieCarl & Theme.

## 4. Frontend

- **`<html lang>`**: Filter `language_attributes` → `de-DE` / `en-US`.
- **hreflang**: bei `is_singular()` mit Paar → `<link rel="alternate" hreflang="de|en|x-default">` im `<head>`.
- **Switcher**: Shortcode `[langlarry_switcher]` + Block-fähig; zeigt „DE | EN", verlinkt aufs Paar,
  Fallback = Home der anderen Sprache. Setzt funktionalen Cookie `mcp_langlarry_lang` (Merker, kein Tracking).
- **Redirect** (optional, Default AUS): nur auf der Startseite, wenn kein Cookie + `Accept-Language`
  primär `en*` → Redirect auf `en_home_id`. Fail-safe: nie Endlosschleife (Cookie sofort setzen).

## 5. Admin-UX (klein, Tab-Architektur)

- **Metabox** (Seiten + Beiträge): Radio „Sprache DE/EN" + Suche-Select „Übersetzung (Pendant)".
  Speichern setzt Paar auf **beiden** Seiten (bidirektional). Nonce + Capability.
- **Einstellungen-Tab**: DE-Home, EN-Home, DE/EN-Kategorie-IDs, Redirect-Toggle, hreflang-Toggle.
- **Tools-Tab**: „Backfill" — setzt `_mcp_langlarry_lang` auf allen Posts aus ihrer Kategorie (idempotent),
  zeigt Zähler. (Seiten-Paare bleiben manuell — nur 7 Stück.)

## 6. Datei-Struktur (≤500 LOC/Datei)

```
mcp-langlarry/
├── mcp-langlarry.php                     # Entry + Autoloader + Boot (<100 LOC)
├── ARCHITECTURE.md
├── docs/20260702_langlarry_design_v1.md
├── includes/
│   ├── class-plugin.php                   # Bootstrap
│   └── class-lang.php                     # current_lang(), pairing, public API + fns
├── features/language/
│   ├── class-frontend.php                 # html lang, hreflang, switcher, redirect
│   ├── class-metabox.php                  # edit-screen lang + pair
│   ├── class-admin.php                    # menu → Tab_Manager
│   └── tabs/
│       ├── class-tab-manager.php
│       ├── class-settings-tab.php
│       └── class-tools-tab.php            # backfill
└── assets/css/switcher.css
```

## 7. CookieCarl-Integration

CookieCarl bestimmt seine Sprache über `mcp_langlarry_current_lang` (Filter/Funktion); Fallback ohne
LangLarry = `Accept-Language`. CookieCarl hält **eigene** DE/EN-Textsätze (Buttons, Kategorien, Default
Heading/Message) → sprachrichtig, unabhängig vom (rein deutschen) WP-Locale. Kein separater Sprach-Mechanismus.

## 8. Rollout

Test auf schmalzschnitte-TST (blog 6 = testscharr): deploy → Backfill → Metabox-Paare für die 7 Seiten →
Switcher/hreflang/`<html lang>`/CookieCarl-DE-vs-EN verifizieren. Prod: **erst LangLarry, dann CookieCarl**
(netzwerkweit), cookie-notice deaktivieren.

## 9. CLAUDE.md-Konformität
Tab-Architektur, PSR-4 `MCP\LangLarry`, Prefix `mcp_langlarry_` eingefroren, WordPress-APIs (Meta/Options/
Hooks/Shortcode), ≤500 LOC/Datei, Escaping/Nonces/Caps, kein Node-Backend, Real Code (keine Platzhalter).
```
