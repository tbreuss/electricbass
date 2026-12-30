import puppeteer from "puppeteer";
import { existsSync, mkdirSync } from "node:fs";
import path from "node:path";
import { fileURLToPath } from "node:url";

const token = process.argv[2] ?? "";
const cliArgs = process.argv.slice(3);
const uidArg = cliArgs.find((arg) => arg.startsWith("--uid="))?.slice("--uid=".length) ?? null;
const missingOnly = cliArgs.includes("--missing");
const debugUrl = process.env.ALPHATAB_DEBUG_URL ?? "http://www.electricbass.test/alpha-tab/debug";

const projectRoot = path.resolve(path.dirname(fileURLToPath(import.meta.url)), "..");
const outputDir = path.join(projectRoot, "web", "media", "scores");
mkdirSync(outputDir, { recursive: true });

function launchOptions() {
    const options = { args: ["--no-sandbox"] };
    const systemChrome = "/Applications/Google Chrome.app/Contents/MacOS/Google Chrome";
    if (!process.env.PUPPETEER_EXECUTABLE_PATH && process.platform === "darwin" && existsSync(systemChrome)) {
        options.executablePath = systemChrome;
    }
    return options;
}

async function loadUids() {
    const url = new URL(debugUrl);
    url.searchParams.set("key", token);
    url.searchParams.set("list", "1");

    const response = await fetch(url);
    if (!response.ok) {
        throw new Error(`UID-Liste nicht abrufbar: HTTP ${response.status} (${url})`);
    }

    const uids = await response.json();
    if (!Array.isArray(uids) || uids.length === 0) {
        throw new Error("Keine AlphaTab-Einträge gefunden.");
    }

    if (uidArg !== null) {
        const filtered = uids.filter((uid) => uid === uidArg);
        if (filtered.length === 0) {
            throw new Error(`AlphaTab-UID nicht gefunden: ${uidArg}`);
        }
        return filtered;
    }

    return uids;
}

async function takeScreenshots(uids) {
    const browser = await puppeteer.launch(launchOptions());

    try {
        const page = await browser.newPage();
        page.setDefaultNavigationTimeout(120000);
        page.setDefaultTimeout(120000);

        await page.setViewport({
            width: 1800,
            height: 3600,
            deviceScaleFactor: 2, // retina
        });

        let generated = 0;
        let skipped = 0;
        let failed = 0;

        for (let index = 0; index < uids.length; index++) {
            const uid = uids[index];
            if (!uid) {
                continue;
            }

            const targetPath = path.join(outputDir, uid.replaceAll("/", "-") + ".webp");
            if (missingOnly && existsSync(targetPath)) {
                skipped++;
                continue;
            }

            const url = new URL(debugUrl);
            url.searchParams.set("key", token);
            url.searchParams.set("uid", uid);
            url.searchParams.set("nopreview", "1");

            try {
                const response = await page.goto(url, {
                    waitUntil: "domcontentloaded",
                    timeout: 120000,
                });

                if (!response || !response.ok()) {
                    throw new Error(`HTTP ${response?.status() ?? "?"}`);
                }

                await page.waitForSelector(".atw-notation[data-uid] svg");

                // Overlays (Play-Button, „Im Player öffnen“) dürfen nicht im Vorschaubild landen.
                await page.evaluate(() => {
                    document.querySelectorAll(".atw-play, .atw-attr").forEach((element) => {
                        element.style.display = "none";
                    });
                });

                // Taktnummern, die links über den Rand hinausragen, leicht nach innen schieben.
                // So bleibt die Bildbreite unverändert und der Noteninhalt wird nicht verschoben.
                const shiftedBarNumbers = await page.evaluate(() => {
                    const svg = document.querySelector(".atw-notation[data-uid] svg");
                    if (!svg) {
                        return 0;
                    }

                    let shifted = 0;
                    for (const element of svg.querySelectorAll("text")) {
                        const text = (element.textContent || "").trim();
                        const x = Number.parseFloat(element.getAttribute("x") ?? "");
                        if (/^\d+$/.test(text) && Number.isFinite(x) && x < 0) {
                            element.setAttribute("x", "2");
                            shifted++;
                        }
                    }
                    return shifted;
                });

                if (shiftedBarNumbers > 0) {
                    console.log(`[${index + 1}/${uids.length}] ${uid} (${shiftedBarNumbers} Taktnummer(n) nach rechts verschoben)`);
                }

                const element = await page.$(".atw-notation[data-uid]");
                if (!element) {
                    throw new Error("Noten-Element nicht gefunden");
                }

                await element.scrollIntoView();
                await element.screenshot({
                    path: targetPath,
                    type: "webp",
                });

                generated++;
                console.log(`[${index + 1}/${uids.length}] ${uid}`);
            } catch (error) {
                failed++;
                console.error(`[${index + 1}/${uids.length}] Fehler bei ${uid}: ${error.message}`);
            }
        }

        console.log(`Fertig: ${generated} erzeugt, ${skipped} übersprungen, ${failed} Fehler.`);
        if (failed > 0) {
            process.exitCode = 1;
        }
    } finally {
        await browser.close();
    }
}

takeScreenshots(await loadUids());
