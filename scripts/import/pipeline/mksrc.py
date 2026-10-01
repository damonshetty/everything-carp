# usage: python3 mksrc.py AREA[,AREA2] BAK_DIRECTORY.csv [extra_lines.txt] > lines.txt
# One sources.md line per unique URL in page-cache/log.tsv for the given AREA tags; marks which new venue used each page.
import csv,re,sys
W='/workspace/'; areas=sys.argv[1].split(','); old={r['venue_id'] for r in csv.DictReader(open(W+sys.argv[2]))}
NOTE={}
for r in csv.DictReader(open(W+'carp-directory.csv')):
    if r['venue_id'] in old: continue
    for u in r['source_urls'].split('; '): NOTE.setdefault(u.strip().rstrip('/'),[]).append(r['venue_id'])
seen=set(); out=[]
for line in open(W+'page-cache/log.tsv'):
    p=line.rstrip('\n').split('\t')+['']*6; d,area,u,code,rob,flag=p[:6]
    if area not in areas or u in seen: continue
    seen.add(u); typ='[aggregator-discovery]' if 'namelist' in area else '[official]'
    what=f'not fetched: {rob}' if code=='SKIP' else f'{code}; robots {rob}'+(f'; {flag}' if flag else '')
    if typ=='[official]' and code!='SKIP':
        v=NOTE.get(u.rstrip('/')); what+=('; used for '+', '.join(sorted(set(v)))) if v else '; read, no row from this page alone'
    if typ!='[official]': what+='; name/official-link checklist only, not data'
    out.append(f'- {d[:10]} | {area.split("-")[0]} | {typ} {u} — {what}')
if len(sys.argv)>3: out+= [l.rstrip('\n') for l in open(sys.argv[3]) if l.strip()]
print('\n'.join(out))
