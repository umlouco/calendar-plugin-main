#!/usr/bin/env bash
# Build the WordPress.org distribution zip: build/mf-calendar-<version>.zip
# Everything listed in .distignore is left out.
set -euo pipefail

root="$(cd "$(dirname "$0")/.." && pwd)"
version="$(grep -m1 -E '^\s*\*\s*Version:' "$root/mfcalendar.php" | awk '{print $NF}')"
stable="$(grep -m1 -E '^Stable tag:' "$root/readme.txt" | awk '{print $NF}')"

if [ "$version" != "$stable" ]; then
	echo "Version mismatch: mfcalendar.php says $version, readme.txt Stable tag says $stable" >&2
	exit 1
fi

out="$root/build"
rm -rf "$out/mf-calendar"
mkdir -p "$out/mf-calendar"

rsync -a --exclude-from="$root/.distignore" --exclude=build "$root/" "$out/mf-calendar/"

(cd "$out" && rm -f "mf-calendar-$version.zip" && zip -qr "mf-calendar-$version.zip" mf-calendar)
echo "$out/mf-calendar-$version.zip"
