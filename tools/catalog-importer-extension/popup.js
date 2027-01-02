const FIELDS = [
  "source", "url_source", "title", "subtitle", "autor", "publisher",
  "publication", "language", "asin", "isbn", "ean", "category",
  "abstract", "image"
];

const statusEl = document.getElementById("status");
const rawEl = document.getElementById("raw");
let lastData = null;

function setStatus(msg, kind = "") {
  statusEl.textContent = msg;
  statusEl.className = "status" + (kind ? " " + kind : "");
}

function getField(id) {
  const el = document.getElementById(id);
  return el ? el.value : "";
}

function setField(id, value) {
  const el = document.getElementById(id);
  if (!el) return;
  el.value = value == null ? "" : String(value);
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

function suggestCategory(data) {
  if (data.category) return data.category;
  if (data.source === "amazon" && (data.isbn || data.asin)) return "lehrbuecher";
  return "TODO";
}

function collectData() {
  const data = { ...(lastData || {}) };
  for (const f of FIELDS) data[f === "url_source" ? "url" : f] = getField(f);
  // keep the actual source url under url_source name in UI but also as url
  data.url_source = getField("url_source");
  data.url = data.url_source;
  data.category = getField("category") || suggestCategory(data);
  // normalize empty strings to null for some fields
  for (const k of ["subtitle", "autor", "publisher", "publication", "language", "asin", "isbn", "ean", "abstract", "image"]) {
    if (data[k] === "") data[k] = null;
  }
  // Schweizer Hochdeutsch: ß -> ss (auch für manuell editierte Felder)
  for (const k of ["title", "subtitle", "autor", "publisher", "abstract", "description", "category"]) {
    data[k] = swissGerman(data[k]);
  }
  return data;
}

function buildCatalogObject(data) {
  const category = data.category || suggestCategory(data);
  const title = data.title || "TODO";
  const id = data.id ?? null;
  const slug = slugify(title);
  const idSuffix = id != null ? `-${id}` : "";
  const url = `/katalog/${category}/${slug}${idSuffix || "-TODO"}`;

  return {
    _env: "s014.cyon.net/tbreusst_electricbass2017",
    id: id,
    category: category,
    language: data.language || null,
    title: title,
    url: url,
    subtitle: data.subtitle || "",
    abstract: data.abstract || null,
    text_original: null,
    autor: data.autor || null,
    series: "",
    publisher: data.publisher || null,
    blurb: null,
    blurb_original: null,
    contents: null,
    contents_original: null,
    asin: data.asin || null,
    isbn: data.isbn || null,
    ean: data.ean || null,
    upc: null,
    tags: "",
    deleted: 0,
    publication: data.publication || null,
    created: "",
    modified: ""
  };
}

function buildMarkdown(data) {
  const obj = buildCatalogObject(data);
  const body = (data.description || data.abstract || "").trim();
  return `---json\n${JSON.stringify(obj, null, 4)}\n---\n${body}\n`;
}

function buildFilenameSuggestion(data) {
  const category = data.category || suggestCategory(data);
  const slug = slugify(data.title || "produkt");
  const id = data.id ?? "TODO";
  return `${id}-katalog-${category}-${slug}-${id}.md`;
}

async function copyText(text) {
  await navigator.clipboard.writeText(text);
}

async function getActiveTab() {
  const [tab] = await chrome.tabs.query({ active: true, currentWindow: true });
  return tab;
}

async function scrapeViaMessage(tabId) {
  return await chrome.tabs.sendMessage(tabId, { type: "SCRAPE_CATALOG_PRODUCT" });
}

async function scrape() {
  setStatus("Lese Seite aus…");
  const tab = await getActiveTab();
  if (!tab || !tab.id) {
    setStatus("Kein aktiver Tab gefunden.", "error");
    return;
  }

  let response;
  try {
    response = await scrapeViaMessage(tab.id);
  } catch {
    // Content script not loaded (e.g. tab existed before install). Inject and retry.
    try {
      await chrome.scripting.executeScript({ target: { tabId: tab.id }, files: ["content.js"] });
      response = await scrapeViaMessage(tab.id);
    } catch (err) {
      setStatus(
        "Konnte nicht auf die Seite zugreifen.\n" +
        "Tipp: Seite neu laden oder prüfen, ob es eine Amazon/Thomann-Produktseite ist.\n\n" +
        String(err && err.message || err),
        "error"
      );
      return;
    }
  }

  if (!response || !response.ok) {
    setStatus("Scrape fehlgeschlagen: " + (response && response.error || "Unbekannter Fehler"), "error");
    return;
  }

  lastData = response.data || {};
  fillForm(lastData);
  rawEl.textContent = JSON.stringify(lastData, null, 2);

  const name = buildFilenameSuggestion(collectData());
  setStatus(`Daten gelesen (${lastData.source || "?"}).\nDateiname-Vorschlag: ${name}`, "ok");
}

function fillForm(data) {
  setField("source", data.source || "");
  setField("url_source", data.url || "");
  setField("title", data.title || "");
  setField("subtitle", data.subtitle || "");
  setField("autor", data.autor || data.hersteller || "");
  setField("publisher", data.publisher || data.hersteller || "");
  setField("publication", data.publication || "");
  setField("language", data.language || "");
  setField("asin", data.asin || "");
  setField("isbn", data.isbn || "");
  setField("ean", data.ean || "");
  setField("category", suggestCategory(data));
  setField("abstract", data.abstract || data.description || "");
  setField("image", data.image || "");
}

document.getElementById("btn-scrape").addEventListener("click", scrape);

document.getElementById("btn-copy-json").addEventListener("click", async () => {
  try {
    const data = collectData();
    const payload = {
      scraped: data,
      catalog: buildCatalogObject(data),
      suggested_filename: buildFilenameSuggestion(data),
    };
    await copyText(JSON.stringify(payload, null, 2));
    setStatus("JSON in Zwischenablage kopiert.", "ok");
  } catch (err) {
    setStatus("Kopieren fehlgeschlagen: " + err.message, "error");
  }
});

document.getElementById("btn-copy-md").addEventListener("click", async () => {
  try {
    const data = collectData();
    await copyText(buildMarkdown(data));
    setStatus("Markdown in Zwischenablage kopiert.\nDateiname: " + buildFilenameSuggestion(data), "ok");
  } catch (err) {
    setStatus("Kopieren fehlgeschlagen: " + err.message, "error");
  }
});

document.getElementById("btn-send").addEventListener("click", async () => {
  const server = getField("server").replace(/\/$/, "");
  const data = collectData();
  setStatus("Sende an " + server + " …");
  try {
    const res = await fetch(server + "/import", {
      method: "POST",
      headers: { "Content-Type": "application/json" },
      body: JSON.stringify({
        scraped: data,
        catalog: buildCatalogObject(data),
        suggested_filename: buildFilenameSuggestion(data),
      }),
    });
    const textBody = await res.text();
    let payload;
    try { payload = JSON.parse(textBody); } catch { payload = { raw: textBody }; }
    if (!res.ok) {
      setStatus("Importer-Fehler (" + res.status + "): " + (payload.error || textBody), "error");
      return;
    }
    const imgLine = payload.image
      ? "\nBild: " + payload.image.status + (payload.image.path ? " (" + payload.image.path + ")" : payload.image.reason ? " (" + payload.image.reason + ")" : "")
      : "";
    setStatus(
      "Importer OK: " + (payload.action || "ok") + "\n" + (payload.path || payload.message || "") + imgLine,
      "ok"
    );
  } catch (err) {
    setStatus(
      "Konnte lokalen Importer nicht erreichen.\n" +
      "Starte ihn mit: node tools/catalog-importer-server.mjs\n\n" +
      String(err && err.message || err),
      "error"
    );
  }
});

scrape();
