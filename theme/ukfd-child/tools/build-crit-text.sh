#!/bin/bash
# review-1658: rebuild assets/css/crit-text.css (inlined on text pages) from rendered page DOMs.
# Usage: tools/build-crit-text.sh <dir of saved .html pages: text pages at 320/390/1366, menu open, cookie bar on/off>
set -e
D="$(cd "$(dirname "$0")/.." && pwd)"; T=$(mktemp -d)
cat "$D/assets/css/aui-lean.css" "$D/assets/css/ukfd.css" | sed 's#url(\.\./fonts/#url(__UKFD_FONTS__/#g' > "$T/all.css"
mkdir -p "$T/out"
npx --yes purgecss@6.0.0 --css "$T/all.css" --content "$1/*.html" --safelist is-open is-active show open active collapsing --output "$T/out/" >/dev/null
npx --yes csso-cli@4.0.2 --no-restructure -i "$T/out/all.css" -o "$D/assets/css/crit-text.css"
rm -rf "$T"; ls -l "$D/assets/css/crit-text.css"
