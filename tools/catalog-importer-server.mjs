#!/usr/bin/env node
/**
 * Kleiner lokaler Import-Endpoint für die Catalog-Importer Browser-Extension.
 *
 * Start (Repo-Root):
 *   node tools/catalog-importer-server.mjs
 *
 * Optionen:
 *   HOST=127.0.0.1 PORT=4317 node tools/catalog-importer-server.mjs
 *
 * Endpoints:
 *   GET  /health  -> Status
 *   POST /import  -> Catalog-Eintrag anlegen oder ergänzen
 *
 * Verhalten:
 * - Match bestehender Einträge in content/catalog/** (ohne _deleted/) per
 *   ASIN, dann ISBN, dann EAN (normalisiert).
 * - Treffer: ergänzt nur leere Felder (null/""/"TODO") in einer allowlist
 *   (title, subtitle, abstract, autor, publisher, publication, language,
 *   asin, isbn, ean, upc, series). Keine Überschreibung vorhandener Werte.
 *   Body wird nur gesetzt, wenn leer. `modified` wird aktualisiert.
 * - Kein Treffer: erstellt Draft unter content/catalog/_drafts/.
 * - Bilder: wird eine Bild-URL mitgeliefert, lädt der Server das Bild herunter
 *   (nur JPEG/PNG/GIF, Magic-Bytes-Check, max. 10 MB). Bei bestehendem Eintrag
 *   nach web/media/katalog/{id}-{slug}.{ext} (wird von Media::getCatalogImage
 *   per Glob gefunden), bei Drafts gestaged unter
 *   content/catalog/_drafts/media/{asin|isbn|ean}.{ext} (beim Promoten des
 *   Drafts in {id}-{slug}.{ext} umbenennen). Vorhandene Dateien werden nie
 *   überschrieben.
 *
 * CORS ist für die Browser-Extension erlaubt (localhost-Tool).
 */

import http from "node:http";
import fs from "node:fs";
import path from "node:path";
import { fileURLToPath } from "node:url";

const __dirname = path.dirname(fileURLToPath(import.meta.url));
const ROOT = path.resolve(__dirname, "..");
const CATALOG_DIR = path.join(ROOT, "content", "catalog");
const DRAFTS_DIR = path.join(CATALOG_DIR, "_drafts");
const DRAFT_MEDIA_DIR = path.join(DRAFTS_DIR, "media");
const MEDIA_DIR = path.join(ROOT, "web", "media", "katalog");
const MAX_IMAGE_BYTES = 10 * 1024 * 1024;
const IMAGE_TYPES = {
  "image/jpeg": "jpg",
  "image/png": "png",
  "image/gif": "gif",
};
const PORT = Number(process.env.PORT || 4317);
const HOST = process.env.HOST || "127.0.0.1";

const ENRICHABLE_FIELDS = [
  "title",
  "subtitle",
  "abstract",
  "autor",
  "publisher",
  "publication",
  "language",
  "asin",
  "isbn",
  "ean",
  "upc",
  "series",
];

function send(res, status, body) {
  const json = JSON.stringify(body, null, 2);
  res.writeHead(status, {
    "Content-Type": "application/json; charset=utf-8",
    "Access-Control-Allow-Origin": "*",
    "Access-Control-Allow-Methods": "POST, OPTIONS, GET",
    "Access-Control-Allow-Headers": "Content-Type",
  });
  res.end(json);
}

function readBody(req) {
  return new Promise((resolve, reject) => {
    let data = "";
    req.on("data", (chunk) => {
      data += chunk;
      if (data.length > 5 * 1024 * 1024) {
        reject(new Error("Body too large"));
        req.destroy();
      }
    });
    req.on("end", () => resolve(data));
    req.on("error", reject);
  });
}

function isEmpty(value) {
  return value === null || value === undefined || value === "" || value === "TODO";
}

function normalizeIsbn(value) {
  if (value == null) return null;
  const digits = String(value).replace(/[^0-9Xx]/g, "").toUpperCase();
  return digits.length >= 10 ? digits : null;
}

function normalizeEan(value) {
  if (value == null) return null;
  const digits = String(value).replace(/[^0-9]/g, "");
  return digits.length >= 8 ? digits : null;
}

function normalizeAsin(value) {
  if (value == null) return null;
  const s = String(value).trim().toUpperCase();
  return /^[A-Z0-9]{10}$/.test(s) ? s : null;
}

function parseCatalogFile(filePath) {
  const raw = fs.readFileSync(filePath, "utf8");
  const m = raw.match(/^---json\s*\n([\s\S]*?)\n---\s*\n?([\s\S]*)$/);
  if (!m) return null;
  let frontmatter;
  try {
    frontmatter = JSON.parse(m[1]);
  } catch {
    return null;
  }
  return { raw, frontmatter, body: m[2] || "", filePath };
}

function listCatalogFiles() {
  const files = [];
  function walk(dir) {
    for (const entry of fs.readdirSync(dir, { withFileTypes: true })) {
      const full = path.join(dir, entry.name);
      if (entry.isDirectory()) {
        // skip drafts for matching? no, skip _deleted; drafts can be matched too
        if (entry.name === "_deleted") continue;
        walk(full);
      } else if (entry.isFile() && entry.name.endsWith(".md")) {
        files.push(full);
      }
    }
  }
  walk(CATALOG_DIR);
  return files;
}

function findExisting(catalog) {
  const asin = normalizeAsin(catalog.asin);
  const isbn = normalizeIsbn(catalog.isbn);
  const ean = normalizeEan(catalog.ean);

  for (const file of listCatalogFiles()) {
    const parsed = parseCatalogFile(file);
    if (!parsed) continue;
    const fm = parsed.frontmatter;

    const fmAsin = normalizeAsin(fm.asin);
    if (asin && fmAsin && asin === fmAsin) {
      return { parsed, matchedBy: "asin" };
    }

    const fmIsbn = normalizeIsbn(fm.isbn);
    if (isbn && fmIsbn && isbn === fmIsbn) {
      return { parsed, matchedBy: "isbn" };
    }

    const fmEan = normalizeEan(fm.ean);
    if (ean && fmEan && ean === fmEan) {
      return { parsed, matchedBy: "ean" };
    }
  }
  return null;
}

function slugify(input) {
  // Deutsche Transliteration wie in bestehenden Catalog-Dateinamen:
  // ß -> ss, ä -> ae, ö -> oe, ü -> ue (vor dem NFKD-Stripping!)
  return String(input || "")
    .toLowerCase()
    .replace(/ß/g, "ss")
    .replace(/ä/g, "ae")
    .replace(/ö/g, "oe")
    .replace(/ü/g, "ue")
    .normalize("NFKD")
    .replace(/[\u0300-\u036f]/g, "")
    .replace(/&/g, " und ")
    .replace(/[^a-z0-9]+/g, "-")
    .replace(/^-+|-+$/g, "")
    .replace(/-{2,}/g, "-");
}

function swissGerman(value) {
  // Schweizer Hochdeutsch: ß -> ss in Textfeldern (Umlaute bleiben erhalten)
  return typeof value === "string"
    ? value.replace(/ẞ/g, "SS").replace(/ß/g, "ss")
    : value;
}

function serialize(frontmatter, body) {
  const trimmedBody = (body || "").replace(/^\n+/, "").trimEnd();
  return `---json\n${JSON.stringify(frontmatter, null, 4)}\n---\n${trimmedBody ? trimmedBody + "\n" : ""}`;
}

function mergeIntoExisting(existing, incoming, incomingBody) {
  const fm = { ...existing.frontmatter };
  const changed = [];

  for (const field of ENRICHABLE_FIELDS) {
    const next = incoming[field];
    if (!isEmpty(fm[field])) continue;
    if (isEmpty(next)) continue;
    fm[field] = next;
    changed.push(field);
  }

  // Special case: if abstract is missing but body exists, don't force abstract.
  // If body is empty and incoming has description/abstract, fill body.
  let body = existing.body;
  let bodyChanged = false;
  const newBody = (incomingBody || "").trim();
  if (!body.trim() && newBody) {
    body = newBody + "\n";
    bodyChanged = true;
  }

  fm.modified = new Date().toISOString().slice(0, 19).replace("T", " ");
  return { frontmatter: fm, body, changed, bodyChanged };
}

function sniffImageExt(buf) {
  if (buf.length >= 3 && buf[0] === 0xff && buf[1] === 0xd8 && buf[2] === 0xff) return "jpg";
  if (buf.length >= 4 && buf[0] === 0x89 && buf[1] === 0x50 && buf[2] === 0x4e && buf[3] === 0x47) return "png";
  if (buf.length >= 3 && buf.toString("ascii", 0, 3) === "GIF") return "gif";
  return null;
}

function catalogSlugBase(fm) {
  const id = fm.id != null ? String(fm.id) : "";
  let slug = String(fm.url || "").replace(/\/+$/, "").split("/").pop() || "";
  if (id && slug.endsWith("-" + id)) slug = slug.slice(0, -(id.length + 1));
  slug = slugify(slug);
  return slug || slugify(fm.title) || "produkt";
}

/**
 * Lädt ein Bild zu destBaseNoExt (absolute Pfadbasis ohne Extension) herunter.
 * @returns {Promise<{status: string, path?: string, reason?: string}>}
 */
async function downloadImage(url, destBaseNoExt) {
  let u;
  try {
    u = new URL(url);
  } catch {
    return { status: "skipped", reason: "invalid-url" };
  }
  if (u.protocol !== "http:" && u.protocol !== "https:") {
    return { status: "skipped", reason: "unsupported-protocol" };
  }

  const dir = path.dirname(destBaseNoExt);
  const base = path.basename(destBaseNoExt);
  fs.mkdirSync(dir, { recursive: true });
  for (const ext of Object.values(IMAGE_TYPES)) {
    const existing = path.join(dir, `${base}.${ext}`);
    if (fs.existsSync(existing)) {
      return { status: "exists", path: path.relative(ROOT, existing) };
    }
  }

  const ctrl = new AbortController();
  const timer = setTimeout(() => ctrl.abort(), 15000);
  try {
    const res = await fetch(u, {
      signal: ctrl.signal,
      headers: {
        "User-Agent": "Mozilla/5.0 (catalog-importer)",
        Referer: u.origin + "/",
      },
    });
    if (!res.ok) return { status: "skipped", reason: `http-${res.status}` };

    const ct = (res.headers.get("content-type") || "").split(";")[0].trim().toLowerCase();
    if (!(ct in IMAGE_TYPES)) return { status: "skipped", reason: `content-type:${ct || "unknown"}` };
    if (Number(res.headers.get("content-length") || 0) > MAX_IMAGE_BYTES) {
      return { status: "skipped", reason: "too-large" };
    }

    const buf = Buffer.from(await res.arrayBuffer());
    if (buf.length > MAX_IMAGE_BYTES) return { status: "skipped", reason: "too-large" };
    const ext = sniffImageExt(buf);
    if (!ext) return { status: "skipped", reason: "not-an-image" };

    const dest = `${destBaseNoExt}.${ext}`;
    fs.writeFileSync(dest, buf);
    return { status: "downloaded", path: path.relative(ROOT, dest) };
  } catch (err) {
    return { status: "skipped", reason: String((err && err.message) || err) };
  } finally {
    clearTimeout(timer);
  }
}

function makeDraftFilename(catalog) {
  const id = catalog.id != null ? String(catalog.id) : "draft";
  const category = slugify(catalog.category || "TODO") || "todo";
  const title = slugify(catalog.title || "produkt") || "produkt";
  const suffix = normalizeAsin(catalog.asin) || normalizeIsbn(catalog.isbn) || normalizeEan(catalog.ean) || Date.now();
  return `${id}-katalog-${category}-${title}-${suffix}.md`;
}

async function handleImport(req, res) {
  let payload;
  try {
    const raw = await readBody(req);
    payload = JSON.parse(raw);
  } catch (err) {
    return send(res, 400, { ok: false, error: "Ungültiges JSON: " + err.message });
  }

  const catalog = payload.catalog || {};
  const scraped = payload.scraped || {};
  const incoming = { ...scraped, ...catalog };
  // Prefer catalog values but keep scraped fallbacks for fields the catalog builder doesn't carry
  for (const k of Object.keys(catalog)) {
    if (!isEmpty(catalog[k])) incoming[k] = catalog[k];
  }
  // Schweizer Hochdeutsch: ß -> ss in allen Textfeldern (Umlaute bleiben)
  for (const k of ["title", "subtitle", "abstract", "autor", "publisher", "series", "description"]) {
    incoming[k] = swissGerman(incoming[k]);
  }
  const incomingBody = swissGerman(scraped.description || scraped.abstract || "").trim();

  if (isEmpty(incoming.title) && isEmpty(incoming.asin) && isEmpty(incoming.isbn) && isEmpty(incoming.ean)) {
    return send(res, 400, { ok: false, error: "Zu wenig Daten (kein Titel/ASIN/ISBN/EAN)." });
  }

  const existing = findExisting(incoming);
  if (existing) {
    const merged = mergeIntoExisting(existing.parsed, incoming, incomingBody);

    let image = { status: "skipped", reason: "no-image-url" };
    const imageUrl = scraped.image || incoming.image;
    const fm = existing.parsed.frontmatter;
    if (imageUrl && fm.id != null) {
      image = await downloadImage(imageUrl, path.join(MEDIA_DIR, `${fm.id}-${catalogSlugBase(fm)}`));
    } else if (imageUrl) {
      image = { status: "skipped", reason: "no-id" };
    }

    if (merged.changed.length === 0 && !merged.bodyChanged) {
      return send(res, 200, {
        ok: true,
        action: "unchanged",
        matchedBy: existing.matchedBy,
        path: path.relative(ROOT, existing.parsed.filePath),
        changed: [],
        image,
        message: "Eintrag gefunden, aber keine leeren Felder zum Ergänzen.",
      });
    }
    const out = serialize(merged.frontmatter, merged.body);
    fs.writeFileSync(existing.parsed.filePath, out, "utf8");
    return send(res, 200, {
      ok: true,
      action: "updated",
      matchedBy: existing.matchedBy,
      path: path.relative(ROOT, existing.parsed.filePath),
      changed: merged.changed,
      bodyChanged: merged.bodyChanged,
      image,
    });
  }

  fs.mkdirSync(DRAFTS_DIR, { recursive: true });
  const filename = makeDraftFilename(incoming);
  const target = path.join(DRAFTS_DIR, filename);
  if (fs.existsSync(target)) {
    return send(res, 409, {
      ok: false,
      error: "Draft existiert bereits: " + path.relative(ROOT, target),
      path: path.relative(ROOT, target),
    });
  }

  const fm = {
    _env: "s014.cyon.net/tbreusst_electricbass2017",
    id: null,
    category: incoming.category || (incoming.asin || incoming.isbn ? "lehrbuecher" : "TODO"),
    language: incoming.language || null,
    title: incoming.title || "TODO",
    url: `/katalog/${slugify(incoming.category || "TODO")}/${slugify(incoming.title || "produkt")}-TODO`,
    subtitle: incoming.subtitle || "",
    abstract: incoming.abstract || null,
    text_original: null,
    autor: incoming.autor || null,
    series: "",
    publisher: incoming.publisher || null,
    blurb: null,
    blurb_original: null,
    contents: null,
    contents_original: null,
    asin: incoming.asin || null,
    isbn: incoming.isbn || null,
    ean: incoming.ean || null,
    upc: null,
    tags: "",
    deleted: 0,
    publication: incoming.publication || null,
    created: new Date().toISOString().slice(0, 19).replace("T", " "),
    modified: new Date().toISOString().slice(0, 19).replace("T", " "),
  };

  const out = serialize(fm, incomingBody);
  fs.writeFileSync(target, out, "utf8");

  let image = { status: "skipped", reason: "no-image-url" };
  const imageUrl = scraped.image || incoming.image;
  if (imageUrl) {
    // Gestaged, bis der Draft eine echte ID hat; beim Promoten nach
    // web/media/katalog/{id}-{slug}.{ext} umbenennen.
    const suffix =
      normalizeAsin(incoming.asin) || normalizeIsbn(incoming.isbn) || normalizeEan(incoming.ean) || "draft";
    image = await downloadImage(imageUrl, path.join(DRAFT_MEDIA_DIR, String(suffix)));
  }

  return send(res, 200, {
    ok: true,
    action: "created-draft",
    path: path.relative(ROOT, target),
    image,
  });
}

const server = http.createServer(async (req, res) => {
  const url = new URL(req.url || "/", `http://${req.headers.host || "localhost"}`);

  if (req.method === "OPTIONS") {
    return send(res, 204, { ok: true });
  }

  if (req.method === "GET" && url.pathname === "/health") {
    return send(res, 200, { ok: true, service: "catalog-importer", root: ROOT });
  }

  if (req.method === "POST" && url.pathname === "/import") {
    try {
      return await handleImport(req, res);
    } catch (err) {
      console.error(err);
      return send(res, 500, { ok: false, error: String(err && err.message || err) });
    }
  }

  return send(res, 404, { ok: false, error: "Not found. Use POST /import" });
});

server.listen(PORT, HOST, () => {
  console.log(`catalog-importer-server listening on http://${HOST}:${PORT}`);
  console.log(`Catalog dir: ${CATALOG_DIR}`);
});
