import csv, json, math, re, sys
R=3958.8
def mi(a,b,c,d):
    p1,p2=math.radians(a),math.radians(c); dl=math.radians(d-b); dp=p2-p1
    return 2*R*math.asin(math.sqrt(math.sin(dp/2)**2+math.cos(p1)*math.cos(p2)*math.sin(dl/2)**2))
def norm(s): return re.sub(r'[^a-z0-9 ]','',re.sub(r"[-'’]",' ',(s or '').lower())).split()
towns=[]
for r in csv.reader(open('gb5000.tsv'),delimiter='\t'):
    if int(r[14] or 0)<5000: continue
    towns.append((r[1],float(r[4]),float(r[5]),int(r[14]),r[7]))
rows=list(csv.DictReader(open('venues.tsv'),delimiter='\t'))
out={};nopin=[];stats={'venues':len(rows),'filled':0,'none_in_range':0,'no_pin':0}
for v in rows:
    try: lat=float(v['latitude']); lon=float(v['longitude'])
    except: lat=lon=0
    if not lat or not lon: stats['no_pin']+=1; nopin.append(v['post_name']); continue
    addr=' '+' '.join(norm(v['city'])+['|']+norm(v['street']))+' '
    c=[]
    for n,a,b,p,fc in towns:
        if abs(a-lat)>0.2 or abs(b-lon)>0.35: continue
        d=mi(lat,lon,a,b)
        if d>8: continue
        nn=' '.join(norm(n))
        if ' '+nn+' ' in addr: continue
        c.append((d,n,p,fc))
    c.sort(); seen=[]
    c=[x for x in c if x[3]!='PPLX'] or c
    c.sort(key=lambda x:x[0]/(x[2]**0.3))
    seen=[]
    for x in c:
        if x[1] not in seen: seen.append(x[1])
        if len(seen)==3: break
    if seen: stats['filled']+=1
    else: stats['none_in_range']+=1
    out[v['post_name']]={'id':int(v['ID']),'lat':round(lat,5),'lon':round(lon,5),'towns':', '.join(seen)}
json.dump({'source':'GeoNames cities5000 (GB, population >= 5,000), CC BY 4.0, https://download.geonames.org/export/dump/cities5000.zip, file dated 15 Oct 2026','rule':'up to 3 towns within 8 miles of the venue pin: ranked by distance divided by population^0.3 so a big town a little further away beats a small village-sized town next door (GeoNames PPLX suburb rows skipped); most relevant first, excluding any town named in the venue city/street; listed nearest first','venues':out},open('nearby-towns-1600.json','w'),indent=0,ensure_ascii=False)
print(stats, nopin[:5])
for s in ['partridge-lakes','meadow-view-fisheries']: print(s,out.get(s))
