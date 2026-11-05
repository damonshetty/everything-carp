#!/bin/sh
cd /workspace/deploy-1668; U="http://127.0.0.1:8092/ec-theme-1668.php?t=$(cat token.txt)&$1"
case "$1" in
  step=download*) c=$(curl -s -m 900 -o "$2" -w "%{http_code}" "$U"); echo "$1 -> $2 HTTP $c bytes $(wc -c < "$2") sha256 $(sha256sum "$2" | cut -d' ' -f1)";;
  *) curl -s -m 900 -w "\nHTTP %{http_code}\n" "$U" > "$2"; echo "$1 -> $2";;
esac
