#!/bin/sh
# usage: run.sh "step=check" outfile   (local :8092 rehearsal; token read from token.txt, never printed)
cd /workspace/deploy-1662; U="http://127.0.0.1:8092/ec-theme-1662b.php?t=$(cat token.txt)&$1"
case "$1" in step=download*) curl -s -m 900 -o "$2" "$U"; gzip -t "$2" && echo "$1 -> $2 gzip OK";; *) curl -s -m 900 "$U" > "$2"; echo "$1 -> $2 ($(wc -l < "$2") lines)";; esac
