# mcp-langlarry — Architektur

Schlanke DE/EN-Sprach-Schicht für zweisprachige WP-Sites, deren Inhalte bereits dupliziert vorliegen
(Seiten-Paare + DE/EN-Kategorien + parallele Menüs). Ergänzt die fehlende Logik, ohne Inhalte zu migrieren.
Design: `docs/20260702_langlarry_design_v1.md`.

## Kernentscheidungen
- **Kein Content-Umbau, keine eigene Tabelle.** Nur Post-Meta (`_mcp_langlarry_lang`, `_mcp_langlarry_pair`)
  + eine Options-Zeile (`mcp_langlarry_settings`).
- **Zentrale Sprach-API** `Includes\Lang::current()` + Filter/Funktion `mcp_langlarry_current_lang` →
  eine Quelle für Theme UND CookieCarl (kein separater Cookie-Sprach-Mechanismus).
- **Sprachableitung datengetrieben:** Beiträge aus DE/EN-Kategorie (Backfill), Seiten aus Metabox.
- **SEO/UX-Lücken geschlossen:** korrektes `<html lang>`, hreflang je Paar (+x-default), Sprachumschalter,
  optionaler Erstbesuch-Redirect (Default AUS).

## Bausteine
| Klasse | Rolle |
|---|---|
| `Includes\Lang` | current_lang(), Paar-/Home-Auflösung, Normalisierung |
| `Includes\Plugin` | Bootstrap; registriert Filter + Features |
| `Features\Language\Frontend` | html-lang, hreflang, Switcher (Shortcode `[langlarry_switcher]`), Redirect, Sprach-Cookie |
| `Features\Language\Metabox` | Editor: Sprache + bidirektionales Übersetzungspaar |
| `Features\Language\Admin` + `tabs/` | Einstellungen (Homes, Kategorie-IDs, Toggles) + Tools (Backfill) |
| `includes/functions.php` | globale `mcp_langlarry_current_lang()` / `mcp_langlarry_switcher()` |

## Integrationspunkte
- Filter `mcp_langlarry_current_lang` (Default durchgereicht) → CookieCarl liest hier die Sprache.
- Shortcode `[langlarry_switcher]`, Theme-Call `mcp_langlarry_switcher(true)`.

## Naming (eingefroren)
Verzeichnis `mcp-langlarry`, Namespace `MCP\LangLarry`, Prefix `mcp_langlarry_`, Text-Domain `mcp-langlarry`.
