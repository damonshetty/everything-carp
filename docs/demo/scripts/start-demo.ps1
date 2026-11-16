# Everything Carp offline demo - start everything (run in PowerShell from this folder).
#   .\start-demo.ps1            site only
#   .\start-demo.ps1 -Checker   site + Service Bus emulator for the change checker
param([switch]$Checker)
$ErrorActionPreference = 'Stop'
$root = $PSScriptRoot
$app  = Join-Path $root 'ec-demo-app'
if (-not (Test-Path $app)) { Write-Host "Unzipping ec-demo-app.zip ..."; Expand-Archive (Join-Path $root 'demo\ec-demo-app.zip') -DestinationPath $root }

# 1. Docker Desktop running?
docker info *> $null
if ($LASTEXITCODE -ne 0) {
  Write-Host "Starting Docker Desktop ..."
  Start-Process 'C:\Program Files\Docker\Docker\Docker Desktop.exe'
  for ($i = 0; $i -lt 60; $i++) { Start-Sleep 5; docker info *> $null; if ($LASTEXITCODE -eq 0) { break } }
  if ($LASTEXITCODE -ne 0) { Write-Host "Docker Desktop did not start. Open it by hand and run this again."; exit 1 }
}

# 2. Site
Set-Location $app
docker compose up -d --build
Write-Host "Waiting for http://localhost:8080 ..."
$ok = $false
for ($i = 0; $i -lt 60; $i++) {
  try { if ((Invoke-WebRequest -UseBasicParsing http://localhost:8080/places/baulking-lake/ -TimeoutSec 10).StatusCode -eq 200) { $ok = $true; break } } catch {}
  Start-Sleep 5
}
if ($ok) { Write-Host "SITE READY: http://localhost:8080" } else { Write-Host "Site not answering yet - see DEMO-GUIDE.md, Troubleshooting"; docker compose logs --tail 30 }

# 3. Change checker emulator (optional)
if ($Checker) {
  $cc = Join-Path $root 'carp-change-checker'
  if (-not (Test-Path $cc)) { Expand-Archive (Join-Path $root 'demo\carp-change-checker.zip') -DestinationPath $root }
  & (Join-Path $cc 'emulator\start-emulator.ps1')
}
Start-Process 'http://localhost:8080/'
