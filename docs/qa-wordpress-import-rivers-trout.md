# QA: wordpress-import-rivers-trout.csv (new-only build)

Generated 2026-09-28 13:28 (Europe/London) by `build_import.py --only-new carp-directory.v46.bak.csv`, snapshot `launch/snapshot/20260928-132838/`. Launch import files were not touched.

- New venues: 183; importable (lat/long): 117 -> `wordpress-import-rivers-trout.csv`; no coords: 66 -> `import-rivers-trout-no-coords.csv`
- pin_source in import file: {'osm_approximate': 22, 'postcode': 95}; OSM pins used: 22
- venue_type: {'river_stretch': 93, 'trout_fishery': 90}
- post_category: {'Club Water': 49, 'River Fishing': 93, 'Trout Fishery': 90}
- fishing_type: {'Carp': 47, 'Coarse': 95, 'Game': 20, 'Match': 11, 'River': 93, 'Specimen': 20, 'Trout': 128}
- species_tags in use: Carp, Crucian Carp, Barbel, Bleak, Bream, Chub, Dace, Eel, Gudgeon, Ide, Minnow, Perch, Pike, Roach, Rudd, Tench, Zander, Trout, Rainbow Trout, Brown Trout, Blue Trout, Tiger Trout, Sea Trout, Salmon, Grayling
- filled: river_name 93, stretch_description 93, close_season 48, trout_ticket_notes 106
- night_fishing_filter: {'(blank)': 121, 'No': 49, 'Yes': 13}
- lake/beat rows for these venues (carp-lakes.csv, reference only): 363
- columns: 89 (same header as the launch import)
- transform counters (whole master, before the new-only filter): {'blank lat/long filled from osm-pins.csv (pin_source=osm_approximate)': 152, "night_fishing_notes: original night_fishing wording or 'night price listed' prepended": 25, "post_tags: 'Night fishing' added (night_fishing_filter=Yes from a variant or night price)": 25}

## Problems

- none

## No-coords rows

- wdnac-great-ouse-chellington (Bedfordshire)
- tdfc-river-blackwater (Berkshire)
- uracs-river-colne-denham (Buckinghamshire)
- cfpas-river-cam (Cambridgeshire)
- obas-river-great-ouse (Cambridgeshire)
- bollin-birkin-flyfishers (Cheshire)
- middlewich-ja-river-dane (Cheshire)
- waa-river-dane-holmes-chapel (Cheshire)
- waa-river-gowy (Cheshire)
- waa-river-mersey (Cheshire)
- bcaa-bude-canal (Cornwall)
- ldac-river-fowey (Cornwall)
- ldac-river-lynher (Cornwall)
- kaa-river-derwent (Cumbria)
- kaa-river-greta (Cumbria)
- edaa-river-culm (Devon)
- rdaa-dorset-stour-throop (Dorset)
- hdaa-aire-calder-canal (East Riding of Yorkshire)
- hdaa-river-derwent (East Riding of Yorkshire)
- crowborough-daa-eridge-stream (East Sussex)
- oaps-sussex-ouse (East Sussex)
- shcac-river-cuckmere (East Sussex)
- shcac-wallers-haven (East Sussex)
- bdac-river-pant (Essex)
- rlac-river-lee-navigation (Essex)
- sdac-river-avon-fordingbridge (Hampshire)
- sutton-springs-testwood-trout-fishery (Hampshire)
- kings-weir-fishery (Hertfordshire)
- ware-ac-river-lee-navigation (Hertfordshire)
- iwfac-eastern-yar (Isle of Wight)
- cdaa-river-stour (Kent)
- mvas-river-medway (Kent)
- rfa-river-rother (Kent)
- rtwas-river-medway (Kent)
- stowting-trout-lake (Kent)
- tdapa-hexden-channel (Kent)
- tdapa-newmill-channel (Kent)
- tdapa-potmans-heath-channel (Kent)
- tdapa-river-rother (Kent)
- tdapa-the-dowels (Kent)
- tenterden-trout-waters (Kent)
- radac-river-ribble (Lancashire)
- stmichaels-aa-river-wyre (Lancashire)
- waa-river-ribble-hurst-green (Lancashire)
- wdnac-river-nene (Northamptonshire)
- bbaa-river-blyth (Northumberland)
- aoaa-martins-lane-trout (Oxfordshire)
- aoaa-river-cherwell (Oxfordshire)
- aoaa-river-evenlode (Oxfordshire)
- aoaa-river-thames (Oxfordshire)
- bdaa-river-cherwell (Oxfordshire)
- cmvaa-river-thame (Oxfordshire)
- cotswold-flyfishers-windrush (Oxfordshire)
- millets-farm-fly-fishing-club (Oxfordshire)
- barrow-tanks-trout-fishery (Somerset)
- gmaa-river-brue (Somerset)
- gmaa-south-drain (Somerset)
- fisherwick-lakes-trout-lake (Staffordshire)
- gas-river-wey (Surrey)
- wadaa-river-wey (Surrey)
- leamington-aa-river-avon-stratford (Warwickshire)
- hassocks-as-river-adur (West Sussex)
- wac-calder-hebble-horbury (West Yorkshire)
- wac-river-calder (West Yorkshire)
- sdac-river-avon-salisbury (Wiltshire)
- bransford-game-fisheries (Worcestershire)
