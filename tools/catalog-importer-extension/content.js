(() => {
  function text(sel, root = document) {
    const el = root.querySelector(sel);
    return el ? el.textContent.trim().replace(/\s+/g, " ") : null;
  }

  function attr(sel, name, root = document) {
    const el = root.querySelector(sel);
    return el ? el.getAttribute(name) : null;
  }

  function meta(name) {
    return (
      attr(`meta[property="${name}"]`, "content") ||
      attr(`meta[name="${name}"]`, "content") ||
      null
    );
  }

  function parseJsonLd() {
    const out = [];
    for (const s of document.querySelectorAll('script[type="application/ld+json"]')) {
      try {
        const v = JSON.parse(s.textContent);
        if (Array.isArray(v)) out.push(...v);
        else out.push(v);
      } catch {
        // ignore malformed blocks
      }
    }
    return out;
  }

  function firstJsonLd(types) {
    const want = new Set(types);
    for (const item of parseJsonLd()) {
      const t = item && item["@type"];
      const list = Array.isArray(t) ? t : [t];
      if (list.some((x) => want.has(x))) return item;
    }
    return null;
  }

  function clean(s) {
    if (s == null) return null;
    // Schweizer Hochdeutsch: ß -> ss (Umlaute bleiben erhalten)
    const v = String(s)
      .replace(/ẞ/g, "SS")
      .replace(/ß/g, "ss")
      .replace(/\u00a0/g, " ")
      .replace(/\s+/g, " ")
      .trim();
    return v || null;
  }

  function pick(...values) {
    for (const v of values) {
      const c = clean(v);
      if (c) return c;
    }
    return null;
  }

  function normalizeDate(raw) {
    const s = clean(raw);
    if (!s) return null;
    // Already ISO-ish
    const iso = s.match(/\b(\d{4}-\d{2}-\d{2})\b/);
    if (iso) return iso[1];
    const ym = s.match(/\b(\d{4}-\d{2})\b/);
    if (ym) return ym[1] + "-01";
    const y = s.match(/\b(19|20)\d{2}\b/);
    // German dates like 15. August 2021 / 15 August 2021
    const de = s.match(/(\d{1,2})\.?\s+([A-Za-zÄäÖöÜü]+)\s+((?:19|20)\d{2})/);
    if (de) {
      const months = {
        januar: "01", january: "01", jan: "01",
        februar: "02", february: "02", feb: "02",
        märz: "03", maerz: "03", march: "03", mar: "03",
        april: "04", apr: "04",
        mai: "05", may: "05",
        juni: "06", june: "06", jun: "06",
        juli: "07", july: "07", jul: "07",
        august: "08", aug: "08",
        september: "09", sep: "09", sept: "09",
        oktober: "10", october: "10", oct: "10", okt: "10",
        november: "11", nov: "11",
        dezember: "12", december: "12", dec: "12", dez: "12",
      };
      const m = months[de[2].toLowerCase()];
      if (m) return `${de[3]}-${m}-${String(de[1]).padStart(2, "0")}`;
    }
    if (y) return y[0];
    return s;
  }

  function normalizeIsbn(raw) {
    const s = clean(raw);
    if (!s) return null;
    const digits = s.replace(/[^0-9Xx]/g, "");
    return digits.length >= 10 ? digits.toUpperCase() : s;
  }

  function imageFromLd(ld) {
    const img = ld?.image;
    if (!img) return null;
    if (typeof img === "string") return img;
    if (Array.isArray(img)) return imageFromLd({ image: img[0] });
    if (typeof img === "object") return img.url || img.contentUrl || null;
    return null;
  }

  function textFromNode(node) {
    if (!node) return null;
    if (typeof node === "string") return clean(node);
    if (Array.isArray(node)) return pick(...node.map(textFromNode));
    if (typeof node === "object") return pick(node.name, node.text, node.value);
    return null;
  }

  function scrapeAmazon() {
    const ld = firstJsonLd(["Book", "Product"]);
    const asin = pick(
      location.pathname.match(/\/(?:dp|gp\/product|gp\/aw\/d)\/([A-Z0-9]{10})/i)?.[1],
      document.querySelector("#ASIN")?.value,
      document.querySelector('input[name="ASIN"]')?.value,
      attr('link[rel="canonical"]', "href")?.match(/\/dp\/([A-Z0-9]{10})/i)?.[1]
    );

    // Detail bullets / product details table: collect key -> value
    const details = {};
    const detailSelectors = [
      "#detailBullets_feature_div li",
      "#productDetails_detailBullets_sections1 tr",
      "#productDetails_techSpec_section_1 tr",
      "#productDetails_techSpec_section_2 tr",
      "#detailBulletsWrapper_feature_div li",
      "#prodDetails tr",
    ];
    for (const sel of detailSelectors) {
      for (const el of document.querySelectorAll(sel)) {
        let key = "";
        let value = "";
        const th = el.querySelector("th");
        const td = el.querySelector("td");
        if (th && td) {
          key = th.textContent;
          value = td.textContent;
        } else {
          // Amazon bullet format: "<b>Publisher :</b> <span>....</span>"
          const bold = el.querySelector("span.a-text-bold");
          if (bold) {
            key = bold.textContent;
            value = el.textContent.replace(bold.textContent, "");
          }
        }
        key = clean(key)?.replace(/\s*[:\u200E\u200F]\s*$/, "").toLowerCase();
        value = clean(value)?.replace(/^[:\s]+/, "");
        if (key && value) details[key] = value;
      }
    }

    function detail(...keys) {
      for (const k of keys) {
        const needle = k.toLowerCase();
        for (const [dk, dv] of Object.entries(details)) {
          if (dk.includes(needle)) return dv;
        }
      }
      return null;
    }

    const title = pick(text("#productTitle"), ld?.name, meta("og:title"));
    const author = pick(
      textFromNode(ld?.author),
      text("#bylineInfo .author .contributorNameID"),
      text("#bylineInfo .author a.a-link-normal"),
      text("#bylineInfo span.author a"),
      clean(document.querySelector("#bylineInfo")?.textContent)?.replace(/\s*\(.*?\)\s*/g, " ")
    );

    const description = pick(
      clean(document.querySelector("#bookDescription_feature_div .a-expander-content")?.innerText),
      clean(document.querySelector("#productDescription")?.innerText),
      clean(document.querySelector("#bookDescription_feature_div")?.innerText),
      ld?.description,
      meta("description")
    );

    const image = pick(
      attr("#imgBlkFront", "data-old-hires"),
      attr("#landingImage", "data-old-hires"),
      attr("#imgBlkFront", "src"),
      attr("#landingImage", "src"),
      imageFromLd(ld),
      meta("og:image")
    );

    const publisher = pick(
      textFromNode(ld?.publisher),
      detail("publisher", "verlag", "herausgeber")
    );
    const publication = normalizeDate(
      pick(ld?.datePublished, detail("publication date", "erscheinungstermin", "erscheinungsdatum"))
    );
    const language = pick(
      ld?.inLanguage,
      detail("language", "sprache")
    );
    const isbn13 = normalizeIsbn(pick(ld?.isbn, detail("isbn-13")));
    const isbn10 = normalizeIsbn(detail("isbn-10"));
    const pages = detail("pages", "seiten", "print length", "seitenzahl");

    return {
      source: "amazon",
      url: location.href.split("?")[0],
      title,
      subtitle: null,
      autor: author,
      publisher,
      publication,
      language: normalizeLanguage(language),
      asin,
      isbn: isbn13 || isbn10 || null,
      isbn10: isbn10 || null,
      isbn13: isbn13 || null,
      ean: null,
      abstract: description || null,
      description: description || null,
      image,
      pages,
      price: pick(text(".a-price .a-offscreen"), text("#price")),
      raw_details: details,
    };
  }

  function normalizeLanguage(raw) {
    const s = clean(raw);
    if (!s) return null;
    const low = s.toLowerCase();
    if (["de", "deutsch", "german", "ger", "allemand"].includes(low)) return "DE";
    if (["en", "englisch", "english", "eng", "anglais"].includes(low)) return "EN";
    if (["fr", "französisch", "french", "fra", "français"].includes(low)) return "FR";
    if (["it", "italienisch", "italian", "ita"].includes(low)) return "IT";
    if (["es", "spanisch", "spanish", "spa", "español"].includes(low)) return "ES";
    if (low.length === 2) return low.toUpperCase();
    return s;
  }

  function scrapeThomann() {
    const ld = firstJsonLd(["Product", "IndividualProduct", "ProductModel"]);
    const breadcrumbs = parseJsonLd().find((x) => x && x["@type"] === "BreadcrumbList");
    const category = Array.isArray(breadcrumbs?.itemListElement)
      ? breadcrumbs.itemListElement.map((x) => clean(x?.name || x?.item?.name)).filter(Boolean).join(" > ")
      : null;

    // Thomann detail/spec table
    const details = {};
    for (const row of document.querySelectorAll(".keyfeaturelist tr, .product-properties tr, table.styled-table tr, .rs-prod-attributes tr")) {
      const cells = row.querySelectorAll("th, td");
      if (cells.length >= 2) {
        const key = clean(cells[0].textContent)?.replace(/:$/, "").toLowerCase();
        const value = clean(cells[1].textContent);
        if (key && value) details[key] = value;
      }
    }
    // Also definition-list style
    for (const dl of document.querySelectorAll("dl")) {
      const dts = dl.querySelectorAll("dt");
      const dds = dl.querySelectorAll("dd");
      for (let i = 0; i < Math.min(dts.length, dds.length); i++) {
        const key = clean(dts[i].textContent)?.replace(/:$/, "").toLowerCase();
        const value = clean(dds[i].textContent);
        if (key && value) details[key] = value;
      }
    }

    function detail(...keys) {
      for (const k of keys) {
        const needle = k.toLowerCase();
        for (const [dk, dv] of Object.entries(details)) {
          if (dk.includes(needle)) return dv;
        }
      }
      return null;
    }

    const title = pick(
      ld?.name,
      text('h1[itemprop="name"]'),
      text("h1"),
      meta("og:title")
    );

    const brand = pick(
      textFromNode(ld?.brand),
      detail("hersteller", "manufacturer", "brand"),
      meta("product:brand")
    );

    const description = pick(
      clean(document.querySelector(".rs-prod-text")?.innerText),
      clean(document.querySelector(".product-text")?.innerText),
      clean(document.querySelector("[itemprop='description']")?.innerText),
      ld?.description,
      meta("description")
    );

    const image = pick(imageFromLd(ld), meta("og:image"));

    const price = pick(
      ld?.offers?.price ? `${ld.offers.price} ${ld.offers.priceCurrency || ""}`.trim() : null,
      text(".price"),
      text(".fx-product-price .primary"),
      meta("product:price:amount")
    );

    const ean = pick(detail("ean"), ld?.gtin13, ld?.gtin, ld?.gtin14);
    const sku = pick(ld?.sku, detail("artikelnummer", "item number", "article no"));
    const mpn = pick(ld?.mpn, detail("hersteller-nr", "manufacturer no"));

    return {
      source: "thomann",
      url: location.href.split("?")[0],
      title,
      subtitle: null,
      autor: null,
      hersteller: brand,
      publisher: brand,
      publication: null,
      language: null,
      asin: null,
      isbn: null,
      ean: ean ? clean(ean).replace(/\s+/g, "") : null,
      sku,
      mpn,
      abstract: description || null,
      description: description || null,
      image,
      price,
      category,
      raw_details: details,
    };
  }

  function scrape() {
    const host = location.hostname;
    if (host.includes("amazon.")) return scrapeAmazon();
    if (host.includes("thomann.")) return scrapeThomann();
    return { source: "unknown", url: location.href, error: "Nicht unterstützte Seite." };
  }

  chrome.runtime.onMessage.addListener((msg, _sender, sendResponse) => {
    if (msg && msg.type === "SCRAPE_CATALOG_PRODUCT") {
      try {
        sendResponse({ ok: true, data: scrape() });
      } catch (err) {
        sendResponse({ ok: false, error: String(err && err.message || err) });
      }
    }
    return true;
  });
})();
