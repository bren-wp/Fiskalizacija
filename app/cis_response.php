<?php
declare(strict_types=1);
require_once __DIR__.'/cis.php';
const CIS_DS='http://www.w3.org/2000/09/xmldsig#';
const CIS_EXC='http://www.w3.org/2001/10/xml-exc-c14n#';
const CIS_SHA='http://www.w3.org/2001/04/xmlenc#sha256';
const CIS_RSA='http://www.w3.org/2001/04/xmldsig-more#rsa-sha256';
function cisParseXml(string $xml): DOMDocument {
 if(!class_exists('DOMDocument'))throw new LogicException('Nedostaje DOM.');
 if(strlen($xml)>2097152||str_contains($xml,"\0")||!preg_match('//u',$xml)||preg_match('/<!\s*(DOCTYPE|ENTITY)\b/i',$xml))throw new DomainException('Nedopušten XML.');
 $d=new DOMDocument();$d->preserveWhiteSpace=true;$d->resolveExternals=false;$d->substituteEntities=false;
 if(!@$d->loadXML($xml,LIBXML_NONET)||$d->doctype)throw new DomainException('Neispravan XML.');return $d;
}
function cisOne(DOMXPath $x,string $path,?DOMNode $context=null): DOMElement {
 $nodes=$x->query($path,$context);if(!$nodes||$nodes->length!==1||!($nodes[0] instanceof DOMElement))throw new DomainException('Neočekivana struktura XML odgovora.');return $nodes[0];
}
function cisB64(string $s):string {$v=base64_decode(preg_replace('/\s+/','',$s),true);if($v===false||$v==='')throw new DomainException('Neispravan Base64.');return $v;}
// Ista provjera povjerenja prije slanja i kod prihvata XML odgovora.
function cisTrustedCertificate(string $pem,string $fingerprint,?int $now=null): OpenSSLAsymmetricKey {
 $now??=time();$cert=openssl_x509_read($pem);$info=$cert?openssl_x509_parse($cert):false;$pub=$cert?openssl_pkey_get_public($cert):false;$details=$pub?openssl_pkey_get_details($pub):false;
 if(!$cert||!$info||!$details||$details['type']!==OPENSSL_KEYTYPE_RSA||$details['bits']<2048||$now<$info['validFrom_time_t']||$now>=$info['validTo_time_t']||!preg_match('/^[a-f0-9]{64}$/D',$fingerprint)||!hash_equals($fingerprint,openssl_x509_fingerprint($cert,'sha256')))throw new DomainException('Nepouzdan ili istekao certifikat.');
 return $pub;
}
// Strogi lokalni profil; certifikat se dobavlja neovisno, nikada iz KeyInfo odgovora.
// Ne prihvaća druge transformacije ni referencu na drugi element.
function cisVerifySignedRoot(string $xml,string $rootName,string $trustedPem,string $fingerprint): DOMDocument {
 $d=cisParseXml($xml);$r=$d->documentElement;$x=new DOMXPath($d);$x->registerNamespace('ds',CIS_DS);
 if(!$r||$r->namespaceURI!==CIS_NS||$r->localName!==$rootName||!preg_match('/^[A-Za-z_][A-Za-z0-9_.-]{0,100}$/D',$r->getAttribute('Id')))throw new DomainException('Neispravan CIS korijen.');
 $ids=$x->query('//*[@Id or @ID or @id or @xml:id]');if(!$ids||$ids->length!==1||!$ids[0]->isSameNode($r))throw new DomainException('Nejedinstveni identifikatori.');
 $s=cisOne($x,'./ds:Signature',$r);if($x->query('//ds:Signature')->length!==1)throw new DomainException('Višestruki potpis.');
 $si=cisOne($x,'./ds:SignedInfo',$s);$ref=cisOne($x,'./ds:Reference',$si);
 if($ref->getAttribute('URI')!=='#'.$r->getAttribute('Id')||$x->query('//ds:Reference')->length!==1)throw new DomainException('Pogrešna referenca.');
 foreach(['./ds:CanonicalizationMethod'=>CIS_EXC,'./ds:SignatureMethod'=>CIS_RSA] as $path=>$algorithm){$n=cisOne($x,$path,$si);if($n->getAttribute('Algorithm')!==$algorithm||$x->query('./*',$n)->length)throw new DomainException('Nepodržan algoritam.');}
 $digest=cisOne($x,'./ds:DigestMethod',$ref);if($digest->getAttribute('Algorithm')!==CIS_SHA||$x->query('./*',$digest)->length)throw new DomainException('Nepodržan digest.');
 $t=cisOne($x,'./ds:Transforms',$ref);$ts=$x->query('./*',$t);if($ts->length!==2)throw new DomainException('Nepodržane transformacije.');foreach([CIS_DS.'enveloped-signature',CIS_EXC] as $i=>$a){if($ts[$i]->namespaceURI!==CIS_DS||$ts[$i]->localName!=='Transform'||$ts[$i]->getAttribute('Algorithm')!==$a||$x->query('./*',$ts[$i])->length)throw new DomainException('Nepodržane transformacije.');}
 $pub=cisTrustedCertificate($trustedPem,$fingerprint);
 $canonical=$si->C14N(true,false);$signature=cisB64(cisOne($x,'./ds:SignatureValue',$s)->textContent);$expected=cisB64(cisOne($x,'./ds:DigestValue',$ref)->textContent);
 if($canonical===false||openssl_verify($canonical,$signature,$pub,OPENSSL_ALGO_SHA256)!==1)throw new DomainException('Neispravan digitalni potpis.');
 $r->removeChild($s);$body=$r->C14N(true,false);if($body===false||!hash_equals($expected,hash('sha256',$body,true)))throw new DomainException('Narušen integritet odgovora.');return $d;
}
function cisVerifiedResponse(string $xml,string $pem,string $pin,string $messageId):array {
 $d=cisVerifySignedRoot($xml,'RacunOdgovor',$pem,$pin);$x=new DOMXPath($d);$x->registerNamespace('c',CIS_NS);
 $id=cisOne($x,'/c:RacunOdgovor/c:Zaglavlje/c:IdPoruke')->textContent;if(!cisJirValid($messageId)||!hash_equals($messageId,$id))throw new DomainException('Odgovor nije povezan sa zahtjevom.');
 $j=$x->query('/c:RacunOdgovor/c:Jir');$g=$x->query('/c:RacunOdgovor/c:Greske');if($j->length===1&&$g->length===0&&cisJirValid($j[0]->textContent))return ['status'=>'accepted','jir'=>$j[0]->textContent];
 if($j->length===0&&$g->length===1)return ['status'=>'rejected','jir'=>null];throw new DomainException('Nepoznat rezultat CIS odgovora.');
}
