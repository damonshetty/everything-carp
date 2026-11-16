# Everything Carp: offline demo guide (for interviews from 16 Dec 2026)

This runs a full copy of everythingcarp.co.uk on your own PC at **http://localhost:8080**, so you can screen-share it in a
Teams interview even if the live site is switched off. It is a local copy only: it never talks to the live site, IONOS or
the live database, and nothing you do in it goes anywhere.

What's in it: the live database exported **23:36 GMT on 16 Nov 2026** (1,311 published venue records; the site
lists 1,060 of them in search), the live theme **ukfd-child 1.6.69.11**, the same plugins, and the uploaded images.

## Why Docker Desktop (not Local by Flywheel)

- **It's already installed on your PC** (Docker Desktop with WSL 2). Local is not installed.
- It's **exactly what was tested** on my computer: same images, same files, same database. With Local you would have to
  import the database by hand, run a search-replace and fix PHP settings yourself, which is where things go wrong.
- **One command** starts it, and the database imports itself on first start.
- The change checker's Service Bus emulator also needs Docker, so it's one tool for both.

## Where the files are

`C:\Users\damon\Documents\EverythingCarp-demo-backup-20261116\`

| Item | What it is |
|---|---|
| `DEMO-GUIDE.md` | This guide |
| `start-demo.ps1`, `stop-demo.ps1`, `reset-demo.ps1` | Start, stop and reset the demo |
| `demo\ec-demo-app.zip` | The ready-to-run demo (Docker files, site files, demo database). Unzips to `ec-demo-app\` |
| `demo\carp-change-checker.zip` | The change checker prototype (no build caches, no secrets). Unzips to `carp-change-checker\` |
| `backup\` | The full backup set: live DB `.sql.gz`, theme zip, plugins zip, uploads zip, WordPress core zip |
| `private\` | **Private, never share or put in GitHub**: demo admin login, demo DB passwords |
| `shots\` | Screenshots from the test run |
| `test\` | Test results |
| `MANIFEST-sha256.txt` | SHA-256 of every file, for checking |

## One-off setup (about 20 minutes, do it well before the first interview)

1. **Docker Desktop**: open it once from the Start menu and wait until it says "Engine running". In Settings > General, tick
   "Start Docker Desktop when you sign in" if you like (optional).
2. **.NET 8 SDK** (only for the change checker; your PC has .NET 10, but the project pins .NET 8). In PowerShell:
   `winget install Microsoft.DotNet.SDK.8`
3. Let PowerShell run the scripts in this folder (once):
   `Set-ExecutionPolicy -Scope CurrentUser RemoteSigned`
   then, because the files were copied in, unblock them:
   `Get-ChildItem "$env:USERPROFILE\Documents\EverythingCarp-demo-backup-20261116" -Recurse -Filter *.ps1 | Unblock-File`
4. **First start** (downloads about 1 GB of Docker images the first time, so do it on good Wi-Fi):
   ```powershell
   cd "$env:USERPROFILE\Documents\EverythingCarp-demo-backup-20261116"
   .\start-demo.ps1 -Checker
   ```
   It unzips the demo, starts Docker if needed, builds the site, imports the database and opens http://localhost:8080.
   The first start takes 3-10 minutes; after that it's under a minute.
5. Check the change checker works (see "Change checker" below), then run `.\stop-demo.ps1`.

## 10 minutes before an interview

1. Plug in power, close Steam/games and anything using port 8080.
2. Open PowerShell:
   ```powershell
   cd "$env:USERPROFILE\Documents\EverythingCarp-demo-backup-20261116"
   .\start-demo.ps1 -Checker
   ```
3. Wait for `SITE READY` and `READY` (emulator). The browser opens on the home page.
4. Click through the demo path below once, so pages are warm and the map tiles are cached.
5. In a second PowerShell window, `cd` into `carp-change-checker` ready for the checker demo.
6. In Teams, share the **browser window** (not the whole screen) so notifications don't show. Zoom the browser to 110-125%.

## What to click through (3-5 minutes)

1. **Home** (http://localhost:8080/): "Every fact comes from the venue's own website or official source." 1,060 venues.
2. **Find a venue** > **England** > **Essex** (`/location/england/essex/`): county hub, 69 waters, cheapest day tickets,
   then scroll to the **map with pins** (clustered markers).
3. **A town**: Chelmsford (`/location/england/essex/chelmsford/`): nearby venues and the "day ticket prices near" box.
4. **Search**: the keyword search `/?geodir_search=1&stype=gd_place&s=carp&snear=` shows "Results for carp: 853 venues"
   with the map. Try `s=baulking`.
5. **A venue: Baulking Lake** (`/places/baulking-lake/`): members only, £600 adult membership, "details last checked
   November 2026 against the venue's official website", official website button, Report a change.
6. Other good venues: `/places/newland-hall-fishery/`, `/places/hollow-ponds-epping-forest/`,
   `/places/earlswood-lower-lake-horley-piscatorial-society/`, `/places/pype-hayes-park-birmingham-city-council/`.
7. Optional: **admin** at http://localhost:8080/sign-in/ (login in `private\demo-admin.txt`), then `/wp-admin/`.

Talking points: GeoDirectory + custom child theme (PHP, block templates), guarded deploy runner with backups and typed
verification, noindex/robots guards, every visible fact sourced from the official site, and the AI change checker below.

## Change checker prototype (C#/.NET 8, Semantic Kernel, Service Bus emulator)

Started by `.\start-demo.ps1 -Checker`, or by hand:
```powershell
cd "$env:USERPROFILE\Documents\EverythingCarp-demo-backup-20261116\carp-change-checker"
                                                  # emulator\.env is created from .env.example on first start
.\emulator\start-emulator.ps1                     # Service Bus emulator + Azure SQL Edge, waits for READY
dotnet test                                       # 65 unit tests
$env:CARP_SB_EMULATOR = "1"; dotnet test          # all 67, including the 2 real emulator tests
```
Demo script (about 2 minutes):
```powershell
dotnet run --project src/CarpChangeChecker.Agent -- review list     # pending suggestions, highest severity first
dotnet run --project src/CarpChangeChecker.Agent -- review html     # then open data\approval\review.html
dotnet run --project src/CarpChangeChecker.Agent -- poison-demo     # bad messages go to the dead-letter queue
dotnet run --project src/CarpChangeChecker.Agent -- dlq             # peek the dead-letter queue and the reasons
```
Say: robots.txt-respecting fetches of official sites only, word-for-word quote grounding, duplicate detection on a
hash of venue + field + value + source, MaxDeliveryCount 3 then dead-letter, protected venues never touched, nothing
publishes itself: a human approves every change. Show `README.md` and the Terraform skeleton in `infra\` for the Azure plan.

**Avoid a live `run` during the interview**: it fetches real venue websites at 1 request per host every 10 seconds, so it
is slow and needs internet. The saved run in `data\runs\` and `data\approval\` is enough. If you want one, use
`-- run --ids 56 --queue inmemory` beforehand.

## Recording a backup video (recommended: yes)

Worth doing: 20 minutes of effort, and it covers Docker failing, a slow PC, or no internet for the map tiles. Record it
once everything works, then keep the file on the desktop.

- **Tool**: OBS Studio (free, `winget install OBSProject.OBSStudio`) for a clean 1080p window capture with your voice.
  The Xbox Game Bar (Win + Alt + R) also works but records only one app window and can't capture the desktop.
- **Settings**: 1920x1080, 30 fps, MP4, browser zoom 110-125%, notifications off (Focus assist on).
- **Length**: 3-5 minutes. Shot list:
  1. (0:00-0:20) Home page: what the site is, 1,060 venues, "every fact from the official source".
  2. (0:20-1:00) Essex county page: day tickets, night fishing counts, then the map with pins.
  3. (1:00-1:30) Chelmsford town page, then a "carp" search with results and map.
  4. (1:30-2:15) Baulking Lake venue page: facts, "last checked", official website, Report a change.
  5. (2:15-3:30) Change checker: `review list`, the review page, `poison-demo` + `dlq` (dead-letter reasons).
  6. (3:30-4:30) README architecture and the Azure plan (Container Apps, Service Bus, Terraform, App Insights).
  7. (4:30-5:00) Wrap-up: human approval, evaluation, what's next.

## Troubleshooting

| Problem | Fix |
|---|---|
| `failed to connect to the docker API ... dockerDesktopLinuxEngine` | Docker Desktop isn't running. Open it, wait for "Engine running", run the script again. |
| `port is already allocated` (8080) | Another app is using port 8080. Close it (check with `Get-NetTCPConnection -LocalPort 8080`). Changing the port would also need a database search-replace, so closing the other app is the simple fix. |
| Page says "Error establishing a database connection" | The database is still importing on the very first start. Wait a minute and refresh. |
| Site looks wrong or data got changed | `.\reset-demo.ps1` re-imports the saved database. |
| Map shows pins but a grey background | Map tiles come from OpenStreetMap over the internet. Pins, lists and pages all work offline; only the background map needs internet. |
| Venue page has no map | That's normal: venue pages link to directions rather than embedding a map. Maps are on county, town, search and "all venues" pages. |
| Emulator never says READY | `cd carp-change-checker\emulator; docker compose logs servicebus-emulator`. Usually the SQL password in `emulator\.env` is too weak (needs upper, lower, digit, symbol). Run `docker compose down` and start again. |
| `dotnet` says SDK 8 not found | `winget install Microsoft.DotNet.SDK.8`, then open a new PowerShell. |
| Script "cannot be loaded because running scripts is disabled" | Do step 3 of the one-off setup. |

## What's turned off in the demo copy

- Google Site Kit (Google Analytics), Independent Analytics and WP Super Cache are **deactivated**; the live site's SMTP
  settings are **removed** and a must-use plugin **swallows all email** (logged to `wp-content/testcopy-mail.log`).
- `blog_public` is 0 and every page has `noindex, nofollow`; WordPress is blocked from making outside HTTP calls.
- All URLs were rewritten from https://everythingcarp.co.uk to http://localhost:8080 with WP-CLI `search-replace`
  (serialized-data safe). The rendered pages make **no requests to the live domain**.
- Existing user accounts' passwords were scrambled in the demo copy only; use the demo admin login.
