import csv,json,collections,re
V={str(r['post_id']):r for r in json.load(open('venues.json'))}
S=collections.defaultdict(list)
for r in csv.DictReader(open('camping-scan.csv')): S[r['venue_id']].append(r)
ACCEPT={'51':'Caravan Pitches','125':'Touring Park','182':'Campsite','301':'Tent pitch','332':'tents welcome','385':'Motorhome','446':'Camping Pitches','485':'MOTORHOMES','486':'Touring Park','502':'Touring Caravan','538':'touring caravan','613':'touring caravans','615':'motorhome','620':'camping pitches','627':'touring pitch','632':'touring caravan','646':'Motorhomes','664':'TOURING PARK','692':'Touring caravans','711':'Touring Caravans','712':'Caravan pitches','719':'Touring Park','728':'electric hook','742':'touring caravans','753':'Caravan Site','1352':'campervan','1387':'touring caravan','1405':'campervans','610':'Caravan Park'}
CHECK={'436':'Menu lists a farm "Caravan Site"; not clear it is at the fishery','444':'Caravan site is half a mile from the lakes (separate postcode)','575':'Menu lists "Hollowell Campsite"; quote found is from Alton Water camping page','306':'Text is Park Holidays group-wide, not Chichester-specific','299':'Hook-up is per swim for camper vans at the swim - fishing, not a campsite'}
P=['tent','touring','campervan','motorhome','camp','pitch','hook']
def best(v,m):
    L=[r for r in S[v] if r['match'].lower()==m.lower()] or S[v]
    return max(L,key=lambda r:sum(p in r['evidence_quote'].lower() for p in P))
with open('camping-candidates.csv','w',newline='') as f:
    w=csv.writer(f); w.writerow(['venue_id','name','status','current_types','evidence_quote','source_url','note'])
    for v in sorted(list(ACCEPT)+list(CHECK),key=int):
        r=best(v,ACCEPT.get(v,'x'))
        w.writerow([v,V[v]['post_title'],'ADD' if v in ACCEPT else 'CHECK',V[v]['accommodation_types'] or '',r['evidence_quote'].strip(),r['source_url'],CHECK.get(v,'')])
CAMP={'camping','caravans','hook-ups'}
with open('would-move.csv','w',newline='') as f:
    w=csv.writer(f); w.writerow(['venue_id','name','current_types','accommodation_text','was_in','now_in'])
    n=0
    for v,r in sorted(V.items(),key=lambda x:int(x[0])):
        t={x.strip() for x in (r['accommodation_types'] or '').split(',') if x.strip()}
        if t and t<=CAMP:
            n+=1; w.writerow([v,r['post_title'],','.join(sorted(t)),r['accommodation'] or '','Accommodation','Camping & caravans only'])
print('accept',len(ACCEPT),'check',len(CHECK),'would-move',n)
