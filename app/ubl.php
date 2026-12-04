<?php
declare(strict_types=1);
// UBL 2.1 interna priprema; opcionalni HR kandidat nije potvrda sukladnosti ni izdavanje.
function xmlValue(string $v):string {
 if(!preg_match('//u',$v)||preg_match('/[^\x{9}\x{A}\x{D}\x{20}-\x{D7FF}\x{E000}-\x{FFFD}\x{10000}-\x{10FFFF}]/u',$v))throw new DomainException('Nedopušten XML znak.');
 return htmlspecialchars($v,ENT_XML1|ENT_QUOTES,'UTF-8');
}
function fixedAmount(int $v,int $scale=2):string {
 if($v<0||!in_array($scale,[2,3],true))throw new DomainException('Neispravan decimalni iznos.');$m=10**$scale;return intdiv($v,$m).'.'.str_pad((string)($v%$m),$scale,'0',STR_PAD_LEFT);
}
function ublPreview(array $p, ?array $hr=null):string {
 if($hr!==null){require_once __DIR__.'/kpd_validator.php';
  if(!preg_match('/^(?:[01][0-9]|2[0-3]):[0-5][0-9]:[0-5][0-9]$/D',$hr['issue_time']??'')||!preg_match('/^P(?:[1-9]|1[0-2])$/D',$hr['profile']??''))throw new DomainException('Neispravno vrijeme izdavanja ili oznaka procesa.');
  if(!oibValid($hr['operator_oib']??'')||($hr['buyer_vat_confirmed']??false)!==true)throw new DomainException('Potreban je OIB operatera i potvrđen PDV status kupca.');
  $hr['operator_name']=inputText($hr['operator_name']??'',100);
  foreach(['seller','buyer'] as $side){if(!oibValid($p[$side]['oib']??'')||!preg_match('/^\d{4}$/D',$hr[$side.'_scheme']??''))throw new DomainException('Nedostaje elektronička adresa poslovnog subjekta.');$hr[$side.'_endpoint']=inputText($hr[$side.'_endpoint']??'',200);}
  foreach($p['lines'] as $l)if(!hrValidatorKpdContains($l['kpd']??'',$p['issue_date']))throw new DomainException('Oznaka nije u popisu priloženog HR validatora.');
 }

 if(($p['purpose']??null)!=='internal_preparation'||!preg_match('/^PR-\d{4}-\d{6,}$/D',$p['number']??''))throw new DomainException('Očekuje se interna priprema računa.');
 $tag=static fn(string $name,string $v,string $attrs=''):string=>'<'.$name.$attrs.'>'.xmlValue($v).'</'.$name.'>';
 $amount=static fn(string $name,int $v):string=>$tag('cbc:'.$name,fixedAmount($v),' currencyID="EUR"');
 $category=static fn(int $rate):string=>$tag('cbc:ID','S').$tag('cbc:Percent',(string)$rate).'<cac:TaxScheme><cbc:ID>VAT</cbc:ID></cac:TaxScheme>';
 $party=static function(array $a,bool $supplier)use($tag,$hr):string{
 $side=$supplier?'seller':'buyer';$endpoint=$hr===null?'':$tag('cbc:EndpointID',$hr[$side.'_endpoint'],' schemeID="'.$hr[$side.'_scheme'].'"');
 return '<cac:Party>'.$endpoint.'<cac:PartyIdentification>'.$tag('cbc:ID',$a['oib']).'</cac:PartyIdentification><cac:PartyName>'.$tag('cbc:Name',$a['name']).'</cac:PartyName><cac:PostalAddress>'.$tag('cbc:StreetName',$a['address']).$tag('cbc:CityName',$a['city']).'<cac:Country><cbc:IdentificationCode>HR</cbc:IdentificationCode></cac:Country></cac:PostalAddress>'.(($supplier||$hr!==null)?'<cac:PartyTaxScheme>'.$tag('cbc:CompanyID','HR'.$a['oib']).'<cac:TaxScheme><cbc:ID>VAT</cbc:ID></cac:TaxScheme></cac:PartyTaxScheme>':'').'<cac:PartyLegalEntity>'.$tag('cbc:RegistrationName',$a['name']).$tag('cbc:CompanyID',$a['oib']).'</cac:PartyLegalEntity></cac:Party>';
 };
 $x='<?xml version="1.0" encoding="UTF-8"?>'."\n".'<Invoice xmlns="urn:oasis:names:specification:ubl:schema:xsd:Invoice-2" xmlns:cbc="urn:oasis:names:specification:ubl:schema:xsd:CommonBasicComponents-2" xmlns:cac="urn:oasis:names:specification:ubl:schema:xsd:CommonAggregateComponents-2">';
 $x.=$tag('cbc:UBLVersionID','2.1').($hr===null?'':$tag('cbc:CustomizationID','urn:cen.eu:en16931:2017#compliant#urn:mfin.gov.hr:cius-2025:1.0#conformant#urn:mfin.gov.hr:ext-2025:1.0').$tag('cbc:ProfileID',$hr['profile'])).$tag('cbc:ID',$p['number']).$tag('cbc:IssueDate',$p['issue_date']).($hr===null?'':$tag('cbc:IssueTime',$hr['issue_time'])).$tag('cbc:DueDate',$p['due_date']).$tag('cbc:InvoiceTypeCode','380').$tag('cbc:Note','INTERNA PRIPREMA – NIJE IZDANI RAČUN – NE SLATI').$tag('cbc:DocumentCurrencyCode','EUR');
 $x.='<cac:AccountingSupplierParty>'.$party($p['seller'],true).($hr===null?'':'<cac:SellerContact>'.$tag('cbc:ID',$hr['operator_oib']).$tag('cbc:Name',$hr['operator_name']).'</cac:SellerContact>').'</cac:AccountingSupplierParty><cac:AccountingCustomerParty>'.$party($p['buyer'],false).'</cac:AccountingCustomerParty>';
 $x.='<cac:PaymentMeans><cbc:PaymentMeansCode>30</cbc:PaymentMeansCode><cac:PayeeFinancialAccount>'.$tag('cbc:ID',$p['seller']['iban']).'</cac:PayeeFinancialAccount></cac:PaymentMeans><cac:TaxTotal>'.$amount('TaxAmount',$p['totals']['tax']);
 foreach($p['vat_groups'] as $r=>$g)$x.='<cac:TaxSubtotal>'.$amount('TaxableAmount',$g['net']).$amount('TaxAmount',$g['tax']).'<cac:TaxCategory>'.$category((int)$r).'</cac:TaxCategory></cac:TaxSubtotal>';
 $t=$p['totals'];$x.='</cac:TaxTotal><cac:LegalMonetaryTotal>'.$amount('LineExtensionAmount',$t['net']).$amount('TaxExclusiveAmount',$t['net']).$amount('TaxInclusiveAmount',$t['gross']).$amount('PayableAmount',$t['gross']).'</cac:LegalMonetaryTotal>';
 foreach($p['lines'] as $i=>$l)$x.='<cac:InvoiceLine>'.$tag('cbc:ID',(string)($i+1)).$tag('cbc:InvoicedQuantity',fixedAmount($l['qty'],3),' unitCode="C62"').$amount('LineExtensionAmount',$l['net']).'<cac:Item>'.$tag('cbc:Name',$l['name']).'<cac:CommodityClassification>'.$tag('cbc:ItemClassificationCode',$l['kpd'],$hr===null?'':' listID="CG"').'</cac:CommodityClassification><cac:ClassifiedTaxCategory>'.$category($l['vat']).'</cac:ClassifiedTaxCategory></cac:Item><cac:Price>'.$amount('PriceAmount',$l['price']).'</cac:Price></cac:InvoiceLine>';
 return $x.'</Invoice>';
}
