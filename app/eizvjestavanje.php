<?php
declare(strict_types=1);
// F2/eIzvještavanje v1.17, poglavlja 4 i 5. Nepotpisana radna priprema,
// bez slanja, bez potvrde službene XSD sukladnosti ili fiskalizacije.
require_once __DIR__.'/core.php';
require_once __DIR__.'/ubl.php';
require_once __DIR__.'/cis.php';
const EIZ_NS='http://www.porezna-uprava.gov.hr/fin/2024/types/eIzvjestavanje';
function eizText(mixed $value,int $max):string {
 $s=inputText($value,$max);
 return xmlValue($s);
}
function eizIdentity(array $data,string $companyOib,string $kind):string {
 $seller=$data['seller']??'';$buyer=$data['buyer']??'';
 if(!is_string($seller)||!is_string($buyer)||!oibValid($seller)||!oibValid($buyer)||!oibValid($companyOib)||$seller===$buyer)throw new DomainException('Potreban je valjan OIB obiju različitih strana.');
 if(!hash_equals($companyOib,$kind==='payment'?$seller:$buyer))throw new DomainException('Dokument ne pripada ovom obvezniku.');
 $ref=inputText($data['reference']??null,100);
 if(preg_match('/^PR-\d{4}-\d{6,}$/D',$ref))throw new DomainException('Interna priprema nije eRačun.');
 $issue=dateValue($data['issue_date']??null);
 if($issue<'2026-01-01')throw new DomainException('Ovaj profil podržava razdoblje od 2026.');
 return eizTag('brojDokumenta',$ref).eizTag('datumIzdavanja',$issue).eizTag('oibPorezniBrojIzdavatelja',$seller).eizTag('oibPorezniBrojPrimatelja',$buyer);
}
function eizTag(string $name,string $value):string {return '<eiz:'.$name.'>'.xmlValue($value).'</eiz:'.$name.'>';}
function eizPreview(string $kind,array $data,string $companyOib,DateTimeImmutable $now,string $id):array {
 if(!in_array($kind,['payment','rejection'],true)||!preg_match('/^[A-Za-z_][A-Za-z0-9_.-]{0,100}$/D',$id))throw new DomainException('Neispravna operacija ili identifikator.');
 $base=eizIdentity($data,$companyOib,$kind);
 $now=$now->setTimezone(new DateTimeZone('Europe/Zagreb'));
 $event=dateValue($data['event_date']??null);
 if($event<$data['issue_date']||$event>$now->format('Y-m-d'))throw new DomainException('Neispravan datum događaja.');
 if($kind==='payment'){
  $amount=$data['amount_cents']??null;
  if(!is_int($amount)||$amount<=0||$amount>9999999999||($data['currency']??null)!=='EUR')throw new DomainException('Podržana je samo pozitivna naplata u EUR.');
  $method=$data['method']??null;
  if(!in_array($method,['T','O','Z'],true))throw new DomainException('Nepodržan način naplate eRačuna.');
  $root='EvidentirajNaplatuZahtjev';$node='Naplata';
  $base.=eizTag('datumNaplate',$event).eizTag('naplaceniIznos',fixedAmount($amount)).eizTag('nacinPlacanja',$method);
 }else{
  $reason=$data['reason_code']??null;if(!in_array($reason,['N','U','O'],true))throw new DomainException('Neispravna vrsta razloga odbijanja.');
  $root='EvidentirajOdbijanjeZahtjev';$node='Odbijanje';
  $base.=eizTag('datumOdbijanja',$event).eizTag('vrstaRazlogaOdbijanja',$reason).eizTag('razlogOdbijanja',inputText($data['reason']??null,1024));
 }
 $xml='<eiz:'.$root.' xmlns:eiz="'.EIZ_NS.'" eiz:id="'.$id.'"><eiz:Zaglavlje>'.eizTag('datumVrijemeSlanja',$now->format('Y-m-d\TH:i:s').'.'.substr($now->format('u'),0,4)).'</eiz:Zaglavlje><eiz:'.$node.'>'.$base.'</eiz:'.$node.'></eiz:'.$root.'>';
 return ['status'=>'unsigned_preview','transport_allowed'=>false,'operation'=>$root,'xml'=>$xml,'sha256'=>hash('sha256',$xml)];
}
