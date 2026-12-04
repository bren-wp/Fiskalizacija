#!/usr/bin/env python3
"""Convert a reviewed KLASUS CSV export to Faktivo's six-digit catalog format."""
import argparse,csv,hashlib,pathlib,re,datetime,io

def normalize(text,code_column,name_column,separator,effective,expected_count):
    datetime.date.fromisoformat(effective)
    reader=csv.DictReader(io.StringIO(text),delimiter=separator)
    if not reader.fieldnames or code_column==name_column or len(set(reader.fieldnames))!=len(reader.fieldnames) or not {code_column,name_column}.issubset(reader.fieldnames): raise ValueError('Neispravni stupci')
    codes={}
    for row in reader:
        if None in row or any(v is None for v in row.values()): raise ValueError('Neispravan redak')
        code=row[code_column].strip(); name=row[name_column].strip()
        if re.fullmatch(r'[A-Z]|\d{2}(?:\.\d{1,2})?(?:\.\d)?',code): continue
        if re.fullmatch(r'\d{6}',code): code=code[:2]+'.'+code[2:4]+'.'+code[4:]
        if not re.fullmatch(r'\d{2}\.\d{2}\.\d{2}',code) or not name or len(name.encode('utf-8'))>1000 or code in codes: raise ValueError('Neispravna ili duplicirana potkategorija: '+code)
        codes[code]=name
    if not codes or len(codes)!=expected_count: raise ValueError(f'Broj potkategorija {len(codes)} ne odgovara neovisno potvrđenom broju {expected_count}')
    output=io.StringIO(newline=''); writer=csv.writer(output,delimiter=';',lineterminator='\n'); writer.writerow(['code','name','valid_from','valid_to'])
    for code,name in sorted(codes.items()): writer.writerow([code,name,effective,''])
    return output.getvalue().encode('utf-8')

def main():
    p=argparse.ArgumentParser(description=__doc__); p.add_argument('source',type=pathlib.Path); p.add_argument('destination',type=pathlib.Path); p.add_argument('--code-column',required=True); p.add_argument('--name-column',required=True); p.add_argument('--separator',choices=[';',',','\t'],default=';'); p.add_argument('--effective',required=True); p.add_argument('--expected-count',type=int,required=True); p.add_argument('--source-sha256',required=True); a=p.parse_args()
    raw=a.source.read_bytes()
    if hashlib.sha256(raw).hexdigest()!=a.source_sha256: p.error('Kontrolni zbroj izvora ne odgovara')
    result=normalize(raw.decode('utf-8-sig'),a.code_column,a.name_column,a.separator,a.effective,a.expected_count)
    with a.destination.open('xb') as f: f.write(result)
    print('SHA-256:',hashlib.sha256(result).hexdigest()); print('Potrebna je neovisna provjera sadržaja i potpunosti prije uvoza.')
if __name__=='__main__': main()
