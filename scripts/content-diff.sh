#!/usr/bin/env bash
set -euo pipefail

ROOT="$(cd "$(dirname "$0")/.." && pwd)"
BASE="$ROOT/.tmp/content-baseline"
CONTENT="$ROOT/content"

case "${1:-diff}" in
  baseline)
    rm -rf "$BASE"
    mkdir -p "$(dirname "$BASE")"
    cp -R "$CONTENT" "$BASE"
    echo "Baseline gespeichert: $BASE"
    ;;
  diff)
    if [ ! -d "$BASE" ]; then
      echo "Keine Baseline vorhanden. Erst: scripts/content-diff.sh baseline" >&2
      exit 1
    fi
    diff -ruN "$BASE" "$CONTENT" || true
    ;;
  *)
    echo "Usage: scripts/content-diff.sh [baseline|diff]" >&2
    exit 1
    ;;
esac
