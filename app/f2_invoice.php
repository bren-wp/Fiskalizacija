<?php
declare(strict_types=1);
// Ograničen mapirni profil: već postojeći domaći UBL Invoice 380, EUR, standardni PDV.
// Nije izdavanje, HR/EN16931 validacija ili slanje fiskalnih podataka.
require_once __DIR__.'/f2_schemas.php';
require_once __DIR__.'/business.php';
require_once __DIR__.'/kpd_validator.php';
function f2InvoicePreview(string $xml,string $companyOib,string $direction,DateTimeImmutable $now,string $id):array {
 if(!in_array($direction,['I','U'],true)||!oibValid($companyOib)||!preg_match('/^[A-Za-z_][A-Za-z0-9_.-]{0,100}$/D',$id))throw new DomainException('Neispravan fiskalni smjer ili ID.');
 $doc=f2Document($xml);$root=$doc->documentElement;
 if($root->localName!=='Invoice'||$root->namespaceURI!=='urn:oasis:names:specification:ubl:schema:xsd:Invoice-2')throw new DomainException('Podržan je samo UBL Invoice 380.');
 $xp=new DOMXPath($doc);$xp->registerNamespace('i',$root->namespaceURI);$xp->registerNamespace('c','urn:oasis:names:specification:ubl:schema:xsd:CommonBasicComponents-2');$xp->registerNamespace('a','urn:oasis:names:specification:ubl:schema:xsd:CommonAggregateComponents-2');
 $one=static function(string $p,?DOMNode $context=null,bool $optional=false)use($xp):?DOMElement{
  $nodes=$xp->query($p,$context);if($optional&&$nodes!==false&&$nodes->length===0)return null;
  if(!$nodes||$nodes->length!==1||!($nodes->item(0) instanceof DOMElement))throw new DomainException('Nedostaje jedinstveni UBL element.');
  return $nodes->item(0);
 };
 $val=static fn(string $p,?DOMNode $ctx=null):string=>trim($one($p,$ctx)->textContent);
 $optional=static function(string $p,?DOMNode $ctx=null)use($one):?string{$node=$one($p,$ctx,true);return $node===null?null:trim($node->textContent);};
 $money=static function(string $p,?DOMNode $ctx=null)use($one):int{$node=$one($p,$ctx);if($node->getAttribute('currencyID')!=='EUR')throw new DomainException('Podržan je samo EUR.');return decimal(trim($node->textContent),2,9999999999);};
 $tag=static fn(string $name,string $v):string=>'<efis:'.$name.'>'.xmlValue($v).'</efis:'.$name.'>';
 $amt=static fn(string $name,int $v):string=>$tag($name,fixedAmount($v));
 $rate=static function(string $v):int{$n=decimal($v,2,2500);if(!in_array($n,[500,1300,2500],true))throw new DomainException('Nepodržana stopa PDV-a.');return intdiv($n,100);};
 $s='/i:Invoice/a:AccountingSupplierParty';$b='/i:Invoice/a:AccountingCustomerParty';
 $seller=incomingOib($val($s.'/a:Party/a:PartyLegalEntity/c:CompanyID'));
 $buyer=incomingOib($val($b.'/a:Party/a:PartyLegalEntity/c:CompanyID'));
 $meta=incomingDocumentMetadata($xml,$buyer);
 if($seller===$buyer||!hash_equals($companyOib,$direction==='I'?$seller:$buyer))throw new DomainException('Račun ne pripada obvezniku za odabrani smjer.');
 if($meta['kind']!=='invoice'||$meta['type_code']!=='380'||$meta['currency']!=='EUR'||strlen($meta['reference'])>100)throw new DomainException('Nepodržana vrsta računa ili valuta.');
 if($val('/i:Invoice/c:CustomizationID')!=='urn:cen.eu:en16931:2017#compliant#urn:mfin.gov.hr:cius-2025:1.0#conformant#urn:mfin.gov.hr:ext-2025:1.0')throw new DomainException('Nedostaje hrvatska oznaka specifikacije.');
 $profile=$val('/i:Invoice/c:ProfileID');if($profile!=='P1')throw new DomainException('Ovaj profil podržava samo P1.');
 $now=$now->setTimezone(new DateTimeZone('Europe/Zagreb'));
 if($meta['date']>$now->format('Y-m-d'))throw new DomainException('Datum računa je u budućnosti.');
 // Odbijanje, a ne ignoriranje složenih financijskih ili referentnih elemenata.
 $unsupported='/i:Invoice/a:AllowanceCharge | /i:Invoice/a:BillingReference | /i:Invoice/a:ContractDocumentReference | /i:Invoice/a:Delivery | /i:Invoice/c:TaxCurrencyCode | /i:Invoice/a:LegalMonetaryTotal/c:AllowanceTotalAmount | /i:Invoice/a:LegalMonetaryTotal/c:ChargeTotalAmount | /i:Invoice/a:LegalMonetaryTotal/c:PrepaidAmount | /i:Invoice/a:LegalMonetaryTotal/c:PayableRoundingAmount | /i:Invoice/a:InvoiceLine/a:AllowanceCharge | /i:Invoice/a:InvoiceLine/a:Price/a:AllowanceCharge | /i:Invoice/a:InvoiceLine/a:Price/c:BaseQuantity | /i:Invoice/a:InvoiceLine/a:TaxTotal | /i:Invoice/a:TaxTotal/a:TaxSubtotal/a:TaxCategory/c:TaxExemptionReason | /i:Invoice/a:TaxTotal/a:TaxSubtotal/a:TaxCategory/c:TaxExemptionReasonCode';
 if($xp->query($unsupported)->length)throw new DomainException('Račun sadržava elemente izvan podržanog fiskalnog profila.');
 if($val($s.'/a:Party/a:PostalAddress/a:Country/c:IdentificationCode')!=='HR'||$val($b.'/a:Party/a:PostalAddress/a:Country/c:IdentificationCode')!=='HR'||$val($s.'/a:Party/a:PartyTaxScheme/c:CompanyID')!=='HR'.$seller||$val($b.'/a:Party/a:PartyTaxScheme/c:CompanyID')!=='HR'.$buyer)throw new DomainException('Podržane su domaće strane s potvrđenim PDV identifikatorima u dokumentu.');
 $operator=incomingOib($val($s.'/a:SellerContact/c:ID'));
 $due=$optional('/i:Invoice/c:DueDate');if($due!==null)$due=dateValue($due);
 $copy=$optional('/i:Invoice/c:CopyIndicator')??'false';if(!in_array($copy,['true','false','1','0'],true))throw new DomainException('Neispravan indikator kopije.');
 $rows=[];$linesXml='';
 foreach($xp->query('/i:Invoice/a:InvoiceLine') as $line){
  $qnode=$one('c:InvoicedQuantity',$line);$unit=$qnode->getAttribute('unitCode');if($unit!=='C62')throw new DomainException('Podržana jedinica mjere je C62.');
  $qty=decimal(trim($qnode->textContent),3,10000000);$price=$money('a:Price/c:PriceAmount',$line);
  $cat='a:Item/a:ClassifiedTaxCategory';
  if($val($cat.'/c:ID',$line)!=='S'||$val($cat.'/a:TaxScheme/c:ID',$line)!=='VAT')throw new DomainException('Podržana je standardna kategorija PDV-a.');
  $r=$rate($val($cat.'/c:Percent',$line));$row=['qty'=>$qty,'price'=>$price,'vat'=>$r]+lineTotal($qty,$price,$r);
  if($row['net']!==$money('c:LineExtensionAmount',$line))throw new DomainException('Neusklađena neto stavka.');
  $k=$one('a:Item/a:CommodityClassification/c:ItemClassificationCode',$line);
  $code=trim($k->textContent);if($k->getAttribute('listID')!=='CG'||!hrValidatorKpdContains($code,$meta['date']))throw new DomainException('KPD nije potvrđen.');
  $name=inputText($val('a:Item/c:Name',$line),1024);$description=$optional('a:Item/c:Description',$line);
  $linesXml.='<efis:StavkaERacuna>'.$tag('kolicina',fixedAmount($qty,3)).$tag('jedinicaMjere',$unit).$amt('neto',$row['net']).$amt('artiklNetoCijena',$price).$tag('artiklKategorijaPdv','S').$tag('artiklStopaPdv',(string)$r).$tag('artiklNaziv',$name).($description===null?'':$tag('artiklOpis',inputText($description,4096))).'<efis:ArtiklIdentifikatorKlasifikacija>'.$tag('identifikatorKlasifikacije',$code).$tag('identifikatorSheme','CG').'</efis:ArtiklIdentifikatorKlasifikacija></efis:StavkaERacuna>';
  $rows[]=$row;
 }
 $summary=standardTaxSummary($rows);$totals=$summary['totals'];if($totals['gross']<=0)throw new DomainException('Potreban je pozitivan račun.');
 $tax=$one('/i:Invoice/a:TaxTotal');if($money('c:TaxAmount',$tax)!==$totals['tax'])throw new DomainException('Neusklađen PDV.');
 $seen=[];foreach($xp->query('a:TaxSubtotal',$tax) as $group){
  if($val('a:TaxCategory/c:ID',$group)!=='S'||$val('a:TaxCategory/a:TaxScheme/c:ID',$group)!=='VAT')throw new DomainException('Nepodržana kategorija PDV-a.');
  $r=$rate($val('a:TaxCategory/c:Percent',$group));if(isset($seen[$r]))throw new DomainException('Duplicirana porezna grupa.');
  $seen[$r]=['net'=>$money('c:TaxableAmount',$group),'tax'=>$money('c:TaxAmount',$group)];
 }
 ksort($seen);if($seen!==$summary['groups'])throw new DomainException('Neusklađene porezne grupe.');
 $t=$one('/i:Invoice/a:LegalMonetaryTotal');foreach(['LineExtensionAmount'=>'net','TaxExclusiveAmount'=>'net','TaxInclusiveAmount'=>'gross','PayableAmount'=>'gross'] as $name=>$key)if($money('c:'.$name,$t)!==$totals[$key])throw new DomainException('Neusklađen ukupan iznos.');
 $pay=$one('/i:Invoice/a:PaymentMeans');if($val('c:PaymentMeansCode',$pay)!=='30')throw new DomainException('Podržan je virmanski račun.');
 $iban=$val('a:PayeeFinancialAccount/c:ID',$pay);if(!ibanValid($iban))throw new DomainException('Neispravan IBAN.');
 $body=$tag('brojDokumenta',$meta['reference']).$tag('datumIzdavanja',$meta['date']).$tag('vrstaDokumenta','380').$tag('valutaERacuna','EUR').($due===null?'':$tag('datumDospijecaPlacanja',$due)).$tag('vrstaPoslovnogProcesa',$profile);
 $body.='<efis:Izdavatelj>'.$tag('ime',inputText($val($s.'/a:Party/a:PartyLegalEntity/c:RegistrationName'),1024)).$tag('oibPorezniBroj',$seller).$tag('oibOperatera',$operator).'</efis:Izdavatelj><efis:Primatelj>'.$tag('ime',inputText($val($b.'/a:Party/a:PartyLegalEntity/c:RegistrationName'),1024)).$tag('oibPorezniBroj',$buyer).'</efis:Primatelj>';
 $body.='<efis:PrijenosSredstava>'.$tag('identifikatorRacunaZaPlacanje',$iban).'</efis:PrijenosSredstava><efis:DokumentUkupanIznos>'.$amt('neto',$totals['net']).$amt('iznosBezPdv',$totals['net']).$amt('pdv',$totals['tax']).$amt('iznosSPdv',$totals['gross']).$amt('iznosKojiDospijevaZaPlacanje',$totals['gross']).'</efis:DokumentUkupanIznos>';
 foreach($summary['groups'] as $r=>$g)$body.='<efis:RaspodjelaPdv>'.$tag('kategorijaPdv','S').$amt('oporeziviIznos',$g['net']).$amt('iznosPoreza',$g['tax']).$tag('stopa',(string)$r).'</efis:RaspodjelaPdv>';
 $body.=$linesXml.$tag('indikatorKopije',in_array($copy,['true','1'],true)?'true':'false');
 $out='<efis:EvidentirajERacunZahtjev xmlns:efis="'.F2_NS.'" efis:id="'.$id.'"><efis:Zaglavlje>'.$tag('datumVrijemeSlanja',$now->format('Y-m-d\TH:i:s').'.'.substr($now->format('u'),0,4)).$tag('vrstaERacuna',$direction).'</efis:Zaglavlje><efis:ERacun>'.$body.'</efis:ERacun></efis:EvidentirajERacunZahtjev>';
 return ['status'=>'unsigned_preview','transport_allowed'=>false,'direction'=>$direction,'source_sha256'=>hash('sha256',$xml),'xml'=>$out,'sha256'=>hash('sha256',$out)];
}
