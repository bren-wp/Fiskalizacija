<?php
declare(strict_types=1);
require_once __DIR__.'/core.php';
// Učitava administratorski pripremljenu normaliziranu CSV datoteku. Ne potvrđuje službeno podrijetlo.
function kpdCatalog(string $csv,string $expectedSha256):array {
 if(strlen($csv)>20000000||!preg_match('/^[a-f0-9]{64}$/D',$expectedSha256)||!hash_equals($expectedSha256,hash('sha256',$csv))||!preg_match('//u',$csv))throw new DomainException('Integritet KPD kataloga nije potvrđen.');
 $f=fopen('php://temp','w+');fwrite($f,$csv);rewind($f);$out=[];
 try{if(fgetcsv($f,0,';','"','')!==['code','name','valid_from','valid_to'])throw new DomainException('Neispravno zaglavlje KPD kataloga.');
 while(($r=fgetcsv($f,0,';','"',''))!==false){if(count($r)!==4||!preg_match('/^\d{2}\.\d{2}\.\d{2}$/D',$r[0]))throw new DomainException('Neispravna KPD oznaka.');[$code,$name,$from,$to]=$r;$name=inputText($name,1000);$from=dateValue($from);$to=$to===''?null:dateValue($to);if($to!==null&&$to<$from)throw new DomainException('Neispravan interval KPD oznake.');
 foreach($out[$code]??[] as $old)if($from<=($old['to']??'9999-12-31')&&$old['from']<=($to??'9999-12-31'))throw new DomainException('Preklapajuće KPD oznake.');$out[$code][]=['name'=>$name,'from'=>$from,'to'=>$to];}
 if(!$out)throw new DomainException('KPD katalog je prazan.');return $out;
 }finally{fclose($f);}
}
function kpdAt(array $catalog,string $code,string $date):?array {dateValue($date);foreach($catalog[$code]??[] as $r)if($r['from']<=$date&&($r['to']===null||$date<=$r['to']))return $r;return null;}
