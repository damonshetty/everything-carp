#!/bin/sh
# usage: live.sh "step=check" outfile  (token from token.txt, never printed). step=download writes the raw .sql.gz only.
cd /workspace/deploy-742c; U="https://everythingcarp.co.uk/ec-data-742c.php?t=$(cat token.txt)&$1"
case "$1" in
  step=download*) c=$(curl -s -m 900 -o "$2" -w "%{http_code}" "$U"); echo "$1 -> $2 HTTP $c bytes $(wc -c < "$2") sha256 $(sha256sum "$2" | cut -d' ' -f1)"; gzip -t "$2" && echo "gzip OK" || echo "gzip BAD";;
  *) curl -s -m 600 -w "\nHTTP %{http_code}\n" "$U" > "$2"; echo "$1 -> $2";;
esac
