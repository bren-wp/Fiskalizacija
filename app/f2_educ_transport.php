<?php
declare(strict_types=1);
require_once __DIR__.'/f2_delivery.php';
const F2_EDUC_URL='https://cistest.apis-it.hr:8509/FiskalizacijaServiceEprod';
const F2_SOAP='http://schemas.xmlsoap.org/soap/envelope/';
function f2EducAction():string {
 $path=dirname(__DIR__).'/resources/official/f2/efis/wsdl/eFiskalizacijaService.wsdl';
 $bytes=file_get_contents($path);
 if($bytes===false||!hash_equals('99d14094aba58b18aadcd5d9dd8814b4288ba1256b75ecf1e6608843c4f1f0b4',hash('sha256',$bytes)))throw new DomainException('WSDL nije potvrđen.');
 $d=f2Document($bytes);$x=new DOMXPath($d);$x->registerNamespace('w','http://schemas.xmlsoap.org/wsdl/');$x->registerNamespace('s','http://schemas.xmlsoap.org/wsdl/soap/');
 $nodes=$x->query('/w:definitions/w:binding/w:operation[@name="EvidentirajERacun"]/s:operation');
 if(!$nodes||$nodes->length!==1||!$nodes->item(0)->hasAttribute('soapAction')||$nodes->item(0)->getAttribute('soapAction')!=='')throw new DomainException('Nepotvrđen SOAP action.');
 return '';
}
function f2EducEnvelope(string $xml):string {
 $d=f2Document($xml);$r=f2Root($d);
 if($r->namespaceURI!==F2_NS||$r->localName!=='EvidentirajERacunZahtjev')throw new DomainException('Nepodržana operacija dostave.');
 return '<soap:Envelope xmlns:soap="'.F2_SOAP.'"><soap:Body>'.$d->saveXML($r).'</soap:Body></soap:Envelope>';
}
function f2EducExtract(string $xml,string $operation='EvidentirajERacunOdgovor'):string {
 $d=f2Document($xml);$r=$d->documentElement;
 if($r->namespaceURI!==F2_SOAP||$r->localName!=='Envelope')throw new DomainException('Neispravan SOAP omotač.');
 // Ne prihvaća se nepoznato zaglavlje, SOAP Fault, ni više poruka.
 $headers=$r->getElementsByTagNameNS(F2_SOAP,'Header');
 if($headers->length===1){f2Children($r,[[F2_SOAP,'Header'],[F2_SOAP,'Body']]);$h=f2One($r,F2_SOAP,'Header');f2Children($h,[]);if(trim($h->textContent)!=='')throw new DomainException('Nepodržano SOAP zaglavlje.');}
 else f2Children($r,[[F2_SOAP,'Body']]);
 $b=f2One($r,F2_SOAP,'Body');
 $ns=match($operation){'EvidentirajERacunOdgovor'=>F2_NS,'OvlastenjaFiskalizacijeOdgovor'=>F2_EIZ_NS,default=>throw new DomainException('Nepodržana operacija odgovora.')};
 f2Children($b,[[$ns,$operation]]);
 $node=f2One($b,$ns,$operation);
 $out=new DOMDocument('1.0','UTF-8');$out->appendChild($out->importNode($node,true));return $out->saveXML();
}
function f2EducConfig(array $c,int $company,string $fingerprint):string {
 if(PHP_SAPI!=='cli'||getenv('FAKTIVO_ENABLE_F2_EDUC')!=='YES'||($c['enabled']??false)!==true||($c['environment']??null)!=='EDUC'||($c['reviewed_demo_certificate']??false)!==true||($c['company_id']??null)!==$company||!hash_equals((string)($c['client_fingerprint']??''),$fingerprint)||!extension_loaded('curl'))throw new DomainException('EDUC nije odobren.');
 $path=$c['response_cert']??'';$pin=$c['response_cert_fingerprint']??'';
 if(!is_string($path)||!is_file($path)||filesize($path)>65536||!is_string($pin))throw new DomainException('Nedostaje pouzdani EDUC certifikat odgovora.');
 $pem=file_get_contents($path);if($pem===false)throw new DomainException('Certifikat nije dostupan.');
 cisTrustedCertificate($pem,$pin);$info=openssl_x509_parse($pem);
 if(($info['subject']['CN']??null)!=='fiskalcistest')throw new DomainException('Certifikat nije EDUC aplikativni certifikat.');
 f2EducAction();return $pem;
}
// Ove funkcije provjeravaju dokaze; same ne mogu promijeniti trajno stanje.
function f2EducResponseEvidence(string $body,string $pem,string $pin,int $started,int $now):array {
 $xml=f2EducExtract($body);$v=f2InspectResponse($xml,'EvidentirajERacunZahtjev',$pem,$pin);
 $root=f2Document($xml)->documentElement;$stamp=f2One($root,F2_NS,'datumVrijemeSlanja')->textContent;
 $t=(new DateTimeImmutable($stamp,new DateTimeZone('Europe/Zagreb')))->getTimestamp();
 if($started>$now||$t<$started-300||$t>$now+300)throw new DomainException('Vrijeme odgovora nije povezano s pokušajem.');
 return ['xml'=>$xml,'verified'=>$v];
}
function f2CheckAttempt(array $r,array $claim,int $started,int $now):void {
 if($r['state']!=='review'||(int)$r['started_at']!==$started||(int)$r['lease_until']<=$now||!hash_equals((string)$r['lease_token'],$claim['token'])||!hash_equals($r['request_sha256'],$claim['sha256']))throw new DomainException('Pokušaj više nije povezan.');
}
final class F2EducWorker {
 // Jedini put koji evidentira mrežni odgovor. Nema ručnog uvoza rezultata kao prihvata.
 public static function send(int $company,int $actor,int $id,array $config,string $vaultKey):array {
  $candidate=f2Candidate($company,$actor,$id);$pem=f2EducConfig($config,$company,$candidate['certificate_fingerprint']);
  $claim=f2Claim($company,$actor,$id,time());if(!$claim)return f2DeliveryStatus($company,$actor,$id);
  try{
   $stored=query('SELECT sealed,expires_at FROM fiscal_demo_certificates WHERE company_id=? AND fingerprint=?',[$company,$claim['fingerprint']])->fetch();
   if(!$stored||$stored['expires_at']<=time())throw new DomainException('DEMO certifikat nije dostupan.');
   $bundle=json_decode(vaultOpen($stored['sealed'],$vaultKey,$company,$claim['fingerprint']),true,512,JSON_THROW_ON_ERROR);
   f2VerifyRequest($claim['xml'],$bundle['cert'],$claim['fingerprint']);unset($bundle);
   $root=f2Document($claim['xml'])->documentElement;
   if(!hash_equals($claim['request_id'],$root->getAttributeNS(F2_NS,'id')))throw new DomainException('Neispravan ID.');
   $envelope=f2EducEnvelope($claim['xml']);
   $ch=curl_init(F2_EDUC_URL);if($ch===false)throw new RuntimeException('cURL nije dostupan.');
   $body='';
   if(!curl_setopt_array($ch,[CURLOPT_POST=>true,CURLOPT_POSTFIELDS=>$envelope,CURLOPT_HTTPHEADER=>['Content-Type: text/xml; charset=utf-8','SOAPAction: ""'],CURLOPT_SSL_VERIFYPEER=>true,CURLOPT_SSL_VERIFYHOST=>2,CURLOPT_SSLVERSION=>CURL_SSLVERSION_TLSv1_2,CURLOPT_PROTOCOLS=>CURLPROTO_HTTPS,CURLOPT_FOLLOWLOCATION=>false,CURLOPT_PROXY=>'',CURLOPT_CONNECTTIMEOUT=>10,CURLOPT_TIMEOUT=>35,CURLOPT_WRITEFUNCTION=>static function($h,string $chunk)use(&$body):int{if(strlen($body)+strlen($chunk)>2000000)return 0;$body.=$chunk;return strlen($chunk);}]))throw new RuntimeException('cURL konfiguracija nije uspjela.');
  }catch(Throwable $e){f2PreflightFailure($company,$actor,$id,$claim['token'],time());throw $e;}
  try{
   $started=time();f2BeginNetwork($company,$actor,$id,$claim['token'],$started,$claim['sha256']);
   if(curl_exec($ch)===false||curl_getinfo($ch,CURLINFO_RESPONSE_CODE)!==200)throw new RuntimeException('Nepotvrđen EDUC ishod.');
   $evidence=f2EducResponseEvidence($body,$pem,$config['response_cert_fingerprint'],$started,time());$xml=$evidence['xml'];$v=$evidence['verified'];
   // Synchronous HTTPS response only. UUID is server-assigned, never local request ID.
   return self::record($company,$actor,$id,$claim,$started,$xml,$v,$config['response_cert_fingerprint']);
  }finally{curl_close($ch);}
 }
 private static function record(int $company,int $actor,int $id,array $claim,int $started,string $xml,array $v,string $pin):array {
  return f2DeliveryTransaction($company,$actor,function()use($company,$actor,$id,$claim,$started,$xml,$v,$pin){
   $r=f2DeliveryLocked($company,$id);
   f2CheckAttempt($r,$claim,$started,time());
   $serverId=strtolower($v['server_request_id']);
   if(query('SELECT candidate_id FROM fiscal_f2_delivery WHERE server_request_id=?',[$serverId])->fetchColumn())throw new DomainException('Odgovor je već evidentiran.');
   $state=$v['reported_accepted']?'educ_reported_accepted':'educ_reported_rejected';
   query('UPDATE fiscal_f2_delivery SET state=?,response_xml=?,response_sha256=?,server_request_id=?,response_cert_pin=?,lease_token=NULL,lease_until=NULL,last_code=? WHERE candidate_id=?',[$state,$xml,hash('sha256',$xml),$serverId,$pin,$v['error_code']??'verified_response',$id]);f2DeliveryEvent($id,$actor,$state,(int)$r['attempts']);
   return ['state'=>$state,'server_request_id'=>$serverId,'environment'=>'EDUC','production_fiscalized'=>false];
  });
 }
}
