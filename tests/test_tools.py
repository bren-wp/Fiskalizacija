import sys, pathlib, tempfile, zipfile, stat, unittest, hashlib
sys.path.insert(0,str(pathlib.Path(__file__).resolve().parents[1]/'tools'))
import official_sources as source
import kpd_normalize as kpd
import schema_verify as schema
from lxml import etree

class Tools(unittest.TestCase):
    def test_source_allowlist(self):
        for u in source.SOURCES.values():source.check_url(u)
        for u in ['http://porezna.gov.hr/a','https://porezna.gov.hr.evil/a','https://porezna.gov.hr@evil/a','https://porezna.gov.hr:8080/a']:
            with self.assertRaises(ValueError):source.check_url(u)
    def test_zip_inventory(self):
        with tempfile.TemporaryDirectory() as d:
            f=pathlib.Path(d)/'a.zip'
            with zipfile.ZipFile(f,'w') as z:z.writestr('folder/test.xsd','test')
            self.assertEqual(source.zip_members(f)[0]['sha256'],hashlib.sha256(b'test').hexdigest())
    def test_zip_traversal(self):
        with tempfile.TemporaryDirectory() as d:
            f=pathlib.Path(d)/'a.zip'
            for name in ['../bad','/bad','C:/bad','foo\\bad']:
                with zipfile.ZipFile(f,'w') as z:z.writestr(name,'test')
                with self.assertRaises(ValueError):source.zip_members(f)
    def test_zip_symlink(self):
        with tempfile.TemporaryDirectory() as d:
            f=pathlib.Path(d)/'a.zip'; info=zipfile.ZipInfo('link');info.create_system=3;info.external_attr=(stat.S_IFLNK|0o777)<<16
            with zipfile.ZipFile(f,'w') as z:z.writestr(info,'/etc/passwd')
            with self.assertRaises(ValueError):source.zip_members(f)
    def test_kpd(self):
        csv='S;N\nA;Test\n01.1;Test\n010101;"Test; usluga"\n01.01.02;Čaj\n'
        self.assertEqual(kpd.normalize(csv,'S','N',';','2025-01-01',2).decode(),'code;name;valid_from;valid_to\n01.01.01;"Test; usluga";2025-01-01;\n01.01.02;Čaj;2025-01-01;\n')
        with self.assertRaises(ValueError):kpd.normalize(csv,'S','N',';','2025-01-01',3)
        with self.assertRaises(ValueError):kpd.normalize(csv+'010101;Duplikat\n','S','N',';','2025-01-01',3)
    def test_schema(self):
        with tempfile.TemporaryDirectory() as d:
            root=pathlib.Path(d); x=root/'root.xsd'; xml=root/'a.xml'; inc=root/'inc.xsd'
            x.write_text('<xs:schema xmlns:xs="http://www.w3.org/2001/XMLSchema"><xs:include schemaLocation="inc.xsd"/></xs:schema>'); inc.write_text('<xs:schema xmlns:xs="http://www.w3.org/2001/XMLSchema"><xs:element name="test" type="xs:integer"/></xs:schema>');xml.write_text('<test>1</test>')
            self.assertEqual(set(schema.validate(x,xml,root)),{'root.xsd','inc.xsd'})
            xml.write_text('<test>wrong</test>');self.assertRaises(etree.DocumentInvalid,schema.validate,x,xml,root)
            xml.write_text('<!DOCTYPE test><test>1</test>');self.assertRaises(ValueError,schema.validate,x,xml,root)
            x.write_text(x.read_text().replace('inc.xsd','https://example.com/inc.xsd'));self.assertRaises(ValueError,schema.validate,x,xml,root)

if __name__=='__main__':unittest.main(verbosity=2)
