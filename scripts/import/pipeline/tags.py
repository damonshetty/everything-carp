"""Controlled vocabulary for species_tags and fishing_type (see format-guide.md).
usage: python3 tags.py            -> (re)compute species_tags / fishing_type in carp-directory.csv and carp-lakes.csv
       from tags import species_tags, fishing_type   (used by add.py)"""
import re, csv, os, sys
CARP_VARIETIES=["Common Carp","Mirror Carp","F1 Carp","Ghost Carp","Grass Carp","Koi Carp","Crucian Carp"]
OTHER=["Barbel","Bleak","Bream","Catfish","Chub","Dace","Eel","Goldfish","Gudgeon","Ide","Minnow","Perch","Pike","Roach","Rudd","Ruffe","Sturgeon","Tench","Zander","Trout","Rainbow Trout","Brown Trout","Blue Trout","Tiger Trout","Sea Trout","Salmon","Grayling"]   # game/trout species added 2026-09-27 (rivers + trout scope change)
VOCAB=["Carp"]+CARP_VARIETIES+OTHER
FISHING_TYPES=["Carp","Coarse","Match","Specimen","Trout","Game","River"]
TROUTS={"Trout","Rainbow Trout","Brown Trout","Blue Trout","Tiger Trout","Sea Trout"}
GAME={"Salmon","Sea Trout"}
NON_COARSE={"Sturgeon","Goldfish","Grayling","Salmon"}|TROUTS          # never make a row 'Coarse' on their own
TRUE_CARP={"Common Carp","Mirror Carp","F1 Carp","Ghost Carp","Koi Carp"}   # these add plain 'Carp'; Crucian and Grass do not
RULES=[(r'crucian',"Crucian Carp"),(r'\bf1',"F1 Carp"),(r'ghost',"Ghost Carp"),(r'grass',"Grass Carp"),(r'\bkoi',"Koi Carp"),
 (r'mirror',"Mirror Carp"),(r'\bcommons?\b',"Common Carp"),(r'barbel',"Barbel"),(r'bream|skimmer',"Bream"),(r'catfish|\bwels\b',"Catfish"),
 (r'\bchub',"Chub"),(r'\bdace',"Dace"),(r'\beels?\b',"Eel"),(r'goldfish',"Goldfish"),(r'gudgeon',"Gudgeon"),(r'\bide\b|\borfe',"Ide"),
 (r'perch',"Perch"),(r'\bpike',"Pike"),(r'\broach',"Roach"),(r'\brudd',"Rudd"),(r'\bruffe',"Ruffe"),(r'sturgeon',"Sturgeon"),(r'\btench',"Tench"),(r'trout',"Trout"),
 (r'\bbleak\b',"Bleak"),(r'\bminnows?\b',"Minnow"),(r'zander',"Zander"),(r'rainbow',"Rainbow Trout"),(r'brown trout|\bbrownies?\b',"Brown Trout"),(r'blue trout|\bblues?\b(?= trout)',"Blue Trout"),
 (r'tiger trout',"Tiger Trout"),(r'sea trout|sewin',"Sea Trout"),(r'salmon',"Salmon"),(r'grayling',"Grayling")]
def split_species(s):
    out=[];depth=0;cur=''
    for ch in s:
        if ch=='(' : depth+=1
        if ch==')' : depth=max(0,depth-1)
        if ch==';' and depth==0: out.append(cur.strip()); cur=''
        else: cur+=ch
    if cur.strip(): out.append(cur.strip())
    return out
def entry_tags(e):
    t=e.lower()
    t=re.sub(r'\bno\s+(mirror or common carp|mirror|common|carp|barbel|\w+)','',t)   # negations, e.g. 'Bream (no Barbel)'
    tags={tag for pat,tag in RULES if re.search(pat,t)}
    rest=re.sub(r'crucian(s| carp)?|grass carp|carp (nets?|sacks?|care|friendly)','',t)
    if re.search(r'\bcarp\b',rest) or 'leather' in t: tags.add("Carp")
    if tags & TRUE_CARP: tags.add("Carp")
    return tags
def species_tags(species):
    tags=set()
    for e in split_species(species or ''): tags|=entry_tags(e)
    return ",".join(t for t in VOCAB if t in tags)
MATCH=re.compile(r'\bmatch(es)?\b|\bmatch[- ](lake|fishing|pegs?|anglers?|venue|water|weights?|bookings?)',re.I)
NOMATCH=re.compile(r'\bno (open )?match(es| fishing)?\b|\bno [a-z]+(?: [a-z]+)? (?:or|and|nor) (?:open )?match(es)?\b|\bmatch(es)? (and \w+ )?(are )?not (allowed|permitted)|name match|match-style|(keepnets?|nets)[^|.;]{0,40}(except|only|outside)[^|.;]{0,25}match(es)?',re.I)
NOSPEC=re.compile(r'specimen (group|permit)',re.I)
SPEC=re.compile(r'specimen|\bbig[- ](fish|carp)\b',re.I)
TEXT_A=["post_title","post_content","post_category","venue_type","location_notes","price_notes","key_rules","facilities_notes","membership_notes","lake_names"]
TEXT_B=["lake_name","lake_notes"]
def fishing_type(tags_str,text,river=False):
    tags=set(filter(None,tags_str.split(','))); out=[]
    if "Carp" in tags: out.append("Carp")
    if tags-({"Carp"}|TRUE_CARP|NON_COARSE): out.append("Coarse")
    txt=NOMATCH.sub(' ',text or '')
    if MATCH.search(txt): out.append("Match")
    if SPEC.search(NOSPEC.sub(' ',text or '')): out.append("Specimen")
    if tags & TROUTS: out.append("Trout")
    if tags & GAME: out.append("Game")
    if river: out.append("River")
    return ",".join(out)
def text_of(r,cols): return " | ".join(r.get(c,'') for c in cols)
def apply(fnA='/workspace/carp-directory.csv',fnB='/workspace/carp-lakes.csv'):
    A=list(csv.DictReader(open(fnA,encoding='utf-8'))); B=list(csv.DictReader(open(fnB,encoding='utf-8')))
    ca=list(A[0].keys()); cb=list(B[0].keys())
    if 'species_tags' not in ca: i=ca.index('species')+1; ca[i:i]=['species_tags','fishing_type']
    if 'species_tags' not in cb: i=cb.index('species')+1; cb[i:i]=['species_tags','fishing_type']
    lakes={}
    for l in B: lakes.setdefault(l['venue_id'],[]).append(l)
    riv={r['venue_id'] for r in A if r.get('venue_type')=='river_stretch'}
    for l in B:
        l['species_tags']=species_tags(l['species'])
        l['fishing_type']=fishing_type(l['species_tags'],text_of(l,TEXT_B),l['venue_id'] in riv)
    for r in A:
        r['species_tags']=species_tags(r['species'])
        ls=lakes.get(r['venue_id'],[])
        r['fishing_type']=fishing_type(r['species_tags'],text_of(r,TEXT_A)+" | "+" | ".join(text_of(l,TEXT_B) for l in ls),r.get('venue_type')=='river_stretch')
        if not r['species'].strip() and 'species not stated' in r.get('data_gaps','') and 'Coarse' not in r['fishing_type'].split(','): r['fishing_type']=','.join(['Coarse']+[x for x in r['fishing_type'].split(',') if x])   # basic listing rule 2026-09-27
    for fn,cols,rows in [(fnA,ca,A),(fnB,cb,B)]:
        with open(fn+'.tmp','w',newline='',encoding='utf-8') as f:
            w=csv.DictWriter(f,fieldnames=cols,quoting=csv.QUOTE_ALL); w.writeheader(); w.writerows(rows)
        os.replace(fn+'.tmp',fn)
    return A,B
if __name__=='__main__':
    A,B=apply(); print('tagged',len(A),'venues',len(B),'lakes')
