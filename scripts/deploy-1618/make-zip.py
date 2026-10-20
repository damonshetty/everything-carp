# Zips <repo>/theme/ukfd-child as <out>, entries under ukfd-child/, fixed timestamps (reproducible).
import zipfile, os, sys
B = os.path.join(os.path.dirname(os.path.dirname(os.path.dirname(os.path.abspath(__file__)))), 'theme'); O = sys.argv[1]
with zipfile.ZipFile(O, 'w', zipfile.ZIP_DEFLATED) as z:
    for root, ds, fs in os.walk(B + '/ukfd-child'):
        ds[:] = sorted(d for d in ds if not d.startswith('.git'))
        for f in sorted(fs):
            if f == '.DS_Store': continue
            p = os.path.join(root, f); i = zipfile.ZipInfo.from_file(p, os.path.relpath(p, B)); i.date_time = (2026, 10, 21, 0, 0, 0); i.compress_type = zipfile.ZIP_DEFLATED
            z.writestr(i, open(p, 'rb').read())
print(len(zipfile.ZipFile(O).namelist()), 'files')
