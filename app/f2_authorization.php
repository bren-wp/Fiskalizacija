<?php
declare(strict_types=1);
require_once __DIR__.'/f2_educ_transport.php';
// Dohvat ovlaštenja je namijenjen pristupnoj točki / informacijskom posredniku.
// Rezultat ne aktivira lokalne ovlasti niti je dokaz fiskalizacije pojedinog računa.
function f2AuthorizationPreview(?string $oib,DateTimeImmutable $now,string $id):string {
 if(($oib!==null&&!oibValid($oib))||!preg_match('/^[A-Za-z_][A-Za-z0-9_.-]{0,100}$/D',$id))throw new DomainException('Neispravan OIB ili ID.');
 $now=$now->setTimezone(new DateTimeZone('Europe/Zagreb'));
 return '<eiz:OvlastenjaFiskalizacijeZahtjev xmlns:eiz="'.F2_EIZ_NS.'" eiz:id="'.$id.'"><eiz:Zaglavlje><eiz:datumVrijemeSlanja>'.$now->format('Y-m-d\TH:i:s').'.'.substr($now->format('u'),0,4).'</eiz:datumVrijemeSlanja></eiz:Zaglavlje>'.($oib===null?'':'<eiz:oib>'.$oib.'</eiz:oib>').'</eiz:OvlastenjaFiskalizacijeZahtjev>';
}
function f2AuthorizationAction():string {
 $bytes=file_get_contents(dirname(__DIR__).'/resources/official/f2/eiz/wsdl/eIzvjestavanjeService.wsdl');
 if($bytes===false||!hash_equals('e562b6a99521f20d60e203e06aba76efd524a5ebf87d22c8468ebe975a582e16',hash('sha256',$bytes)))throw new DomainException('WSDL nije potvrđen.');
 $d=f2Document($bytes);$x=new DOMXPath($d);$x->registerNamespace('w','http://schemas.xmlsoap.org/wsdl/');$x->registerNamespace('s','http://schemas.xmlsoap.org/wsdl/soap/');
 $nodes=$x->query('/w:definitions/w:binding/w:operation[@name="OvlastenjaFiskalizacije"]/s:operation');
 if(!$nodes||$nodes->length!==1||!$nodes->item(0)->hasAttribute('soapAction')||$nodes->item(0)->getAttribute('soapAction')!=='')throw new DomainException('Nepotvrđen SOAP action.');
 return '';
}
function f2AuthorizationEnvelope(string $xml):string {
 $d=f2Document($xml);$r=$d->documentElement;
 if($r->namespaceURI!==F2_EIZ_NS||$r->localName!=='OvlastenjaFiskalizacijeZahtjev')throw new DomainException('Nepodržana operacija.');
 return '<soap:Envelope xmlns:soap="'.F2_SOAP.'"><soap:Body>'.$d->saveXML($r).'</soap:Body></soap:Envelope>';
}
function f2AuthorizationInspect(string $xml,string $pem,string $pin,?string $scope,int $started,int $now):array {
 $d=f2Document($xml);$r=$d->documentElement;
 if($r->namespaceURI!==F2_EIZ_NS||$r->localName!=='OvlastenjaFiskalizacijeOdgovor'||!f2ValidateSchemaDocument($d,F2_EIZ_NS))throw new DomainException('Službeni XSD ovlaštenja nije prošao.');
 f2SignatureVerified($d,$pem,$pin);
 $stamp=f2One($r,F2_EIZ_NS,'datumVrijemeSlanja')->textContent;
 $t=(new DateTimeImmutable($stamp,new DateTimeZone('Europe/Zagreb')))->getTimestamp();
 if($started>$now||$t<$started-300||$t>$now+300)throw new DomainException('Odgovor nije svjež.');
 $list=[];foreach($r->childNodes as $n)if($n instanceof DOMElement&&$n->namespaceURI===F2_EIZ_NS&&$n->localName==='ovlasteniOib'){
  $oib=$n->textContent;if(!oibValid($oib)||isset($list[$oib])||($scope!==null&&$scope!==$oib))throw new DomainException('Nepouzdani popis ovlaštenja.');
  $list[$oib]=$oib;
 }
 return ['oibs'=>array_values($list),'sha256'=>hash('sha256',$xml),'correlated'=>false,'authorization_granted'=>false];
}
// Isključivo potpisana radna priprema; ne poziva mrežu.
function f2AuthorizationCandidate(?string $oib,string $private,string $cert):array {
 $r=f2SignCandidate(f2AuthorizationPreview($oib,new DateTimeImmutable(),'req-'.cisUuid()),$private,$cert);
 f2VerifyRequest($r['xml'],$cert,$r['certificate_sha256']);return $r;
}
