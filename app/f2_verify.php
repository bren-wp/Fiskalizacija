<?php
declare(strict_types=1);
// Strogi lokalni profil, ne opći ETSI validator. Certifikat se pribavlja iz pouzdanog izvora.
require_once __DIR__.'/f2_schemas.php';
function f2One(DOMElement $p,string $ns,string $name):DOMElement {
 $nodes=[];foreach($p->childNodes as $n)if($n instanceof DOMElement&&$n->namespaceURI===$ns&&$n->localName===$name)$nodes[]=$n;
 if(count($nodes)!==1)throw new DomainException('Nedostaje jedinstveni element potpisa.');
 return $nodes[0];
}
function f2Children(DOMElement $p,array $expected):void {
 $actual=[];foreach($p->childNodes as $n)if($n instanceof DOMElement)$actual[]=[$n->namespaceURI,$n->localName];
 if($actual!==$expected)throw new DomainException('Nepodržana struktura potpisa.');
}
function f2Algorithm(DOMElement $e,string $value):void {
 if($e->getAttribute('Algorithm')!==$value)throw new DomainException('Nepodržan algoritam.');
 f2Children($e,[]);
}
function f2SignatureVerified(DOMDocument $d,string $pem,string $pin):void {
 $pub=cisTrustedCertificate($pem,$pin);$der=f2CertDer($pem);$r=$d->documentElement;$ids=f2Ids($d);
 $id=$r->getAttributeNS($r->namespaceURI,'id');
 if($id===''||($ids[$id]??null)!==$r||$d->getElementsByTagNameNS(F2_DS,'Signature')->length!==1||$d->getElementsByTagNameNS(F2_XADES,'SignedProperties')->length!==1)throw new DomainException('Nepouzdana referenca.');
 $sig=f2One($r,F2_DS,'Signature');$si=f2One($sig,F2_DS,'SignedInfo');$sv=f2One($sig,F2_DS,'SignatureValue');
 f2Children($sig,[[F2_DS,'SignedInfo'],[F2_DS,'SignatureValue'],[F2_DS,'KeyInfo'],[F2_DS,'Object']]);
 $ki=f2One($sig,F2_DS,'KeyInfo');f2Children($ki,[[F2_DS,'X509Data']]);$xd=f2One($ki,F2_DS,'X509Data');f2Children($xd,[[F2_DS,'X509Certificate']]);
 if(!hash_equals(base64_encode($der),trim(f2One($xd,F2_DS,'X509Certificate')->textContent)))throw new DomainException('Certifikat potpisa nije potvrđen.');
 $object=f2One($sig,F2_DS,'Object');f2Children($object,[[F2_XADES,'QualifyingProperties']]);$qp=f2One($object,F2_XADES,'QualifyingProperties');f2Children($qp,[[F2_XADES,'SignedProperties']]);$sp=f2One($qp,F2_XADES,'SignedProperties');
 $sigId=$sig->getAttribute('Id');$propId=$sp->getAttribute('Id');
 if(($ids[$sigId]??null)!==$sig||($ids[$propId]??null)!==$sp||$qp->getAttribute('Target')!=='#'.$sigId)throw new DomainException('XAdES veza nije potvrđena.');
 f2Children($si,[[F2_DS,'CanonicalizationMethod'],[F2_DS,'SignatureMethod'],[F2_DS,'Reference'],[F2_DS,'Reference']]);
 f2Algorithm(f2One($si,F2_DS,'CanonicalizationMethod'),F2_C14N);f2Algorithm(f2One($si,F2_DS,'SignatureMethod'),F2_RSA);
 $refs=[];foreach($si->childNodes as $n)if($n instanceof DOMElement&&$n->localName==='Reference')$refs[]=$n;
 foreach($refs as $i=>$ref){
  if($ref->getAttribute('URI')!=='#'.($i===0?$id:$propId)||($i===1&&$ref->getAttribute('Type')!=='http://uri.etsi.org/01903#SignedProperties')||($i===0&&$ref->hasAttribute('Type')))throw new DomainException('Nepodržana referenca potpisa.');
  f2Children($ref,[[F2_DS,'Transforms'],[F2_DS,'DigestMethod'],[F2_DS,'DigestValue']]);
  $tr=f2One($ref,F2_DS,'Transforms');f2Children($tr,$i===0?[[F2_DS,'Transform'],[F2_DS,'Transform']]:[[F2_DS,'Transform']]);
  $alg=[];foreach($tr->childNodes as $n)if($n instanceof DOMElement){f2Children($n,[]);$alg[]=$n->getAttribute('Algorithm');}
  if($alg!==($i===0?[F2_DS.'enveloped-signature',F2_C14N]:[F2_C14N]))throw new DomainException('Nepodržana transformacija.');
  f2Algorithm(f2One($ref,F2_DS,'DigestMethod'),F2_SHA256);
 }
 f2Children($sp,[[F2_XADES,'SignedSignatureProperties'],[F2_XADES,'SignedDataObjectProperties']]);
 $ssp=f2One($sp,F2_XADES,'SignedSignatureProperties');f2Children($ssp,[[F2_XADES,'SigningTime'],[F2_XADES,'SigningCertificateV2']]);
 $st=f2One($ssp,F2_XADES,'SigningTime')->textContent;if(!preg_match('/^\d{4}-\d{2}-\d{2}T\d{2}:\d{2}:\d{2}Z$/D',$st))throw new DomainException('Nepodržano vrijeme potpisa.');
 $time=strtotime($st);$certInfo=openssl_x509_parse($pem);
 if($time===false||gmdate('Y-m-d\TH:i:s\Z',$time)!==$st||$time>time()+300||$time<$certInfo['validFrom_time_t']||$time>=$certInfo['validTo_time_t'])throw new DomainException('Neispravno vrijeme potpisa.');
 $sc=f2One($ssp,F2_XADES,'SigningCertificateV2');f2Children($sc,[[F2_XADES,'Cert']]);$c=f2One($sc,F2_XADES,'Cert');f2Children($c,[[F2_XADES,'CertDigest'],[F2_XADES,'IssuerSerialV2']]);
 $cd=f2One($c,F2_XADES,'CertDigest');f2Children($cd,[[F2_DS,'DigestMethod'],[F2_DS,'DigestValue']]);f2Algorithm(f2One($cd,F2_DS,'DigestMethod'),F2_SHA512);
 if(!hash_equals(base64_encode(hash('sha512',$der,true)),f2One($cd,F2_DS,'DigestValue')->textContent)||!hash_equals(f2IssuerSerial($der),f2One($c,F2_XADES,'IssuerSerialV2')->textContent))throw new DomainException('XAdES certifikat nije potvrđen.');
 $sd=f2One($sp,F2_XADES,'SignedDataObjectProperties');f2Children($sd,[[F2_XADES,'DataObjectFormat']]);$fmt=f2One($sd,F2_XADES,'DataObjectFormat');f2Children($fmt,[[F2_XADES,'MimeType']]);$refId=$refs[0]->getAttribute('Id');
 if(($ids[$refId]??null)!==$refs[0]||$fmt->getAttribute('ObjectReference')!=='#'.$refId||f2One($fmt,F2_XADES,'MimeType')->textContent!=='text/xml')throw new DomainException('Nepouzdana veza sadržaja.');
 $raw=base64_decode($sv->textContent,true);
 if($raw===false||openssl_verify(f2Canon($si),$raw,$pub,OPENSSL_ALGO_SHA256)!==1)throw new DomainException('Potpis nije valjan.');
 if(!hash_equals(f2Digest($sp),f2One($refs[1],F2_DS,'DigestValue')->textContent))throw new DomainException('SignedProperties nije valjan.');
 $digest=f2One($refs[0],F2_DS,'DigestValue')->textContent;
 $next=$sig->nextSibling;$r->removeChild($sig);
 try{if(!hash_equals(f2Digest($r),$digest))throw new DomainException('Sadržaj zahtjeva nije valjan.');}
 finally{$r->insertBefore($sig,$next);}
}
function f2VerifyRequest(string $xml,string $pem,string $pin):void {
 if(!f2ValidateCandidate($xml))throw new DomainException('F2 XSD nije prošao.');
 f2SignatureVerified(f2Document($xml),$pem,$pin);
}
// UUID idZahtjeva izdaje PU; nije lokalni XML ID. Ne povezuje odgovor s redom za slanje.
function f2InspectResponse(string $xml,string $requestOperation,string $pem,string $pin):array {
 $ns=match($requestOperation){'EvidentirajERacunZahtjev'=>F2_NS,'EvidentirajNaplatuZahtjev','EvidentirajOdbijanjeZahtjev','EvidentirajIsporukuZaKojuNijeIzdanERacunZahtjev'=>F2_EIZ_NS,default=>throw new DomainException('Nepodržana operacija odgovora.')};
 $d=f2Document($xml);$r=$d->documentElement;
 if($r->namespaceURI!==$ns||$r->localName!==str_replace('Zahtjev','Odgovor',$requestOperation)||!f2ValidateSchemaDocument($d,$ns))throw new DomainException('Neispravan tip ili XSD odgovora.');
 f2SignatureVerified($d,$pem,$pin);
 $o=f2One($r,$ns,'Odgovor');$uuid=f2One($o,$ns,'idZahtjeva')->textContent;
 $accepted=in_array(f2One($o,$ns,'prihvacenZahtjev')->textContent,['true','1'],true);
 $err=$o->getElementsByTagNameNS($ns,'greska');
 if(($accepted&&$err->length!==0)||(!$accepted&&$err->length!==1))throw new DomainException('Nedosljedan odgovor.');
 return ['server_request_id'=>$uuid,'reported_accepted'=>$accepted,'error_code'=>$accepted?null:f2One($err->item(0),$ns,'sifra')->textContent,'sha256'=>hash('sha256',$xml),'correlated'=>false,'transport_allowed'=>false];
}
