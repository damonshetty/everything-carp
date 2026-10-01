"""Dedupe a raw name list and match against carp-directory.csv.
usage: python3 namelist.py raw.csv out_todo.csv   (raw.csv columns: name,town,link,source; link = official site if known)"""
import csv, re, sys
STOP=r'\b(the|fishery|fisheries|fishing|lakes?|pools?|ponds?|carp|coarse|complex|farm|angling|club|ac|aa|and|&|ltd|park|mere|reservoir|waters?)\b'
def norm(s): return re.sub(r'\s+',' ',re.sub(STOP,' ',re.sub(r'[^a-z0-9& ]',' ',s.lower()))).strip()
A=list(csv.DictReader(open('/workspace/carp-directory.csv',encoding='utf-8')))
have={}; lakes={}
for r in A:
    for n in [r['post_title'],re.sub(r'\(.*?\)','',r['post_title'])]:
        k=norm(n)
        if len(k)>=3: have.setdefault(k,r['venue_id'])
    for n in r['lake_names'].split(';'):
        k=norm(n)
        if len(k)>=3: lakes.setdefault(k,r['venue_id'])
def ok(a,b):
    a,b=set(a.split()),set(b.split()); s=min(a,b,key=len)
    return bool(s) and (a<=b or b<=a) and (len(s)>=2 or len(next(iter(s)))>=7)
rows={}
for r in csv.DictReader(open(sys.argv[1],encoding='utf-8')):
    k=norm(r['name'])
    if not k: continue
    if k in rows:
        rows[k]['source']=';'.join(sorted(set(rows[k]['source'].split(';')+[r['source']])))
        if not rows[k]['link'] and r['link']: rows[k]['link']=r['link']
        continue
    m=have.get(k) or next((v for h,v in have.items() if ok(k,h)),''); lm='' if m else lakes.get(k,'')
    rows[k]=dict(name=r['name'].strip(),town=r.get('town','').strip(),link=r.get('link','').strip(),source=r['source'],in_directory=m or lm,status='done' if m else ('check' if lm else 'todo'),note='matched a lake name only, verify' if lm else '')
w=csv.DictWriter(open(sys.argv[2],'w',newline='',encoding='utf-8'),fieldnames=['name','town','link','source','in_directory','status','note']); w.writeheader(); w.writerows(rows.values())
print(len(rows),'names;',sum(r['status']=='todo' for r in rows.values()),'todo')
