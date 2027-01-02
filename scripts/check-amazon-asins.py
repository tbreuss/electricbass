#!/usr/bin/env python3
"""
Prüft alle Amazon-ASINs aus der DB auf 404.

Sicherheit:
- Keine Product Advertising API.
- Kein Affiliate-Tag, keine Partner-ID, keine /affiliate-Redirects.
- Ruft nur direkte Produkt-URLs der Form https://www.amazon.de/dp/<ASIN> auf.
- Markiert Captcha/Block-Seiten separat (nicht als 404).

Usage:
  python3 scripts/check-amazon-asins.py
  python3 scripts/check-amazon-asins.py --delay 2.0 --out /tmp/asin-report
"""

from __future__ import annotations

import argparse
import csv
import json
import os
import re
import subprocess
import sys
import time
from pathlib import Path


ROOT = Path(__file__).resolve().parent.parent
DEFAULT_ENV = ROOT / ".env"


def load_env(path: Path) -> dict[str, str]:
    env: dict[str, str] = {}
    for line in path.read_text(encoding="utf-8").splitlines():
        line = line.strip()
        if not line or line.startswith("#") or "=" not in line:
            continue
        key, value = line.split("=", 1)
        env[key.strip()] = value.strip()
    return env


def db_rows(env: dict[str, str]) -> list[dict[str, str]]:
    # Uses mysql CLI to avoid Python DB driver dependency.
    query = r"""
SELECT 'catalog' AS src, CAST(id AS CHAR) AS id, asin, title
FROM catalog
WHERE deleted = 0 AND asin IS NOT NULL AND asin <> ''
UNION ALL
SELECT 'album' AS src, CAST(id AS CHAR) AS id, asin, title
FROM album
WHERE deleted = 0 AND asin IS NOT NULL AND asin <> ''
ORDER BY src, id
"""
    cmd = [
        "mysql",
        f"--host={env['MYSQL_HOST']}",
        f"--user={env['MYSQL_USER']}",
        f"--password={env['MYSQL_PASS']}",
        f"--database={env['MYSQL_DB']}",
        "--batch",
        "--skip-column-names",
        "-e",
        query,
    ]
    proc = subprocess.run(cmd, capture_output=True, text=True)
    if proc.returncode != 0:
        sys.stderr.write(proc.stderr)
        raise SystemExit(proc.returncode)
    rows = []
    for line in proc.stdout.splitlines():
        parts = line.split("\t")
        if len(parts) < 4:
            continue
        src, id_, asin, title = parts[0], parts[1], parts[2], "\t".join(parts[3:])
        rows.append({"src": src, "id": id_, "asin": asin.strip(), "title": title})
    return rows


def check_asin(asin: str, timeout: int = 20) -> dict[str, object]:
    url = f"https://www.amazon.de/dp/{asin}"  # bewusst ohne Affiliate-Tag
    proc = subprocess.run(
        [
            "curl",
            "-s",
            "-o",
            "-",
            "-w",
            "\n__HTTP_CODE__:%{http_code}",
            "-L",
            "--max-time",
            str(timeout),
            "-H",
            "Accept: text/html,application/xhtml+xml,application/xml;q=0.9,*/*;q=0.8",
            "-H",
            "Accept-Language: de-DE,de;q=0.9,en-US;q=0.8,en;q=0.7",
            "-A",
            "Mozilla/5.0 (Macintosh; Intel Mac OS X 10_15_7) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/131.0.0.0 Safari/537.36",
            url,
        ],
        capture_output=True,
        text=True,
        errors="ignore",
    )
    out = proc.stdout or ""
    code = ""
    html = out
    marker = "\n__HTTP_CODE__:"
    if marker in out:
        html, code = out.rsplit(marker, 1)
        code = code.strip()

    m = re.search(r"<title[^>]*>(.*?)</title>", html, re.I | re.S)
    title = re.sub(r"\s+", " ", m.group(1)).strip() if m else ""
    low = html.lower()
    size = len(html)

    notfound = (
        code == "404"
        or "seite nicht gefunden" in low
        or "page not found" in title.lower()
        or ("looking for something" in low and "dogs of amazon" in low)
    )
    captcha = (
        ("amazon.de" == title.lower().strip() and size < 10000)
        or "geben sie die zeichen unten ein" in low
        or "enter the characters you see below" in low
        or "sorry, we just need to make sure you're not a robot" in low
        or "api-services-support@amazon" in low
        or "/errors/validatecaptcha" in low
    )
    unavailable = ("derzeit nicht verfügbar" in low) or ("currently unavailable" in low)

    if notfound:
        status = "notfound"
    elif captcha:
        status = "captcha"
    elif code == "200":
        status = "ok"
    elif code == "000" or not code:
        status = "error"
    else:
        status = f"http_{code}"

    return {
        "asin": asin,
        "url": url,
        "http": code,
        "status": status,
        "title": title[:120],
        "size": size,
        "unavailable": unavailable,
    }


def main() -> int:
    parser = argparse.ArgumentParser(description="Prüft Amazon-ASINs aus der DB auf 404 (ohne Affiliate-Tag/PA-API).")
    parser.add_argument("--env", default=str(DEFAULT_ENV), help="Pfad zur .env (Default: Projekt-Root/.env)")
    parser.add_argument("--delay", type=float, default=2.0, help="Pause zwischen Requests in Sekunden (Default: 2.0)")
    parser.add_argument("--out", default="/tmp/asin-check", help="Ausgabepfad-Prefix (Default: /tmp/asin-check)")
    parser.add_argument("--limit", type=int, default=0, help="Nur erste N eindeutige ASINs prüfen (0 = alle)")
    parser.add_argument("--resume", action="store_true", help="Bereits geprüfte ASINs aus bestehender JSONL-Datei überspringen")
    args = parser.parse_args()

    env = load_env(Path(args.env))
    rows = db_rows(env)

    refs: dict[str, list[dict[str, str]]] = {}
    unique: list[str] = []
    seen: set[str] = set()
    for row in rows:
        asin = row["asin"]
        refs.setdefault(asin, []).append({"src": row["src"], "id": row["id"], "title": row["title"]})
        if asin not in seen:
            seen.add(asin)
            unique.append(asin)

    out_prefix = Path(args.out)
    out_prefix.parent.mkdir(parents=True, exist_ok=True)
    jsonl_path = out_prefix.with_suffix(".jsonl")
    csv_path = out_prefix.with_suffix(".csv")
    summary_path = out_prefix.with_suffix(".summary.json")

    checked: dict[str, dict[str, object]] = {}
    if args.resume and jsonl_path.exists():
        for line in jsonl_path.read_text(encoding="utf-8").splitlines():
            if not line.strip():
                continue
            try:
                rec = json.loads(line)
                checked[str(rec["asin"])] = rec
            except Exception:
                pass

    todo = [a for a in unique if a not in checked]
    if args.limit > 0:
        todo = todo[: args.limit]

    print(f"DB rows: {len(rows)} | unique ASINs: {len(unique)} | already checked: {len(checked)} | to check: {len(todo)}")
    print("Hinweis: Es werden nur direkte /dp/<ASIN>-URLs ohne Affiliate-Tag aufgerufen.")

    mode = "a" if args.resume and jsonl_path.exists() else "w"
    with jsonl_path.open(mode, encoding="utf-8") as fh:
        for i, asin in enumerate(todo, 1):
            rec = check_asin(asin)
            rec["refs"] = refs.get(asin, [])
            fh.write(json.dumps(rec, ensure_ascii=False) + "\n")
            fh.flush()
            checked[asin] = rec

            ref = refs.get(asin, [{}])[0]
            label = ref.get("title", "")
            print(f"[{i}/{len(todo)}] {rec['status']}\t{rec['http']}\t{asin}\t{label[:60]}")

            if rec["status"] == "captcha":
                time.sleep(max(args.delay, 5.0))
            else:
                time.sleep(args.delay)

    # Write summary + CSV
    all_recs = list(checked.values())
    notfound = [r for r in all_recs if r.get("status") == "notfound"]
    captchas = [r for r in all_recs if r.get("status") == "captcha"]
    ok = [r for r in all_recs if r.get("status") == "ok"]

    with csv_path.open("w", encoding="utf-8", newline="") as fh:
        w = csv.writer(fh)
        w.writerow(["status", "http", "asin", "url", "src", "id", "title"])
        for rec in all_recs:
            for ref in rec.get("refs", []):
                w.writerow([rec.get("status"), rec.get("http"), rec.get("asin"), rec.get("url"), ref.get("src"), ref.get("id"), ref.get("title")])

    summary = {
        "rows": len(rows),
        "unique_asins": len(unique),
        "checked": len(all_recs),
        "ok": len(ok),
        "notfound": len(notfound),
        "captcha": len(captchas),
        "notfound_asins": [
            {"asin": r["asin"], "http": r["http"], "title": r["title"], "refs": r.get("refs", [])}
            for r in notfound
        ],
    }
    summary_path.write_text(json.dumps(summary, ensure_ascii=False, indent=2), encoding="utf-8")

    print()
    print(f"Fertig. OK={len(ok)} NOTFOUND={len(notfound)} CAPTCHA={len(captchas)} CHECKED={len(all_recs)}/{len(unique)}")
    print(f"Report: {csv_path}")
    print(f"Summary: {summary_path}")
    print(f"Raw: {jsonl_path}")
    return 0


if __name__ == "__main__":
    raise SystemExit(main())
