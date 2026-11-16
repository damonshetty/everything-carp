# Stop the demo (keeps the database so the next start is quick).
Set-Location (Join-Path $PSScriptRoot 'ec-demo-app'); docker compose stop
$cc = Join-Path $PSScriptRoot 'carp-change-checker\emulator'; if (Test-Path $cc) { Set-Location $cc; docker compose stop }
