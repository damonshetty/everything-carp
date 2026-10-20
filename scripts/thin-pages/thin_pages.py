# Builds the permanent list of pages the 1.6.18 thin rule noindexes (town-level pages with <2 published venues).
import pymysql, csv, collections, sys
db=pymysql.connect(host='127.0.0.1',user='ec',password='ec',database='ec1611t',charset='utf8mb4')
c=db.cursor()
c.execute("select lower(country),lower(region),lower(city),country_slug,region_slug,city_slug,city,region from wp_geodir_post_locations")
slug={}
for co,re_,ci,cs,rs,ts,city,reg in c.fetchall(): slug.setdefault((co,re_,ci),(cs,rs,ts,city,reg))
c.execute("""select d.post_id,p.post_title,d.country,d.region,d.city from wp_geodir_gd_place_detail d join wp_posts p on p.ID=d.post_id
 where d.post_status='publish' and p.post_status='publish' and d.city<>''""")
town=collections.defaultdict(list); names_city={}; names_reg={}
for pid,t,co,re_,ci in c.fetchall():
    k=(co.lower(),re_.lower(),ci.lower()); town[k].append((pid,t)); names_city[k]=ci; names_reg[k]=re_
c.execute("""select tt.taxonomy,t.slug,d.post_id,p.post_title,d.country,d.region,d.city from wp_geodir_gd_place_detail d join wp_posts p on p.ID=d.post_id
 join wp_term_relationships tr on tr.object_id=d.post_id join wp_term_taxonomy tt on tt.term_taxonomy_id=tr.term_taxonomy_id and tt.taxonomy in ('gd_placecategory','gd_place_tags')
 join wp_terms t on t.term_id=tt.term_id where d.post_status='publish' and p.post_status='publish' and d.city<>''""")
term=collections.defaultdict(dict)
for tx,ts,pid,t,co,re_,ci in c.fetchall(): term[(tx,ts,co.lower(),re_.lower(),ci.lower())][pid]=t
rows=[];tot=collections.Counter();miss=0
def emit(typ,prefix,k,names):
    global miss
    s=slug.get(k)
    if not s:  # town missing from wp_geodir_post_locations: GeoDirectory slug rule
        import re as _r; sl=lambda x:_r.sub(r'[^a-z0-9]+','-',x.lower()).strip('-'); s=(sl(k[0]),sl(k[1]),sl(k[2]),names_city.get(k,k[2].title()),names_reg.get(k,k[1].title()))
    if not s: miss+=1; print('NO SLUG',typ,prefix,k,names); return
    cs,rs,tsl,city,reg=s
    u=f"https://everythingcarp.co.uk/places/{prefix}{cs}/{rs}/{tsl}/"
    tot[typ+'_all']+=1
    if len(names)<2:
        rows.append([u,typ,city,reg,len(names),'; '.join(sorted(names)),'2026-10-21']); tot[typ]+=1
for k,v in town.items(): emit('town','',k,[t for _,t in v])
for (tx,ts,*k),v in term.items():
    if tx=='gd_placecategory' and ts=='trout-fishery': continue  # already noindexed by the trout rule (indexing.php), not the thin rule
    emit('cat+town' if tx=='gd_placecategory' else 'tag+town',('category/' if tx=='gd_placecategory' else 'tags/')+ts+'/',tuple(k),list(v.values()))
order={'town':0,'cat+town':1,'tag+town':2}
rows.sort(key=lambda r:(order[r[1]],r[3].lower(),r[2].lower(),r[0]))
with open(sys.argv[1],'w',newline='') as f:
    w=csv.writer(f); w.writerow(['url','type','town','county','venue_count','venue_names','date']); w.writerows(rows)
print(dict(tot),'rows',len(rows),'noslug',miss)
