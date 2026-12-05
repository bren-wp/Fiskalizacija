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

// Samo eksplicitno odobren EDUC dohvat za vlastiti poslovni subjekt.
// Ne pohranjuje popis drugih klijenata posrednika i ne mijenja lokalne ovlasti.
function f2AuthorizationQuery(int $company,int $actor,array $config,string $key):array {
 requireCompanyPermission($company,$actor,'fiscal');
 if(($config['reviewed_intermediary']??false)!==true)throw new DomainException('Potrebno je potvrditi status informacijskog posrednika.');
 $pin=(string)($config['client_fingerprint']??'');$pem=f2EducConfig($config,$company,$pin);f2AuthorizationAction();
 $scope=(string)query('SELECT oib FROM companies WHERE id=?',[$company])->fetchColumn();
 if(!oibValid($scope))throw new DomainException('Neispravan OIB subjekta.');
 $stored=query('SELECT sealed,expires_at FROM fiscal_demo_certificates WHERE company_id=? AND fingerprint=?',[$company,$pin])->fetch();
 if(!$stored||$stored['expires_at']<=time())throw new DomainException('DEMO certifikat nije dostupan.');
 $bundle=json_decode(vaultOpen($stored['sealed'],$key,$company,$pin),true,512,JSON_THROW_ON_ERROR);
 if(!hash_equals($pin,openssl_x509_fingerprint($bundle['cert'],'sha256')))throw new DomainException('Pogrešan certifikat.');
 $r=f2AuthorizationCandidate($scope,$bundle['private'],$bundle['cert']);unset($bundle);
 $envelope=f2AuthorizationEnvelope($r['xml']);
 $ch=curl_init(F2_EDUC_URL);if($ch===false)throw new RuntimeException('cURL nije dostupan.');
 $body='';
 try{
  if(!curl_setopt_array($ch,[CURLOPT_POST=>true,CURLOPT_POSTFIELDS=>$envelope,CURLOPT_HTTPHEADER=>['Content-Type: text/xml; charset=utf-8','SOAPAction: ""'],CURLOPT_SSL_VERIFYPEER=>true,CURLOPT_SSL_VERIFYHOST=>2,CURLOPT_SSLVERSION=>CURL_SSLVERSION_TLSv1_2,CURLOPT_PROTOCOLS=>CURLPROTO_HTTPS,CURLOPT_FOLLOWLOCATION=>false,CURLOPT_PROXY=>'',CURLOPT_CONNECTTIMEOUT=>10,CURLOPT_TIMEOUT=>35,CURLOPT_WRITEFUNCTION=>static function($h,string $chunk)use(&$body):int{if(strlen($body)+strlen($chunk)>2000000)return 0;$body.=$chunk;return strlen($chunk);}]))throw new RuntimeException('cURL konfiguracija nije uspjela.');
  requireCompanyPermission($company,$actor,'fiscal');$started=time();
  if(curl_exec($ch)===false||curl_getinfo($ch,CURLINFO_RESPONSE_CODE)!==200)throw new RuntimeException('Nepotvrđen EDUC ishod.');
  $v=f2AuthorizationInspect(f2EducExtract($body,'OvlastenjaFiskalizacijeOdgovor'),$pem,$config['response_cert_fingerprint'],$scope,$started,time());
  requireCompanyPermission($company,$actor,'fiscal');
  audit($company,$actor,'fiscal.f2_authorization_inspected',$company);
  // Sinkrona veza s mrežnim pozivom, bez kriptografski potpisanog request ID-a.
  return $v+['environment'=>'EDUC','same_https_exchange'=>true];
 }finally{curl_close($ch);}
}
