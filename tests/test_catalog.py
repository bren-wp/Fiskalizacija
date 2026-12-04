import csv,hashlib,io,json,pathlib,sys,unittest,html
R=pathlib.Path(__file__).resolve().parents[1];sys.path.insert(0,str(R/'tools'))
import build_kpd_2027 as future
class Catalog(unittest.TestCase):
    def setUp(self):
        self.path=R/'resources/kpd';self.base=(self.path/'kpd-2025.csv').read_bytes();self.manifest=json.loads((self.path/'kpd-2025-manifest.json').read_text());self.delta=future.changes()
    def test_hashes_and_crosscheck(self):
        for name,key in [('kpd-2025.csv','csv_sha256'),('kpd-2025.json','json_sha256')]:self.assertEqual(hashlib.sha256((self.path/name).read_bytes()).hexdigest(),self.manifest[key])
        data=json.loads((self.path/'kpd-2025.json').read_text());records=list(csv.DictReader(io.StringIO(self.base.decode()),delimiter=';'));expected=set((self.path/'hr-validator-2026.txt').read_text().splitlines())
        self.assertEqual(len(records),3359);self.assertEqual(len(data['structure']),5828);self.assertEqual({r['code'] for r in records},expected);self.assertEqual(set(data['entries']),expected)
        for row in records:self.assertEqual(row['name'],data['entries'][row['code']]['name_hr'])
    def test_future_builder(self):
        # Synthetic HTML for testing parsing only, not a source of official labels.
        expected=self.delta['add']+self.delta['rename'];rows=''.join(f'<tr><td>{code}</td><td>Test {code}</td></tr>' for code in expected)
        content=f'<html><body>NN 119/2026 KPD 2025. 1. siječnja 2027.<table>{rows}</table></body></html>'
        result=future.build(self.base,content.encode(),self.delta);data={r['code']:r for r in csv.DictReader(io.StringIO(result.decode()),delimiter=';')};self.assertEqual(len(data),3354);self.assertEqual(data['06.10.10']['name'],'Test 06.10.10');self.assertNotIn('06.10.11',data);self.assertEqual(data['01.11.11']['name'],'Tvrda pšenica')
        with self.assertRaises(ValueError):future.build(self.base,content.replace(rows[:rows.index('</tr>')+5],'',1).encode(),self.delta)
        with self.assertRaises(ValueError):future.build(self.base,content.replace('</table>',rows+'</table>').encode(),self.delta)
    def test_bundled_2027(self):
        manifest=json.loads((self.path/'kpd-2027-manifest.json').read_text());raw=(self.path/'nn-119-2026-leaf-amendments.tsv').read_bytes();result=(self.path/'kpd-2027.csv').read_bytes()
        self.assertEqual(hashlib.sha256(raw).hexdigest(),manifest['amendments_sha256']);self.assertEqual(hashlib.sha256(result).hexdigest(),manifest['csv_sha256']);self.assertEqual(hashlib.sha256(self.base).hexdigest(),manifest['base_sha256'])
        rows=list(csv.reader(io.StringIO(raw.decode()),delimiter='\t'));self.assertEqual(len(rows),84);self.assertEqual(len(dict(rows)),84)
        table=''.join(f'<tr><td>{c}</td><td>{html.escape(label)}</td></tr>' for c,label in rows)
        source=f'<html><body>NN 119/2026 KPD 2025. 1. siječnja 2027.<table>{table}</table></body></html>'
        self.assertEqual(future.build(self.base,source.encode(),self.delta),result)
        data={r['code']:r for r in csv.DictReader(io.StringIO(result.decode()),delimiter=';')};self.assertEqual(len(data),3354);self.assertEqual(data['27.40.13']['name'],'Ostale žarulje s nitima, snage ≤ 200 W i za napon > 100 V')
if __name__=='__main__':unittest.main(verbosity=2)
