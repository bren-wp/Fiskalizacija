<?php
declare(strict_types=1);
require_once __DIR__.'/fiscal_delivery.php';
const EDUC_URL='https://cistest.apis-it.hr:8449/FiskalizacijaServiceTest';
const SOAP11='http://schemas.xmlsoap.org/soap/envelope/';
function educPinnedFile(string $path,string $sha):string {
 if(!is_file($path)||!is_readable($path)||filesize($path)>20000000||!preg_match('/^[a-f0-9]{64}$/D',$sha))throw new DomainException('Nedostaje pouzdana integracijska datoteka.');
 $bytes=file_get_contents($path);if($bytes===false||!hash_equals($sha,hash('sha256',$bytes)))throw new DomainException('Kontrolni zbroj integracijske datoteke nije valjan.');return $bytes;
}
function educSoapAction(string $wsdl):string {
 if(!hash_equals(CIS_EDUC_WSDL_PIN,hash('sha256',$wsdl)))throw new DomainException('EDUC WSDL nije iz odobrenog paketa.');
 $d=cisParseXml($wsdl);$x=new DOMXPath($d);$x->registerNamespace('w','http://schemas.xmlsoap.org/wsdl/');$x->registerNamespace('s','http://schemas.xmlsoap.org/wsdl/soap/');
 $address=cisOne($x,'/w:definitions/w:service/w:port/s:address');if($address->getAttribute('location')!==EDUC_URL)throw new DomainException('WSDL ne upućuje na očekivani EDUC servis.');
 $n=cisOne($x,'/w:definitions/w:binding/w:operation[@name="racuni"]/s:operation');if(!$n->hasAttribute('soapAction'))throw new DomainException('Nedostaje SOAP action.');$a=$n->getAttribute('soapAction');if(!preg_match('/^[\x21\x23-\x7e]*$/D',$a)||str_contains($a,'\\'))throw new DomainException('Neispravan SOAP action.');return $a;
}
function educEnvelope(string $request):string {
 $d=cisParseXml($request);$r=$d->documentElement;if(!$r||$r->namespaceURI!==CIS_NS||$r->localName!=='RacunZahtjev')throw new DomainException('Neispravan zahtjev.');return '<soap:Envelope xmlns:soap="'.SOAP11.'"><soap:Body>'.$d->saveXML($r).'</soap:Body></soap:Envelope>';
}
function educResponseXml(string $body):string {
 $d=cisParseXml($body);$x=new DOMXPath($d);$x->registerNamespace('s',SOAP11);$x->registerNamespace('c',CIS_NS);$r=cisOne($x,'/s:Envelope/s:Body/c:RacunOdgovor');if($x->query('/s:Envelope/s:Body/*')->length!==1)throw new DomainException('Višestruki SOAP odgovor.');
 $out=new DOMDocument('1.0','UTF-8');$out->appendChild($out->importNode($r,true));return $out->saveXML();
}
// Mrežni poziv namjerno dostupan samo kroz eksplicitnu CLI EDUC operaciju.
function educSend(string $envelope,string $action):string {
 if(PHP_SAPI!=='cli'||getenv('FAKTIVO_ENABLE_EDUC')!=='YES' || !extension_loaded('curl'))throw new LogicException('EDUC transport nije omogućen.');
 if(!preg_match('/^[\x21\x23-\x7e]*$/D',$action)||str_contains($action,'\\'))throw new DomainException('Neispravan SOAP action.');
 $ch=curl_init(EDUC_URL);$body='';try{
 curl_setopt_array($ch,[CURLOPT_POST=>true,CURLOPT_POSTFIELDS=>$envelope,CURLOPT_HTTPHEADER=>['Content-Type: text/xml; charset=utf-8','SOAPAction: "'.$action.'"'],CURLOPT_SSL_VERIFYPEER=>true,CURLOPT_SSL_VERIFYHOST=>2,CURLOPT_SSLVERSION=>CURL_SSLVERSION_TLSv1_2,CURLOPT_PROTOCOLS=>CURLPROTO_HTTPS,CURLOPT_FOLLOWLOCATION=>false,CURLOPT_PROXY=>'',CURLOPT_CONNECTTIMEOUT=>10,CURLOPT_TIMEOUT=>35,CURLOPT_WRITEFUNCTION=>static function($h,string $chunk)use(&$body):int{if(strlen($body)+strlen($chunk)>2097152)return 0;$body.=$chunk;return strlen($chunk);}]);
 if(curl_exec($ch)===false||curl_getinfo($ch,CURLINFO_RESPONSE_CODE)!==200)throw new RuntimeException('Nepotvrđen ishod EDUC poziva.');return educResponseXml($body);
 }finally{curl_close($ch);}
}
