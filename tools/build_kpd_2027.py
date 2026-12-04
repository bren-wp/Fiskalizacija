#!/usr/bin/env python3
"""Apply reviewed NN 119/2026 HTML table amendments to the supplied DZS KPD 2025 base.
Requires a locally saved copy of the official HTML and independently checked SHA-256.
Does not activate the output or claim 2027 fiscal validator acceptance.
"""
import argparse,csv,hashlib,io,json,pathlib,re,subprocess
from lxml import html
R=pathlib.Path(__file__).resolve().parents[1]
URL='https://narodne-novine.nn.hr/clanci/sluzbeni/2026_10_119_1423.html'
CODE=re.compile(r'\d{2}\.\d{2}\.\d{2}\Z')
def changes():
    return json.loads(subprocess.check_output(['php','-r','require "app/kpd_bundled.php"; echo json_encode(kpd2027Changes(), JSON_THROW_ON_ERROR);'],cwd=R))
def build(base, raw, delta):
    if len(raw)>5_000_000:raise ValueError('Preveliki HTML')
    doc=html.fromstring(raw,parser=html.HTMLParser(encoding='utf-8',no_network=True)); text=' '.join(doc.text_content().split())
    if 'KPD 2025.' not in text or '1. siječnja 2027.' not in text or '119/2026' not in text:raise ValueError('Nije prepoznata odluka NN 119/2026')
    updates={}
    for tr in doc.xpath('//tr'):
        cells=tr.xpath('./td|./th')
        if len(cells)!=2:continue
        code=' '.join(cells[0].text_content().split())
        if not CODE.fullmatch(code):continue
        label=' '.join(cells[1].text_content().split())
        if code in updates or not label or len(label.encode())>1000:raise ValueError('Neispravna ili duplicirana stavka: '+code)
        updates[code]=label
    expected=set(delta['add'])|set(delta['rename'])
    if set(updates)!=expected:raise ValueError('HTML ne sadrži očekivani skup izmjena: nedostaje '+str(sorted(expected-set(updates)))+'; višak '+str(sorted(set(updates)-expected)))
    data={r['code']:r['name'] for r in csv.DictReader(io.StringIO(base.decode()),delimiter=';')}
    if len(data)!=3359 or not set(delta['remove'])<=data.keys() or not set(delta['rename'])<=data.keys() or set(delta['add'])&data.keys():raise ValueError('Neusklađena osnovna verzija')
    for code in delta['remove']:del data[code]
    data.update(updates)
    if len(data)!=3354:raise ValueError('Neočekivan broj stavki')
    stream=io.StringIO(newline='');w=csv.writer(stream,delimiter=';',lineterminator='\n');w.writerow(['code','name','valid_from','valid_to'])
    for code,name in sorted(data.items()):w.writerow([code,name,'2027-01-01',''])
    return stream.getvalue().encode()
def main():
    p=argparse.ArgumentParser(description=__doc__);p.add_argument('official_html',type=pathlib.Path);p.add_argument('destination',type=pathlib.Path);p.add_argument('--source-sha256',required=True);a=p.parse_args();raw=a.official_html.read_bytes()
    if hashlib.sha256(raw).hexdigest()!=a.source_sha256:p.error('Kontrolni zbroj izvora ne odgovara')
    base=(R/'resources/kpd/kpd-2025.csv').read_bytes();manifest=json.loads((R/'resources/kpd/kpd-2025-manifest.json').read_text())
    if hashlib.sha256(base).hexdigest()!=manifest['csv_sha256']:p.error('Kontrolni zbroj osnovnog kataloga ne odgovara')
    result=build(base,raw,changes())
    with a.destination.open('xb') as f:f.write(result)
    print('Izvor:',URL,'\nSHA-256:',hashlib.sha256(result).hexdigest(),'\nPrije uvoza pregledajte nazive, podrijetlo i sve izmjene. Nema automatske aktivacije.')
if __name__=='__main__':main()
