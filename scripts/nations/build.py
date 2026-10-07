import json, list as l
d=json.load(open('geo.json'))
def ll(name,country,kind):
    x=d[name+'|'+country+'|'+kind][0]; return float(x['lat']),float(x['lon'])
W='Wales'
members={'Clwyd':['Conwy','Denbighshire','Flintshire','Wrexham'],'Dyfed':['Carmarthenshire','Ceredigion','Pembrokeshire']}
big={'Dyfed','Argyll and Bute','Dumfries and Galloway','Scottish Borders','Perth and Kinross','Na h-Eileanan Siar','Shetland Islands','Orkney Islands','Fermanagh and Omagh','Highland','Aberdeenshire'}
# areas whose top Nominatim hit was a building, not the area: use the town of the same name (the council seat)
seat={('Conwy',W):None,('Wrexham',W):('Wrexham',W),('Swansea',W):('Swansea',W),('Bridgend',W):('Bridgend',W),('Cardiff',W):('Cardiff',W),('Newport',W):('Newport',W)}
rows=[]
for e in l.L:
    n,c,k=e['name'],e['country'],e['kind']
    if n in members:
        pts=[ll(m,W,'area') for m in members[n]]
        lat=sum(p[0] for p in pts)/len(pts); lon=sum(p[1] for p in pts)/len(pts)
    elif (n,c) in seat and k=='area' and seat[(n,c)]:
        lat,lon=ll(seat[(n,c)][0],c,'town')
    else:
        lat,lon=ll(n,c,k)
    rows.append([n,k,e['parent'],c,round(lat,4),round(lon,4),e['aliases'],50 if n in big else 25])
def php(v):
    if isinstance(v,str): return "'"+v.replace('\\','\\\\').replace("'","\\'")+"'"
    if isinstance(v,list): return 'array( '+', '.join(php(x) for x in v)+' )' if v else 'array()'
    return repr(v)
out=["<?php","/**"," * 1.5.55 NATIONS: places in Wales, Scotland and Northern Ireland for search (no venues needed): Welsh principal areas and"," * preserved counties, Scottish council areas, NI districts and the main towns, with their Welsh / other official aliases."," * Rows: array( name, kind (area|preserved|district|town), council area / county, country, lat, lon, aliases, search radius miles )."," * Centres: Nominatim search, 7 Oct 2026 (Clwyd and Dyfed: the mean of their principal areas). Built by"," * /workspace/launch/nations-launch/gaz/build.py. Contains data © OpenStreetMap contributors, ODbL 1.0"," * (https://www.openstreetmap.org/copyright)."," */","defined( 'ABSPATH' ) || exit;","return array("]
for r in rows: out.append('\t'+php(r)+',')
out.append(');'); 
open('/workspace/repo-staging/theme/ukfd-child/inc/data/uk-places-nations.php','w').write('\n'.join(out)+'\n')
print(len(rows))
