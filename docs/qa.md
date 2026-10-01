# QA report: GeoDirectory import build

Generated 2026-09-29 01:03 (Europe/London) by `build_import.py`, from snapshot `launch/snapshot/20260929-010346/`.
This file is regenerated on every run. Source files were read only.

## Counts

| | rows |
|---|---|
| Venues in carp-directory.csv (snapshot) | 1168 |
| **wordpress-import-full.csv** (have lat/long) | **859** |
| import-no-coords.csv (held back, no lat/long) | 309 |
| wordpress-import-trial.csv | 20 |
| &nbsp;&nbsp;of import-full: pin_source=postcode | 707 |
| &nbsp;&nbsp;of import-full: pin_source=osm_approximate | 152 (high 117, medium 35) |
| Rows in wordpress-import-full.csv with a blank street | 496 |
| Basic listings (blank species, data_gaps 'species not stated') | 71 (40 importable) |
| Lakes in carp-lakes.csv (not imported; reference only) | 2499 |
| wordpress-import-official.csv (source_official=yes, importable) | 859 |
| Lakes whose venue_id is not in the venue file | 0 |
| Lakes with blank species_tags | 346 |
| Columns in the import files | 95 |

| County | import-full | no-coords | total |
|---|---|---|---|
| Bedfordshire | 8 | 13 | 21 |
| Berkshire | 43 | 2 | 45 |
| Bristol | 1 | 1 | 2 |
| Buckinghamshire | 22 | 7 | 29 |
| Cambridgeshire | 10 | 6 | 16 |
| Cheshire | 56 | 26 | 82 |
| Cornwall | 17 | 4 | 21 |
| Cumbria | 9 | 2 | 11 |
| Derbyshire | 10 | 1 | 11 |
| Devon | 32 | 2 | 34 |
| Dorset | 16 | 3 | 19 |
| Durham | 7 | 5 | 12 |
| East Riding of Yorkshire | 3 | 2 | 5 |
| East Sussex | 16 | 14 | 30 |
| Essex | 55 | 45 | 100 |
| Gloucestershire | 14 | 1 | 15 |
| Greater London | 15 | 5 | 20 |
| Greater Manchester | 32 | 13 | 45 |
| Hampshire | 25 | 6 | 31 |
| Herefordshire | 9 | 1 | 10 |
| Hertfordshire | 19 | 5 | 24 |
| Isle of Wight | 3 | 2 | 5 |
| Kent | 53 | 23 | 76 |
| Lancashire | 30 | 4 | 34 |
| Leicestershire | 15 | 13 | 28 |
| Lincolnshire | 26 | 1 | 27 |
| Merseyside | 10 | 1 | 11 |
| Norfolk | 14 | 1 | 15 |
| North Yorkshire | 8 | 1 | 9 |
| Northamptonshire | 13 | 5 | 18 |
| Northumberland | 10 | 1 | 11 |
| Nottinghamshire | 19 | 6 | 25 |
| Oxfordshire | 17 | 9 | 26 |
| Rutland | 3 | 0 | 3 |
| Shropshire | 22 | 1 | 23 |
| Somerset | 25 | 8 | 33 |
| South Yorkshire | 3 | 0 | 3 |
| Staffordshire | 34 | 8 | 42 |
| Suffolk | 7 | 1 | 8 |
| Surrey | 27 | 14 | 41 |
| Tyne and Wear | 2 | 3 | 5 |
| Warwickshire | 20 | 3 | 23 |
| West Midlands | 14 | 15 | 29 |
| West Sussex | 25 | 11 | 36 |
| West Yorkshire | 3 | 2 | 5 |
| Wiltshire | 21 | 5 | 26 |
| Worcestershire | 16 | 7 | 23 |

| source_type | all venues | importable | no-coords |
|---|---|---|---|
| official_council | 66 | 40 | 26 |
| official_crt | 25 | 21 | 4 |
| official_ea | 0 | 0 | 0 |
| official_club | 591 | 351 | 240 |
| official_fishery | 486 | 447 | 39 |
| aggregator | 0 | 0 | 0 |
| unclear | 0 | 0 | 0 |

Non-official rows (source_official=no): 0

| night_fishing_filter | all venues | wordpress-import-full | no-coords |
|---|---|---|---|
| Yes | 402 | 333 | 69 |
| No | 250 | 187 | 63 |
| (blank = unknown) | 516 | 339 | 177 |

How Yes was reached: plain yes 377, free-text variant 18, night price only 7 (notes start 'night price listed'): blasford-hill-fishery, crowsheath-fishery, hunters-lodge-fishery-copthorne, lakeland-fishery, menards-carp-fishery, mere-moor-fishery-wistaston, picks-cottage-fishery.

## Transformations applied

- Output is UTF-8 (no BOM), comma-separated, every field in double quotes (GD core doc: separator MUST be comma, delimiter MUST be double quote, file MUST be UTF-8).
- Added an empty `default_category` column after `post_category` (filled only when `--category-map` is used).
- Column template: template/geodir-export-test.csv (93 columns).
- Template columns with no data (written blank): post_date, post_modified, featured, post_images
- **Data columns NOT in the template (appended at the end - create these fields or they will be ignored/fail):** water_type, research_notes, aggregator_listings
- post_category names -> term IDs: 1168 rows
- blank lat/long filled from osm-pins.csv (pin_source=osm_approximate): 152 rows
- night_fishing_notes: original night_fishing wording or 'night price listed' prepended: 25 rows
- post_tags: 'Night fishing' added (night_fishing_filter=Yes from a variant or night price): 25 rows

## OSM approximate pins (overlay)

- Overlay file: `/workspace/launch/osm-pins.csv` (found), minimum confidence `medium`. 152 venues with blank lat/long got an OSM pin and moved into wordpress-import-full.csv.
- Only `latitude`, `longitude` and the new `pin_source` column differ from the source for these rows. `zip`, `coords_source` and `location_notes` are unchanged, so some `location_notes` still say 'no postcode, so no coordinates'. `pin_source` is the field to trust. Update the notes in the master file when the county process is finished.
- The pins are the centroid of the matched lake polygon (for canals, a point on the named canal near the stated town). They are approximate and not swim-accurate.
- OSM data is ODbL: the site must show '© OpenStreetMap contributors'. See geodirectory-setup.md.

| venue_id | OSM feature | confidence | lat,long |
|---|---|---|---|
| aac-brogborough-pit | [Lidlington Lake](https://www.openstreetmap.org/relation/2548191) | medium | 52.046379,-0.576321 |
| aac-westminster-pool | [Westminster Pond](https://www.openstreetmap.org/way/93867094) | medium | 52.033209,-0.512808 |
| abac-abbots-salford-lake | [Abbots Salford Lake](https://www.openstreetmap.org/way/227426345) | high | 52.140821,-1.898674 |
| abac-bradley-green | [Bradley Green](https://www.openstreetmap.org/relation/7456433) | high | 52.239327,-2.028584 |
| abac-wood-bevington | [Wood Bevington](https://www.openstreetmap.org/way/227441687) | high | 52.180095,-1.926858 |
| afl-sabre-lake-calne | [Sabre Lake](https://www.openstreetmap.org/way/176985191) | high | 51.428521,-1.967278 |
| aoaa-marlborough-pool | [Marlborough Pool](https://www.openstreetmap.org/way/61940979) | high | 51.788849,-1.344936 |
| arrow-valley-lake | [Arrow Valley Lake](https://www.openstreetmap.org/relation/2976019) | high | 52.304737,-1.912252 |
| ashford-as-singleton-lake | [Singleton Lake](https://www.openstreetmap.org/relation/21244073) | high | 51.143453,0.845282 |
| avac-coatenhill-east-allen | [Coatenhill Reservoir](https://www.openstreetmap.org/way/153252681) | high | 54.827316,-2.240824 |
| barnwell-country-park | [North Lake](https://www.openstreetmap.org/way/55167115) | high | 52.475665,-0.476354 |
| barrow-aa-poaka-beck-reservoir | [Poaka Beck Reservoir](https://www.openstreetmap.org/way/263895422) | high | 54.195174,-3.161975 |
| bcc-brookvale-park | [Brookvale Park Lake](https://www.openstreetmap.org/way/8114771) | high | 52.518859,-1.865208 |
| bcc-lifford-reservoir | [Lifford Reservoir](https://www.openstreetmap.org/way/25787029) | high | 52.416777,-1.916072 |
| bcc-shard-end-lake | [Shard End Lake](https://www.openstreetmap.org/way/22951371) | high | 52.492309,-1.771501 |
| bdaa-grimsbury-reservoir-banbury | [Grimsbury Reservoir](https://www.openstreetmap.org/way/121084383) | high | 52.075755,-1.331208 |
| bdaa-oxford-canal-banbury | [Oxford Canal](https://www.openstreetmap.org/way/1077052924) | high | 52.064009,-1.334096 |
| bdas-deardens-carp-fishery-bury | [Deardens Lodge](https://www.openstreetmap.org/way/4787914) | medium | 53.589455,-2.314212 |
| bdas-elton-reservoir-bury | [Elton Reservoir](https://www.openstreetmap.org/way/4787917) | high | 53.580372,-2.319723 |
| bdas-scarletts-lake | [Scarletts Lake](https://www.openstreetmap.org/way/364986285) | high | 51.141176,0.059837 |
| blagdon-lake-trout-fishery | [Blagdon Lake](https://www.openstreetmap.org/way/3511310) | high | 51.333765,-2.696685 |
| blithfield-anglers | [Blithfield Reservoir](https://www.openstreetmap.org/way/4434017) | high | 52.814034,-1.913421 |
| bmac-lymm-dam | [Lymm Dam](https://www.openstreetmap.org/way/31877349) | high | 53.376222,-2.481760 |
| bpas-calf-heath-reservoir | [Calf Heath Reservoir](https://www.openstreetmap.org/way/54109469) | high | 52.688370,-2.107186 |
| bristol-harbour-council | [Feeder Canal](https://www.openstreetmap.org/way/42683989) | high | 51.450918,-2.564924 |
| brooms-cross-fishery-thornton | [Brooms Cross Fishery](https://www.openstreetmap.org/way/978867143) | high | 53.510050,-2.997954 |
| caa-broads-green | [Broads Green](https://www.openstreetmap.org/way/142214837) | high | 51.781345,0.443506 |
| caa-tufnell-micklem | [Micklem Mere](https://www.openstreetmap.org/way/890987798) | high | 51.784353,0.442063 |
| caa-ulting-meres | [Wick Mere](https://www.openstreetmap.org/way/157398207) | high | 51.750990,0.602038 |
| calpac-manor-pond-cobham | [Manor Pond](https://www.openstreetmap.org/way/203292346) | high | 51.336483,-0.429781 |
| calpac-stew-pond-epsom | [Stew Ponds](https://www.openstreetmap.org/relation/7166502) | medium | 51.333505,-0.301041 |
| canal-plank-lane-leigh-ldaa | [Leeds and Liverpool Canal (Leigh Branch)](https://www.openstreetmap.org/way/234891367) | medium | 53.492406,-2.557116 |
| cas-goodwins-pool-congleton | [Goodwin's Pool](https://www.openstreetmap.org/node/8442994426) | high | 53.170480,-2.255475 |
| cdaa-stonar-lake | [Stonar Lake](https://www.openstreetmap.org/way/134161101) | high | 51.282434,1.348117 |
| chichester-das-quarry-lane | [Churchyard Lake](https://www.openstreetmap.org/relation/4026847) | high | 50.829258,-0.763030 |
| chichester-lakeside-fishing | [Nunnery Lake](https://www.openstreetmap.org/way/24743956) | medium | 50.823104,-0.766587 |
| clapham-common-ponds | [Eagle Pond](https://www.openstreetmap.org/relation/536160) | high | 51.456036,-0.145224 |
| coate-water-swindon | [Coate Water](https://www.openstreetmap.org/relation/1949569) | high | 51.536963,-1.745784 |
| cogra-moss-trout-fishery | [Cogra Moss](https://www.openstreetmap.org/relation/7692071) | high | 54.563054,-3.400334 |
| colne-water-angling-club | [Laneshaw Reservoir](https://www.openstreetmap.org/way/4685604) | medium | 53.869753,-2.082120 |
| coopers-lake-derby | [Cooper's Lake](https://www.openstreetmap.org/relation/1555592) | high | 52.850209,-1.403137 |
| cranbrook-dac-white-kemp-sewer | [White Kemp Sewer](https://www.openstreetmap.org/way/902082239) | high | 50.987765,0.816678 |
| crawley-as-ballast-hole | [Ballast Hole](https://www.openstreetmap.org/way/20045178) | high | 51.132898,-0.159982 |
| crt-ww-caldon-canal | [Caldon Canal](https://www.openstreetmap.org/way/221405139) | high | 53.015288,-2.181191 |
| crt-ww-coventry-canal-staffordshire | [Coventry Canal](https://www.openstreetmap.org/way/4494376) | high | 52.628938,-1.678871 |
| crt-ww-coventry-canal-warwickshire | [Coventry Canal](https://www.openstreetmap.org/way/13860703) | high | 52.574143,-1.549213 |
| crt-ww-grand-union-brentford-hayes | [Grand Union Canal](https://www.openstreetmap.org/way/909279346) | high | 51.487275,-0.320613 |
| crt-ww-grand-union-cassiobury | [Grand Union Canal](https://www.openstreetmap.org/way/243575698) | medium | 51.655763,-0.427611 |
| crt-ww-grand-union-leicester-line | [Grand Union Canal (Leicester Line)](https://www.openstreetmap.org/way/4472225) | high | 52.457850,-1.056822 |
| crt-ww-grand-union-yiewsley-denham | [Grand Union Canal](https://www.openstreetmap.org/way/940557333) | high | 51.511562,-0.473662 |
| crt-ww-grantham-canal-nottinghamshire | [Grantham Canal](https://www.openstreetmap.org/way/48781168) | high | 52.884774,-0.994559 |
| crt-ww-hertford-union-canal | [Hertford Union Canal](https://www.openstreetmap.org/way/154817675) | high | 51.533987,-0.038408 |
| crt-ww-macclesfield-canal-kidsgrove | [Macclesfield Canal](https://www.openstreetmap.org/way/26831633) | high | 53.088405,-2.246988 |
| crt-ww-paddington-arm | [Grand Union Canal (Paddington Arm)](https://www.openstreetmap.org/way/24642469) | high | 51.516440,-0.384819 |
| crt-ww-shropshire-union-canal-staffordshire | [Shropshire Union Canal](https://www.openstreetmap.org/way/247866774) | high | 52.675719,-2.178012 |
| crt-ww-staffs-worcs-canal-acton-trussell | [Staffordshire & Worcestershire Canal](https://www.openstreetmap.org/way/195422218) | high | 52.761034,-2.098544 |
| crt-ww-stourbridge-canal | [Stourbridge Canal](https://www.openstreetmap.org/way/73865527) | medium | 52.472906,-2.138024 |
| crt-ww-trent-mersey-canal-staffordshire | [Trent & Mersey Canal](https://www.openstreetmap.org/way/221412733) | high | 53.014632,-2.190468 |
| dandys-ford-fishery-sherfield-english | [Dandy's Ford Fishery](https://www.openstreetmap.org/node/10185479829) | high | 50.994899,-1.580269 |
| danson-park-lake | [Danson Lake](https://www.openstreetmap.org/relation/17096413) | high | 51.452832,0.119240 |
| dmac-heatley-mere-little-mere-lymm | [Heatley Little Mere](https://www.openstreetmap.org/way/897156450) | medium | 53.387236,-2.448963 |
| draycote-water-trout-fishery | [Draycote Water](https://www.openstreetmap.org/way/159073313) | high | 52.325205,-1.325134 |
| edaa-exeter-canal | [Exeter Canal Basin](https://www.openstreetmap.org/way/5746008) | high | 50.714798,-3.527576 |
| egas-hedgecourt-lake-felbridge | [Hedgecourt Lake](https://www.openstreetmap.org/way/24230219) | high | 51.146451,-0.062713 |
| epping-forest-hollow-ponds | [Hollow Pond](https://www.openstreetmap.org/relation/6833795) | high | 51.579828,0.008692 |
| essex-fly-fishers-club | [Lavender Lake](https://www.openstreetmap.org/way/47704646) | high | 51.838673,0.483645 |
| fadas-shawfields-lakes-ash | [Shawfields Lake](https://www.openstreetmap.org/way/32842109) | medium | 51.250274,-0.732501 |
| fan-lodge-morans-moat-wigan-daa | [Fan Lodge Lake](https://www.openstreetmap.org/way/4762722) | medium | 53.510667,-2.566901 |
| farmoor-fishery | [Farmoor Reservoir](https://www.openstreetmap.org/relation/1332424) | medium | 51.752123,-1.355889 |
| fdas-caldon-canal | [Caldon Canal](https://www.openstreetmap.org/way/239569320) | high | 53.064881,-2.119872 |
| fdas-dilhorne-pools | [Dilhorne Pool](https://www.openstreetmap.org/way/110022989) | medium | 52.990537,-2.045836 |
| fdas-heron-lawn-pools-consall | [Heron Pool](https://www.openstreetmap.org/way/218597993) | high | 53.031974,-2.008416 |
| fdas-knypersley-reservoir | [Knypersley Pool](https://www.openstreetmap.org/way/97474465) | medium | 53.095591,-2.163733 |
| fdas-trent-mersey-canal | [Trent & Mersey Canal](https://www.openstreetmap.org/way/221412733) | high | 53.014632,-2.190468 |
| fishers-green-hooks-marsh-seventy-acre | [Hooks Marsh Lake](https://www.openstreetmap.org/relation/4027750) | high | 51.703209,-0.014516 |
| furness-fa-coarse-section | [Ormsgill Reservoir](https://www.openstreetmap.org/relation/1629232) | high | 54.126069,-3.233471 |
| gas-winkworth-rowes-flashe | [Rowe's Flashe](https://www.openstreetmap.org/way/24987810) | medium | 51.161288,-0.578158 |
| gpac-goldsworth-park-lake-woking | [Goldsworth Park Lake](https://www.openstreetmap.org/relation/17052078) | high | 51.321626,-0.591608 |
| great-dunmow-doctors-pond | [Doctor's Pond](https://www.openstreetmap.org/way/48076432) | medium | 51.874525,0.362070 |
| guildford-as-brittens-pond-worplesdon | [Brittens Pond](https://www.openstreetmap.org/way/62177496) | high | 51.268430,-0.581932 |
| hampstead-heath-ponds | [Model Boating Pond](https://www.openstreetmap.org/way/4258273) | medium | 51.564700,-0.157937 |
| hassocks-as-hickstead-lane | [Badgers Wood Lake](https://www.openstreetmap.org/relation/21167180) | high | 50.966704,-0.205157 |
| hbdfaa-buckshole-reservoir | [Buckshole Reservoir](https://www.openstreetmap.org/way/26779678) | high | 50.870001,0.564980 |
| hbdfaa-harmers-pond | [Harmer's Reservoirs](https://www.openstreetmap.org/relation/17818597) | medium | 50.865800,0.566360 |
| hbdfaa-wishing-tree-reservoir | [Wishing Tree Reservoir](https://www.openstreetmap.org/way/26843900) | high | 50.867477,0.529220 |
| highbridge-aa-stillwaters | [Newtown Lake](https://www.openstreetmap.org/way/39771998) | high | 51.222683,-2.979033 |
| hollowell-reservoir | [Hollowell Reservoir](https://www.openstreetmap.org/way/53841646) | high | 52.350277,-0.991892 |
| houghtons-lodge-newtown-wigan-daa | [Houghton’s Lodge](https://www.openstreetmap.org/way/32259037) | high | 53.554467,-2.665475 |
| iwsaa-hopton-pools | [Hopton Pools](https://www.openstreetmap.org/way/98247331) | high | 52.830105,-2.071519 |
| john-o-gaunts-fishery | [John O Gaunt's Fishery](https://www.openstreetmap.org/way/794363308) | medium | 51.086349,-1.502264 |
| kdaa-silver-end-pits | [Silver End Back Pit](https://www.openstreetmap.org/way/55493470) | medium | 51.840588,0.633503 |
| kfac-bridgnorth-stillwaters | [Dudmaston Big Pool](https://www.openstreetmap.org/way/236317216) | high | 52.496364,-2.378782 |
| kwca-westbere-lake | [Westbere Lake](https://www.openstreetmap.org/relation/2655777) | high | 51.302144,1.144090 |
| laa-grand-union-canal-rowington | [Grand Union Canal](https://www.openstreetmap.org/way/6123504) | high | 52.319385,-1.704089 |
| laa-napton-reservoir | [Napton Reservoir](https://www.openstreetmap.org/way/71445238) | high | 52.263144,-1.317385 |
| laa-ryton-pool | [Ryton Pool](https://www.openstreetmap.org/relation/3516446) | high | 52.352133,-1.450251 |
| ladywood-lakes | [Ladywood Lakes](https://www.openstreetmap.org/way/171694401) | high | 53.672790,-1.672108 |
| langold-country-park-lake | [Langold Lake](https://www.openstreetmap.org/way/56315714) | high | 53.370563,-1.133613 |
| lbac-tiddenfoot-lake | [Tiddenfoot Lake](https://www.openstreetmap.org/way/30710828) | high | 51.905193,-0.671480 |
| ldaa-liverpool-leeds-liverpool-canal | [Leeds and Liverpool Canal](https://www.openstreetmap.org/way/234758220) | high | 53.517314,-2.947400 |
| ldaa-pennington-flash-leigh | [Pennington Flash](https://www.openstreetmap.org/way/4762710) | high | 53.486626,-2.548444 |
| levas-erewash-canal | [Erewash Canal](https://www.openstreetmap.org/way/50773936) | high | 52.899208,-1.275021 |
| lonsdale-ac-bailrigg-lake-lancaster | [Bailrigg Lake](https://www.openstreetmap.org/relation/9898894) | high | 54.020341,-2.780852 |
| market-bosworth-country-park-bow-pool | [Bow Pool](https://www.openstreetmap.org/relation/7965982) | high | 52.621789,-1.393996 |
| marlow-ac-spade-oak-little-marlow | [Spade Oak Lake](https://www.openstreetmap.org/relation/6649861) | medium | 51.580260,-0.731069 |
| mdaa-kennet-avon-canal | [Kennet and Avon Canal](https://www.openstreetmap.org/way/257336925) | high | 51.348080,-1.767881 |
| milking-brook-pool | [Milking Brook Pool](https://www.openstreetmap.org/way/121899461) | high | 52.696315,-2.000475 |
| mkaa-grand-union-canal-milton-keynes | [Grand Union Canal](https://www.openstreetmap.org/way/143720542) | medium | 52.061908,-0.792059 |
| naa-beeston-canal | [Beeston Canal](https://www.openstreetmap.org/way/48295514) | medium | 52.939030,-1.178628 |
| naa-oldmoor-pond | [Oldmoor Pond](https://www.openstreetmap.org/relation/7385686) | high | 52.971172,-1.257160 |
| nas-hurleston-reservoir-nantwich | [Hurleston Reservoir](https://www.openstreetmap.org/way/6631173) | high | 53.094530,-2.565070 |
| northwich-aa-petty-pool | [Petty Pool](https://www.openstreetmap.org/way/21840472) | high | 53.226387,-2.572644 |
| norton-fishery | [Norton Fishery](https://www.openstreetmap.org/way/892395452) | medium | 51.661691,0.153617 |
| nt-loweswater | [Loweswater](https://www.openstreetmap.org/way/4580532) | medium | 54.583143,-3.356083 |
| oak-spring-lake | [Oak Spring Lake](https://www.openstreetmap.org/way/94413105) | high | 51.289391,0.551304 |
| old-quarry-betchworth | [The Old Quarry Fisheries](https://www.openstreetmap.org/node/297519936) | medium | 51.243298,-0.281741 |
| pac-lancaster-canal | [Lancaster Canal](https://www.openstreetmap.org/way/4629236) | medium | 53.766258,-2.719791 |
| patshull-park-great-lake | [The Great Pool](https://www.openstreetmap.org/relation/1812577) | medium | 52.596663,-2.294189 |
| pitsford-water-trout-fishery | [Pitsford Water](https://www.openstreetmap.org/way/4761379) | high | 52.322155,-0.869645 |
| rfa-royal-military-canal | [Royal Military Canal](https://www.openstreetmap.org/way/4446009) | high | 51.034647,0.793382 |
| rother-ac-cooks-pond-milland | [Cook's Pond](https://www.openstreetmap.org/way/4486718) | high | 51.029835,-0.816094 |
| rother-ac-new-pond-midhurst | [New Pond](https://www.openstreetmap.org/way/134458576) | high | 50.979772,-0.751511 |
| rutland-water-trout-fishery | [Rutland Water](https://www.openstreetmap.org/relation/4027582) | high | 52.654419,-0.655500 |
| sdac-leominstead-lake | [Leominstead Lake](https://www.openstreetmap.org/way/948265409) | high | 50.883304,-1.600436 |
| seaford-ac-piddinghoe | [Piddinghoe Pond](https://www.openstreetmap.org/way/44596294) | medium | 50.807710,0.041843 |
| shcac-hydneye-lake | [Hydneye Lake](https://www.openstreetmap.org/relation/4028176) | high | 50.803409,0.290206 |
| smbc-swan-pool | [Swan Pool](https://www.openstreetmap.org/relation/17770134) | medium | 52.525763,-1.965658 |
| stowe-ac-oxford-water-stowe | [Oxford Water](https://www.openstreetmap.org/way/114158707) | high | 52.026236,-1.029196 |
| stowe-pool-lichfield | [Stowe Pool](https://www.openstreetmap.org/way/173185240) | high | 52.687776,-1.823818 |
| tdac-grand-western-canal | [Grand Western Canal](https://www.openstreetmap.org/way/5406108) | high | 50.901413,-3.476450 |
| thatcham-aa-lower-way-lakes | [Jubilee Lake](https://www.openstreetmap.org/way/28140635) | medium | 51.398486,-1.268806 |
| thorney-weir-iver | [Thorney Weir Fishing Club Lake](https://www.openstreetmap.org/relation/12256077) | medium | 51.512872,-0.486558 |
| tilgate-park-fisheries | [Tilgate Lake](https://www.openstreetmap.org/relation/2905872) | high | 51.095136,-0.174726 |
| timsbury-fishery-test | [Timsbury Lake](https://www.openstreetmap.org/relation/12165248) | medium | 51.015692,-1.492503 |
| tonbridge-dafps-haysden | [Barden Lake](https://www.openstreetmap.org/relation/17828538) | high | 51.193271,0.252449 |
| turnford-consortium-pits | [Railway Pit](https://www.openstreetmap.org/way/4234396) | high | 51.725577,-0.017165 |
| tyne-anglers-alliance-waters | [Killingworth Lake](https://www.openstreetmap.org/relation/16301949) | high | 55.032987,-1.574017 |
| uracs-batchworth-lake | [Batchworth Lake](https://www.openstreetmap.org/relation/2896890) | high | 51.635003,-0.474318 |
| uracs-knightscote-pond | [Knightscote Pond](https://www.openstreetmap.org/way/1332868980) | high | 51.598310,-0.472020 |
| waa-ackers-pit-stockton-heath | [Ackers Pit](https://www.openstreetmap.org/way/23215102) | high | 53.373589,-2.569533 |
| waa-appleton-reservoir | [Appleton Reservoir](https://www.openstreetmap.org/way/791219916) | high | 53.353585,-2.600138 |
| waa-grey-mist-mere-warrington | [Grey Mist Mere](https://www.openstreetmap.org/way/22778907) | high | 53.395455,-2.541778 |
| waa-phoenix-park-lake-runcorn | [Phoenix Park Lake](https://www.openstreetmap.org/way/28542323) | high | 53.338966,-2.683409 |
| waa-statham-pool-lymm | [Statham Pool](https://www.openstreetmap.org/way/483384022) | high | 53.387030,-2.495799 |
| waa-worthington-lakes-standish | [Worthington Reservoir](https://www.openstreetmap.org/way/4762687) | high | 53.589755,-2.633210 |
| wantsum-marshside-fishery | [Scroggins Lake](https://www.openstreetmap.org/relation/12219395) | high | 51.355423,1.200442 |
| wdac-stillwaters | [Hatch Pond](https://www.openstreetmap.org/way/47189426) | high | 50.744937,-1.980875 |
| wem-angling-club | [Hawk Lake](https://www.openstreetmap.org/way/154638749) | high | 52.867807,-2.634452 |
| wharf-caravan-park-fisheries | [New Pool](https://www.openstreetmap.org/way/83209889) | high | 52.287950,-2.278641 |
| wigan-daa-scot-lane-new-pond-wigan | [Scot Lane New Pond](https://www.openstreetmap.org/relation/12716762) | high | 53.553348,-2.663605 |
| wilden-pool-fisheries | [Wilden Pool](https://www.openstreetmap.org/relation/7388300) | high | 52.354340,-2.261721 |
| winterley-pool-fishery | [Winterley Pool](https://www.openstreetmap.org/relation/18646895) | medium | 53.110038,-2.376027 |

## Rows excluded from wordpress-import-full.csv and why

309 rows still have no latitude/longitude after the OSM overlay, so they are in `import-no-coords.csv` instead. The GD core import doc lists `post_latitude`/`post_longitude` as mandatory location fields (https://wpgeodirectory.com/docs/core-export/). With the OpenStreetMap provider there is no Google geocoding to fill them. Coordinates were not invented. Every one of these rows also has a blank `zip`, because the coordinates are postcode centroids and no official postcode was found.

To publish them later: set the pin by hand in wp-admin from the club's official directions, or add an official postcode to the master file and re-run.

| venue_id | title | county | venue_type | OSM matcher result |
|---|---|---|---|---|
| aac-brogborough-lagoon | Brogborough Lagoon (Ampthill AC) | Bedfordshire | club_water | no OSM water feature named like 'Brogborough Lagoon' within range of Brogborough |
| aac-marston-pit | Marston Pit (Ampthill AC) | Bedfordshire | club_water | no OSM water feature named like 'Marston Pit' within range of Marston Moretaine |
| aac-millbrook-lake | Millbrook Lake (Ampthill AC) | Bedfordshire | club_water | no OSM water feature named like 'Millbrook Lake' within range of Millbrook |
| ampthill-ac-ampthill-reservoir | Ampthill Reservoir 'The Ressy' (Ampthill AC) | Bedfordshire | club_water | no OSM water feature named like 'Ampthill Reservoir', "Ampthill Reservoir 'The Ressy'" within range of Ampthill |
| harrold-odell-country-park | Harrold-Odell Country Park lakes (Bedford Borough Council) | Bedfordshire | council_water | no OSM water feature named like 'Harrold-Odell Country Park lakes' within range of Harrold |
| lgcaa-poppy-hill | Poppy Hill Lakes / Henlow Grange (LGCAA) | Bedfordshire | club_water | no OSM water feature named like 'Poppy Hill Lake', 'Jubilee Lake', 'Poppy Hill Lakes / Henlow Grange' within range of Henlow |
| priory-country-park-bedford | Priory Country Park lakes (Bedford Borough Council) | Bedfordshire | council_water | no OSM water feature named like 'Priory Country Park lakes' within range of Bedford |
| sdaa-airman-lake | The Airman Lake (Shefford & District AA) | Bedfordshire | club_water | no OSM water feature named like 'The Airman', 'The Airman Lake' within range of Shefford |
| sdaa-broom-lake | Broom Lake (Shefford & District AA) | Bedfordshire | club_water | no OSM water feature named like 'Broom Lake' within range of Broom |
| sdaa-stanford-pit | Stanford Pit (Shefford & District AA) | Bedfordshire | club_water | no OSM water feature named like 'Stanford Pit' within range of Stanford |
| sdaa-willington-lake | Willington Lake (Shefford & District AA) | Bedfordshire | club_water | no OSM water feature named like 'Willington Lake' within range of Willington |
| toddington-fishery | Toddington Fishery | Bedfordshire | commercial_fishery | no OSM water feature named like 'Toddington Fishery ponds', 'Toddington Fishery' within range of Toddington |
| wdnac-great-ouse-chellington | River Great Ouse, Chellington (Wellingborough & DNAC) | Bedfordshire | river_stretch | 'River Great Ouse': 28 OSM features 10.6 km apart - ambiguous |
| swallowfield-fc-decoy-pond | Swallowfield Decoy Pond (Swallowfield Fishing Club) | Berkshire | club_water | no OSM water feature named like 'Decoy Pond', 'Swallowfield Decoy Pond' within range of Swallowfield; address rule: 0 fishing features alongside 'Church Road' |
| thatcham-aa-bucklebury-ponds | Bucklebury Ponds (Thatcham AA) | Berkshire | club_water | no OSM water feature named like 'Bucklebury Ponds' within range of Bucklebury |
| eastville-park-lake-bristol | Eastville Park Lake (Bristol City Council) | Bristol | council_water | no OSM water feature named like 'Eastville Park Lake' within range of Eastville, Bristol |
| linford-fisheries-great-linford | Linford Fisheries (Great Linford Lakes) | Buckinghamshire | commercial_fishery | no OSM water feature named like 'Arboretum', 'Pines', 'Poplar', 'Linford Fisheries' within range of Great Linford |
| marlow-ac-holloway-pond-beaconsfield | Holloway Pond (Marlow AC) | Buckinghamshire | club_water | no OSM water feature named like 'Holloway Pond' within range of Beaconsfield |
| marlow-ac-westhorpe-ski-lake-marlow | Westhorpe Lake and Ski Lake (Marlow AC) | Buckinghamshire | club_water | no OSM water feature named like 'Westhorpe Lake', 'Roach Pit', 'Marlow Ski Lake', 'Westhorpe Lake and Ski Lake', 'Ski Lake' within range of Marlow |
| three-island-lake-stewkley | Three Island Lake (Mount Pleasant Farm) | Buckinghamshire | club_water | no OSM water feature named like 'Three Island Lake' within range of Stewkley |
| uracs-river-colne-denham | River Colne, Denham (Uxbridge Rovers A&CS) | Buckinghamshire | river_stretch | no OSM water feature named like 'Central Gravels', 'incl. weir pool and River Frays', 'Upstream section', 'River Colne' within range of Denham |
| vauxhall-ac-woburn-sands | Woburn Sands Lake (Vauxhall AC) | Buckinghamshire | club_water | no OSM water feature named like 'Woburn Sands Lake' within range of Woburn Sands |
| waterside-fishery-chesham | Waterside Fishery | Buckinghamshire | commercial_fishery | no OSM water feature named like 'Heron Lake', 'Kingfisher Lake', 'Waterside Fishery' within range of Chesham |
| abbey-lake-huntingdon | Abbey Lake (Premium Carp Fishing) | Cambridgeshire | commercial_fishery | no OSM water feature named like 'Abbey Lake' within range of Huntingdon |
| cfpas-river-cam | River Cam, Cambridge to Clayhithe (Cambridge FPAS) | Cambridgeshire | river_stretch | 'River Cam': 3 OSM features 3.4 km apart - ambiguous |
| fenland-fisheries-earith | Fenland Fisheries | Cambridgeshire | commercial_fishery | no OSM water feature named like 'Willow Lake', 'Vermuyden Lake', 'Fenland Fisheries' within range of Earith |
| hinchingbrooke-country-park-main-lake | Hinchingbrooke Country Park Main Lake (Brampton AS) | Cambridgeshire | club_water | no OSM water feature named like 'Hinchingbrooke Main Lake', 'Hinchingbrooke Country Park Main Lake' within range of Huntingdon |
| obas-river-great-ouse | River Great Ouse, Offord (Offord & Buckden AS) | Cambridgeshire | river_stretch | match 'River Great Ouse' failed county check: nearest postcode PE19 6YD is in Bedford (Bedfordshire), not Cambridgeshire |
| rookery-waters | Rookery Waters | Cambridgeshire | commercial_fishery | no OSM water feature named like 'Rook Lake', 'Jay Lake', 'Magpie Lake', 'Crow Lake', 'Raven Lake', 'Jackdaw Lake', 'Nutcracker Lake', 'Rookery Waters' within range of Huntingdon |
| adac-boothsmere-knutsford | Boothsmere (Altrincham & DAC) | Cheshire | club_water | no OSM water feature named like 'Boothsmere' within range of Knutsford |
| adac-double-woods-pool-mere | Double Woods Pool (Altrincham & DAC) | Cheshire | club_water | no OSM water feature named like 'Double Woods Pool' within range of Mere |
| adac-mobberley-pool | Mobberley Pool (Altrincham & DAC) | Cheshire | club_water | no OSM water feature named like 'Mobberley Pool' within range of Mobberley |
| adac-shepherds-pool-lymm | Shepherds Pool (Altrincham & DAC) | Cheshire | club_water | no OSM water feature named like 'Shepherds Pool' within range of Lymm |
| bafac-anderton-cisterns | Anderton Cisterns (Barnton & Frodsham AC) | Cheshire | club_water | no OSM water feature named like 'Top Cistern', 'Middle Cistern', 'Junior Cistern', 'Anderton Cisterns' within range of Anderton |
| bafac-edens-pool-preston-on-the-hill | Eden's Pool (Barnton & Frodsham AC) | Cheshire | club_water | no OSM water feature named like "Eden's Pool" within range of Preston on the Hill |
| bafac-heesoms-pool-stretton | Heesom's Pool (Barnton & Frodsham AC) | Cheshire | club_water | no OSM water feature named like "Heesom's Pool" within range of Stretton |
| bollin-birkin-flyfishers | Bollin & Birkin Flyfishers | Cheshire | river_stretch | 'River Bollin': 12 OSM features 5.3 km apart - ambiguous |
| dmac-fingerpost-pool-knutsford | Fingerpost Pool (Dunham Massey AC) | Cheshire | club_water | no OSM water feature named like 'Fingerpost Pool' within range of Knutsford |
| eyres-pit-northwich-aa | Eyres Pit (Northwich AA) | Cheshire | club_water | no OSM water feature named like 'Eyres Pit' within range of Wincham |
| middlewich-ja-river-dane | River Dane – Byley (Middlewich Joint Anglers) | Cheshire | river_stretch | no OSM water feature named like 'River Dane – upper and lower Byley bridge stretches', 'Byley' within range of Middlewich |
| mja-tetton-lake-middlewich | Tetton Lake (Middlewich Joint Anglers) | Cheshire | club_water | no OSM water feature named like 'Tetton Lake' within range of Middlewich |
| old-hough-coarse-fishery-warmingham | The Old Hough Coarse Fishery | Cheshire | commercial_fishery | no OSM water feature named like 'Boulders', 'Goose', 'Lucky Dip', 'Prospect', 'West Sooty', 'The Old Hough Coarse Fishery' within range of Warmingham |
| psac-benty-heath-lane-ponds-willaston | Benty Heath Lane Ponds (Port Sunlight AC) | Cheshire | club_water | no OSM water feature named like 'Clover Pond', 'May and June Pond', 'Bream Pond', 'Benty Heath Lane Ponds' within range of Willaston |
| tdac-farm-pond-clotton | Farm Pond, Clotton (Tarporley & DAC) | Cheshire | club_water | no OSM water feature named like 'Farm Pond' within range of Clotton; address rule: 0 fishing features alongside 'Corkscrew Lane' |
| tdac-kelsall-pit | Kelsall Pit (Tarporley & DAC) | Cheshire | club_water | no OSM water feature named like 'Kelsall Pit' within range of Kelsall; address rule: 0 fishing features alongside 'Common Lane' |
| tdac-little-budworth-mill-pool | Little Budworth Mill Pool (Tarporley & DAC) | Cheshire | club_water | no OSM water feature named like 'Little Budworth Mill Pool' within range of Little Budworth |
| waa-high-legh-fisheries | High Legh Fisheries (Warrington AA) | Cheshire | club_water | no OSM water feature named like 'Figure of 8 Pond', 'Horseshoe Pit', 'High Legh Fisheries' within range of High Legh |
| waa-moore-quarry | Moore Quarry (Warrington AA) | Cheshire | club_water | no OSM water feature named like 'Moore Quarry' within range of Moore |
| waa-river-dane-holmes-chapel | River Dane – Holmes Chapel (Warrington AA) | Cheshire | river_stretch | no OSM water feature named like 'River Dane – Holmes Chapel', 'Holmes Chapel' within range of Holmes Chapel |
| waa-river-gowy | River Gowy (Warrington AA) | Cheshire | river_stretch | no OSM water feature named like 'River Gowy' within range of Chester |
| waa-river-mersey | River Mersey (Warrington AA) | Cheshire | river_stretch | 'River Mersey': 4 OSM features 2.1 km apart - ambiguous |
| waa-rixton-clay-pits | Rixton Clay Pits (Warrington AA) | Cheshire | club_water | no OSM water feature named like 'Rixton Clay Pits' within range of Rixton |
| waa-sandiway-lakes-winsford | Sandiway Lakes (Warrington AA) | Cheshire | club_water | no OSM water feature named like 'Big Sandiway', 'Small Sandiway', 'Sandiway Lakes' within range of Winsford |
| waa-wide-hole-higher-poynton | Wide Hole, Higher Poynton (Warrington AA) | Cheshire | club_water | no OSM water feature named like 'Wide Hole' within range of Higher Poynton |
| wdaa-handforth-waters | Mill Dam Reservoir & Handforth Pools (Wilmslow & DAA) | Cheshire | club_water | 'Mill Dam Reservoir': 2 OSM features 20.2 km apart - ambiguous; address rule: 0 fishing features alongside 'Dean Road' |
| bcaa-bude-canal | Bude Canal – Sea Lock to A39 (Bude Canal AA) | Cornwall | river_stretch | canal 'bude main canal': nearest_town 'Bude' could not be geocoded inside Cornwall (a place of that name is in Cornwall (unmapped) - check the county in the data) |
| ldac-river-fowey | River Fowey (Liskeard & DAC) | Cornwall | river_stretch | nearest_town 'Liskeard' could not be geocoded inside Cornwall (a place of that name is in Cornwall (unmapped) - check the county in the data) |
| ldac-river-lynher | River Lynher (Liskeard & DAC) | Cornwall | river_stretch | nearest_town 'Callington' could not be geocoded inside Cornwall (a place of that name is in Cornwall (unmapped) - check the county in the data) |
| roche-ac-waters | Roche Angling Club Waters | Cornwall | club_water | nearest_town 'Roche, St Austell' could not be geocoded inside Cornwall |
| kaa-river-derwent | River Derwent, Keswick (Keswick Anglers Association) | Cumbria | river_stretch | no OSM water feature named like 'River Derwent – KAA water', 'River Derwent' within range of Keswick |
| kaa-river-greta | River Greta, Keswick (Keswick Anglers Association) | Cumbria | river_stretch | no OSM water feature named like 'River Greta – KAA water', 'River Greta' within range of Keswick |
| barlow-country-club | Barlow Country Club | Derbyshire | commercial_fishery | no OSM water feature named like 'Coarse ponds', 'Match lakes', 'Barlow Country Club' within range of Barlow |
| edaa-river-culm | River Culm – Killerton (Exeter & DAA) | Devon | river_stretch | no OSM water feature named like 'River Culm – Ellerhayes Bridge to Paddleford Pool bridge', 'Killerton' within range of Exeter |
| edaa-stillwaters | Exeter & District Angling Association - Stillwaters | Devon | club_water | no OSM water feature named like 'Abbrook Pond', 'Harpers Ponds', 'Feneck Ponds', 'Exeter & District Angling Association - Stillwaters', 'Exeter', 'District Angling Association - Stillwaters' within range of Exeter |
| rdaa-dorset-stour-throop | Dorset Stour – Throop Fisheries (Ringwood & DAA) | Dorset | river_stretch | no OSM water feature named like 'Throop Beat 1 – top boundary to New Weir', 'Throop Beat 2 – New Weir to Blackwater Bridge', 'Throop Beat 3 – Blackwater Bridge towards Christchurch', 'Throop Mill pool', 'Havelins & Hanford, Upper Stourpaine', 'Blandford, Bounds Farm, Parley & Manor Farm Hampreston', 'Throop Fisheries' within range of Bournemouth |
| whistley-waters | Whistley Waters | Dorset | commercial_fishery | no OSM water feature named like 'Swan Lake', 'Mallard Lake', 'Coots Lake', 'Kingfisher Lake', 'Whistley Waters' within range of Milton on Stour, Gillingham |
| ysaa-sherborne-castle-lake | Sherborne Castle Lake (Yeovil & Sherborne AA) | Dorset | club_water | no OSM water feature named like 'Sherborne Castle Lake' within range of Sherborne |
| aycliffe-ac-pond | Aycliffe Angling Club pond | Durham | club_water | no OSM water feature named like 'Aycliffe Pond', 'Aycliffe Angling Club pond' within range of Newton Aycliffe |
| ferryhill-dac-ponds | Ferryhill & District AC - Mainsforth Pond & The Tilery | Durham | club_water | no OSM water feature named like 'Mainsforth Pond', 'The Tilery', 'Ferryhill & District AC - Mainsforth Pond & The Tilery', 'Ferryhill', 'District AC - Mainsforth Pond' within range of Ferryhill |
| langley-park-aa-ponds | Langley Park AA - Edmondsley & Tursdale Ponds | Durham | club_water | no OSM water feature named like 'Edmondsley Pond', 'Tursdale Pond', 'Langley Park AA - Edmondsley & Tursdale Ponds', 'Langley Park AA - Edmondsley', 'Tursdale Ponds' within range of Durham |
| stanley-dac-greencroft-pond | Greencroft Pond (Stanley & District Angling Club) | Durham | club_water | no OSM water feature named like 'Greencroft Pond' within range of Stanley |
| wheatley-hill-ac-lakes | Wheatley Hill Angling Club - The Hilly & Olly's Pond | Durham | club_water | no OSM water feature named like 'The Hilly', 'Large Lake', "Olly's Pond", "Wheatley Hill Angling Club - The Hilly & Olly's Pond", 'Wheatley Hill Angling Club - The Hilly' within range of Wheatley Hill |
| hdaa-aire-calder-canal | Aire & Calder Navigation – Goole to Great Heck (Hull & DAA) | East Riding of Yorkshire | river_stretch | nearest_town 'Goole' could not be geocoded inside East Riding of Yorkshire (a place of that name is in East Riding of Yorkshire (unmapped) - check the county in the data) |
| hdaa-river-derwent | River Derwent – Sutton, Stamford Bridge, Gunby & Wressle (Hull & DAA) | East Riding of Yorkshire | river_stretch | nearest_town 'Sutton upon Derwent' could not be geocoded inside East Riding of Yorkshire (a place of that name is in East Riding of Yorkshire (unmapped) - check the county in the data) |
| cdaa-danesfield-wood | Danesfield Wood (Crowborough & DAA) | East Sussex | club_water | no OSM water feature named like 'Danesfield Wood' within range of Waldron |
| cdaa-mill-house-farm | Mill House Farm (Crowborough & DAA) | East Sussex | club_water | no OSM water feature named like 'Mill House Farm' within range of Uckfield |
| cdaa-nordens-green-farm | Nordens Green Farm (Crowborough & DAA) | East Sussex | club_water | no OSM water feature named like 'Nordens Green Farm' within range of High Hurstwood |
| cdaa-oast-farm | Oast Farm (Crowborough & DAA) | East Sussex | club_water | no OSM water feature named like 'Oast Farm' within range of Buxted |
| cdaa-wirgol | Wirgol Ponds (Crowborough & DAA) | East Sussex | club_water | no OSM water feature named like 'Wirgol I', 'Wirgol II', 'Wirgol Ponds' within range of Hadlow Down |
| crowborough-daa-eridge-stream | Eridge Stream (Crowborough & DAA) | East Sussex | river_stretch | no OSM water feature named like 'Eridge Stream' within range of Crowborough |
| hbdfaa-broomham-ponds | Broomham Ponds (Hastings & Bexhill DFAA) | East Sussex | club_water | no OSM water feature named like 'Broomham Ponds' within range of Catsfield |
| hbdfaa-normanhurst-lake | Normanhurst Lake (Hastings & Bexhill DFAA) | East Sussex | club_water | no OSM water feature named like 'Normanhurst Lake' within range of Catsfield |
| hbdfaa-pebsham-lake | Pebsham Lake (Hastings & Bexhill DFAA) | East Sussex | club_water | no OSM water feature named like 'Pebsham Lake' within range of Bexhill-on-Sea |
| oaps-sussex-ouse | Sussex Ouse, Barcombe Mills (Ouse APS) | East Sussex | river_stretch | no OSM water feature named like 'Sussex Ouse – North of Barcombe Mills', 'Sussex Ouse – Barcombe Mills', 'Sussex Ouse – South of Barcombe Mills to Hamsey Cut', 'Bevern Stream', 'Sussex Ouse' within range of Lewes |
| rye-nook-fishery | Rye Nook Fishery | East Sussex | commercial_fishery | no OSM water feature named like 'The Nook', 'Moorhen Lake', 'Little Nook', 'Rye Nook Fishery' within range of Rye Harbour |
| shcac-hailsham-country-park | Hailsham Country Park Lake & Hempstead Pond (SHCAC) | East Sussex | club_water | no OSM water feature named like 'Hailsham Country Park Lake', 'Hempstead Pond', 'Hailsham Country Park Lake & Hempstead Pond' within range of Hailsham |
| shcac-river-cuckmere | River Cuckmere, Shermans Bridge (Southdown & Hydneye CAC) | East Sussex | river_stretch | no OSM water feature named like 'River Cuckmere – Shermans Bridge', 'River Cuckmere' within range of Polegate |
| shcac-wallers-haven | Wallers Haven (Southdown & Hydneye CAC) | East Sussex | river_stretch | no OSM water feature named like 'Wallers Haven – Boreham Street', 'Wallers Haven – Iron Bridge upstream', 'Wallers Haven – Iron Bridge downstream', 'Wallers Haven – Middle Bridge', 'Wallers Haven' within range of Pevensey |
| alresford-aa-alresford-pit | Alresford Pit (Alresford AA) | Essex | club_water | no OSM water feature named like 'Alresford Pit' within range of Alresford |
| alresford-aa-frating-abbey | Frating Abbey Lake (Alresford AA) | Essex | club_water | no OSM water feature named like 'Frating Abbey Lake' within range of Frating |
| bdac-asheldham | Asheldham Fishery (Billericay DAC) | Essex | club_water | no OSM water feature named like 'Asheldham Fishery' within range of Asheldham |
| bdac-bicknacre | Bicknacre (Jackletts Farm) Reservoir (Billericay DAC) | Essex | club_water | no OSM water feature named like 'Bicknacre Reservoir', 'Bicknacre (Jackletts Farm) Reservoir' within range of Bicknacre |
| bdac-grange-farm | Grange Farm Reservoir (Billericay DAC) | Essex | club_water | no OSM water feature named like 'Grange Farm Reservoir' within range of Little Dunmow |
| bdac-hicks-farm | Hicks Farm (Billericay DAC) | Essex | club_water | no OSM water feature named like 'Hicks Farm' within range of West Hanningfield |
| bdac-little-easton-rectory-ponds | Little Easton Rectory Ponds (Billericay DAC) | Essex | club_water | no OSM water feature named like 'Rectory Ponds', 'Little Easton Rectory Ponds' within range of Little Easton |
| bdac-parsonage-farm | Parsonage Farm Reservoir (Billericay DAC) | Essex | club_water | no OSM water feature named like 'Parsonage Farm Reservoir' within range of High Easter |
| bdac-river-pant | River Pant, Shalford & Codham Mill (Billericay & DAC) | Essex | river_stretch | no OSM water feature named like 'River Pant – Shalford', 'River Pant – Codham Mill', 'River Pant' within range of Braintree |
| bdac-southminster-pits | Southminster Pits (Billericay DAC) | Essex | club_water | no OSM water feature named like 'Southminster Pits' within range of Southminster |
| bdac-straits-mill | Straits Mill Lakes (Billericay DAC) | Essex | club_water | no OSM water feature named like 'Straits Mill Lakes' within range of Braintree |
| bdac-windmill-lakes | Windmill Lakes (Billericay DAC) | Essex | club_water | no OSM water feature named like 'Field Lake', 'Swan Lake', 'Windmill Lakes' within range of Mountnessing |
| bdas-kennel-lane | Kennel Lane Lake (Basildon DAS) | Essex | club_water | no OSM water feature named like 'Kennel Lane', 'Kennel Lane Lake' within range of Billericay |
| bdas-moat-fishery | The Moat Fishery (Basildon DAS) | Essex | club_water | no OSM water feature named like 'The Moat', 'The Moat Fishery' within range of Basildon |
| bentley-fishery | Bentley Fishery | Essex | commercial_fishery | no OSM water feature named like 'Bentley Carp Lake', 'Bentley Fishery' within range of Brentwood |
| caa-boreham-mere | Boreham Mere (Chelmsford AA) | Essex | club_water | no OSM water feature named like 'Boreham Mere', "Renee's Pool" within range of Boreham |
| caa-braxted | Braxted Lakes (Chelmsford AA) | Essex | club_water | no OSM water feature named like 'Braxted Back Lake', 'Braxted Front Lake', 'Braxted Reservoir', 'Braxted Lakes' within range of Great Braxted |
| caa-chelmer-navigation | Chelmer & Blackwater Navigation (Chelmsford AA) | Essex | club_water | no OSM water feature named like 'Chelmer & Blackwater Navigation', 'Chelmer', 'Blackwater Navigation' within range of Chelmsford |
| caa-willows | The Willows (Chelmsford AA) | Essex | club_water | no OSM water feature named like 'The Willows' within range of Little Braxted |
| caps-brakes-pits | Brakes Pits (Colchester APS) | Essex | club_water | no OSM water feature named like 'Brakes Long Pit', 'Brakes Round Pit', 'Brakes Pits' within range of Birch |
| caps-chelmer-navigation | Chelmer & Blackwater Navigation (Colchester APS) | Essex | club_water | no OSM water feature named like 'Chelmer & Blackwater Navigation', 'Chelmer', 'Blackwater Navigation' within range of Chelmsford |
| caps-layer-pit | Layer Pit (Colchester APS) | Essex | club_water | no OSM water feature named like 'Layer Pit' within range of Layer de la Haye |
| caps-olivers-lake | Olivers Lake (Colchester APS) | Essex | club_water | no OSM water feature named like 'Olivers Lake' within range of Witham |
| caps-upshers-lake | Upshers Lake (Colchester APS) | Essex | club_water | no OSM water feature named like 'Upshers Lake' within range of Fingringhoe |
| churchwood-fisheries | Churchwood Fisheries | Essex | commercial_fishery | no OSM water feature named like 'Jenkins Lake', 'Churchwood Lake', 'Cat Lake', 'Churchwood Fisheries' within range of Brentwood |
| claverhambury-carp-lakes | Claverhambury Carp Lakes | Essex | commercial_fishery | no OSM water feature named like 'Claverhambury Carp Lakes' within range of Waltham Abbey |
| earls-colne-fishing | Earls Colne Fishing (Earls Colne Reservoir) | Essex | commercial_fishery | no OSM water feature named like 'Earls Colne Reservoir', 'Earls Colne Fishing' within range of Earls Colne |
| foxearth-fisheries | Foxearth Fisheries | Essex | commercial_fishery | no OSM water feature named like 'Specimen Lake', 'Pleasure Lake', 'Traditional Lake', 'Foxearth Fisheries' within range of Foxearth |
| hatfield-forest-lake | Hatfield Forest Lake (National Trust) | Essex | commercial_fishery | no OSM water feature named like 'Hatfield Forest Lake' within range of Takeley |
| hayes-slough-house | Slough House (Hayes Carp Fisheries) | Essex | commercial_fishery | no OSM water feature named like 'Slough House' within range of Bulphan |
| hhac-halstead-reservoir | Halstead Reservoir (Halstead & Hedingham AC) | Essex | club_water | no OSM water feature named like 'Halstead Reservoir' within range of Halstead |
| hhac-mill-pond-great-yeldham | Mill Pond, Great Yeldham (Halstead & Hedingham AC) | Essex | club_water | no OSM water feature named like 'Mill Pond' within range of Great Yeldham |
| kdaa-elm-farm-reservoir | Elm Farm Reservoir (KDAA) | Essex | club_water | no OSM water feature named like 'Elm Farm Reservoir' within range of Feering |
| kdaa-hunts-farm-reservoir | Hunts Farm Reservoir (KDAA) | Essex | club_water | no OSM water feature named like 'Hunts Farm Reservoir' within range of Tollesbury |
| kdaa-layer-marney | Layer Marney Reservoirs (KDAA) | Essex | club_water | no OSM water feature named like 'John Graves Pool', 'Ted Keyes Pool', 'Lou Radford Pool', 'Layer Marney Reservoirs' within range of Layer Marney |
| kdaa-seabrooks-reservoir | Seabrooks Reservoir (KDAA) | Essex | club_water | no OSM water feature named like 'Seabrooks Reservoir' within range of Little Leighs |
| north-benfleet-hall-fishery | North Benfleet Hall Fishery | Essex | commercial_fishery | no OSM water feature named like 'North Benfleet Hall Lake', 'North Benfleet Hall Fishery' within range of North Benfleet |
| parks-ac-priory-park | Priory Park Lake (Parks Angling Club) | Essex | council_water | no OSM water feature named like 'Priory Park Lake' within range of Southend-on-Sea |
| parks-ac-shoebury-park | Shoebury Park Lake (Parks Angling Club) | Essex | council_water | no OSM water feature named like 'Shoebury Park Lake' within range of Shoeburyness |
| rayleigh-ac-waters | Birketts & Wright Lakes (Rayleigh AC) | Essex | club_water | no OSM water feature named like 'Birketts Top Lake', 'Birketts Main Lake', 'Wright Lake', 'Birketts & Wright Lakes', 'Birketts', 'Wright Lakes' within range of Rayleigh |
| rayne-lodge-fishery | Rayne Lodge Fishery | Essex | commercial_fishery | no OSM water feature named like 'Rayne Lodge Fishery' within range of Rayne |
| rlac-river-lee-navigation | River Lee Navigation, Waltham Abbey to Tottenham (River Lea Anglers Club) | Essex | river_stretch | no OSM water feature named like 'River Lee Navigation – Rammey Marsh Lock to Tottenham Marshes', 'River Lee Navigation' within range of Waltham Abbey |
| rochford-ac-biggins-farm | Biggins Farm (Rochford AC) | Essex | club_water | no OSM water feature named like 'Biggins Farm' within range of Stambridge |
| rochford-ac-falklands | Falklands Lake (Rochford AC) | Essex | club_water | no OSM water feature named like 'Falklands', 'Falklands Lake' within range of Hullbridge |
| rochford-ac-lowlands | Lowlands (Rochford AC) | Essex | club_water | no OSM water feature named like 'Lowlands' within range of Hockley |
| afl-shackells-lake | Shackell's Lake (Amalgamated Fisheries) | Gloucestershire | club_water | nearest_town 'Lower Hamswell (near Bath)' could not be geocoded inside Gloucestershire |
| crt-ww-limehouse-cut | Limehouse Cut (CRT Waterway Wanderers) | Greater London | canal_crt | canal row with no canal name and no street |
| crt-ww-regents-canal | Regent's Canal (CRT Waterway Wanderers) | Greater London | canal_crt | canal row with no canal name and no street |
| epping-forest-connaught-water | Connaught Water (Epping Forest) | Greater London | council_water | match 'Connaught Water' failed county check: nearest postcode IG10 4RP is in Epping Forest (Essex), not Greater London |
| epping-forest-highams-park-lake | Higham's Park Lake (Epping Forest) | Greater London | council_water | no OSM water feature named like "Higham's Park Lake" within range of Highams Park |
| keston-ponds | Keston Ponds (Bromley Council) | Greater London | council_water | no OSM water feature named like 'Keston Pond', 'Keston Ponds' within range of Keston |
| bdas-big-little-carcass-bury | Big & Little Carcass (Bury & DAS) | Greater Manchester | club_water | no OSM water feature named like 'Big Carcass', 'Little Carcass', 'Big & Little Carcass' within range of Bury |
| bdas-cartwheel-lodge-bury | Cartwheel Lodge (Bury & DAS) | Greater Manchester | club_water | no OSM water feature named like 'Cartwheel Lodge' within range of Bury |
| bdas-field-lodge-bury | Field Lodge (Bury & DAS) | Greater Manchester | club_water | no OSM water feature named like 'Field Lodge' within range of Bury |
| gosjac-heaton-mersey-reservoir | Heaton Mersey Reservoir (GOSJAC) | Greater Manchester | club_water | no OSM water feature named like 'Heaton Mersey Reservoir' within range of Heaton Mersey |
| hurst-ac-ponds-ashton | Hurst AC Ponds | Greater Manchester | club_water | no OSM water feature named like 'Hurst AC Ponds' within range of Ashton-under-Lyne; address rule: 0 fishing features alongside 'Smallshaw Lane' |
| ras-red-bridge-lodge-breightmet | Red Bridge Lodge (Radcliffe AS) | Greater Manchester | club_water | no OSM water feature named like 'Red Bridge Lodge' within range of Breightmet |
| ras-starmount-lodges-radcliffe | Starmount Lodges (Radcliffe AS) | Greater Manchester | club_water | no OSM water feature named like 'Starmount Top', 'Starmount Middle', 'Starmount Small', 'Starmount Lodges' within range of Radcliffe |
| sac-sandhole-reservoir-wardley | Sandhole Reservoir (Salford AC) | Greater Manchester | club_water | no OSM water feature named like 'Sandhole Reservoir' within range of Wardley |
| tas-croft-head-lower-townhouse-littleborough | Croft Head & Lower Townhouse (Todmorden AS) | Greater Manchester | club_water | no OSM water feature named like 'Croft Head', 'Lower Townhouse', 'Croft Head & Lower Townhouse' within range of Littleborough |
| waa-forsters-pools-aspull | Forster's Pools, Aspull (Warrington AA) | Greater Manchester | club_water | no OSM water feature named like 'Mowpin', "Forster's Pools" within range of Aspull |
| waa-orrell-water-park | Orrell Water Park (Warrington AA) | Greater Manchester | club_water | no OSM water feature named like 'Orrell Water Park' within range of Orrell |
| waa-woodshaw-reservoir-aspull | Woodshaw Reservoir (Warrington AA) | Greater Manchester | club_water | no OSM water feature named like 'Woodshaw Reservoir' within range of Aspull |
| wigan-daa-hindley-lodges-hindley | Wigan DAA – Hindley Lodges | Greater Manchester | club_water | no OSM water feature named like 'Hindley Square Lodge', 'Hindley Deep Pit', 'Hindley Lodges' within range of Hindley; address rule: 0 fishing features alongside 'Highfield Rd' |
| ashmoor-lakes-newnham | Ashmoor Lakes | Hampshire | commercial_fishery | no OSM water feature named like 'Ashmoor Lakes' within range of Newnham; address rule: 0 fishing features alongside 'Newnham Lane' |
| frobury-farm-fishery-kingsclere | Frobury Farm Fishery | Hampshire | commercial_fishery | no OSM water feature named like 'Specimen Lake', 'Rickety Bridge', 'Twin Island', "Oli's Pond", 'Frobury Farm Fishery' within range of Kingsclere |
| gac-waggoners-wells-grayshott | Waggoners Wells Lakes (Grayshott AC) | Hampshire | club_water | no OSM water feature named like 'Waggoners Wells Lakes' within range of Grayshott |
| sdac-river-avon-fordingbridge | River Avon, Burgate & Folds Farm (Salisbury & DAC) | Hampshire | river_stretch | no OSM water feature named like 'Folds Farm', 'Burgate House', 'River Avon' within range of Fordingbridge |
| sutton-springs-testwood-trout-fishery | Sutton Springs – Testwood Trout Fishery | Hampshire | trout_fishery | no OSM water feature named like 'Testwood lake', 'River Test stretch', 'Testwood Trout Fishery' within range of Longparish |
| yateley-pads-lake | Yateley Pads Lake | Hampshire | commercial_fishery | no OSM water feature named like 'Pads Lake', 'Yateley Pads Lake' within range of Yateley |
| redmire-pool | Redmire Pool | Herefordshire | commercial_fishery | no OSM water feature named like 'Redmire Pool' within range of Herefordshire |
| kaas-brookfield-lake | Brookfield Lake / Cheshunt North Reservoir (Kings Arms AS) | Hertfordshire | club_water | no OSM water feature named like 'Brookfield Lake', 'Brookfield Lake / Cheshunt North Reservoir' within range of Cheshunt |
| kaas-faints-lake | Faints Lake (Kings Arms AS) | Hertfordshire | club_water | no OSM water feature named like 'Faints Lake' within range of Cheshunt |
| kaas-friday-lake | Friday Lake (Kings Arms AS) | Hertfordshire | club_water | match 'Friday Lake' failed county check: nearest postcode EN8 9AN is in Epping Forest (Essex), not Hertfordshire |
| kings-weir-fishery | Kings Weir Fishery (River Lea weir pool) | Hertfordshire | river_stretch | no OSM water feature named like 'Weir pool', 'The Members Section', 'Kings Weir Fishery' within range of Wormley |
| ware-ac-river-lee-navigation | River Lee Navigation Towpath Fishery (Ware AC & Hertford AC) | Hertfordshire | river_stretch | no OSM water feature named like 'Rye House Bridge to Feildes Weir', 'incl. weir pool', 'Carthagena Lock to Crown Meadow', 'Old Mill & Mill Meadow, Broxbourne', 'River Lynch and mill pool', 'Hardmead offside bank', 'River Lee Navigation Towpath Fishery' within range of Broxbourne |
| iwfac-eastern-yar | Eastern Yar (Isle of Wight Freshwater Angling Company) | Isle of Wight | river_stretch | no OSM water feature named like 'Eastern Yar – Yarbridge', 'Eastern Yar – road bridge to first cattle ditch', 'Eastern Yar – Alverstone', 'Eastern Yar' within range of Sandown |
| iwfac-waters | Isle of Wight Freshwater Angling Company - Gunville, Merstone & Holliers | Isle of Wight | club_water | no OSM water feature named like 'Gunville Lake', 'Merstone - Kingfisher', 'Merstone - Minnow', 'Merstone - Heron', 'Holliers', 'Isle of Wight Freshwater Angling Company - Gunville' within range of Newport |
| bdas-dingle-dell | Dingle Dell Lake (Bromley & DAS) | Kent | club_water | no OSM water feature named like 'Dingle Dell Lake' within range of Edenbridge |
| bdas-sevenoaks-pits | Sevenoaks Gravel Pit Complex (Bromley & DAS) | Kent | club_water | no OSM water feature named like 'Sevenoaks gravel pits', 'Sevenoaks Gravel Pit Complex' within range of Sevenoaks |
| burrows-lane-fishing-club | Burrows Lane Fishing Club | Kent | club_water | no OSM water feature named like 'Burrows Lane lakes', 'Burrows Lane Fishing Club' within range of Lower Stoke |
| cdaa-grove-lake | Grove Lake (CDAA) | Kent | club_water | no OSM water feature named like 'Grove Lake' within range of Wickhambreaux |
| cdaa-littlebourne-lakes | Littlebourne Lakes (CDAA) | Kent | club_water | no OSM water feature named like 'Birch Lake', 'Pump House Lake', 'Bramble Lake', 'Littlebourne Lakes' within range of Littlebourne |
| cdaa-river-stour | River Stour, Fordwich to Plucks Gutter (Canterbury & DAA) | Kent | river_stretch | no OSM water feature named like 'River Stour – Fordwich to Plucks Gutter', 'River Stour – above Fordwich Bridge', 'River Stour' within range of Canterbury |
| cpas-stanford-lake | Stanford Lake (Cinque Ports AS) | Kent | club_water | no OSM water feature named like 'Stanford Lake' within range of Stanford |
| cranbrook-dac-waters | Cranbrook & District Angling Club waters | Kent | club_water | no OSM water feature named like 'Windsurf Pit', 'Brookland Reservoir', 'Runham Lake', 'Pattenden Lane Reservoir', 'Burnt Wood', 'Park Farm Reservoir', 'Rosemary Lakes', 'Wood, Pads, match pool', 'Saw Lodge Farm Lakes', 'Duck, Middle, Stock Pond, Willow Pool', 'Cranbrook & District Angling Club waters', 'Cranbrook', 'District Angling Club waters' within range of Cranbrook |
| dorset-arms-ac-burrswood | Burrswood Estate Lakes (Dorset Arms AC) | Kent | club_water | no OSM water feature named like 'Burrswood Estate Lakes' within range of Groombridge |
| faversham-ac-waters | Faversham Angling Club waters | Kent | club_water | no OSM water feature named like 'School Pool', 'Willow Pool', 'Bysingwood Lake', 'Bracher Pools', 'Faversham Angling Club waters' within range of Faversham |
| kwca-chartham-lakes | Chartham Lakes (KWCA Gold) | Kent | club_water | no OSM water feature named like 'Handle Lake', 'Milton Lake', 'Chartham Lake', 'Chartham Lakes' within range of Chartham |
| kwca-faversham-pools | Mill Pool & Wood Pool (KWCA Gold) | Kent | club_water | no OSM water feature named like 'Mill Pool', 'Wood Pool', 'Mill Pool & Wood Pool' within range of Faversham |
| kwca-lydd-lakes | Bungalow & Middle Lakes, Lydd (KWCA Gold) | Kent | club_water | no OSM water feature named like 'Bungalow Lake', 'Stock Pond', 'Bungalow & Middle Lakes', 'Bungalow' within range of Lydd |
| medway-valley-fisheries | Medway Valley Fisheries | Kent | club_water | no OSM water feature named like 'Brooklands Lake', 'Ford Lake', 'Trout Lake', 'Medway Valley Fisheries' within range of Larkfield |
| mvas-river-medway | River Medway (Maidstone Victory AS) | Kent | river_stretch | no OSM water feature named like 'Barming Downstream', 'Barming Upstream', 'Yalding to Wateringbury', 'Teston Bridge Country Park', 'East Farleigh Cruising Club', 'River Medway' within range of Maidstone |
| rfa-river-rother | River Rother (Rother Fishery Association) | Kent | river_stretch | no OSM water feature named like 'River Rother – Robertsbridge', 'River Rother – Bodiam', 'River Rother – Newenden', 'River Rother – Blackwall Bridge, Wittersham', 'River Rother' within range of Tenterden |
| rtwas-river-medway | Upper River Medway, Ashurst to Chafford Bridge (Royal Tunbridge Wells AS) | Kent | river_stretch | no OSM water feature named like 'River Medway – above Ashurst weir', 'River Medway – Ashurst weir pool to Chafford Bridge', 'Upper River Medway' within range of Ashurst |
| tdapa-hexden-channel | Hexden Channel (Tenterden & DAPA) | Kent | river_stretch | no OSM water feature named like 'Hexden Channel – Lambsland and Sheep Pens', 'Hexden Channel' within range of Tenterden |
| tdapa-newmill-channel | Newmill Channel (Tenterden & DAPA) | Kent | river_stretch | no OSM water feature named like 'Newmill Channel' within range of Tenterden |
| tdapa-potmans-heath-channel | Potmans Heath Channel (Tenterden & DAPA) | Kent | river_stretch | no OSM water feature named like 'Potmans Heath Channel' within range of Tenterden |
| tdapa-river-rother | River Rother (Tenterden & DAPA) | Kent | river_stretch | no OSM water feature named like 'Bodiam', 'Beckley', 'Potmans Main', 'Otter Channel', 'River Rother' within range of Tenterden |
| tdapa-the-dowels | The Dowels (Tenterden & DAPA) | Kent | river_stretch | no OSM water feature named like 'The Dowels' within range of Tenterden |
| tenterden-trout-waters | Tenterden Trout Waters | Kent | trout_fishery | no OSM water feature named like 'Tenterden lakes', 'Tenterden Trout Waters' within range of Tenterden |
| dlac-hoddlesden-reservoir-darwen | Hoddlesden Reservoir (Darwen Loyal AC) | Lancashire | club_water | no OSM water feature named like 'Hoddlesden Reservoir' within range of Hoddlesden |
| radac-river-ribble | River Ribble – Ribchester (Ribchester & District AC) | Lancashire | river_stretch | no OSM water feature named like 'Village Front & Tush Pool', 'Ribchester', 'Hob Croft', 'Lower Hall & Seed House' within range of Ribchester |
| stmichaels-aa-river-wyre | River Wyre (St Michael’s AA) | Lancashire | river_stretch | no OSM water feature named like 'Bracken Stretch', 'Fiddleneck Stretch', 'Hornby’s Stretch', 'Hudson’s Beat', 'River Wyre' within range of St Michael’s on Wyre |
| waa-river-ribble-hurst-green | River Ribble – Hurst Green (Warrington AA) | Lancashire | river_stretch | no OSM water feature named like 'River Ribble – Hurst Green', 'Hurst Green' within range of Hurst Green |
| ashby-ac-bagworth-heath | Bagworth Heath Ponds (Ashby Angling Club) | Leicestershire | club_water | no OSM water feature named like 'Sandmartin Pool', 'Bagworth Heath Ponds' within range of Bagworth |
| ashby-ac-hermitage-park-lake | Hermitage Park Lake (Ashby Angling Club) | Leicestershire | club_water | no OSM water feature named like 'Hermitage Park Lake' within range of Whitwick |
| ashby-ac-sence-valley-goss-water | Sence Valley Goss Water (Ashby Angling Club) | Leicestershire | club_water | no OSM water feature named like 'Goss Water', 'Sence Valley Goss Water' within range of Ibstock |
| bennion-pools-fishery | Bennion Pools Fishery | Leicestershire | commercial_fishery | no OSM water feature named like 'Silver Fish Lake', 'Bennion Pools Fishery' within range of Beaumont Leys |
| broome-as-frisby-complex | Frisby Complex (Broome Angling Society) | Leicestershire | club_water | no OSM water feature named like 'Colver Lake', 'Jasons Lake', 'Smiggies Lake', 'BJs Lake', 'Jurassic Lake', 'Sanctuary Lake', 'Frisby Complex' within range of Frisby on the Wreake |
| broome-as-hill-farm-frolesworth | Hill Farm, Frolesworth (Broome Angling Society) | Leicestershire | club_water | no OSM water feature named like 'Hill Farm Lake', 'Hill Farm' within range of Frolesworth |
| broome-as-kilworth-sticks | Kilworth Sticks Complex (Broome Angling Society) | Leicestershire | club_water | no OSM water feature named like 'Lizzies Lake', 'Currans Loop', 'Lambies Snake', 'Admirals', 'Buffalo Loop', 'Brians Pool', 'Kilworth Sticks Complex' within range of North Kilworth |
| crt-ww-ashby-canal-leicestershire | Ashby Canal, Leicestershire (CRT Waterway Wanderers) | Leicestershire | canal_crt | 'ashby canal' is 23.0 km from Hinckley; stretch too vague to pin |
| lsas-soar-canals | Kegworth, Zouch, Loughborough & Barrow canals (Loughborough Soar AS) | Leicestershire | canal_crt | canal row with no canal name and no street |
| lsas-stonebow-pool | Stonebow Pool (Loughborough Soar AS) | Leicestershire | club_water | no OSM water feature named like 'Stonebow Pool' within range of Loughborough |
| snibston-grange-fishing | Snibston Grange (Leicestershire County Council) | Leicestershire | council_water | no OSM water feature named like 'Snibston Grange lake', 'Snibston Grange' within range of Coalville |
| watermead-country-park-fishing | Watermead Country Park (Leicestershire County Council) | Leicestershire | council_water | no OSM water feature named like 'Watermead Country Park lakes', 'Watermead Country Park' within range of Birstall |
| welham-lake | Welham Lake | Leicestershire | commercial_fishery | no OSM water feature named like 'Welham Lake' within range of Welham |
| blyton-ice-cream-fishing-lake | Blyton Ice Cream Fishing Lake | Lincolnshire | commercial_fishery | no OSM water feature named like 'Blyton Ice Cream Fishing Lake' within range of Blyton |
| psac-stork-pond-bebington | The Stork Pond (Port Sunlight AC) | Merseyside | club_water | no OSM water feature named like 'The Stork Pond' within range of Bebington |
| martham-pits | Martham Pits (Martham District AC) | Norfolk | club_water | no OSM water feature named like 'Martham Pits' within range of Martham |
| stonebridge-fishing-lakes | Stonebridge Fishing Lakes | North Yorkshire | commercial_fishery | no OSM water feature named like 'Coarse Lake', 'Stonebridge Fishing Lakes' within range of Little Fencote |
| green-farm-fishery | Green Farm Fishery | Northamptonshire | commercial_fishery | no OSM water feature named like 'Buzzard Lake', 'Kingfisher Match Lake', 'Sparrow Lake', 'Finch Lake', 'Robin Lake', 'Green Farm Fishery' within range of Weedon Lois |
| wdnac-grendon-ponds | Grendon Ponds (WDNAC) | Northamptonshire | club_water | no OSM water feature named like 'Grendon Pond', 'Grendon Ponds' within range of Grendon |
| wdnac-ringstead-fishery | Brian Crowhurst Ringstead Fishery (WDNAC) | Northamptonshire | club_water | no OSM water feature named like "Barker's Lake", "Brightwell's Lake", 'Mill Cotton Ponds', 'Brian Crowhurst Ringstead Fishery' within range of Ringstead |
| wdnac-river-nene | River Nene, Oundle & Barnwell (Wellingborough & DNAC) | Northamptonshire | river_stretch | no OSM water feature named like 'Barnwell – marina stretch', 'Barnwell back brooks', 'Plantation stretch', 'Oundle', 'former Oundle AC waters', 'Hardwater Mill', 'River Nene' within range of Oundle |
| wdnac-spinney-lakes | Spinney Lakes (WDNAC) | Northamptonshire | club_water | no OSM water feature named like 'Spinney Main Lake', 'Ise Lake', 'Spinney Lakes' within range of Wellingborough |
| bbaa-river-blyth | River Blyth (Bedlington & Blagdon AA) | Northumberland | river_stretch | no OSM water feature named like 'River Blyth – Stannington A1 bridge to Humford stepping stones', 'River Blyth' within range of Bedlington |
| cromwell-lake | Cromwell Lake | Nottinghamshire | commercial_fishery | no OSM water feature named like 'Cromwell Lake', 'Cromwell Pool' within range of Cromwell |
| lodge-farm-fisheries | Lodge Farm Fisheries | Nottinghamshire | commercial_fishery | no OSM water feature named like 'Thistle', 'Sand Martin', 'Lodge Farm Fisheries' within range of Scrooby |
| naa-bestwood-duck-ponds | Bestwood Duck Ponds (Nottingham AA) | Nottinghamshire | club_water | no OSM water feature named like 'No 1 Pond', 'No 2 Pond', 'No 3 Pond', 'No 4 Pond', 'No 5 Pond', 'Bestwood Duck Ponds' within range of Bestwood |
| naa-kodak-lakes | Kodak Lakes, Annesley (Nottingham AA) | Nottinghamshire | club_water | no OSM water feature named like 'Kodak Lakes' within range of Annesley |
| naa-newlands-ponds | Newlands Ponds, Clipstone (Nottingham AA) | Nottinghamshire | club_water | no OSM water feature named like 'Newlands Ponds' within range of Clipstone |
| wellow-dam | Wellow Dam (Thoresby Angling Club) | Nottinghamshire | club_water | no OSM water feature named like 'Wellow Dam' within range of Wellow |
| aoaa-dorchester-lake | Dorchester Lake (AOAA) | Oxfordshire | club_water | no OSM water feature named like 'Dorchester Lake' within range of Dorchester; address rule: 0 fishing features alongside 'Drayton Road' |
| aoaa-river-cherwell | River Cherwell – Holywell Meadows (Abingdon & Oxford Anglers Alliance) | Oxfordshire | river_stretch | no OSM water feature named like 'Holywell Meadows' within range of Oxford |
| aoaa-river-evenlode | River Evenlode (Abingdon & Oxford Anglers Alliance) | Oxfordshire | river_stretch | no OSM water feature named like 'Evenlode – Cassington', 'Evenlode – The Triangle', 'River Evenlode' within range of Cassington |
| aoaa-river-thames | River Thames (Abingdon & Oxford Anglers Alliance) | Oxfordshire | river_stretch | no OSM water feature named like 'Bablock Hythe', 'Lower Whitley Farm', 'Pinkhill Lock / Weir', 'Franklins Meadow', 'Eynsham Down', 'Duxford', 'Sandford', 'River Thames' within range of Eynsham |
| bdaa-river-cherwell | River Cherwell (Banbury & District AA) | Oxfordshire | river_stretch | no OSM water feature named like 'Banbury', 'Aynho', 'Somerton', 'Upper Heyford', 'Bletchingdon', 'River Cherwell' within range of Banbury |
| cmvaa-river-thame | River Thame (Cuddesdon Mill Village AA) | Oxfordshire | river_stretch | no OSM water feature named like 'River Thame – CMVAA stretches', 'River Thame' within range of Chiselhampton |
| cotswold-flyfishers-windrush | River Windrush (Cotswold Flyfishers) | Oxfordshire | river_stretch | no OSM water feature named like 'River Windrush – four club fisheries', 'River Windrush' within range of Burford |
| embryo-bakers-home-field-abingdon | Baker's Lake & Home Field Lake (Embryo Angling) | Oxfordshire | club_water | no OSM water feature named like "Baker's Lake", 'Home Field Lake', "Baker's Lake & Home Field Lake" within range of Abingdon |
| wgac-grove-volley-pond | Grove (Volley) Pond (Wantage & Grove AC) | Oxfordshire | club_water | no OSM water feature named like 'Grove Pond', 'Grove (Volley) Pond' within range of Grove |
| hodnet-angling-club-pools | Hodnet Angling Club pools | Shropshire | club_water | no OSM water feature named like 'Goldstone Top Pool', 'Goldstone Bottom Pool', 'Preeswood Pool', 'Betton Pool', 'Moston Main Pool', 'Ryleys Pool', 'Hodnet Angling Club pools' within range of Hodnet, Market Drayton |
| afl-pawlett-ponds | Pawlett Ponds (Amalgamated Fisheries) | Somerset | club_water | no OSM water feature named like 'Pawlett Lake', 'Pawlett Ponds' within range of Pawlett, Bridgwater |
| barrow-tanks-trout-fishery | The Barrow Tanks Trout Fishery | Somerset | trout_fishery | no OSM water feature named like 'Barrow Tanks', 'The Barrow Tanks Trout Fishery' within range of Barrow Gurney |
| bridgwater-aa-stillwaters | Bridgwater Angling Association - Dunwear, Combwich & Walrow Ponds | Somerset | club_water | no OSM water feature named like 'Dunwear North Pond', 'Dunwear South Pond', 'Dunwear Senior Pond', 'Dunwear Railway Pond', 'Combwich Main Lake', 'Combwich Match Lake', 'Walrow Snag Lake', 'Walrow Factory Lake', 'Walrow Railway Lake', 'Bridgwater Angling Association - Dunwear' within range of Bridgwater |
| fadaa-farleigh-wood-fishery | Farleigh Wood Fishery (Frome & District AA) | Somerset | club_water | no OSM water feature named like 'Farleigh Wood Fishery' within range of Tellisford |
| glaston-manor-aa-burtle-lakes | Burtle Road Lakes (Glaston Manor AA) | Somerset | club_water | no OSM water feature named like 'Burtle Lake', 'Burtle Road Lakes' within range of Burtle |
| gmaa-river-brue | River Brue & Millstreams (Glaston Manor AA) | Somerset | river_stretch | no OSM water feature named like 'River Brue – Lydford on Fosse Bridge to below Westhay bridge', 'Millstreams – Lydford, Flights Weir & Clyse Hole', 'River Brue & Millstreams', 'River Brue', 'Millstreams' within range of Glastonbury |
| gmaa-south-drain | South Drain & North Drain (Glaston Manor AA) | Somerset | river_stretch | no OSM water feature named like 'South Drain – Glastonbury to Edington Bridge', 'North Drain – above the Wedmore–Westhay road to source', 'South Drain & North Drain', 'South Drain', 'North Drain' within range of Glastonbury |
| keynsham-aa-century-ponds | Century Ponds (Keynsham Angling Association) | Somerset | club_water | no OSM water feature named like 'Century Ponds' within range of Keynsham |
| albrighton-anglers-fletchers-pool | Fletchers Pool (Albrighton Anglers) | Staffordshire | club_water | no OSM water feature named like 'Fletchers Pool' within range of Penkridge |
| biddulph-grange-country-park-lake | Biddulph Grange Country Park Lake | Staffordshire | council_water | no OSM water feature named like 'Biddulph Grange Country Park Lake' within range of Biddulph |
| bmaa-manor-park-kings-bromley | Manor Park, Kings Bromley (Burton Mutual AA) | Staffordshire | club_water | no OSM water feature named like 'Manor Park lake', 'Saddlesall Lake', 'Manor Park' within range of Kings Bromley |
| central-forest-park-lake | Central Forest Park Lake | Staffordshire | council_water | no OSM water feature named like 'Central Forest Park Lake' within range of Stoke-on-Trent |
| fdas-bramshall-farm-pools | Bramshall Farm Pools (Fenton & District AS) | Staffordshire | club_water | no OSM water feature named like 'Bramshall Farm Pools' within range of Uttoxeter |
| fdas-overflow-complex | Overflow Complex & Miners Pool (Fenton & District AS) | Staffordshire | club_water | no OSM water feature named like 'Overflow Complex', 'Miners Pool', 'Overflow Complex & Miners Pool' within range of Stoke-on-Trent |
| fisherwick-lakes-trout-lake | Fisherwick Lakes Trout Lake (Midland Game Fisheries) | Staffordshire | trout_fishery | no OSM water feature named like 'Trout Lake', 'Fisherwick Lakes Trout Lake' within range of Fisherwick |
| hazelslade-lnr-pool | Hazelslade Local Nature Reserve Pool | Staffordshire | council_water | no OSM water feature named like 'Hazelslade Pool', 'Hazelslade Local Nature Reserve Pool' within range of Hednesford |
| sdfaps-sherwood-buss-creek | Sherwood Water & Buss Creek (Southwold & District FAPS) | Suffolk | club_water | no OSM water feature named like 'Sherwood Water', 'Buss Creek', 'Sherwood Water & Buss Creek' within range of Reydon |
| cranleigh-as-the-fisheries-cranleigh | The Fisheries, Cranleigh (Cranleigh AS) | Surrey | club_water | only generic lake names (e.g. 'Main Lake') - nothing distinctive to match; address rule: 0 fishing features alongside 'The Drive' |
| dorking-as-castlefields-lake | Castlefields Lake (Dorking AS) | Surrey | club_water | no OSM water feature named like 'Castlefields Lake' within range of Dorking |
| dorking-as-mill-pond-dorking | Dorking Mill Pond (Dorking AS) | Surrey | club_water | no OSM water feature named like 'Dorking Mill Pond' within range of Dorking |
| edenbrook-fishing-oxted | Edenbrook Fishing | Surrey | commercial_fishery | no OSM water feature named like 'Edenbrook Fishing' within range of Oxted |
| gas-river-wey | River Wey, Eashing to Guildford (Godalming AS) | Surrey | river_stretch | no OSM water feature named like 'Upper & Lower Eashing', 'Salgasson', 'Upper & Lower Common Meadows', 'Firs Bridge & Colonel Grounds', 'Broadford Bridge to Guildford Rowing Club', 'Shalford Meadows', 'River Wey' within range of Godalming |
| gas-wood-lake-busbridge-godalming | Wood Lake, Busbridge (Godalming AS) | Surrey | club_water | no OSM water feature named like 'Wood Lake', 'Busbridge Lower Lake' within range of Godalming; address rule: 0 fishing features alongside 'Tuesley Lane' |
| gpac-brookwood-ponds-brookwood | Brookwood Ponds (Goldsworth Park AC) | Surrey | club_water | no OSM water feature named like 'Brookwood Ponds' within range of Brookwood |
| haslemere-as-imbhams-pond | Imbhams Pond (Haslemere AS) | Surrey | club_water | no OSM water feature named like 'Imbhams Pond' within range of Haslemere |
| haslemere-as-lythe-hill-pond | Lythe Hill Pond (Haslemere AS) | Surrey | club_water | no OSM water feature named like 'Lythe Hill Pond' within range of Haslemere |
| hwas-lakeside-park-ash-vale | Lakeside Park Lakes (Hartley Wintney AS) | Surrey | club_water | no OSM water feature named like 'Lakeside Park Lakes' within range of Ash Vale |
| ldas-long-copse-ponds-bookham | Long Copse Ponds (Leatherhead & DAS) | Surrey | club_water | no OSM water feature named like 'Long Copse Top Pond', 'Long Copse Small Pond', 'Long Copse Ponds' within range of Great Bookham; address rule: 0 fishing features alongside 'Spring Grove' |
| sgas-barnett-pond-shamley-green | Barnett Pond (Shamley Green AS) | Surrey | club_water | no OSM water feature named like 'Barnett Pond' within range of Shamley Green; address rule: 0 fishing features alongside 'Lordshill Road' |
| wadaa-river-wey | River Wey, Old Woking to Ripley (Woking & DAA) | Surrey | river_stretch | 'River Wey': 4 OSM features 10.8 km apart - ambiguous |
| wadaa-send-lakes-send | Send Lakes (Woking & District AA) | Surrey | club_water | no OSM water feature named like 'Langmans Lake', 'Cobbetts Lake', 'Sandersons Lake', 'Powells Pool', 'Send Lakes' within range of Send; address rule: 0 fishing features alongside 'Potters Lane' |
| big-waters-ac-waters | Big Waters Angling Club - Big Waters, Marden Quarry, Dissington & High Stand | Tyne and Wear | club_water | no OSM water feature named like 'Marden Quarry', 'Dissington Pond', 'High Stand', 'Mill, Skelly & Small ponds' within range of Newcastle upon Tyne |
| hetton-lyons-ac-lakes | Hetton Lyons Angling Club - Stephensons & Lyons Lakes | Tyne and Wear | club_water | no OSM water feature named like 'Stephensons Lake', 'Lyons Lake', 'Hetton Lyons Angling Club - Stephensons & Lyons Lakes', 'Hetton Lyons Angling Club - Stephensons', 'Lyons Lakes' within range of Hetton-le-Hole |
| leazes-park-lake | Leazes Park Lake (Leazes Park AA) | Tyne and Wear | club_water | no OSM water feature named like 'Leazes Park Lake' within range of Newcastle upon Tyne |
| laa-college-pool | College Pool (Leamington AA) | Warwickshire | club_water | no OSM water feature named like 'College Pool' within range of Warwick |
| laa-snitterfield-reservoir | Snitterfield Reservoir (Leamington AA) | Warwickshire | club_water | no OSM water feature named like 'Snitterfield Reservoir' within range of Snitterfield |
| leamington-aa-river-avon-stratford | River Avon, Stratford Lido & Recreation Ground (Leamington AA) | Warwickshire | river_stretch | no OSM water feature named like 'Stratford Lido', 'Recreation Ground', 'River Avon' within range of Stratford-upon-Avon |
| bcc-cannon-hill-park | Cannon Hill Park (Birmingham City Council) | West Midlands | council_water | no OSM water feature named like 'Cannon Hill Park pool', 'Cannon Hill Park' within range of Moseley |
| bcc-fox-hollies-park | Fox Hollies Park (Birmingham City Council) | West Midlands | council_water | no OSM water feature named like 'Fox Hollies Park pool', 'Fox Hollies Park' within range of Acocks Green |
| bcc-manor-farm-park | Manor Farm Park (Birmingham City Council) | West Midlands | council_water | no OSM water feature named like 'Manor Farm Park pool', 'Manor Farm Park' within range of Northfield |
| bcc-perry-park | Perry Park (Birmingham City Council) | West Midlands | council_water | no OSM water feature named like 'Perry Park reservoir', 'Perry Park' within range of Perry Barr |
| bcc-pype-hayes-park | Pype Hayes Park (Birmingham City Council) | West Midlands | council_water | no OSM water feature named like 'Pype Hayes Park pool', 'Pype Hayes Park' within range of Erdington |
| bcc-shenley-fields | Shenley Fields Recreation Ground (Birmingham City Council) | West Midlands | council_water | no OSM water feature named like 'Shenley Fields pool', 'Shenley Fields Recreation Ground' within range of Weoley Castle |
| bcc-swanshurst-park | Swanshurst Park (Birmingham City Council) | West Midlands | council_water | no OSM water feature named like 'Swanshurst Pool', 'Swanshurst Park' within range of Kings Heath |
| bcc-trittiford-mill-pool | Trittiford Mill Pool (Birmingham City Council) | West Midlands | council_water | no OSM water feature named like 'Trittiford Mill Pool' within range of Yardley Wood |
| crt-ww-dudley-canal-no1 | Dudley Canal No 1 (CRT Waterway Wanderers) | West Midlands | canal_crt | no OSM waterway=canal named 'dudley canal' in the West Midlands bbox |
| paas-earlswood-lakes | Earlswood Lakes (Prince Albert AS) | West Midlands | club_water | match 'Windmill Pool' failed county check: nearest postcode B94 5RW is in Stratford-on-Avon (Warwickshire), not West Midlands |
| smbc-dartmouth-park | Dartmouth Park (Sandwell Council) | West Midlands | council_water | no OSM water feature named like 'Dartmouth Park Boating Pool', 'Dartmouth Park Fishing Pond', 'Dartmouth Park' within range of West Bromwich |
| smbc-hydes-road-pool | Hydes Road Pool (Sandwell Council) | West Midlands | council_water | no OSM water feature named like 'Hydes Road Pool' within range of Wednesbury |
| smbc-sheepwash | Sheepwash Nature Reserve (Sandwell Council) | West Midlands | council_water | no OSM water feature named like 'Sheepwash pools', 'excluding pumphouse pool', 'Sheepwash Nature Reserve' within range of Tipton |
| smbc-warrens-hall | Warrens Hall Nature Reserve (Sandwell Council) | West Midlands | council_water | nearest_town 'Dudley Port / Rowley Regis' could not be geocoded inside West Midlands |
| smbc-west-smethwick-park | West Smethwick Park (Sandwell Council) | West Midlands | council_water | no OSM water feature named like 'West Smethwick Park pool', 'West Smethwick Park' within range of Smethwick |
| hassocks-as-river-adur | Upper River Adur (Hassocks AS) | West Sussex | river_stretch | no OSM water feature named like 'River Adur – Wineham', 'River Adur – Sakeham Sluice to Cemetery Wood', 'Upper River Adur' within range of Henfield |
| kingscote-estate-leggett-lakes | Leggett Lakes, Kingscote Estate | West Sussex | commercial_fishery | no OSM water feature named like 'Leggett Lakes' within range of East Grinstead |
| petworth-bognor-ac-chichester-canal | Chichester Canal (Petworth & Bognor AC) | West Sussex | canal_crt | no OSM waterway=canal named 'chichester ship canal' in the West Sussex bbox |
| petworth-bognor-ac-holmbush-lake | Holmbush Lake (Petworth & Bognor AC) | West Sussex | club_water | no OSM water feature named like 'Holmbush Lake' within range of Midhurst |
| petworth-bognor-ac-hurston-lane | Hurston Lane Fishery (Petworth & Bognor AC) | West Sussex | club_water | no OSM water feature named like 'Tench Pond', 'Match Pond', 'Hurston Lane Fishery' within range of Storrington |
| petworth-bognor-ac-petworth-park | Petworth Park Lower Lake (Petworth & Bognor AC) | West Sussex | club_water | no OSM water feature named like 'Petworth Park Lower Lake' within range of Petworth |
| petworth-bognor-ac-stemps-wood | Stemps Wood Ponds (Petworth & Bognor AC) | West Sussex | club_water | no OSM water feature named like 'Stemps Pond', 'Cart Pond', 'Stemps Wood Ponds' within range of Petworth |
| petworth-bognor-ac-the-granary | The Granary (Petworth & Bognor AC) | West Sussex | club_water | no OSM water feature named like 'The Granary' within range of Storrington |
| pulborough-as-brinsbury | Brinsbury Pond (Pulborough AS) | West Sussex | club_water | no OSM water feature named like 'Brinsbury Pond' within range of Pulborough |
| pulborough-as-goose-green | Goose Green Lakes (Pulborough AS) | West Sussex | club_water | no OSM water feature named like 'Heron Lake', 'Canada Lake', 'Kingfisher Lake', 'New Pond', 'Deep Lake', 'Tench Pond', 'Goose Green Lakes' within range of Ashington |
| rother-ac-rotherfield-pond | Rotherfield Pond, Midhurst (Rother AC) | West Sussex | club_water | no OSM water feature named like 'Rotherfield Pond, Midhurst', 'Rotherfield Pond' within range of Midhurst |
| wac-calder-hebble-horbury | Calder & Hebble Navigation – Horbury (Wakefield AC) | West Yorkshire | river_stretch | no OSM water feature named like 'Calder & Hebble Navigation – first section', 'Calder & Hebble Navigation – middle and bottom sections', 'Horbury' within range of Horbury |
| wac-river-calder | River Calder – Horbury Bridge & Calder Grove (Wakefield AC) | West Yorkshire | river_stretch | no OSM water feature named like 'River Calder – Denby Dale Road bridge to Calder Grove weir', 'River Calder – Horbury Bridge', 'Horbury Bridge & Calder Grove', 'Horbury Bridge', 'Calder Grove' within range of Wakefield |
| chippenham-ac-lakes | Chippenham Angling Club Lakes (Pockeridge and Burbrook) | Wiltshire | club_water | no OSM water feature named like 'Pockeridge Top Lake', 'Pockeridge Bottom Lake', 'Burbrook Lake', 'Chippenham Angling Club Lakes' within range of Corsham |
| scac-whitefriars-lake-ashton-keynes | Whitefriars Lake (South Cerney Angling Club) | Wiltshire | club_water | no OSM water feature named like 'Whitefriars Lake' within range of Ashton Keynes |
| sdac-petersfinger-lakes | Petersfinger Lakes (Salisbury & District AC) | Wiltshire | club_water | no OSM water feature named like 'Hands Lake', 'Clarks Lake', 'Petersfinger Lakes' within range of Salisbury |
| sdac-river-avon-salisbury | River Avon & Nadder, Salisbury to Downton (Salisbury & DAC) | Wiltshire | river_stretch | no OSM water feature named like 'Town Water', 'Parsonage Farm', 'Constable Fishery', 'Deanery Meadows & Orchard Meadows', 'Millennium Water, Downton', 'White Horse, Downton', 'River Avon & Nadder', 'River Avon', 'Nadder' within range of Salisbury |
| sdac-steeple-langford-lakes | Steeple Langford Lakes (Salisbury & District AC) | Wiltshire | club_water | no OSM water feature named like 'Steeple Langford Lakes' within range of Steeple Langford |
| abac-alvechurch-pool | Alvechurch Pool (Astwood Bank AC) | Worcestershire | club_water | 'Alvechurch Pool': 3 OSM features 2.3 km apart - ambiguous |
| abac-skilts-pool | Skilts Pool (Astwood Bank AC) | Worcestershire | club_water | match 'Skilts Pool' failed county check: nearest postcode B80 7DP is in Stratford-on-Avon (Warwickshire), not Worcestershire |
| abac-swan-pool | Swan Pool (Astwood Bank AC) | Worcestershire | club_water | 'Swan Pool': 2 OSM features 6.6 km apart - ambiguous |
| abac-woodrow-pool | Woodrow Pool (Astwood Bank AC) | Worcestershire | club_water | no OSM water feature named like 'Woodrow Pool' within range of Hanbury |
| bransford-game-fisheries | Bransford Game Fisheries | Worcestershire | trout_fishery | no OSM water feature named like 'Island Pool', 'Walton Pool', 'Bransford Game Fisheries' within range of Bransford |
| hunnington-fishery | Hunnington Fishery | Worcestershire | commercial_fishery | no OSM water feature named like 'Hunnington pools', 'Hunnington Fishery' within range of Hunnington |
| larford-lakes | Larford Lakes | Worcestershire | commercial_fishery | no OSM water feature named like 'Specimen Lake', 'Match Lake', 'Arena Lake', 'Larford Lakes' within range of Stourport-on-Severn |

## Values that could break or degrade the import

Severity: **BLOCKER** will fail or corrupt data. **RISK** may fail or be stripped depending on field setup. **CHECK** is worth a look but will import.

Totals: {'RISK': 498, 'CHECK': 5}

### Summary by problem

| severity | column | problem | rows |
|---|---|---|---|
| RISK | street | blank street - GD core doc says address 'cannot be blank' (business name allowed) | 496 |
| RISK | social_instagram | not a single http(s):// URL - GD url fields require http:// or https:// | 1 |
| RISK | website | not a single http(s):// URL - GD url fields require http:// or https:// | 1 |
| CHECK | coords_source | coordinates come from a TERMINATED postcode record - check the pin | 3 |
| CHECK | post_title | duplicate title | 2 |

### Global checks

- Prices / numeric columns (lake_count, day_per_angler, day_1rod, day_2rod, day_3rod, half_day, night_session, night_24h, night_48h, season_ticket, concession_price, membership_adult, membership_junior, membership_concession, joining_fee, guest_ticket, max_rods): all plain numbers.
- Category names contain no commas (GD: 'Categories with commas will make your import fail').
- **Category with `&`: ['Canal & River Trust'].** WordPress stores it as `&amp;`, so a match by NAME at import may fail. Test this in the trial (it includes a canal row). If it fails, use the category map (term IDs) or the slug.
- species_tags and fishing_type use only the fixed vocabularies, comma-separated with no spaces.
- Basic listings: 71 rows have blank species and species_tags. Their fishing_type is {'Coarse': 68, 'Coarse,Match': 2, 'Coarse,River': 1} (tags.py forces 'Coarse' for basic listings). Blank cells import as empty fields, as long as species/species_tags are NOT set to 'Is required' in GeoDirectory (see setup). By venue_type: {'council_water': 41, 'canal_crt': 20, 'club_water': 5, 'commercial_fishery': 4, 'river_stretch': 1}.
- night_fishing is imported as text (original wording). The filter is the derived `night_fishing_filter` (Yes/No/blank). 18 rows have free-text values (13 distinct), mapped as: 'Match and Specimen lakes, 24/48h permits' -> Yes; 'Specimen lakes 7 & 8 only' -> Yes; 'by appointment' -> Yes; 'by permit' -> Yes; 'by prior arrangement' -> Yes; 'lodge guests only' -> Yes; 'members only' -> Yes; 'yes (23h tickets)' -> Yes; 'yes (24h min)' -> Yes; 'yes (book 24h ahead)' -> Yes; 'yes (booked)' -> Yes; 'yes (lakes B and C, booked)' -> Yes; 'yes (some lakes)' -> Yes. The original wording is prepended to night_fishing_notes in the import files.
- No `ID` values, so every row creates a NEW listing. **Importing the trial and then the full file will duplicate the trial venues.** Delete the trial listings first, or remove them from the full file.
- Text length check uses 254 chars for text/select/url fields. That is an assumption: GD docs do not state the limit. Long values in textarea fields are fine.
- Line endings: CRLF (Python csv default). No blank lines (GD tip: 'CSV file should not have blank lines').

### Row-level detail

| severity | venue_id | column | problem | value |
|---|---|---|---|---|
| RISK | spring-view-fisheries-ince | social_instagram | not a single http(s):// URL - GD url fields require http:// or https:// | springviewfisheriesnew |
| RISK | felthorpe-lakes | website | not a single http(s):// URL - GD url fields require http:// or https:// | http://www.felthorpelakes.co.uk/Prices,-Contact-and-Location/ |
| CHECK | cfpas-andersons-lake | coords_source | coordinates come from a TERMINATED postcode record - check the pin | postcodes.io: CB4 5BP (terminated postcode) |
| CHECK | stanwick-lakes-fisheries | coords_source | coordinates come from a TERMINATED postcode record - check the pin | postcodes.io: NN9 6GD (terminated postcode) |
| CHECK | theale-fisheries-island-lake-theale | coords_source | coordinates come from a TERMINATED postcode record - check the pin | postcode centroid (postcodes.io) – terminated postcode record |
| CHECK | hunters-lodge-fishery | post_title | duplicate title | Hunters Lodge Fishery |
| CHECK | hunters-lodge-fishery-copthorne | post_title | duplicate title | Hunters Lodge Fishery |

### Blank street in wordpress-import-full.csv (496 rows)

The GD core doc says the street 'can be the actual street address, or the name of the Business ... it just cannot be blank'. The trial contains some of these rows so you can see whether V2 accepts them. If it rejects them, re-run with `--street-fallback`, which puts the venue name in `street`.

seven-lakes-fishery-aldermaston, theale-fisheries-island-lake-theale, orchid-lakes-dorchester-on-thames, new-farm-fisheries-maidenhead, shakerley-mere-lymm-ac, belmont-estate-lymm-ac, top-pool-complex-whitley-lymm-ac, lymmvale-whitegate-lymm-ac, woodside-pool-dutton-lymm-ac, moss-farm-pools-peover-lymm-ac, nunsmere-lymm-ac, tabley-mere-lymm-ac, thatcham-aa-lower-way-lakes, rdaa-farnham-flint, rdaa-englefield-lagoon, rdaa-brown-lee-willmotts, rdaa-pingewood-lagoon, rdaa-cottage-lane-lakes, rdaa-sonning-eye-pit, rdaa-whistley-mill-lake, aoaa-marlborough-pool, waa-ackers-pit-stockton-heath, waa-appleton-reservoir, waa-grey-mist-mere-warrington, waa-phoenix-park-lake-runcorn, waa-worthington-lakes-standish, withnell-ac-shales-holes-brinscall, withnell-ac-junior-lodge-withnell-fold, withnell-ac-croft-lodge-brinscall, bmac-lymm-dam, bmac-dunham-fisheries, dmac-heatley-mere-little-mere-lymm, wdaa-ocean-pool-winsford, wdaa-marton-hole-winsford, wdaa-newbridge-pool-winsford, wdaa-tommys-hole-winsford, wdaa-newpool-winsford, wdaa-top-flash-winsford, nas-hurleston-reservoir-nantwich, cas-goodwins-pool-congleton, bdas-elton-reservoir-bury, bdas-deardens-carp-fishery-bury, sac-roe-green-pond-worsley, ldaa-pennington-flash-leigh, hbaa-butts-mill-great-harwood, hbaa-kearns-allens-baxenden, hbaa-rishton-reservoirs, hbaa-dunkirk-ponds-read, hbaa-platts-lodge-accrington, radac-horns-dam-goosnargh, lonsdale-ac-bailrigg-lake-lancaster, manor-house-fisheries-nateby, hollingworth-lake-littleborough, dmac-gregsons-pool-irlam, cac-spinnaker-lake-ringwood, cac-hucklesbrook-lake-fordingbridge, cac-ibsley-pools-ringwood, anton-lake-andover, bowsaw-billhook-lakes-heckfield, orchard-lakes-bashley, dandys-ford-fishery-sherfield-english, gas-broadwater-lake-godalming, gas-johnsons-lake-milford, gpac-goldsworth-park-lake-woking, old-quarry-betchworth, lakeside-fishery-cublington, thorney-weir-iver, mkaa-bradwell-lake, mkaa-willen-lake, mkaa-caldecotte-lake, mkaa-furzton-lake, mkaa-tear-drops-lakes, mkaa-lodge-lake, mkaa-grand-union-canal-milton-keynes, tring-anglers-grand-union-canal-aylesbury-arm, tring-anglers-marsworth-reservoir, tring-anglers-ford-end-farm-ivinghoe, marlow-ac-spade-oak-little-marlow, calvert-ac-claydon-lakes, stowe-ac-oxford-water-stowe, wdac-crockerton-lake, tisbury-ac-dinton-lake, bulford-lake-amesbury, scac-stanton-lake, afl-tockenham-reservoir, blackland-lakes-calne, walden-estate-fishery-west-grimstead, coate-water-swindon, islands-carp-fishery-mere, mdaa-kennet-avon-canal, shearwater-lake-longleat, hatchet-pond-east-boldre, hbaa-clarendon-street-accrington, pac-lancaster-canal, ldaa-liverpool-leeds-liverpool-canal, withnell-ac-cricket-field-lodge-withnell-fold, withnell-ac-heapey-lodge-6-white-coppice, rdaa-wylies-lagoon, rdaa-moatlands-pool, rdaa-callow-pool, grimsditch-mill-pool-whitley-lymm-ac, rdaa-kennet-avon-canal, newbury-aa-kennet-avon-canal, bdaa-oxford-canal-banbury, fernhill-fishery-milcombe, carp-society-horseshoe-lake-lechlade, catchpenny-pool-lower-withington-lymm-ac, micklewrights-flash-crewe-lymm-ac, sparrow-grove-tetton-flash-warmingham-lymm-ac, broas-bollington-pools, northwich-aa-petty-pool, mere-moor-fishery-wistaston, chichester-das-quarry-lane, hassocks-as-hickstead-lane, rother-ac-new-pond-midhurst, rother-ac-cooks-pond-milland, sumners-ponds-fishery, tilgate-park-fisheries, chichester-lakeside-fishing, hbdfaa-buckshole-reservoir, hbdfaa-harmers-pond, hbdfaa-wishing-tree-reservoir, shcac-hydneye-lake, shcac-north-farm-pool, seaford-ac-piddinghoe, swanborough-fishing-lakes, horam-manor-fishery, cottington-lakes, gabriels-fishery, coombewood-fishery, new-claygate-lakes, chequertree-fishery, clay-pit-fishery, oak-spring-lake, elphicks-fisheries, tonbridge-dafps-haysden, odaa-laddingford, ddaps-brooklands-lakes, ddaps-horton-kirby, ddaps-sutton-at-hone, ddaps-south-darenth, ddaps-lakes-at-sundridge, cdaa-stonar-lake, wantsum-marshside-fishery, linton-as-sutton-valence, linton-as-toke-reservoir, linton-as-manor-farm-marden, linton-as-linton-park, bdas-scarletts-lake, kwca-westbere-lake, kcaps-kemsley-lakes, caa-ulting-meres, caa-tufnell-micklem, caa-broads-green, kdaa-silver-end-pits, kdaa-pennetts-farm-reservoir, caps-bovington, caps-brookhall-lake, caps-inworth-grange, caps-lodge-farm, caps-prestons-lake, caps-rectory-pool, caps-snake-pit, caps-wellhouse-reservoir, swac-bordeaux-pit, bsdas-beggars-hall, great-dunmow-doctors-pond, kpac-kennington-park, blasford-hill-fishery, brook-farm-fishery, crowsheath-fishery, holyfield-carp-lakes, newland-hall-fishery, woodys-fishing-lake, chigborough-farm-fisheries, doggetts-farm-fishery, lvf-nazeing-meads, fishers-green-hooks-marsh-seventy-acre, colnes-as-pebmarsh-lake, lvf-glen-faba, tunnel-barn-farm, oakham-farm-fishery, home-farm-lake-napton, laa-jubilee-pools, laa-napton-reservoir, laa-ryton-pool, laa-grand-union-canal-rowington, abac-abbots-salford-lake, abac-wood-bevington, dayhouse-farm-fishery, haye-farm-fishery, sion-farm-fisheries, top-barn-fishery, solhampton-fishery, wharf-caravan-park-fisheries, wilden-pool-fisheries, arrow-valley-lake, abac-bradley-green, baden-hall-fishery, chorley-springs-fishery, coppice-lane-pools, millbrook-fisheries, halfpenny-green-vineyards-fishing, cudmore-fisheries, trentham-estate-fishery, patshull-park-great-lake, iwsaa-hopton-pools, bpas-calf-heath-reservoir, bpas-leacroft-pool, fdas-dilhorne-pools, fdas-black-lake, fdas-knypersley-reservoir, fdas-heron-lawn-pools-consall, fdas-caldon-canal, fdas-trent-mersey-canal, stowe-pool-lichfield, milking-brook-pool, hanley-park-lake, crt-ww-caldon-canal, crt-ww-trent-mersey-canal-staffordshire, crt-ww-coventry-canal-staffordshire, crt-ww-shropshire-union-canal-staffordshire, crt-ww-staffs-worcs-canal-acton-trussell, crt-ww-macclesfield-canal-kidsgrove, mallory-park-fisheries, eye-kettleby-lakes, lsas-dishley-pool, charnwood-water, market-bosworth-country-park-bow-pool, crt-ww-grand-union-leicester-line, office-lake-fishery, springvale-fishing-lakes, woodend-farm-fishery, clumber-park-lake, moorgreen-reservoir-carp-fishery, naa-oldmoor-pond, naa-beeston-canal, colwick-country-park-fishing, langold-country-park-lake, crt-ww-grantham-canal-nottinghamshire, bcc-brookvale-park, bcc-edgbaston-reservoir, bcc-lifford-reservoir, bcc-shard-end-lake, bcc-salford-park, bcc-sutton-park-pools, smbc-swan-pool, smbc-victoria-park-tipton, smbc-babbs-mill, crt-ww-stourbridge-canal, crt-ww-sneyd-pool, crt-ww-coventry-canal-warwickshire, uracs-batchworth-lake, badac-lowbell-lane, badac-shepherds-way, turnford-consortium-pits, lvf-admirals-walk-lake, lvf-bowyers-water, lvf-stanstead-innings, lbac-tiddenfoot-lake, fields-end-water, float-fish-farm, cfpas-andersons-lake, uracs-golf-course-lakes, uracs-knightscote-pond, hampstead-heath-ponds, battersea-park-lake, tooting-common-lake, wandsworth-common-lake, clapham-common-ponds, danson-park-lake, epping-forest-hollow-ponds, crt-ww-hertford-union-canal, crt-ww-paddington-arm, crt-ww-grand-union-brentford-hayes, crt-ww-grand-union-yiewsley-denham, crt-ww-grand-union-cassiobury, lvf-north-met-pit, stanwick-lakes-fisheries, grendon-lakes, billing-aquadrome-fishing, barnwell-country-park, wdnac-canons-ashby-lakes, tring-reservoirs, swac-whittlesford-pit, crt-drayton-reservoir, hollowell-reservoir, aac-brogborough-pit, westwood-lakes, groobys-pit, sycamore-lakes, old-mill-lakes, rossways-lakes, marsh-view-fishery, reepham-fishery, barford-lakes, broome-pits, bsaa-bluewater-middle-reservoir, suffolk-water-park, woodland-waters, kirton-hall-lake, alton-water, glen-farm-lakes, the-oaks-lakes, renny-lake, ladywood-lakes, coopers-lake-derby, earl-of-harrington-ac, ravenfield-ponds, butterley-reservoir, elton-carp-lakes, boyd-valley-lake, harescombe-fisheries, cannop-ponds-yorkley-dac, baa-apperley-mythe-pools, scac-cerney-wick-lakes, churn-pool-fishery, claydon-park-fishery, hayles-fruit-farm-fishery, emerald-pool-fishery, trinity-waters, burton-springs-fishery, viaduct-fishery, follyfoot-fishery, higher-farm-fishery, summerhayes-fisheries, henstridge-golf-leisure-lake, bullock-farm-fishing-lakes, avalon-fisheries, watermeadow-lakes-lodges, highbridge-aa-stillwaters, wdac-witham-friary-lakes, bathampton-aa-hunstrete, taunton-aa-wych-lodge, taunton-aa-maunsel-ponds, wdac-berkley-lake, bagwood-lake-woodlands, bristol-harbour-council, whitemoor-lakes, coking-farm-fishery, wallys-lake-rosewall, todber-manor-fisheries, victorian-barn-dairy-house-farm, ddas-stillwaters, gdaa-lodden-lakes, christchurch-ac-stillwaters, wareham-das-breach-pond, wdac-stillwaters, darts-farm-fishing-ponds, furzebray-carp-lakes, coombe-water-fishery, riverton-lakes, padcac-plymouth-lakes, upham-farm-fishing, newbarn-farm-angling-centre, four-ponds-fishery, newcourt-barton-ponds, anglers-paradise-day-ticket-lakes, swlt-lower-slade, swlt-jennetts, swlt-darracott, swlt-squabmoor, swlt-lower-tamar, m-and-b-fishery-eastmoore, home-farm-fishery-mamhead, oaktree-fishery, higher-shorston-lakes, nafa-newton-abbot-waters, stafford-moor-fishery, hele-barton-fishing-lakes, penvose-farm-fishing-lakes, trebellan-park-lakes, mawgan-porth-pools, snowland-fishing-lakes, waterside-cornwall-fisheries, marazion-ac-st-erth-lake, swlt-argal, swlt-bussow, kernow-coarse-fishery, oakside-fishery, amalwhidden-farm-coarse-fishery, glenleigh-farm-fishery, gwinear-fishing-lakes, pensagillas-park-fishing-lake, bake-fishing-lakes, meadow-lakes-island-fish-farm, combley-carp-fisheries, forest-ponds-iow, pavyotts-mill-carp-fishery, plantations-lakes-kingston-seymour, sundorne-castle-fishery, furnace-mill-fishery, woodside-fishery, wellfield-pools, kfac-woodlands-lodge-pools, baa-nordley-marsh-pools, telford-angling-association-pools, howle-pool-fisheries, weston-pools-village, rh-fisheries-weston-park, kfac-bridgnorth-stillwaters, wem-angling-club, leegomery-pool, docklow-pools, andys-fishing-lake, trippenkennett-fishery, red-lion-piscators-little-woodhouse-pools, hereford-daa-stillwaters, haig-ac-mirehouse-ponds, furness-fa-coarse-section, aldin-grange-lakes, wansbeck-cramlington-ac-waters, tyne-anglers-alliance-waters, rdaa-river-kennet, rdaa-holy-brook, rdaa-river-loddon, tdfc-st-patricks-stream, tdfc-river-loddon, tdfc-river-thames-charvil, tdfc-river-blackwater, tdfc-river-kennet-woolhampton, newbury-aa-river-kennet, blenheim-as-colne-brook, barton-court-river-kennet, rdaa-river-thames, abingdon-tc-river-thames, lymm-ac-river-bollin, ramsbottom-aa-river-irwell, rfa-royal-military-canal, wantsum-aa-river-wantsum, pwaacs-river-beult, caps-river-stour, cranbrook-dac-white-kemp-sewer, timsbury-fishery-test, saa-river-avon-stratford, saa-river-stour, pdaa-river-nene, pdaa-river-welland-spalding, saa-louth-canal, hdaa-river-hull, hdaa-river-rye, hdaa-driffield-canal, levas-erewash-canal, tdac-grand-western-canal, edaa-exeter-canal, half-moon-inn-river-torridge, swlt-royalty-fishery, hdaa-hereford-river-wye-holme-lacy, farmoor-fishery, aoaa-martins-lane-trout, millets-farm-fly-fishing-club, danebridge-fisheries, colne-water-angling-club, avington-trout-fishery, sdac-leominstead-lake, meon-springs-fly-fishery, moorhen-trout-fishery, john-o-gaunts-fishery, gas-winkworth-rowes-flashe, tillingbourne-farm-trout-fishing, manningford-trout-fishery, duncton-mill-trout-fishery, brick-farm-lakes-trout-fishery, bewl-water-trout-fishery, stowting-trout-lake, hanningfield-reservoir-trout-fishery, norton-fishery, essex-fly-fishers-club, draycote-water-trout-fishery, blithfield-anglers, grafham-water-trout-fishery, pitsford-water-trout-fishery, rutland-water-trout-fishery, otby-trout-lake, kilnsey-park-fly-fishing-lakes, blagdon-lake-trout-fishery, wimbleball-fly-fishery, hatchlands-trout-farm, flowers-farm-trout-lakes, exe-valley-fly-fishing, blencarn-lake-fly-fishing, new-mills-trout-fishing-park, nt-crummock-water, nt-loweswater, cogra-moss-trout-fishery, barrow-aa-poaka-beck-reservoir, waterside-parks-derwent-reservoir, waterside-parks-grassholme-reservoir, waterside-parks-balderhead-reservoir, waterside-parks-cow-green-reservoir, waterside-parks-fontburn-reservoir, waterside-parks-kielder-water, chatton-trout-fishery, thrunton-long-crag-trout-fishery, sweethope-loughs, avac-coatenhill-east-allen

## Trial file composition

| venue_id | county | venue_type | booking_type | categories | fishing_type | #species | street blank |
|---|---|---|---|---|---|---|---|
| oasis-lakes | Lincolnshire | commercial_fishery | walk_up | 3 | Carp,Coarse,Specimen | 16 |  |
| crt-ww-caldon-canal | Staffordshire | canal_crt | walk_up | 3,7 | Coarse | 0 | yes |
| felton-fence-fisheries | Northumberland | commercial_fishery | walk_up | 3 | Coarse | 0 |  |
| hemsworth-water-park | West Yorkshire | council_water | walk_up | 3,6 | Coarse | 0 |  |
| abingdon-tc-river-thames | Oxfordshire | river_stretch | walk_up | 9 | Coarse,River | 0 | yes |
| bathampton-aa-hunstrete | Somerset | club_water | members_only | 3,4 | Carp,Coarse,Match | 7 | yes |
| avon-springs-fishing-lakes | Wiltshire | trout_fishery | prebook | 10 | Trout | 4 |  |
| baulking-lake-faringdon | Oxfordshire | commercial_fishery | group_only | 5,8 | Carp | 1 |  |
| ellerdine-lakes-trout-fishery | Shropshire | trout_fishery | walk_up | 10 | Trout,Game | 5 |  |
| spring-view-fisheries-ince | Greater Manchester | commercial_fishery | walk_up | 3 | Carp,Coarse,Specimen | 12 |  |
| aac-westminster-pool | Bedfordshire | club_water | members_only | 3,4 | Carp,Coarse | 4 |  |
| albans-lakes | Hertfordshire | commercial_fishery | walk_up | 3 | Carp,Coarse,Match | 5 |  |
| alders-farm-fishery-great-brickhill | Buckinghamshire | commercial_fishery | walk_up | 3 | Carp,Coarse,Match | 2 |  |
| alderwood-ponds-steyning | West Sussex | commercial_fishery | walk_up | 3 | Carp,Coarse | 6 |  |
| amazon-wood-fishery | East Sussex | commercial_fishery | walk_up | 3 | Carp,Coarse | 8 |  |
| angel-lakes-birtley | Tyne and Wear | commercial_fishery | walk_up | 3 | Carp,Coarse | 14 |  |
| apps-court-lakes-walton-on-thames | Surrey | commercial_fishery | members_only | 3 | Carp,Coarse,Match | 7 |  |
| arnfield-fly-fishery | Derbyshire | trout_fishery | walk_up | 10 | Trout | 4 |  |
| ashford-as-singleton-lake | Kent | club_water | members_only | 3,4 | Carp,Coarse | 4 |  |
| bank-end-fisheries | South Yorkshire | commercial_fishery | walk_up | 3 | Carp,Coarse,Match,Specimen | 7 |  |

No rows without coordinates are in the trial. The docs list lat/long as mandatory, so those rows are not importable as they stand.
