#!/usr/bin/env python3
"""Download public source artifacts into a new private staging directory. Never activate them."""
import argparse, hashlib, json, os, pathlib, ssl, urllib.request, urllib.parse, zipfile, stat, tempfile

SOURCES = {
    'efiskalizacija.zip': 'https://porezna.gov.hr/fiskalizacija/api/dokumenti/175',
    'eizvjestavanje.zip': 'https://porezna.gov.hr/fiskalizacija/api/dokumenti/187',
    'cis-educ.zip': 'https://porezna-uprava.gov.hr/UserDocsImages/Fiskalizacija/Tehni%C4%8Dke%20specifikacije/Fiskalizacija-WSDL-EDUC_v1.10.zip',
    'cis-prod.zip': 'https://porezna-uprava.gov.hr/UserDocsImages/Fiskalizacija/Tehni%C4%8Dke%20specifikacije/Fiskalizacija-WSDL-PROD_v1.10.zip',
    'hr-validator.bin': 'https://porezna.gov.hr/fiskalizacija/api/dokumenti/197',
    'ubl21.bin': 'https://porezna.gov.hr/fiskalizacija/api/dokumenti/198',
    'kpd-2025.html': 'https://narodne-novine.nn.hr/clanci/sluzbeni/full/2024_12_151_2491.html',
    'kpd-2027-amendment.html': 'https://narodne-novine.nn.hr/clanci/sluzbeni/2026_10_119_1423.html',
}
HOSTS = {'porezna-uprava.gov.hr','porezna.gov.hr','narodne-novine.nn.hr'}
MAX_BYTES=64*1024*1024

def check_url(url):
    u=urllib.parse.urlsplit(url)
    if u.scheme!='https' or u.hostname not in HOSTS or u.username or u.password or u.port not in (None,443):
        raise ValueError('Nedopuštena adresa izvora')

class Redirect(urllib.request.HTTPRedirectHandler):
    def redirect_request(self, req, fp, code, msg, headers, newurl):
        check_url(newurl)
        return super().redirect_request(req,fp,code,msg,headers,newurl)

def sha(data): return hashlib.sha256(data).hexdigest()

def zip_members(data_path):
    """Inventory only: no automatic extraction or code execution."""
    with zipfile.ZipFile(data_path) as z:
        seen=set(); total=0; result=[]
        if len(z.infolist())>3000: raise ValueError('Previše stavki u ZIP-u')
        for entry in z.infolist():
            name=entry.filename; parts=pathlib.PurePosixPath(name).parts
            if not parts or name.startswith('/') or '\\' in name or ':' in name or '..' in parts or any(ord(c)<32 for c in name): raise ValueError('Nesigurna ZIP putanja')
            key='/'.join(parts).casefold()
            if key in seen: raise ValueError('Duplicirana ZIP putanja')
            seen.add(key)
            if stat.S_ISLNK(entry.external_attr>>16) or entry.flag_bits & 1: raise ValueError('Nedopuštena ZIP stavka')
            total+=entry.file_size
            if total>128*1024*1024: raise ValueError('Prevelika raspakirana arhiva')
            if not entry.is_dir():
                content=z.read(entry)
                result.append({'path':name,'bytes':len(content),'sha256':sha(content)})
        return result

def download(name, url, target):
    check_url(url)
    opener=urllib.request.build_opener(Redirect(),urllib.request.HTTPSHandler(context=ssl.create_default_context()))
    with opener.open(urllib.request.Request(url,headers={'User-Agent':'Faktivo source verification/0.8'}),timeout=30) as r:
        check_url(r.geturl()); final=r.geturl(); data=r.read(MAX_BYTES+1)
    if not data or len(data)>MAX_BYTES: raise ValueError('Nedopuštena veličina')
    if name.endswith('.zip') and not data.startswith(b'PK\x03\x04'): raise ValueError('Odgovor nije ZIP')
    if name.endswith('.bin') and data.lstrip().lower().startswith((b'<!doctype html',b'<html')): raise ValueError('HTML umjesto službene datoteke')
    if name.endswith('.html') and b'<html' not in data[:8192].lower(): raise ValueError('Odgovor nije očekivani HTML')
    path=target/name; path.write_bytes(data)
    result={'url':url,'final_url':final,'bytes':len(data),'sha256':sha(data),'review_required':True}
    if zipfile.is_zipfile(path):
        try: result['members']=zip_members(path)
        except Exception: path.unlink(); raise
    elif name.endswith('.zip'): path.unlink(); raise ValueError('Neispravna arhiva')
    return result

def main():
    p=argparse.ArgumentParser(description=__doc__); p.add_argument('destination',type=pathlib.Path); p.add_argument('--only',choices=SOURCES,nargs='+'); args=p.parse_args()
    root=args.destination.resolve(); public=(pathlib.Path(__file__).resolve().parents[1]/'public').resolve()
    if root==public or public in root.parents: p.error('Odredište mora biti izvan javnog web direktorija')
    os.umask(0o077); root.mkdir(mode=0o700,parents=False,exist_ok=False)
    manifest={'state':'staged-not-trusted','files':{},'errors':{}}
    for name in args.only or SOURCES:
        try: manifest['files'][name]=download(name,SOURCES[name],root); print('PREUZETO',name)
        except Exception as e: manifest['errors'][name]=type(e).__name__+': '+str(e); print('NEUSPJELO',name,manifest['errors'][name])
    (root/'manifest.json').write_text(json.dumps(manifest,ensure_ascii=False,indent=2)+'\n',encoding='utf-8')
    return int(bool(manifest['errors']))

if __name__=='__main__': raise SystemExit(main())
