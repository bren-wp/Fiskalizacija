<?php
declare(strict_types=1);
// F1 v2.7: tehnička priprema, bez zakonskog izdavanja ili mrežnog slanja.
require_once __DIR__.'/core.php';
require_once __DIR__.'/ubl.php';
require_once __DIR__.'/tax_summary.php';
const CIS_NS='http://www.apis-it.hr/fin/2012/types/f73';
function cisDate(string $v): DateTimeImmutable {
 $d=DateTimeImmutable::createFromFormat('!d.m.Y H:i:s',$v,new DateTimeZone('Europe/Zagreb'));
 if(!$d||$d->format('d.m.Y H:i:s')!==$v)throw new DomainException('Neispravan datum fiskalnog dokumenta.');return $d;
}
function cisNumber(string $number,string $space,string $device): string {
 if(!preg_match('/^[1-9][0-9]{0,11}$/D',$number)||!preg_match('/^[A-Za-z0-9]{1,20}$/D',$space)||!preg_match('/^[1-9][0-9]{0,11}$/D',$device))throw new DomainException('Neispravne oznake računa.');return "$number/$space/$device";
}
function cisAmount(int $c):string {if($c < -999999999 || $c>9999999999)throw new DomainException('Iznos izvan podržanog QR raspona.');return ($c<0?'-':'').fixedAmount(abs($c));}
function cisZki(string $oib,string $date,string $number,string $space,string $device,int $c,OpenSSLAsymmetricKey $key):string {
 if(!oibValid($oib))throw new DomainException('OIB nije valjan.');cisDate($date);cisNumber($number,$space,$device);
 $details=openssl_pkey_get_details($key);if(!$details||$details['type']!==OPENSSL_KEYTYPE_RSA||$details['bits']<2048)throw new DomainException('Potreban je RSA ključ.');
 if(!openssl_sign($oib.$date.$number.$space.$device.cisAmount($c),$sig,$key,OPENSSL_ALGO_SHA256))throw new RuntimeException('ZKI potpis nije uspio.');
 return md5($sig); // MD5 je propisani izlaz ZKI, nije zaštita pohrane.
}
function cisJirValid(string $jir):bool{return (bool)preg_match('/^[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}$/Di',$jir);}
function cisQrUrl(string $date,int $c,string $zki,?string $jir=null):string {
 if(!preg_match('/^[a-f0-9]{32}$/D',$zki)||($jir!==null&&!cisJirValid($jir)))throw new DomainException('Neispravan ZKI ili JIR.');cisAmount($c);
 return 'https://porezna.gov.hr/rn?'.($jir!==null?'jir='.$jir:'zki='.$zki).'&datv='.cisDate($date)->format('Ymd_Hi').'&izn='.$c;
}
function cisUuid():string{$b=random_bytes(16);$b[6]=chr((ord($b[6])&15)|64);$b[8]=chr((ord($b[8])&63)|128);$h=bin2hex($b);return substr($h,0,8).'-'.substr($h,8,4).'-'.substr($h,12,4).'-'.substr($h,16,4).'-'.substr($h,20);}
// Ograničeni EDUC profil: B2C, standardne oporezive stavke, pozitivan račun.
function cisRequest(array $p,string $oib,string $operator,string $date,string $number,string $space,string $device,string $payment,string $messageId,string $sent,OpenSSLAsymmetricKey $key):array {
 if(($p['purpose']??null)!=='internal_preparation'||!oibValid($oib)||!oibValid($operator)||($p['seller']['oib']??null)!==$oib||!($p['seller']['vat_payer']??false)||!in_array($payment,['G','K','T','O'],true)||!cisJirValid($messageId))throw new DomainException('Neispravni podaci EDUC zahtjeva.');
 cisNumber($number,$space,$device);$dt=cisDate($date);$st=cisDate($sent);if($st<$dt)throw new DomainException('Vrijeme poruke prethodi računu.');
 $summary=standardTaxSummary($p['lines']);
 if(($p['totals']??null)!==$summary['totals']||($p['vat_groups']??null)!==$summary['groups'])throw new DomainException('Narušen integritet porezne pripreme.');
 $groups=[];$gross=0;foreach($p['lines'] as $l){if(!in_array($l['vat'],[5,13,25],true))throw new DomainException('Nepodržana porezna kategorija.');$a=lineTotal($l['qty'],$l['price'],$l['vat']);foreach($a as $k=>$v)if($l[$k]!==$v)throw new DomainException('Neusklađena stavka.');$r=$l['vat'];$groups[$r]??=['net'=>0,'tax'=>0];$groups[$r]['net']+=$a['net'];$groups[$r]['tax']+=$a['tax'];$gross+=$a['gross'];}
 if($gross<=0||$gross!==$p['totals']['gross'])throw new DomainException('Neusklađen ukupan iznos.');
 $zki=cisZki($oib,$date,$number,$space,$device,$gross,$key);$tag=static fn($n,$v)=>'<tns:'.$n.'>'.xmlValue((string)$v).'</tns:'.$n.'>';
 $xml='<tns:RacunZahtjev xmlns:tns="'.CIS_NS.'" Id="RacunZahtjev"><tns:Zaglavlje>'.$tag('IdPoruke',$messageId).$tag('DatumVrijeme',$st->format('d.m.Y\TH:i:s')).'</tns:Zaglavlje><tns:Racun>'.$tag('Oib',$oib).$tag('USustPdv','true').$tag('DatVrijeme',$dt->format('d.m.Y\TH:i:s')).$tag('OznSlijed','N').'<tns:BrRac>'.$tag('BrOznRac',$number).$tag('OznPosPr',$space).$tag('OznNapUr',$device).'</tns:BrRac><tns:Pdv>';
 ksort($groups);foreach($groups as $r=>$g){if(roundDiv($g['net']*$r,100)!==$g['tax'])throw new DomainException('Neusklađen grupni PDV.');$xml.='<tns:Porez>'.$tag('Stopa',fixedAmount($r*100)).$tag('Osnovica',fixedAmount($g['net'])).$tag('Iznos',fixedAmount($g['tax'])).'</tns:Porez>';}
 $xml.='</tns:Pdv>'.$tag('IznosUkupno',cisAmount($gross)).$tag('NacinPlac',$payment).$tag('OibOper',$operator).$tag('ZastKod',$zki).$tag('NakDost','false').'</tns:Racun></tns:RacunZahtjev>';
 return ['xml'=>$xml,'zki'=>$zki,'message_id'=>$messageId,'number'=>cisNumber($number,$space,$device)];
}
