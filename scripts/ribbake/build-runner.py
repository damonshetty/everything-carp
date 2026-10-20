# Builds ec-ribbake.php. Usage: python3 build-runner.py <token-file> <out>
import sys,hashlib,base64,os,json
D=os.path.dirname(os.path.dirname(os.path.abspath(__file__)))
tok=open(sys.argv[1]).read().strip(); assert len(tok)>=32 and tok.isalnum()
j=open(os.path.join(D,'changes.json'),'rb').read(); json.loads(j)
s=open(os.path.join(D,'src/runner-template.php')).read()
for k,v in (('__TOKEN__',tok),('__B64__',base64.b64encode(j).decode()),('__JSHA__',hashlib.sha256(j).hexdigest())):
    assert k in s; s=s.replace(k,v)
open(sys.argv[2],'w').write(s); print('built',sys.argv[2])
