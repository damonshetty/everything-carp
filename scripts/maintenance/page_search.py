import json,glob,sys,re
dom=sys.argv[1]; kws=sys.argv[2:]
for f in glob.glob(f'reread-b*/pages/*{dom}*')+glob.glob(f'/workspace/page-cache/pages/*{dom}*'):
    try: j=json.load(open(f))
    except Exception as e: continue
    for p in (j.get('pages') or []) if isinstance(j,dict) else []:
        t=p.get('text') or ''
        if any(k.lower() in t.lower() for k in kws):
            print('#',f.split('/')[-1],p.get('final') or p.get('url'))
            for k in kws:
                for m in re.finditer(re.escape(k),t,re.I):
                    print('   ..',t[max(0,m.start()-300):m.end()+700].replace('\n',' | ')); break
