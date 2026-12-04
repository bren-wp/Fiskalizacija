#!/usr/bin/env python3
"""Extract exact KPD code membership from the supplied, pinned March 2026 HR Schematron.
This is not a DZS description catalogue, and it is not the 2027 revision.
"""
import argparse, hashlib, pathlib, re
from lxml import etree
ROOT=pathlib.Path(__file__).resolve().parents[1]
PIN='9ea60aedc68eb46be421f277df7462780d16d1528e7f9a9bdd9ef2ac9123a41a'
TARGET=ROOT/'resources/kpd/hr-validator-2026.txt'
def extract():
    p,=(ROOT/'resources/official/hr').rglob('HR-CIUS-EXT-EN16931-UBL-codes.sch')
    raw=p.read_bytes()
    if hashlib.sha256(raw).hexdigest()!=PIN:raise ValueError('Nepoznata verzija službenog popisa')
    root=etree.fromstring(raw,etree.XMLParser(resolve_entities=False,no_network=True,load_dtd=False))
    if root.getroottree().docinfo.doctype:raise ValueError('DTD')
    tests=root.xpath('//*[local-name()="rule" and @context="cac:CommodityClassification/cbc:ItemClassificationCode"]/*[local-name()="assert"]/@test')
    if len(tests)!=1:raise ValueError('Neočekivano pravilo')
    groups=re.findall(r"contains\(' ((?:\d{2}\.\d{2}\.\d{2} )+)'",tests[0])
    if len(groups)!=1:raise ValueError('Neočekivana struktura popisa')
    codes=groups[0].split()
    if len(codes)!=3359 or len(set(codes))!=3359 or codes!=sorted(codes):raise ValueError('Nepotpun ili izmijenjen popis')
    return ('\n'.join(codes)+'\n').encode('ascii')
def main():
    p=argparse.ArgumentParser(description=__doc__);p.add_argument('--write',action='store_true');a=p.parse_args();data=extract()
    if a.write:TARGET.parent.mkdir(parents=True,exist_ok=True);TARGET.write_bytes(data)
    if TARGET.read_bytes()!=data:raise SystemExit('FAIL: izvedeni popis nije jednak izvornom pravilu')
    print('PASS 3359 KPD oznaka iz HR Schematrona; bez naziva i bez verzije 2027.')
    print(hashlib.sha256(data).hexdigest())
if __name__=='__main__':main()
