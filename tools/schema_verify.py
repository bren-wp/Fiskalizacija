#!/usr/bin/env python3
"""Independent local XSD validation. Requires lxml. Does not perform HR CIUS Schematron."""
import argparse, hashlib, pathlib, urllib.parse
from lxml import etree

class LocalOnly(etree.Resolver):
    def __init__(self,root): self.root=root.resolve()
    def resolve(self,url,pubid,context):
        u=urllib.parse.urlsplit(url)
        if u.scheme not in ('','file') or u.netloc: raise ValueError('Vanjski XML resurs nije dopušten')
        p=pathlib.Path(urllib.parse.unquote(u.path))
        if not p.is_absolute(): p=self.root/p
        p=p.resolve(strict=True)
        if not p.is_relative_to(self.root) or not p.is_file(): raise ValueError('XML resurs izvan odobrenog direktorija')
        return self.resolve_filename(str(p),context)

def parser(root):
    p=etree.XMLParser(resolve_entities=False,no_network=True,load_dtd=False,huge_tree=False)
    p.resolvers.add(LocalOnly(root)); return p

def parse_file(path,root):
    path=path.resolve(strict=True)
    if not path.is_relative_to(root.resolve()) or path.stat().st_size>64*1024*1024: raise ValueError('Nedopuštena XML datoteka')
    doc=etree.parse(str(path),parser(root))
    if doc.docinfo.doctype and not (path.name == 'UBL-xmldsig-core-schema-2.1.xsd' and hashlib.sha256(path.read_bytes()).hexdigest() == '92fcf626208d0641846fea1e65c49e4e756cba6c61c77841da3492d30bc2b0cb'): raise ValueError('DTD nije dopušten')
    return doc

def validate(schema,xml,root):
    root=root.resolve(strict=True)
    # Inspect all XML schema dependencies before handing them to the compiler.
    seen=set()
    def inspect(p):
        p=p.resolve(strict=True)
        if p in seen:return
        if len(seen)>=1000: raise ValueError('Previše shema')
        seen.add(p); doc=parse_file(p,root)
        for n in doc.xpath('//*[namespace-uri()="http://www.w3.org/2001/XMLSchema" and (local-name()="import" or local-name()="include" or local-name()="redefine")]'):
            loc=n.get('schemaLocation')
            if not loc: raise ValueError('Nedostaje lokalna lokacija sheme')
            if n.xpath('ancestor-or-self::*/@xml:base',namespaces={'xml':'http://www.w3.org/XML/1998/namespace'}): raise ValueError('XML base nije dopušten')
            u=urllib.parse.urlsplit(loc)
            if u.scheme or u.netloc or u.query or u.fragment or loc.startswith('/'): raise ValueError('Vanjski import nije dopušten')
            inspect(p.parent/urllib.parse.unquote(u.path))
        return doc
    doc=inspect(schema); compiled=etree.XMLSchema(doc)
    # Parse invoice separately; do not allow imports/entity access from invoice directory.
    data=xml.read_bytes()
    if len(data)>8*1024*1024: raise ValueError('Preveliki XML')
    target=etree.fromstring(data,parser(root))
    if target.getroottree().docinfo.doctype: raise ValueError('DTD nije dopušten')
    compiled.assertValid(target)
    return {str(p.relative_to(root)):hashlib.sha256(p.read_bytes()).hexdigest() for p in sorted(seen)}

def main():
    p=argparse.ArgumentParser(description=__doc__);p.add_argument('root',type=pathlib.Path);p.add_argument('schema',type=pathlib.Path);p.add_argument('xml',type=pathlib.Path);a=p.parse_args()
    for name,digest in validate(a.schema,a.xml,a.root).items(): print(digest,name)
    print('XSD: PROLAZ. Ne potvrđuje HR CIUS/EXT, službeno podrijetlo ni fiskalni prihvat.')
if __name__=='__main__':main()
