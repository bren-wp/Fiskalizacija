#!/usr/bin/env python3
"""Development-only HR Schematron validation. XSD first, original pinned HR rules second.
Requires Java 21 and reviewed Maven dependencies. Never submits documents to CIS.
"""
import argparse, os, pathlib, shutil, subprocess, tempfile
from lxml import etree
from schema_verify import validate, parser
R=pathlib.Path(__file__).resolve().parents[1]; J=R/'integration/java'; B=R/'resources/official'

def check_xsd(xml):
    if xml.stat().st_size>2_097_152:raise ValueError('Preveliki XML')
    doc=etree.fromstring(xml.read_bytes(),parser(B/'ubl'))
    if doc.getroottree().docinfo.doctype:raise ValueError('DTD nije dopušten')
    names={
      '{urn:oasis:names:specification:ubl:schema:xsd:Invoice-2}Invoice':'UBL-Invoice-2.1.xsd',
      '{urn:oasis:names:specification:ubl:schema:xsd:CreditNote-2}CreditNote':'UBL-CreditNote-2.1.xsd'}
    if doc.tag not in names:raise ValueError('Nije UBL Invoice ili CreditNote')
    schema,=(B/'ubl').rglob(names[doc.tag]);validate(schema,xml,B/'ubl')

def main():
    p=argparse.ArgumentParser(description=__doc__);p.add_argument('--xml',type=pathlib.Path,help='Privatni lokalni XML; Maven se u ovom načinu izvršava offline.');p.add_argument('--xsd-only',action='store_true',help='Provjeri XSD bez tvrdnje o HR pravilima.');a=p.parse_args()
    with tempfile.TemporaryDirectory() as td:
        t=pathlib.Path(td); deps=t/'deps'; xml=t/'document.xml'
        if a.xml:
            if not a.xml.is_file() or a.xml.stat().st_size>2_097_152:raise ValueError('Neispravna veličina XML-a')
            xml.write_bytes(a.xml.read_bytes())
        else:
            subprocess.run(['php','tests/run.php'],cwd=R,env={**os.environ,'FAKTIVO_XML_FIXTURE':str(xml),'FAKTIVO_HR_FIXTURE':str(t/'candidate.xml')},check=True,stdout=subprocess.DEVNULL)
        check_xsd(xml)
        if not a.xml:check_xsd(t/'candidate.xml');print('PASS HR candidate official UBL XSD (not Schematron)',flush=True)
        if a.xsd_only:print('XSD only; HR Schematron not executed');return
        for exe in ('mvn','java','javac'):
            if not shutil.which(exe):raise SystemExit('BLOCK: nedostaje '+exe)
        cmd=['mvn','-B']+(['-o'] if a.xml else [])+['-f',str(J/'pom.xml'),'org.apache.maven.plugins:maven-dependency-plugin:3.8.1:copy-dependencies',f'-DoutputDirectory={deps}']
        subprocess.run(cmd,check=True,timeout=300)
        subprocess.run(['javac','-cp',str(deps/'*'),'-d',str(t),str(J/'CisSignatureAcceptance.java'),str(J/'HrSchematronAcceptance.java')],check=True)
        rules,=(B/'hr').rglob('HR-CIUS-EXT-EN16931-UBL.sch')
        result=subprocess.run(['java','-cp',os.pathsep.join([str(t),str(deps/'*')]),'HrSchematronAcceptance',str(rules),str(xml)],capture_output=True,text=True,timeout=60)
        # In self-test mode use only synthetic data. In document mode print rule IDs, not invoice contents.
        print(result.stdout)
        if a.xml:
            if result.returncode==0:print('XSD i HR Schematron: bez neuspjelih pravila; ne potvrđuje EN16931 u cijelosti, KPD katalog, razmjenu ili fiskalni prihvat.')
            elif result.returncode!=2:print('BLOCK: HR validator nije uspješno izvršen.')
            raise SystemExit(result.returncode)
        print(result.stderr)
        if result.returncode!=2 or not all(rule+' ' in result.stdout for rule in ('HR-BR-2','HR-BR-34','HR-BR-5')):raise SystemExit('FAIL: official HR rules did not reject internal fixture')
        print('PASS HR Schematron negative control.')
        command=['java','-cp',os.pathsep.join([str(t),str(deps/'*')]),'HrSchematronAcceptance',str(rules)]
        positive=subprocess.run(command+[str(t/'candidate.xml')],capture_output=True,text=True,timeout=60)
        print(positive.stdout);print(positive.stderr)
        if positive.returncode!=0:raise SystemExit('FAIL: HR candidate not accepted by original Schematron')
        print('PASS HR Schematron positive candidate (not full EN16931 or fiscal acceptance)')
        # XSD-valid regression: invalid KPD membership must be rejected by the original codelist.
        candidate=etree.parse(str(t/'candidate.xml'));ns={'cbc':'urn:oasis:names:specification:ubl:schema:xsd:CommonBasicComponents-2'}
        candidate.xpath('//cbc:ItemClassificationCode',namespaces=ns)[0].text='99.99.99'
        bad=t/'bad-kpd.xml';candidate.write(str(bad),encoding='UTF-8',xml_declaration=True);check_xsd(bad)
        negative=subprocess.run(command+[str(bad)],capture_output=True,text=True,timeout=60)
        print(negative.stdout)
        if negative.returncode!=2 or 'HR-BR-CL-' not in negative.stdout:raise SystemExit('FAIL: original HR codelist did not reject invalid KPD')
        print('PASS original HR codelist negative control')
if __name__=='__main__':main()
