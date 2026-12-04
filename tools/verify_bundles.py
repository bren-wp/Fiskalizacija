#!/usr/bin/env python3
"""Offline acceptance of supplied schema files, not a fiscal or CIUS certification."""
import hashlib,json,pathlib,subprocess,tempfile,sys
from lxml import etree
from schema_verify import validate
R=pathlib.Path(__file__).resolve().parents[1]; B=R/'resources/official'
def one(key,name):
    p=list((B/key).rglob(name)); assert len(p)==1,(key,name); return p[0]
def main():
    manifest=json.loads((B/'manifest.json').read_text()); count=0
    for entry in manifest.values():
        for name,sha in entry['files'].items():
            p=(B/name).resolve(); assert p.is_relative_to(B.resolve()) and hashlib.sha256(p.read_bytes()).hexdigest()==sha; count+=1
    print(f'PASS integritet {count} datoteka')
    ns={'w':'http://schemas.xmlsoap.org/wsdl/','s':'http://schemas.xmlsoap.org/wsdl/soap/'}
    for key in ('educ','prod'):
        d=etree.parse(str(one(key,'FiskalizacijaService.wsdl'))); a=d.xpath('//w:binding/w:operation[@name="racuni"]/s:operation/@soapAction',namespaces=ns); assert len(a)==1 and a[0].endswith('/racuni'); endpoint=d.xpath('//s:address/@location',namespaces=ns); print(key,endpoint,a)
        if key=='prod': print('BLOCK PROD: priloženi WSDL pokazuje na EDUC' if any('cistest' in x for x in endpoint) else 'PROD ostaje blokiran')
    with tempfile.TemporaryDirectory() as t:
        t=pathlib.Path(t); u=t/'ubl.xml'; c=t/'cis.xml'
        import os
        subprocess.run(['php','tests/run.php'],cwd=R,env={**os.environ,'FAKTIVO_XML_FIXTURE':str(u),'FAKTIVO_CIS_FIXTURE':str(c)},check=True,stdout=subprocess.DEVNULL)
        for key,name,xml in [('educ','FiskalizacijaSchema.xsd',c),('prod','FiskalizacijaSchema.xsd',c),('ubl','UBL-Invoice-2.1.xsd',u)]:
            p=one(key,name); validate(p,xml,B/key); print('PASS XSD',key,name)
            bad=t/'bad.xml'; tree=etree.parse(str(xml)); tree.getroot().remove(tree.getroot()[0]);
            # Replace entire root with invalid namespace to guarantee a negative control.
            tree.getroot().tag='{urn:invalid}Invalid'; tree.write(str(bad))
            try: validate(p,bad,B/key)
            except etree.DocumentInvalid: print('PASS odbijen nevaljani XML',key)
            else: raise AssertionError('Invalid XML accepted')
        p=one('ubl','UBL-CreditNote-2.1.xsd'); etree.XMLSchema(etree.parse(str(p))); print('PASS kompilacija CreditNote XSD')
    sch=etree.parse(str(one('hr','HR-CIUS-EXT-EN16931-UBL.sch'))); assert sch.getroot().get('queryBinding')=='xslt2'; print('BLOCK HR CIUS: potreban XSLT2 Schematron procesor; pravila nisu izvršena')
if __name__=='__main__':main()
