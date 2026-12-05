<?php
declare(strict_types=1);
// Ograničeni XAdES-B kandidat za F2. Bez mrežnog slanja i tvrdnje o ETSI sukladnosti.
require_once __DIR__.'/cis_response.php';
const F2_NS='http://www.porezna-uprava.gov.hr/fin/2024/types/eFiskalizacija';
const F2_EIZ_NS='http://www.porezna-uprava.gov.hr/fin/2024/types/eIzvjestavanje';
const F2_DS='http://www.w3.org/2000/09/xmldsig#';
const F2_XADES='http://uri.etsi.org/01903/v1.3.2#';
const F2_C14N='http://www.w3.org/2001/10/xml-exc-c14n#';
const F2_SHA256='http://www.w3.org/2001/04/xmlenc#sha256';
const F2_SHA512='http://www.w3.org/2001/04/xmlenc#sha512';
const F2_RSA='http://www.w3.org/2001/04/xmldsig-more#rsa-sha256';
function f2Document(string $xml):DOMDocument {
 if(!class_exists('DOMDocument'))throw new LogicException('Potreban je DOM.');
 if($xml===''||strlen($xml)>2_000_000||str_contains($xml,"\0")||!preg_match('//u',$xml)||preg_match('/<!\s*(DOCTYPE|ENTITY)\b/i',$xml))throw new DomainException('Nedopušten XML.');
 $doc=new DOMDocument();$doc->resolveExternals=false;$doc->substituteEntities=false;
 if(!@$doc->loadXML($xml,LIBXML_NONET)||$doc->doctype||!$doc->documentElement)throw new DomainException('Neispravan XML.');
 return $doc;
}
function f2Root(DOMDocument $doc):DOMElement {
 $r=$doc->documentElement;
 $allowed=[F2_NS=>['EvidentirajERacunZahtjev'],F2_EIZ_NS=>['EvidentirajNaplatuZahtjev','EvidentirajOdbijanjeZahtjev','EvidentirajIsporukuZaKojuNijeIzdanERacunZahtjev','OvlastenjaFiskalizacijeZahtjev']];
 if(!in_array($r->localName,$allowed[$r->namespaceURI]??[],true))throw new DomainException('Nepodržana F2 operacija.');
 return $r;
}
function f2Ids(DOMDocument $doc):array {
 $ids=[];
 foreach($doc->getElementsByTagName('*') as $element)foreach($element->attributes as $a){
  if(strtolower($a->localName)!=='id')continue;
  $v=$a->value;
  if(!preg_match('/^[A-Za-z_][A-Za-z0-9_.-]{0,127}$/D',$v)||isset($ids[$v]))throw new DomainException('Nejedinstven ili neispravan XML identifikator.');
  $ids[$v]=$element;
 }
 return $ids;
}
function f2Node(DOMElement $parent,string $ns,string $name,?string $value=null,array $attrs=[]):DOMElement {
 $n=$parent->ownerDocument->createElementNS($ns,$name);
 foreach($attrs as $k=>$v)$n->setAttribute($k,$v);
 if($value!==null)$n->appendChild($parent->ownerDocument->createTextNode($value));
 $parent->appendChild($n);return $n;
}
function f2Canon(DOMElement $e):string {
 $s=$e->C14N(true,false);if($s===false)throw new RuntimeException('Kanonikalizacija nije uspjela.');return $s;
}
function f2Digest(DOMElement $e):string {return base64_encode(hash('sha256',f2Canon($e),true));}
function f2Reference(DOMElement $si,string $uri,string $digest,bool $body,string $id):void {
 $attrs=['URI'=>$uri];
 if($body)$attrs['Id']=$id;else $attrs['Type']='http://uri.etsi.org/01903#SignedProperties';
 $ref=f2Node($si,F2_DS,'ds:Reference',null,$attrs);
 $ts=f2Node($ref,F2_DS,'ds:Transforms');
 if($body)f2Node($ts,F2_DS,'ds:Transform',null,['Algorithm'=>F2_DS.'enveloped-signature']);
 f2Node($ts,F2_DS,'ds:Transform',null,['Algorithm'=>F2_C14N]);
 f2Node($ref,F2_DS,'ds:DigestMethod',null,['Algorithm'=>F2_SHA256]);
 f2Node($ref,F2_DS,'ds:DigestValue',$digest);
}
function f2CertDer(string $pem):string {
 $cert=openssl_x509_read($pem);
 if(!$cert||!openssl_x509_export($cert,$normalized))throw new DomainException('Neispravan certifikat.');
 $der=base64_decode(preg_replace('/-----BEGIN CERTIFICATE-----|-----END CERTIFICATE-----|\s+/','',$normalized),true);
 if($der===false||$der==='')throw new DomainException('Neispravan DER certifikat.');
 return $der;
}
// DER IssuerSerial iz samog certifikata, bez rekonstrukcije DN-a iz tekstualnog prikaza.
function f2DerRead(string $data,int &$pos,int $tag):array {
 $start=$pos;$n=strlen($data);
 if($pos+2>$n||ord($data[$pos++])!==$tag)throw new DomainException('Neispravan DER element.');
 $len=ord($data[$pos++]);
 if($len&128){$count=$len&127;if($count<1||$count>4||$pos+$count>$n)throw new DomainException('Neispravna DER duljina.');$len=0;while($count--)$len=($len<<8)|ord($data[$pos++]);}
 if($len>$n-$pos)throw new DomainException('Nepotpun DER.');
 $value=substr($data,$pos,$len);$pos+=$len;return [$value,substr($data,$start,$pos-$start)];
}
function f2DerWrap(int $tag,string $data):string {
 $len=strlen($data);if($len<128)return chr($tag).chr($len).$data;
 $b='';while($len){$b=chr($len&255).$b;$len>>=8;}return chr($tag).chr(128|strlen($b)).$b.$data;
}
function f2IssuerSerial(string $der):string {
 $p=0;[$outer]=f2DerRead($der,$p,0x30);if($p!==strlen($der))throw new DomainException('Višak DER podataka.');
 $p=0;[$tbs]=f2DerRead($outer,$p,0x30);$p=0;
 if(ord($tbs[0])===0xa0)f2DerRead($tbs,$p,0xa0);
 [, $serial]=f2DerRead($tbs,$p,0x02);f2DerRead($tbs,$p,0x30);[, $issuer]=f2DerRead($tbs,$p,0x30);
 return base64_encode(f2DerWrap(0x30,f2DerWrap(0x30,f2DerWrap(0xa4,$issuer)).$serial));
}
function f2SignCandidate(string $xml,string $privatePem,string $certPem):array {
 return f2SignProfile($xml,$privatePem,$certPem,false);
}
// Odgovorni profil koristi se isključivo u lokalnim testovima; nema mrežnog transporta.
function f2SignProfile(string $xml,string $privatePem,string $certPem,bool $testResponse):array {
 $doc=f2Document($xml);$root=$doc->documentElement;
 if($testResponse){if(getenv('CI')!=='true'||PHP_SAPI!=='cli'||!(($root->namespaceURI===F2_EIZ_NS&&in_array($root->localName,['EvidentirajNaplatuOdgovor','OvlastenjaFiskalizacijeOdgovor'],true))||($root->namespaceURI===F2_NS&&$root->localName==='EvidentirajERacunOdgovor')))throw new DomainException('Samo CI odgovor.');}else f2Root($doc);
 $ids=f2Ids($doc);
 if($doc->getElementsByTagNameNS(F2_DS,'Signature')->length||$doc->getElementsByTagNameNS(F2_XADES,'SignedProperties')->length)throw new DomainException('Dokument već sadržava potpis.');
 $id=$root->getAttributeNS($root->namespaceURI,'id');
 if($id===''||!isset($ids[$id])||$ids[$id]!==$root)throw new DomainException('Nedostaje ID F2 zahtjeva.');
 $cert=openssl_x509_read($certPem);$private=openssl_pkey_get_private($privatePem);
 if(!$cert||!$private||!openssl_x509_check_private_key($cert,$private))throw new DomainException('Certifikat i ključ ne odgovaraju.');
 $pin=openssl_x509_fingerprint($cert,'sha256');cisTrustedCertificate($certPem,$pin);
 $der=f2CertDer($certPem);$suffix=bin2hex(random_bytes(16));$sigId='sig-'.$suffix;$propsId='props-'.$suffix;$refId='ref-'.$suffix;
 foreach([$sigId,$propsId,$refId] as $v)if(isset($ids[$v]))throw new DomainException('Kolizija ID-a.');
 $bodyDigest=f2Digest($root);
 $sig=f2Node($root,F2_DS,'ds:Signature',null,['Id'=>$sigId]);
 $si=f2Node($sig,F2_DS,'ds:SignedInfo');
 f2Node($si,F2_DS,'ds:CanonicalizationMethod',null,['Algorithm'=>F2_C14N]);
 f2Node($si,F2_DS,'ds:SignatureMethod',null,['Algorithm'=>F2_RSA]);
 $value=f2Node($sig,F2_DS,'ds:SignatureValue');
 $ki=f2Node($sig,F2_DS,'ds:KeyInfo');$xd=f2Node($ki,F2_DS,'ds:X509Data');f2Node($xd,F2_DS,'ds:X509Certificate',base64_encode($der));
 $object=f2Node($sig,F2_DS,'ds:Object');$qp=f2Node($object,F2_XADES,'xades:QualifyingProperties',null,['Target'=>'#'.$sigId]);
 $sp=f2Node($qp,F2_XADES,'xades:SignedProperties',null,['Id'=>$propsId]);$ssp=f2Node($sp,F2_XADES,'xades:SignedSignatureProperties');
 f2Node($ssp,F2_XADES,'xades:SigningTime',gmdate('Y-m-d\TH:i:s\Z'));
 $sc=f2Node($ssp,F2_XADES,'xades:SigningCertificateV2');$c=f2Node($sc,F2_XADES,'xades:Cert');$digest=f2Node($c,F2_XADES,'xades:CertDigest');
 f2Node($digest,F2_DS,'ds:DigestMethod',null,['Algorithm'=>F2_SHA512]);f2Node($digest,F2_DS,'ds:DigestValue',base64_encode(hash('sha512',$der,true)));
 f2Node($c,F2_XADES,'xades:IssuerSerialV2',f2IssuerSerial($der));
 $sdop=f2Node($sp,F2_XADES,'xades:SignedDataObjectProperties');$format=f2Node($sdop,F2_XADES,'xades:DataObjectFormat',null,['ObjectReference'=>'#'.$refId]);f2Node($format,F2_XADES,'xades:MimeType','text/xml');
 f2Reference($si,'#'.$id,$bodyDigest,true,$refId);f2Reference($si,'#'.$propsId,f2Digest($sp),false,$refId);
 if(!openssl_sign(f2Canon($si),$raw,$private,OPENSSL_ALGO_SHA256))throw new RuntimeException('F2 potpis nije uspio.');
 $value->appendChild($doc->createTextNode(base64_encode($raw)));
 $signed=$doc->saveXML();if($signed===false)throw new RuntimeException('XML nije spremljen.');
 return ['status'=>'signed_candidate','transport_allowed'=>false,'xml'=>$signed,'sha256'=>hash('sha256',$signed),'certificate_sha256'=>$pin];
}
