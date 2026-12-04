#!/usr/bin/env python3
"""Local PHP OpenSSL / libxml / Java XMLDSig interoperability. No production transport.
The lxml path tests the cryptographic primitives and canonical bytes, not the PHP DOM signer.
With --require-dom, additionally require the real PHP signed-root verifier.
"""
import argparse, base64, hashlib, os, pathlib, subprocess, tempfile
from lxml import etree
from schema_verify import validate
R=pathlib.Path(__file__).resolve().parents[1]; B=R/'resources/official/educ'
DS='http://www.w3.org/2000/09/xmldsig#'; EX='http://www.w3.org/2001/10/xml-exc-c14n#'; CIS='http://www.apis-it.hr/fin/2012/types/f73'
def canonical(node):return etree.tostring(node,method='c14n',exclusive=True,with_comments=False)
def check(b,label):
    if not b:raise RuntimeError(label)
    print('PASS '+label,flush=True)
def main():
    a=argparse.ArgumentParser(description=__doc__);a.add_argument('--require-dom',action='store_true');args=a.parse_args()
    schema,=B.rglob('FiskalizacijaSchema.xsd')
    with tempfile.TemporaryDirectory() as td:
        t=pathlib.Path(td); src=t/'request.xml'
        subprocess.run(['php','tests/run.php'],cwd=R,env={**os.environ,'FAKTIVO_CIS_FIXTURE':str(src)},check=True,stdout=subprocess.DEVNULL)
        subprocess.run(['javac','-d',str(t),str(R/'integration/java/CisSignatureAcceptance.java')],check=True)
        php=lambda mode:subprocess.run(['php','tests/interop_crypto.php',mode,str(t)],cwd=R)
        java=['java','-cp',str(t),'CisSignatureAcceptance']
        php('key').check_returncode()
        parser=etree.XMLParser(resolve_entities=False,no_network=True,load_dtd=False)
        root=etree.fromstring(src.read_bytes(),parser)
        digest=base64.b64encode(hashlib.sha256(canonical(root)).digest()).decode()
        sig=etree.SubElement(root,'{'+DS+'}Signature',nsmap={'ds':DS})
        def node(parent,name,text=None,**attrs):
            e=etree.SubElement(parent,'{'+DS+'}'+name,**attrs);e.text=text;return e
        si=node(sig,'SignedInfo');node(si,'CanonicalizationMethod',Algorithm=EX);node(si,'SignatureMethod',Algorithm='http://www.w3.org/2001/04/xmldsig-more#rsa-sha256')
        ref=node(si,'Reference',URI='#RacunZahtjev');ts=node(ref,'Transforms');node(ts,'Transform',Algorithm=DS+'enveloped-signature');node(ts,'Transform',Algorithm=EX);node(ref,'DigestMethod',Algorithm='http://www.w3.org/2001/04/xmlenc#sha256');node(ref,'DigestValue',digest)
        (t/'signed-info.bin').write_bytes(canonical(si));php('sign').check_returncode();node(sig,'SignatureValue',(t/'signature.b64').read_text())
        signed=t/'php-openssl-signed.xml';signed.write_bytes(etree.tostring(root,encoding='UTF-8',xml_declaration=True));validate(schema,signed,B)
        subprocess.run(java+['verify',str(signed),str(t/'test-cert.pem')],check=True);print('PASS PHP OpenSSL + libxml canonical XML -> Java XMLDSig + XSD',flush=True)
        # Java uses the same local test key, then PHP independently verifies the signature bytes.
        j=t/'java-signed.xml';subprocess.run(java+['sign',str(src),str(j),str(t/'test-key.pem')],check=True);validate(schema,j,B)
        r=etree.fromstring(j.read_bytes(),parser);s=r.find('{'+DS+'}Signature');info=s.find('{'+DS+'}SignedInfo');value=s.findtext('{'+DS+'}SignatureValue');expected=info.findtext('.//{'+DS+'}DigestValue')
        (t/'signed-info.bin').write_bytes(canonical(info));(t/'signature.b64').write_text(value);php('verify').check_returncode();print('PASS Java XMLDSig -> PHP OpenSSL signature verification',flush=True)
        r.remove(s);check(base64.b64encode(hashlib.sha256(canonical(r)).digest()).decode()==expected,'Independent libxml reference digest')
        r.find('.//{'+CIS+'}IznosUkupno').text='999.99';check(base64.b64encode(hashlib.sha256(canonical(r)).digest()).decode()!=expected,'Modified invoice digest rejected')
        (t/'signed-info.bin').write_bytes((t/'signed-info.bin').read_bytes()+b' ');check(php('verify').returncode==2,'Modified SignedInfo rejected by PHP')
        result=php('verify-dom')
        if result.returncode==3 and not args.require_dom:print('BLOCK real PHP DOM signed-root verification: extension missing')
        else:result.check_returncode();print('PASS Java -> actual PHP DOM signed-root verification')
if __name__=='__main__':main()
