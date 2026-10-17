#!/usr/bin/env python3
"""Build the one-off live data runner for Lake exclusive (1.6.11).
   python3 build-runner.py <token-file> <out.php>
Reads lake-exclusive-1611.csv next to this script. The token is read from the file and never printed."""
import base64, csv, hashlib, json, os, sys
here = os.path.dirname(os.path.abspath(__file__))
tok = open(sys.argv[1]).read().strip()
assert len(tok) >= 32 and tok.isalnum()
rows = []
for r in csv.DictReader(open(os.path.join(here, 'lake-exclusive-1611.csv'))):
    rows.append({'id': int(r['post_id']), 'slug': r['slug'], 'lake_exclusive': 'yes', 'notes': r['lake_exclusive_notes'], 'source': r['lake_exclusive_source']})
assert len(rows) == 49 and len({r['id'] for r in rows}) == 49
fields = [
    {'htmlvar_name': 'lake_exclusive', 'frontend_title': 'Lake exclusive', 'field_type': 'select', 'data_type': 'VARCHAR', 'field_icon': 'fas fa-water',
     'frontend_desc': "Yes only when the venue's own website says you can book a whole lake (or the whole fishery) for your own group. Not for match-only or club-only hire. Leave blank when not checked or not stated. Feeds the Lake exclusive line on the venue page.",
     'option_values': ['yes : Yes', 'no : No'], 'show_in': '', 'sort_order': 219},
    {'htmlvar_name': 'lake_exclusive_notes', 'frontend_title': 'Lake exclusive notes', 'field_type': 'text', 'data_type': 'VARCHAR', 'field_icon': 'fas fa-water',
     'frontend_desc': "Facts from the venue's own website, parts separated by semicolons: lakes; anglers; price; terms (e.g. 'Bramley Lake; up to 8 anglers; from £320 per 24 hours'). Shown on the venue page.",
     'show_in': '', 'sort_order': 220},
    {'htmlvar_name': 'lake_exclusive_source', 'frontend_title': 'Lake exclusive source (admin)', 'field_type': 'url', 'data_type': 'TEXT', 'field_icon': 'fas fa-link',
     'frontend_desc': 'Official page that confirms the lake exclusive offer, and the date read, e.g. https://example.co.uk/prices/ (read 2026-10-17).',
     'for_admin_use': 1, 'show_in': '', 'sort_order': 221},
]
tag = {'name': 'Lake exclusive', 'slug': 'lake-exclusive', 'description': "Venues whose own website offers the whole lake (or the whole fishery) to book for your own group."}
payload = base64.b64encode(json.dumps({'rows': rows, 'fields': fields, 'tag': tag}, ensure_ascii=False).encode()).decode()
php = open(os.path.join(here, 'runner-template.php')).read()
php = php.replace('__PAYLOAD_SHA__', hashlib.sha256(payload.encode()).hexdigest()).replace('__PAYLOAD__', payload).replace('__TOKEN__', tok)
open(sys.argv[2], 'w').write(php)
os.chmod(sys.argv[2], 0o600)
print('runner written:', sys.argv[2], 'rows', len(rows))
