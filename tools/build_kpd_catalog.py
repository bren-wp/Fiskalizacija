#!/usr/bin/env python3
"""Reproducible normalization of supplied DZS KPD structure + KLASUS TSV export.
Only codes and labels are distributed, not workbook metadata. No network access.
"""
import argparse,csv,hashlib,io,json,pathlib,re,zipfile
from lxml import etree
R=pathlib.Path(__file__).resolve().parents[1]
NS={'m':'http://schemas.openxmlformats.org/spreadsheetml/2006/main'}
CODE=re.compile(r'\d{2}\.\d{2}\.\d{2}\Z')
def sha(b):return hashlib.sha256(b).hexdigest()
def read_xlsx(raw):
    p=etree.XMLParser(resolve_entities=False,no_network=True,load_dtd=False)
    with zipfile.ZipFile(io.BytesIO(raw)) as z:
        def xml(name):
            if z.getinfo(name).file_size>30_000_000:raise ValueError('Preveliki XLSX dio')
            d=etree.fromstring(z.read(name),p)
            if d.getroottree().docinfo.doctype:raise ValueError('DTD nije dopušten')
            return d
        strings=[''.join(x.xpath('.//m:t/text()',namespaces=NS)) for x in xml('xl/sharedStrings.xml').xpath('m:si',namespaces=NS)]
        rows={}
        for row in xml('xl/worksheets/sheet1.xml').xpath('//m:row',namespaces=NS):
            d={}
            for c in row.xpath('m:c',namespaces=NS):
                v=c.find('m:v',NS)
                if v is not None:d[re.sub(r'\d','',c.get('r'))]=strings[int(v.text)] if c.get('t')=='s' else v.text
            code=d.get('A','').strip();name=d.get('B','').strip()
            if re.fullmatch(r'[A-Z]|\d{2}(?:\.\d{1,2})?(?:\.\d{1,2})?',code):
                if not name or code in rows:raise ValueError('Duplikat ili prazan naziv: '+code)
                rows[code]=name
        return rows

def read_tsv(raw):
    lines=raw.decode('cp1250').splitlines();head=next(i for i,s in enumerate(lines) if s.startswith('Razina1\t'))
    rows={}
    for r in csv.DictReader(lines[head:],delimiter='\t'):
        code=r['Potpuna šifra'][1:];section=r['Razina1'];full=r['Potpuna šifra']
        if not CODE.fullmatch(code) or not re.fullmatch('[A-Z]',section) or full!=section+code or r['Razina6']!=code.replace('.','') or code in rows:raise ValueError('Neispravan TSV redak: '+full)
        rows[code]={'section':section,'full_code':full,'english_export':r['Eng6'].strip(),'croatian_export':r['Hrv6'].strip()}
    return rows

def build(xlsx,tsv,expected):
    structure=read_xlsx(xlsx);leaves={k:v for k,v in structure.items() if CODE.fullmatch(k)};export=read_tsv(tsv)
    if len(expected)!=3359 or set(leaves)!=expected or set(export)!=expected:raise ValueError('Neusklađeni KPD skupovi')
    out=io.StringIO(newline='');w=csv.writer(out,delimiter=';',lineterminator='\n');w.writerow(['code','name','valid_from','valid_to'])
    for code in sorted(leaves):w.writerow([code,leaves[code],'2025-01-01','2026-12-31'])
    data={'source':'Državni zavod za statistiku (DZS), KPD 2025, priložena struktura i KLASUS izvoz','structure':structure,'entries':{k:{'section':v['section'],'full_code':v['full_code'],'name_hr':leaves[k],'name_en_export':v['english_export'],'en_contains_question_mark':'?' in v['english_export']} for k,v in sorted(export.items())}}
    return out.getvalue().encode(),(json.dumps(data,ensure_ascii=False,sort_keys=True,separators=(',',':'))+'\n').encode(),{'xlsx_sha256':sha(xlsx),'tsv_sha256':sha(tsv),'leaf_count':len(leaves),'structure_count':len(structure),'hr_label_differences':sum(leaves[k]!=export[k]['croatian_export'] for k in leaves),'en_question_mark_count':sum('?' in v['english_export'] for v in export.values())}
def main():
    p=argparse.ArgumentParser();p.add_argument('xlsx',type=pathlib.Path);p.add_argument('tsv',type=pathlib.Path);p.add_argument('destination',type=pathlib.Path);a=p.parse_args();expected=set((R/'resources/kpd/hr-validator-2026.txt').read_text().splitlines());c,j,m=build(a.xlsx.read_bytes(),a.tsv.read_bytes(),expected);a.destination.mkdir(exist_ok=True,parents=True)
    m.update({'csv_sha256':sha(c),'json_sha256':sha(j),'valid_from':'2025-01-01','valid_to':'2026-12-31','source':'DZS KPD 2025; priloženi XLSX i KLASUS TSV; oznake uspoređene s HR validatorom 13.03.2026.'})
    for name,raw in [('kpd-2025.csv',c),('kpd-2025.json',j),('kpd-2025-manifest.json',(json.dumps(m,ensure_ascii=False,indent=2)+'\n').encode())]:
        with (a.destination/name).open('xb') as f:f.write(raw)
    print(json.dumps(m,ensure_ascii=False,indent=2))
if __name__=='__main__':main()
