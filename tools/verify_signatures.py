#!/usr/bin/env python3
"""Local Java XMLDSig acceptance and official XSD checks; no network or production data."""
import argparse, os, pathlib, subprocess, tempfile
from schema_verify import validate
R=pathlib.Path(__file__).resolve().parents[1]
B=R/'resources/official/educ'
def main():
    parser=argparse.ArgumentParser(description=__doc__);parser.add_argument('--require-php',action='store_true');args=parser.parse_args()
    schema,=B.rglob('FiskalizacijaSchema.xsd')
    with tempfile.TemporaryDirectory() as td:
        t=pathlib.Path(td); src=t/'request.xml'; out=t/'signed.xml'
        subprocess.run(['php','tests/run.php'],cwd=R,env={**os.environ,'FAKTIVO_CIS_FIXTURE':str(src),'FAKTIVO_SIGNED_FIXTURE_DIR':str(t)},check=True,stdout=subprocess.DEVNULL)
        subprocess.run(['javac','-d',str(t),str(R/'integration/java/CisSignatureAcceptance.java')],check=True)
        command=['java','-cp',str(t),'CisSignatureAcceptance']
        subprocess.run(command+['self',str(src),str(out)],check=True)
        validate(schema,out,B);print('PASS Java signed request against supplied CIS XSD')
        if (t/'php-signed.xml').is_file():
            validate(schema,t/'php-signed.xml',B);subprocess.run(command+['verify',str(t/'php-signed.xml'),str(t/'php-cert.pem')],check=True)
        elif args.require_php:raise SystemExit('FAIL: PHP XMLDSig fixture unavailable')
        else:print('BLOCK PHP XMLDSig: DOM/Composer unavailable')
if __name__=='__main__':main()
