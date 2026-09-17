#!/usr/bin/env bash
# Build the WordPress.org distribution zip: build/licinio-event-calendar-<version>.zip
# Everything listed in .distignore is left out.
set -euo pipefail

root="$(cd "$(dirname "$0")/.." && pwd)"
version="$(grep -m1 -E '^\s*\*\s*Version:' "$root/licinio-event-calendar.php" | awk '{print $NF}')"
stable="$(grep -m1 -E '^Stable tag:' "$root/readme.txt" | awk '{print $NF}')"

if [ "$version" != "$stable" ]; then
	echo "Version mismatch: licinio-event-calendar.php says $version, readme.txt Stable tag says $stable" >&2
	exit 1
fi

out="$root/build"
rm -rf "$out/licinio-event-calendar"
mkdir -p "$out/licinio-event-calendar"

rsync -a --exclude-from="$root/.distignore" --exclude=build "$root/" "$out/licinio-event-calendar/"

(cd "$out" && rm -f "licinio-event-calendar-$version.zip" && zip -qr "licinio-event-calendar-$version.zip" licinio-event-calendar)
echo "$out/licinio-event-calendar-$version.zip"
