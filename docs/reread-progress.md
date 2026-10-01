# Re-read progress (batches 4 onwards) — 30 Sep 2026

Scope: 634 published venues (151 still in the hidden-notes scan, 60 from no-source-text.csv, and every other venue with an official website last checked before 30 Sep). Split into six batches (B4–B9) of about 105, grouped by website so sister waters stay together. Theme files, and booking_url/join_online_url on 574, 991, 113, 44, 395, 585, 587, 602, 635, 731 and 993, are not touched.

## Damon's decisions (B3-DECISIONS, 17:23 BST, backup suffix -20260930-172344-before-b3-decisions)
- Coking Farm (678): 2027 prices kept; phone row kept. No change needed.
- Hatchlands (860): day price, price notes and trout ticket notes cleared; recheck row updated.
- Leacroft Pool, Blackfords (904): "Membership closed" tag + "Membership currently closed (checked 30 Sep 2026)." — red label now shows.
- Hunters Lodge (298): day, 24-hour and membership prices cleared; price note says check with the venue; summary price removed; night note reworded from the site; Phone the venue row added.
- Claydon Park (654): £10 adult price kept; recheck row added.
- Lodge Farm, CAPS (375): season night ticket now "check with the club before you go", like its sister waters; recheck row updated.

## B4 — done 18:00 BST (backup suffix -20260930-180047-before-reread-b4)
- 105 venues re-read (all readable; 5 needed a second read via WebFetch). last_checked set to 30 Sep for all 105.
- 404 field changes logged as REREAD-B4 (117 venues including the £0 clean-up below).
- Hidden-notes scan: 151 → 60 (all 91 B4 leftovers fixed).
- £0 placeholders: 0.00 prices on 13 venues (903–915) were showing as "£0"; cleared.
- Notable corrections: Foxhills (418) only shows 2022/23 prices and the homepage offers 24-hour sessions while the rules say no night fishing → prices hidden, night fishing "Check with the club before you go.", phone row. Cannop Ponds (649) day/season prices no longer on the official page → removed. Bartles Lodge (598) prices no longer on its fishing page → removed. Mersey Valley (147) £8 guest ticket not on the page → removed. Baden Hall (450) "guest £8–10" was really the junior/senior price → fixed. Lakeside Sporting (483) specimen-lake prices not on the page → removed. Horseshoe Lake (269) 2023 permit prices hidden (same rule as Hatchlands).
- Booking links (new rows only): booking_url 3 (Spring Cottage, Newland Hall, Cuttle Mill); join_online_url 12 (MKAA ×6, Fenton & DAS ×6).
- New phone rows: Foxhills (418). New recheck rows: 418, 269, 365, 103, 580.
- Live check: no £0, no PHP errors. One theme issue: Leacroft Pool (904) now shows "waiting list (not stated by the club)" in the "Not yet listed" line (theme, not data; flagged earlier).

## B5 — done 18:25 BST (backup suffix -20260930-181941-before-reread-b5)
- 105 venues re-read; all readable in the end. 14 club/fishery sites refused the box's browser (connection closed or 403 — no CAPTCHA involved) and were read with WebFetch instead; tabbed price sections on 6 more sites (High Lodge, Riverside, Evesbatch shop, Marchamley price-table image, Avalon Heath Lake, Spring Heath) were read the same way. last_checked set to 30 Sep for all 105.
- 200 field changes logged as REREAD-B5.
- Hidden-notes scan: 60 → 0 (every remaining hidden note rewritten; checked against the live theme filter).
- Notable corrections: Ravenfield Ponds (642) membership prices were a season old (adult £70 → £90 on the 2026/27 table; juvenile £13 → £25) — replaced. Eastmoore M & B (709) adult day ticket is £20 (listing said £10; evening £10) — fixed. Dorchester & DAS (684) Higher Kingcombe day/24-hour prices are no longer on the club site — removed. White Kemp Sewer / Cranbrook (790): "New Memberships now CLOSED" → red Membership closed label, like the other closed clubs. Kirton Hall (618): ticket shop sells overnight and 24-hour tickets while the ticket page says anglers must be off by 8pm/dusk → night fishing "Check with the club before you go." and phone row. Crawley AS: Buchan Park (292) and Ifield Mill Pond (294) night fishing added from the club pages; Milton Mount (291) set to no night fishing ("strictly no fishing outside these times").
- Booking links (new rows only): booking_url 8 (Kirton Hall, Earl of Harrington, M & B, Earlsdale, Weston Pools, Evesbatch, Lower Itchen, Felix Farm); join_online_url 3 (Ravenfield, Highbridge AA, Dorchester & DAS). Protected venues in this batch (635 Ladywood, 731 Combley): no new link found / already has one; nothing written.
- New phone rows: Kirton Hall (618). New recheck rows: Northwich AA ×3 (279, 922, 923: membership page only shows 2019/20–2020/21), Felix Farm (808: "2025 Prices"), Hallington (887: page still refers to 2023), Otby (851: closed to day tickets since 27 Aug).
- Left as is (derived from the venue's own add-on/discount wording): Press Manor 2 rods £9, Bank End concession £7, Summerhayes 2 rods £13, Manningford juniors £5 less.

## B9 — done 18:30 BST (backup suffix -20260930-182505-before-reread-b9)
(Batches are processed as their pages finish downloading, so B9 came before B6–B8.)
- 109 venues; 106 re-read and set to last_checked 30 Sep. 3 not read and left as they were: Todber Manor (682) and Glenleigh Farm (726) — robots.txt forbids automated reading (not bypassed); Hintlesham (957) — home page down/timed out. All three are in manual-work-master.
- 123 field changes logged as REREAD-B9. Hidden-notes scan still 0.
- 9 sites refused the box's browser and were read with WebFetch (Gorsty Hall, AVAC, Newton Abbot FA, Adwell, Walsall Council, Chiphall, TWAPS, Farnham AS fees, Jeagor Park rates) — all stored prices confirmed.
- Notable corrections: Mill Farm (760) prices were from a list "correct at 21st June 2018" → hidden (Hatchlands rule) and recheck row. AVAC (888) day permit £10 added from the club's price table. Newton Abbot FA (910) note now says day tickets stopped from 14 July 2025, as the page says (not "since July 2025 for all time").
- Booking links (new rows only): booking_url 6 (Legge Farm, Digger Lakes, Merrington, Barton Court, Timsbury, Balderhead/Waterside Parks); join_online_url 2 (Tiverton & DAC, Salisbury & DAC). Protected venues 991/993: finds listed in reread-b4/booking-held-protected.csv, nothing written.
- New recheck rows: 888 (2025 prices), 910 (2025 day-ticket notice), 760 (2018), 725 (from April 2024), 710 (as of April 2025), 948 (2024 half-day offer). No new phone rows.

## B6 — done 18:40 BST (backup suffix -20260930-183201-before-reread-b6)
- 105 venues; 104 re-read and set to last_checked 30 Sep. 1 not read: Callow Top (627) — site returns 403 Access Denied to the box and times out for WebFetch; left as it was, row added to manual-work-master.
- 174 field changes logged as REREAD-B6. Hidden-notes scan still 0.
- Sites that refused the box's browser were read with WebFetch or curl (Uxbridge Rovers, Bake Lakes, Forest Ponds, Ramsbottom AA, Exeter & DAA, Lingmere, Blundells, Reading DAA permit pages, Brooms Cross coarse page, Newton-le-Willows AA). Newton-le-Willows showed the box a CAPTCHA; it was not touched — the per-water pages were read with WebFetch instead.
- Notable corrections: Newton-le-Willows AA (962–971): the club says night fishing is on "several of our waters" for senior members with a £30 permit, but never says which → night filter hidden on all ten (Havannah Flash had it as Yes, the others No), note "Check with the club before you go.", one phone row; source links now point at each water's own page. Worthington Lakes (102): the water's own page says members fish "until dusk" and also "Night booking available" → night fishing "Check with the club before you go." and phone row. Horns Dam (157) source link was a dead page → fixed to the live Horns Dam page (prices confirmed). Reading DAA (772/773/774/782) £67.50 concession confirmed on the OAP/concession permit page, now in the sources.
- Booking links (new rows only): booking_url 5 (Reading DAA ×4 via Clubmate, River Farm); join_online_url 2 (Hyndburn & Blackburn AA, Hampstead Heath permit). No protected venues in this batch.
- New phone rows: Newton-le-Willows AA (971, covers 962–971), Worthington Lakes (102). New recheck rows: 128 (2025 rates), 158 (2021 "membership full" notice), 54 (charges for Apr 2025–Mar 2026), 173 (Wyndhams day ticket still "2025/26").
- Left as is: River Hull (798) no night fishing — the venue page lists only the 5am–10pm membership; night permits are by class and don't name it. White Swan (54) 2 rods £20 = the page's £10 per rod.

## B8 — done 18:45 BST (backup suffix -20260930-183651-before-reread-b8)
- 105 venues re-read; all readable in the end; last_checked set to 30 Sep for all 105.
- 117 field changes logged as REREAD-B8. Hidden-notes scan still 0.
- 11 sites refused the box's browser or hadn't downloaded yet and were read with WebFetch or curl (Dayhouse, Haye Farm, Hawford Bridge, Moorlands, Lower Park, Wilden Pool, Manor Farm Leisure, Basford, Trent View, Leighton Buzzard AC, Hayles Fruit Farm), plus the Colwick price-list PDF and the Rossways FAQ (collapsed section). Stored prices confirmed for all of them except the corrections below.
- Notable corrections: Rossways (594) day prices are £7 one rod / £12 two rods (listing had £6 / £10) → fixed. Hayles Fruit Farm (655): the fishing page says fishing is currently closed → note says so and gives the prices for when it reopens; recheck row. Forest Lane (638): every lake page shows a £10 one-rod day ticket (listing said the price was not published) → added, with the page's "through 2025" wording and a recheck row. Tiddenfoot (539) was tagged Walk-up though the club sells no day tickets → tag now Members only.
- Booking links (new rows only): join_online_url 2 (Leighton Buzzard AC, Bathampton AA). Protected venues 585/587: listed in booking-held-protected.csv, nothing written.
- New recheck rows: 437 (2025 price), 508 (Nottingham AA 2025/26 prices), 510 (Colwick 2025-26 list), 629 (Prices 2025), 638 (through 2025), 655 (closed). No new phone rows.

## B7 — done 18:48 BST (backup suffix -20260930-184410-before-reread-b7)
- 105 venues re-read; all readable in the end; last_checked set to 30 Sep for all 105.
- 132 field changes logged as REREAD-B7. Hidden-notes scan still 0.
- Read with WebFetch or curl where the box's browser was refused or pages hadn't downloaded yet: Tisbury AC, Chichester & DAS, Manor Fisheries, Birds Green, Crowsheath (price table in a collapsed section), Dorking AS, Chigborough, Linton AS, Wantsum AA membership page.
- Notable corrections: Old price lists hidden (same rule as Hatchlands) with recheck rows: Cottington Lakes (326, "Ticket prices for 2023/2024"), Holyfield Carp Lakes (388, season prices headed June 2013), Bulford Lake (229, prices only in a 2020 notice; the club page just says book by email). Linton Park Lake (355): the "£5 members / £15 guests per night, six anglers" wording isn't on any club page, and the club says guest permits are not available for the park → removed; listing now members only and points to the membership card. Sandhurst Lake (262): "£750 a night exclusive hire (2025)" isn't on the site (exclusive bookings are by phone), and the site says no guests except a booked partner or child → fixed. Birds Green (384) prices confirmed on its ticket page, plus over-65 and under-16 prices added. Crowsheath (387) prices confirmed; night fishing field filled in.
- Booking links (new rows only): join_online_url 6 (Godalming AS for Marsh Farm, CALPAC for Stew Pond, Leamington AA ×4). Protected venue 395 Chigborough: listed in booking-held-protected.csv (its Swimbooker link matches the site), nothing written.
- New recheck rows: 229, 326, 388, 355. No new phone rows.

## Wrap-up — 18:50 BST
- Hintlesham (957) came back online and was read with curl (no human check shown); nothing to change; last_checked set to 30 Sep (logged as REREAD-B9); its manual-work row is marked done.
- Published venues with last_checked before 30 Sep: 3 left, all blocked — Callow Top (627, 403 Access Denied), Todber Manor (682) and Glenleigh Farm (726) (robots.txt blocks automated reading). All three are in manual-work-master.
- Totals B4–B9: 630 venues re-read, 1,151 field changes; booking_url 22 and join_online_url 27 new links (only where the field was empty; no protected venue written). Hidden-notes scan 151 → 0.
