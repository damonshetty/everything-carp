# Wipe the demo database and re-import the saved copy (use if the demo data gets messed up).
Set-Location (Join-Path $PSScriptRoot 'ec-demo-app'); docker compose down -v; docker compose up -d --build
