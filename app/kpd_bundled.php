<?php
declare(strict_types=1);
require_once __DIR__.'/kpd_catalog.php';
require_once __DIR__.'/kpd_validator.php';
// DZS KPD 2025, priložena struktura; ograničen na razdoblje prije izmjene NN 119/2026.
const BUNDLED_KPD_SHA='fd308f375f9fc751489e0cbc5b83cce535871b5f0ec90f931f8766ac2a75fc5e';
const BUNDLED_KPD_SOURCE='DZS – KPD 2025, priložena struktura (XLSX) i KLASUS izvoz';
function bundledKpdCatalog():array {
 static $catalog=null;if($catalog!==null)return $catalog;
 $csv=file_get_contents(dirname(__DIR__).'/resources/kpd/kpd-2025.csv');
 if($csv===false)throw new RuntimeException('KPD katalog nije dostupan.');
 $data=kpdCatalog($csv,BUNDLED_KPD_SHA);hrValidatorCheckCatalog($data,'2026-12-31');
 foreach($data as $rows)if(count($rows)!==1||$rows[0]['from']!=='2025-01-01'||$rows[0]['to']!=='2026-12-31')throw new LogicException('Neispravno razdoblje KPD kataloga.');
 return $catalog=$data;
}
function bundledKpdAvailable(string $date):bool {dateValue($date);return $date>='2025-01-01'&&$date<='2026-12-31';}
const BUNDLED_KPD_2027_SHA='f317e134d2eb61affb575c0034f0fcc8f5580390dd2676939caf9d5a8df428d6';
function bundledKpd2027():array {
 static $catalog=null;if($catalog!==null)return $catalog;
 $csv=file_get_contents(dirname(__DIR__).'/resources/kpd/kpd-2027.csv');if($csv===false)throw new RuntimeException('KPD katalog 2027 nije dostupan.');
 $data=kpdCatalog($csv,BUNDLED_KPD_2027_SHA);kpd2027CheckCatalog($data);return $catalog=$data;
}
function bundledKpdDescriptiveAvailable(string $date):bool {dateValue($date);return bundledKpdAvailable($date)||($date>='2027-01-01'&&$date<='2027-12-31');}
function bundledKpdSearch(string $term,string $date):array {
 if(!bundledKpdDescriptiveAvailable($date))return [];
 $catalog=bundledKpdAvailable($date)?bundledKpdCatalog():bundledKpd2027();
 $term=inputText($term,120);$pattern='/'.preg_quote($term,'/').'/iu';$out=[];
 foreach($catalog as $code=>$rows){$name=$rows[0]['name'];if(preg_match($pattern,$code)||preg_match($pattern,$name)){$out[]=['code'=>$code,'name'=>$name];if(count($out)===100)break;}}
 return $out;
}
// U 2027. provjerava se samo očekivani skup šesteroznamenkastih šifri iz NN 119/2026.
// Nazivi izmijenjenih stavki moraju doći iz neovisno provjerenog uvoza; ovo nije potvrda naziva.
function kpd2027Changes():array {
 return [
 'remove'=>explode(' ','01.27.09 06.10.11 06.10.12 16.11.31 16.11.32 16.11.33 16.12.00 42.99.23 60.20.11 60.20.12 60.20.13 63.10.20 63.10.31 63.10.32 66.12.04 66.19.14 68.32.04'),
 'add'=>explode(' ','06.10.10 16.11.30 16.12.10 16.12.99 46.18.29 46.21.19 58.29.50 60.20.10 63.10.21 63.10.22 64.99.05 68.32.09'),
 'rename'=>explode(' ','01.24.29 02.30.30 06.20.00 10.73.11 11.03.10 11.03.99 15.12.99 16.28.91 16.28.99 17.22.12 19.20.22 19.20.24 19.20.26 22.11.99 22.23.99 23.99.19 24.10.14 24.45.11 24.46.99 25.21.99 25.51.01 25.51.02 27.40.13 28.21.18 28.25.13 28.30.79 28.41.24 28.92.22 28.93.15 29.20.99 32.99.16 35.21.01 43.31.00 46.11.09 46.49.19 46.83.06 46.83.08 47.52.04 47.52.09 58.11.11 58.19.30 58.21.41 58.21.42 58.21.50 58.29.41 58.29.42 60.20.20 61.10.90 64.99.04 66.11.02 66.19.11 66.19.12 66.19.13 68.11.01 68.11.02 68.11.03 68.11.04 68.11.05 69.20.29 78.20.14 85.32.11 85.32.12 85.32.21 85.32.22 85.33.03 85.33.04 85.52.03 93.19.01 93.19.03 93.19.09 96.99.03 97.00.03')];
}
function kpd2027ExpectedCodes():array {
 $base=bundledKpdCatalog();$changes=kpd2027Changes();
 foreach($changes['remove'] as $c){if(!isset($base[$c]))throw new LogicException('Nedostaje obrisana oznaka.');unset($base[$c]);}
 foreach($changes['add'] as $c){if(isset($base[$c]))throw new LogicException('Nova oznaka već postoji.');$base[$c]=true;}
 foreach($changes['rename'] as $c)if(!isset($base[$c]))throw new LogicException('Nedostaje izmijenjena oznaka.');
 ksort($base);return array_fill_keys(array_keys($base),true);
}
function kpd2027CheckCatalog(array $catalog):void {
 $expected=kpd2027ExpectedCodes();if(array_diff_key($expected,$catalog)||array_diff_key($catalog,$expected))throw new DomainException('KPD 2027 ne odgovara očekivanom skupu oznaka prema NN 119/2026.');
 foreach($catalog as $rows)if(count($rows)!==1||$rows[0]['from']!=='2027-01-01'||$rows[0]['to']!==null)throw new DomainException('KPD 2027 mora sadržavati jednu verziju svake oznake od 1.1.2027.');
}
