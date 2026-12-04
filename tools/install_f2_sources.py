#!/usr/bin/env python3
"""Import only the independently reviewed byte-identical public F2 resources."""
import hashlib, pathlib, sys, zipfile
from official_sources import zip_members
ROOT=pathlib.Path(__file__).resolve().parents[1]
OUT=ROOT/'resources/official/f2'
PINS={
 'efiskalizacija.zip':('7ca59ff821069acee929fc53f9872670206b831d034f70c27960cb1d2346eebd', {
  'eFiskalizacijaService.wsdl':('efis/wsdl/eFiskalizacijaService.wsdl','99d14094aba58b18aadcd5d9dd8814b4288ba1256b75ecf1e6608843c4f1f0b4'),
  'eFiskalizacijaSchema.xsd':('efis/schema/eFiskalizacijaSchema.xsd','72e2825404f86eba5ade177e055e0ccfc19245f60e312efda7b50477a8045322')}),
 'eizvjestavanje.zip':('a559b9ef7dc413ada4b81cc6ce56030f1efc1e0abf8e7f2712d834080ae79103',{
  'eIzvjestavanjeSchema/eIzvjestavanjeSchema.xsd':('eiz/schema/eIzvjestavanjeSchema.xsd','1d14bafa024bb3b4789413a15462e1acd7ce1b09b1cd094219f5cb7909d2a04f'),
  'eIzvjestavanjeSchema/eIzvjestavanjeService.wsdl':('eiz/wsdl/eIzvjestavanjeService.wsdl','e562b6a99521f20d60e203e06aba76efd524a5ebf87d22c8468ebe975a582e16')})
}
DS='b5dc8ff871278af321723ce0ea0489ee8a3b95e282254f9fd774f91ed4fc0932'
def sha(b):return hashlib.sha256(b).hexdigest()
def main():
 if len(sys.argv)!=2:raise SystemExit('usage: install_f2_sources.py STAGING')
 staged=pathlib.Path(sys.argv[1]); payload={}
 for name,(pin,members) in PINS.items():
  archive=staged/name
  if sha(archive.read_bytes())!=pin:raise ValueError('Unreviewed source '+name)
  if {m['path'] for m in zip_members(archive)}!=set(members):raise ValueError('Unexpected archive members')
  with zipfile.ZipFile(archive) as z:
   for name,(dest,expected) in members.items():
    data=z.read(name)
    if sha(data)!=expected:raise ValueError('Unreviewed member '+name)
    payload[dest]=data
 ds=ROOT/'resources/official/educ/Fiskalizacija-WSDL-EDUC_v1.10/Fiskalizacija-WSDL-EDUC_v1.10/schema/xmldsig-core-schema.xsd'
 data=ds.read_bytes()
 if sha(data)!=DS:raise ValueError('XMLDSig dependency mismatch')
 for kind in ('efis','eiz'):payload[kind+'/schema/xmldsig-core-schema.xsd']=data
 for path,data in payload.items():
  target=OUT/path
  if target.exists() and target.read_bytes()!=data:raise ValueError('Refusing to overwrite '+path)
 for path,data in payload.items():
  target=OUT/path;target.parent.mkdir(parents=True,exist_ok=True)
  target.write_bytes(data); print('PASS pinned source',path,sha(data))
if __name__=='__main__':main()
