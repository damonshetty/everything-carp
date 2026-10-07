import json,time,requests,sys
import list as l
out={}
try: out=json.load(open('geo.json'))
except Exception: pass
H={'User-Agent':'EverythingCarp-gazetteer/1.0 (one-off build, 184 lookups)'}
for e in l.L:
    k=e['name']+'|'+e['country']+'|'+e['kind']
    if k in out: continue
    r=requests.get('https://nominatim.openstreetmap.org/search',params={'q':e['q'],'format':'jsonv2','countrycodes':'gb','limit':3},headers=H,timeout=30).json()
    out[k]=[{'lat':x['lat'],'lon':x['lon'],'cls':x.get('category'),'type':x.get('type'),'dn':x['display_name'][:140]} for x in r]
    json.dump(out,open('geo.json','w'),indent=0)
    time.sleep(1.1)
print('done',len(out))
