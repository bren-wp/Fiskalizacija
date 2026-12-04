<?php
declare(strict_types=1);
// Arhiviranje dokumenta nije potvrda autentičnosti pošiljatelja niti fiskalizacije.
function incomingDocumentMetadata(string $xml,string $recipient):array {
 incomingXmlGuard($xml);
 if(!class_exists('DOMDocument'))throw new DomainException('Poslužitelj nema XML validator.');
 $base=dirname(__DIR__).'/resources/official/';$manifest=$base.'manifest.json';
 if(!is_file($manifest)||!hash_equals('8d7bb058101304cc4a044f228c6f97cf62348409c93f9ad95ae9484fb0597aa9',hash_file('sha256',$manifest)))throw new DomainException('Manifest shema nije potvrđen.');
 $m=json_decode(file_get_contents($manifest),true,512,JSON_THROW_ON_ERROR);
 foreach($m['ubl']['files'] as $file=>$sha)if(!is_file($base.$file)||!hash_equals($sha,hash_file('sha256',$base.$file)))throw new DomainException('UBL paket nije potvrđen.');
 $prev=libxml_use_internal_errors(true);
 try{
  $dom=new DOMDocument();$dom->resolveExternals=false;$dom->substituteEntities=false;
  if(!$dom->loadXML($xml,LIBXML_NONET)||$dom->doctype||!$dom->documentElement)throw new DomainException('Neispravan XML.');
  $root=$dom->documentElement;$kind=match($root->localName){'Invoice'=>'invoice','CreditNote'=>'credit_note',default=>throw new DomainException('Očekuje se UBL račun ili odobrenje.')};
  if($root->namespaceURI!=='urn:oasis:names:specification:ubl:schema:xsd:'.$root->localName.'-2')throw new DomainException('Neispravan UBL namespace.');
  $xsd=$base.'ubl/UBL2.1 eRačun/XsdUbl/maindoc/UBL-'.$root->localName.'-2.1.xsd';
  if(!$dom->schemaValidate($xsd))throw new DomainException('Dokument ne prolazi UBL XSD.');
  $xp=new DOMXPath($dom);$xp->registerNamespace('i',$root->namespaceURI);$xp->registerNamespace('c','urn:oasis:names:specification:ubl:schema:xsd:CommonBasicComponents-2');$xp->registerNamespace('a','urn:oasis:names:specification:ubl:schema:xsd:CommonAggregateComponents-2');
  $prefix='/i:'.$root->localName;
  $text=static function(string $p,bool $optional=false)use($xp,$prefix):?string{
   $nodes=$xp->query($prefix.$p);
   if($optional&&$nodes!==false&&$nodes->length===0)return null;
   if(!$nodes||$nodes->length!==1)throw new DomainException('Nedostaje jedinstveni podatak dokumenta.');
   return $nodes->item(0)->textContent;
  };
  $supplier=incomingOib($text('/a:AccountingSupplierParty/a:Party/a:PartyLegalEntity/c:CompanyID'));
  $buyer=incomingOib($text('/a:AccountingCustomerParty/a:Party/a:PartyLegalEntity/c:CompanyID'));
  if(!hash_equals($recipient,$buyer))throw new DomainException('Dokument nije namijenjen ovom poslovnom subjektu.');
  $ref=inputText($text('/c:ID'),120);
  if(preg_match('/^PR-\d{4}-\d{6,}$/D',$ref)||str_contains($xml,'NIJE IZDANI RAČUN'))throw new DomainException('Interna priprema nije izdani račun.');
  $date=dateValue($text('/c:IssueDate'));$cur=$text('/c:DocumentCurrencyCode');
  if(!preg_match('/^[A-Z]{3}$/D',$cur))throw new DomainException('Neispravna valuta.');
  $code=$text($kind==='invoice'?'/c:InvoiceTypeCode':'/c:CreditNoteTypeCode',true);
  if($code!==null&&!preg_match('/^[0-9]{3}$/D',$code))throw new DomainException('Neispravna oznaka vrste dokumenta.');
  $original=null;
  if($kind==='credit_note'){
   // U ovom profilu prihvaća se jedno odobrenje za jedan izvorni račun.
   if($code!=='381')throw new DomainException('Podržano je odobrenje vrste 381.');
   $original=inputText($text('/a:BillingReference/a:InvoiceDocumentReference/c:ID'),120);
   if($original===$ref)throw new DomainException('Odobrenje ne može upućivati na sebe.');
  }
  return ['supplier'=>$supplier,'reference'=>$ref,'date'=>$date,'currency'=>$cur,'kind'=>$kind,'type_code'=>$code,'original_reference'=>$original];
 }finally{libxml_clear_errors();libxml_use_internal_errors($prev);}
}
function incomingMetadata(string $xml,string $recipient):array {
 $v=incomingDocumentMetadata($xml,$recipient);
 return [$v['supplier'],$v['reference'],$v['date'],$v['currency']];
}
function incomingKindLabel(?string $kind,?string $code):string {
 return match(true){$kind==='credit_note'=>'Odobrenje',$code==='386'=>'Račun za predujam',$code==='384'=>'Ispravljeni račun',default=>'Račun'};
}
