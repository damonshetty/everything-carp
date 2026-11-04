#!/bin/sh
# usage: live.sh "step=check" outfile   (token read from token.txt, never printed)
# step=download writes the raw .sql.gz only (HTTP code goes to stderr, not into the file)
cd /workspace/deploy-1662; U="https://everythingcarp.co.uk/ec-theme-1662b.php?t=$(cat token.txt)&$1"
case "$1" in
  step=download*) c=$(curl -s -m 900 -o "$2" -w "%{http_code}" "$U"); echo "$1 -> $2 HTTP $c bytes $(wc -c < "$2") sha256 $(sha256sum "$2" | cut -d' ' -f1)"; gzip -t "$2" && echo "gzip OK" || echo "gzip BAD";;
  *) curl -s -m 900 -w "\nHTTP %{http_code}\n" "$U" > "$2"; echo "$1 -> $2";;
esac
