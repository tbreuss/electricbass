# Catalog Importer (Chrome Extension)

Kleines Chrome/Chromium-Plugin (Manifest V3), um Produktdaten von **Amazon**- und **Thomann**-Produktseiten auszulesen und ins `ch.electricbass`-Catalog-Format zu übernehmen.

Ziel: Katalogeinträge schneller **neu erfassen** oder **fehlende Inhalte ergänzen**, ohne serverseitiges Scraping.

## Funktionsweise

- Die Extension läuft lokal im Browser auf der vom Nutzer geöffneten Produktseite.
- Beim Klick im Popup wird der DOM der aktuellen Seite ausgelesen (kein Hintergrund-Crawler, keine Massenabfragen).
- Extraktion ist heuristisch: zuerst **JSON-LD** (`application/ld+json`), dann DOM-Fallbacks/Meta-Tags.
- Die Daten werden auf das Catalog-Schema von `content/catalog/*.md` gemappt und können kopiert oder an einen lokalen Importer gesendet werden.

## Dateien

```text
tools/catalog-importer-extension/
  manifest.json   # MV3 Manifest, Permissions/Matches
  content.js      # Site-spezifische Extraktion (Amazon/Thomann)
  popup.html      # UI
  popup.css       # Styles
  popup.js        # Scrape-Trigger, Mapping, Copy/Import
  README.md
tools/catalog-importer-server.mjs   # lokaler Import/Update-Endpoint
```

## Installation (lokal, unpacked)

1. Chrome/Chromium öffnen: `chrome://extensions`
2. **Developer mode** aktivieren.
3. **Load unpacked** klicken.
4. Ordner auswählen: `tools/catalog-importer-extension/`

Nach Änderungen am Code: auf `chrome://extensions` bei der Extension **Reload** klicken. Bereits geöffnete Produktseiten danach einmal neu laden (damit das Content Script aktiv ist).

## Benutzung

1. Eine unterstützte Produktseite öffnen.
2. Extension-Icon anklicken.
3. Im Popup auf **Neu lesen** (passiert beim Öffnen automatisch) und die Felder prüfen/anpassen.
4. Aktion wählen:
   - **JSON kopieren** – kopiert ein JSON mit `scraped`, `catalog` (gemapptes Frontmatter) und `suggested_filename`.
   - **Markdown kopieren** – kopiert einen kompletten Eintrag im Repo-Format (`---json` Frontmatter + Body).
   - **An Importer senden** – POST an den lokalen Importer (neu anlegen oder bestehenden Eintrag ergänzen).

## Unterstützte Seiten

- Amazon: `amazon.de`, `amazon.com`, `amazon.co.uk`, `amazon.fr`, `amazon.it`, `amazon.es`
  - Produktseiten mit `/dp/<ASIN>`, `/gp/product/<ASIN>`, `/gp/aw/d/<ASIN>`
- Thomann: `thomann.de`, `thomannmusic.com`
  - Produktseiten (heuristische Extraktion)

## Feld-Mapping

### Amazon → Catalog

| Quelle (Amazon) | Catalog-Feld |
|---|---|
| Produkt-Titel (`#productTitle` / JSON-LD) | `title` |
| Autor (`byline` / JSON-LD author) | `autor` |
| Verlag (Detail bullets / JSON-LD publisher) | `publisher` |
| Erscheinungsdatum | `publication` (normalisiert, wenn möglich `YYYY-MM-DD`) |
| Sprache | `language` (normalisiert, z. B. `DE`/`EN`) |
| ASIN (URL / Input) | `asin` |
| ISBN-13 / ISBN-10 (Detail bullets / JSON-LD) | `isbn` |
| Produktbeschreibung | `abstract` (= Beschreibung, bei Bedarf im Popup kürzen) + Body/`description` (voll) |
| Bild-URL (Cover) | `image` (Scrape/Payload; Server lädt es herunter, siehe „Bilder“) |
| Produkt-URL | `url_source` (nur Scrape/Payload) |

### Thomann → Catalog

| Quelle (Thomann) | Catalog-Feld |
|---|---|
| Produktname (H1 / JSON-LD) | `title` |
| Hersteller/Marke | `autor` und `publisher` (als Ausgangswert, im Popup anpassbar) |
| EAN (Details / JSON-LD GTIN) | `ean` |
| Beschreibung | `abstract` (= Beschreibung, bei Bedarf im Popup kürzen) + Body/`description` (voll) |
| Bild-URL | `image` (Scrape/Payload; Server lädt es herunter, siehe „Bilder“) |
| SKU/Hersteller-Nr./Kategorie/Preis | nur im Scrape/Payload (`raw_details` etc.) |

### Catalog-Frontmatter (Ausgabe)

Die Markdown-Ausgabe orientiert sich am bestehenden Format in `content/catalog/*.md`:

```md
---json
{
    "_env": "s014.cyon.net/tbreusst_electricbass2017",
    "id": null,
    "category": "lehrbuecher",
    "language": "EN",
    "title": "...",
    "url": "/katalog/<category>/<slug>-TODO",
    "subtitle": "",
    "abstract": "...",
    "text_original": null,
    "autor": "...",
    "series": "",
    "publisher": "...",
    "blurb": null,
    "blurb_original": null,
    "contents": null,
    "contents_original": null,
    "asin": "...",
    "isbn": "...",
    "ean": null,
    "upc": null,
    "tags": "",
    "deleted": 0,
    "publication": "...",
    "created": "",
    "modified": ""
}
---
<Beschreibung>
```

Hinweis: Bei neuen Einträgen sind `id`/`url`/Dateiname Platzhalter und müssen im normalen Katalog-Workflow finalisiert werden.

## Lokaler Importer

Der Importer ermöglicht den Direkt-Import ins Repo (neu anlegen oder ergänzen).

Start im Repo-Root:

```bash
node tools/catalog-importer-server.mjs
```

- Standard-Adresse: `http://127.0.0.1:4317`
- Konfigurierbar via Env: `HOST`, `PORT`
- Healthcheck: `GET /health`
- Import: `POST /import`

### Verhalten bei „An Importer senden“

Der Importer erhält das Payload der Extension (`scraped`, `catalog`, `suggested_filename`).

1. **Bestehenden Eintrag suchen** in `content/catalog/**/*.md` (ausser `_deleted/`) über:
   - `asin` (normalisiert), sonst
   - `isbn` (normalisiert), sonst
   - `ean` (normalisiert)
2. **Treffer gefunden → ergänzen** (kein Überschreiben vorhandener Werte):
   - Nur leere Felder (`null`, `""`, `TODO`) werden aufgefüllt.
   - Erlaubte Felder für Auto-Ergänzung: `title`, `subtitle`, `abstract`, `autor`, `publisher`, `publication`, `language`, `asin`, `isbn`, `ean`, `upc`, `series`.
   - Body wird nur gesetzt, wenn der bestehende Body leer ist.
   - `modified` wird aktualisiert.
   - Felder wie `id`, `url`, `category`, `deleted`, `tags`, `_env` etc. bleiben unverändert.
3. **Kein Treffer → neu anlegen**:
   - Erstellt einen Draft unter `content/catalog/_drafts/`.
   - Dateiname basiert auf Titel/Kategorie + ASIN/ISBN/EAN (Fallback Timestamp).
   - Frontmatter enthält Platzhalter (`id: null`, URL mit `TODO`).

### Antwort (Beispiele)

- `action: "updated"` + `changed: [...]` + `path`
- `action: "unchanged"` + `path` (Treffer, aber nichts zu ergänzen)
- `action: "created-draft"` + `path`
- Fehler: `ok: false`, `error`

## Typische Workflows

### Neuen Artikel erfassen
1. Produktseite öffnen.
2. Im Popup Kategorie/Sprache/Felder prüfen.
3. **Markdown kopieren** (manuell) oder **An Importer senden** (Draft wird erstellt).

### Bestehenden Artikel ergänzen
1. Produktseite öffnen (passendes Produkt mit gleicher ASIN/ISBN/EAN).
2. Im Popup prüfen.
3. **An Importer senden** → Importer füllt nur fehlende Felder im bestehenden Eintrag.

## Bilder

Katalog-Bilder haben kein Feld im Frontmatter: `Media::getCatalogImage($id)` findet sie per Glob unter `web/media/katalog/{id}-*.*` (JPEG/PNG/GIF). Die Extension liefert die Cover-URL im Feld `image` mit; der Server lädt das Bild beim Import herunter (nur JPEG/PNG/GIF, Magic-Bytes-Check, max. 10 MB, vorhandene Dateien werden nie überschrieben):

- **Bestehender Eintrag**: direkt nach `web/media/katalog/{id}-{slug}.{ext}` (Slug aus der `url` des Eintrags). Das gilt auch, wenn der MD-Eintrag selbst `unchanged` ist — ein fehlendes Bild wird so nachgezogen.
- **Neuer Draft**: gestaged nach `content/catalog/_drafts/media/{asin|isbn|ean}.{ext}`. Beim Promoten des Drafts (echte `id` vergeben) die Datei nach `web/media/katalog/{id}-{slug}.{ext}` umbenennen.
- Die Antwort des Importers enthält ein `image`-Objekt (`downloaded` / `exists` / `skipped` + Grund bzw. Pfad), das Popup zeigt es an. Schlägt der Download fehl (z. B. HTTP-Fehler, falscher Content-Type), bleibt der MD-Import davon unberührt.

## Grenzen / Hinweise

- **Selektoren können brechen**, weil Amazon/Thomann ihr Markup ändern. Extraktion ist pro Site in `content.js` isoliert (`scrapeAmazon()`, `scrapeThomann()`).
- **Nur nutzergetriggert** (Klick im Popup). Keine Auto-Navigation, kein Bulk-Crawling.
- **Seitenkontext zählt**: die Extension sieht die Seite so, wie der Browser sie lädt (Sprache/Region/Login können Darstellung beeinflussen).
- **Bilder**: siehe Abschnitt „Bilder“ unten.
- **Neue Einträge**: `id`, `url`, finaler Dateiname und ggf. Kategorie/Tags müssen fachlich geprüft werden.
- **Thomann-Mapping** ist generischer als Amazon-Buch-Mapping, da das aktuelle Catalog-Schema primär buchorientiert ist.
- **Schreibweise (Schweizer Hochdeutsch)**: ß wird in gescrapten/importierten Texten zu `ss` umgewandelt (Umlaute bleiben im Text). In Slugs/Dateinamen gilt die bestehende Transliteration: ß→ss, ä→ae, ö→oe, ü→ue.
- **Kein Build-Step**: plain JS/CSS/HTML, direkt als unpacked Extension ladbar.

## Entwicklung / Anpassung

- **Neues Feld extrahieren**: in `content.js` im passenden Scraper (`scrapeAmazon()` / `scrapeThomann()`) ergänzen; dann in `popup.js` (`FIELDS` + Formular + Mapping) und bei Bedarf im Server (`ENRICHABLE_FIELDS` / Draft-Erstellung) nachziehen.
- **Neue Site**: neuen `scrapeX()`-Block in `content.js`, Host in `manifest.json` (`host_permissions` + `content_scripts.matches`) eintragen.
- **Selektor defekt**: zuerst JSON-LD prüfen, dann DOM-Selector in der betroffenen Scraper-Funktion anpassen.
- **Permissions**: `activeTab`/`scripting` für Scrape-Injection, `clipboardWrite` für Kopieren, `host_permissions` für Amazon/Thomann/localhost.

## Troubleshooting

- **„Konnte nicht auf die Seite zugreifen“**: Seite neu laden (vor allem wenn sie vor der Extension-Installation geöffnet war) und prüfen, ob es eine unterstützte Produktseite ist.
- **Falsche/fehlende Felder**: Im Popup manuell korrigieren; bei wiederkehrendem Problem Selektor/JSON-LD-Pfad in `content.js` anpassen.
- **Importer nicht erreichbar**: `node tools/catalog-importer-server.mjs` läuft? Adresse im Popup stimmt (`http://127.0.0.1:4317`)?
- **`unchanged`**: Eintrag wurde gefunden, aber die relevanten Felder waren bereits gesetzt.

## Payload (Extension → Importer)

`POST /import` Body (JSON):

```json
{
  "scraped": {
    "source": "amazon",
    "url": "https://www.amazon.de/dp/...",
    "title": "...",
    "autor": "...",
    "publisher": "...",
    "publication": "2021-08-15",
    "language": "EN",
    "asin": "...",
    "isbn": "...",
    "description": "...",
    "image": "..."
  },
  "catalog": {
    "_env": "s014.cyon.net/tbreusst_electricbass2017",
    "id": null,
    "category": "lehrbuecher",
    "title": "...",
    "...": "..."
  },
  "suggested_filename": "TODO-katalog-lehrbuecher-...-<ASIN>.md"
}
```

Der Importer nutzt die Daten für Matching (ASIN/ISBN/EAN) und Merge/Draft-Erstellung.
