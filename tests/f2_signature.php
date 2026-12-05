<?php
declare(strict_types=1);
require dirname(__DIR__).'/app/f2_xades.php';
require dirname(__DIR__).'/app/eizvjestavanje.php';
if(PHP_SAPI!=='cli'||$argc!==2||!is_dir($argv[1]))exit(1);
function f2Check(bool $ok,string $label):void {if(!$ok)throw new RuntimeException($label);echo "PASS $label\n";}
function f2Reject(callable $f,string $label):void {try{$f();}catch(DomainException $e){f2Check(true,$label);return;}throw new RuntimeException($label);}
$key=openssl_pkey_new(['private_key_type'=>OPENSSL_KEYTYPE_RSA,'private_key_bits'=>2048]);
$csr=openssl_csr_new(['commonName'=>'Faktivo CI only'],$key,['digest_alg'=>'sha256']);
$cert=openssl_csr_sign($csr,null,$key,1,['digest_alg'=>'sha256'],123456);
openssl_pkey_export($key,$pem);openssl_x509_export($cert,$crt);
$buyer='';for($i=0;$i<10;$i++)if(oibValid('9876543210'.$i)){$buyer='9876543210'.$i;break;}
$xml=eizPreview('payment',['seller'=>'12345678903','buyer'=>$buyer,'reference'=>'1/P1/1','issue_date'=>'2026-12-01','event_date'=>'2026-12-04','amount_cents'=>12500,'currency'=>'EUR','method'=>'T'],'12345678903',new DateTimeImmutable('2026-12-05'),'req-ci')['xml'];
$result=f2SignCandidate($xml,$pem,$crt);
f2Check(!$result['transport_allowed']&&$result['status']==='signed_candidate','Signed candidate remains blocked');
f2Check(hash_equals($result['sha256'],hash('sha256',$result['xml'])),'Signed XML digest');
f2Reject(fn()=>f2SignCandidate($result['xml'],$pem,$crt),'Double signing rejected');
f2Reject(fn()=>f2SignCandidate(str_replace('eiz:id="req-ci"','eiz:id="req-ci" Id="req-ci"',$xml),$pem,$crt),'Duplicate ID rejected');
f2Reject(fn()=>f2SignCandidate('<!DOCTYPE x><x/>',$pem,$crt),'DTD rejected');
$other=openssl_pkey_new(['private_key_type'=>OPENSSL_KEYTYPE_RSA,'private_key_bits'=>2048]);openssl_pkey_export($other,$otherPem);
f2Reject(fn()=>f2SignCandidate($xml,$otherPem,$crt),'Wrong private key rejected');
file_put_contents($argv[1].'/signed.xml',$result['xml']);file_put_contents($argv[1].'/cert.pem',$crt);
file_put_contents($argv[1].'/tampered.xml',str_replace('125.00','126.00',$result['xml']));
file_put_contents($argv[1].'/properties.xml',str_replace('text/xml','text/plain',$result['xml']));

require dirname(__DIR__).'/app/f2_schemas.php';
f2Check(f2ValidateCandidate($result['xml']),'Signed payment passes official eIzvjestavanje XSD');
f2Check(!f2ValidateCandidate($xml),'Unsigned payment rejected by official XSD');
f2Check(!f2ValidateCandidate(str_replace('<eiz:nacinPlacanja>T</eiz:nacinPlacanja>','<eiz:nacinPlacanja>X</eiz:nacinPlacanja>',$result['xml'])),'Invalid payment code rejected by official XSD');
$reject=eizPreview('rejection',['seller'=>'12345678903','buyer'=>$buyer,'reference'=>'1/P1/1','issue_date'=>'2026-12-01','event_date'=>'2026-12-04','reason_code'=>'U','reason'=>'CI only'],$buyer,new DateTimeImmutable('2026-12-05'),'req-ci-rejection')['xml'];
$rejectSigned=f2SignCandidate($reject,$pem,$crt);
f2Check(f2ValidateCandidate($rejectSigned['xml']),'Signed rejection passes official eIzvjestavanje XSD');
f2Check(is_file(f2SchemaPath(F2_NS)),'Pinned eFiskalizacija schema present');

require dirname(__DIR__).'/app/f2_invoice.php';
$p=['purpose'=>'internal_preparation','number'=>'PR-2026-000001','issue_date'=>'2026-12-04','due_date'=>'2026-12-19','seller'=>['oib'=>'12345678903','name'=>'CI seller','address'=>'Test 1','city'=>'Zadar','iban'=>'HR1210010051863000160'],'buyer'=>['oib'=>$buyer,'name'=>'CI buyer','address'=>'Test 2','city'=>'Split'],'lines'=>[['name'=>'CI service','qty'=>1000,'price'=>10000,'vat'=>25,'net'=>10000,'tax'=>2500,'gross'=>12500,'kpd'=>'62.10.11']],'totals'=>['net'=>10000,'tax'=>2500,'gross'=>12500],'vat_groups'=>[25=>['net'=>10000,'tax'=>2500]]];
$hr=['issue_time'=>'15:10:05','profile'=>'P1','operator_oib'=>'12345678903','operator_name'=>'CI operator','buyer_vat_confirmed'=>true,'seller_scheme'=>'9934','seller_endpoint'=>'12345678903','buyer_scheme'=>'9934','buyer_endpoint'=>$buyer];
$internal=ublPreview($p,$hr);
$external=str_replace(['PR-2026-000001','INTERNA PRIPREMA – NIJE IZDANI RAČUN – NE SLATI'],['CI-F2-001','Samo CI dokument'],$internal);
$now=new DateTimeImmutable('2026-12-05 10:00:00',new DateTimeZone('Europe/Zagreb'));
foreach(['I'=>'12345678903','U'=>$buyer] as $dir=>$owner){
 $mapped=f2InvoicePreview($external,$owner,$dir,$now,'req-efis-'.$dir);
 f2Check(!$mapped['transport_allowed']&&$mapped['source_sha256']===hash('sha256',$external),'Fiscal mapping retains source hash and blocks transport '.$dir);
 f2Check(str_contains($mapped['xml'],'<efis:vrstaERacuna>'.$dir.'</efis:vrstaERacuna>'),'Fiscal direction '.$dir);
 $signed=f2SignCandidate($mapped['xml'],$pem,$crt);
 f2Check(f2ValidateCandidate($signed['xml']),'Signed fiscal mapping passes official eFiskalizacija XSD '.$dir);
 file_put_contents($argv[1].'/fiscal-'.$dir.'.xml',$signed['xml']);
}
file_put_contents($argv[1].'/rejection.xml',$rejectSigned['xml']);
f2Reject(fn()=>f2InvoicePreview($internal,'12345678903','I',$now,'req-internal'),'Internal draft fiscalization blocked');
f2Reject(fn()=>f2InvoicePreview($external,$buyer,'I',$now,'req-foreign'),'Wrong fiscal direction owner rejected');
f2Reject(fn()=>f2InvoicePreview(str_replace('125.00','126.00',$external),'12345678903','I',$now,'req-total'),'Changed UBL totals rejected');

require dirname(__DIR__).'/app/f2_verify.php';
$pin=openssl_x509_fingerprint($cert,'sha256');
foreach(['signed.xml','rejection.xml','fiscal-I.xml','fiscal-U.xml'] as $file){
 f2VerifyRequest(file_get_contents($argv[1].'/'.$file),$crt,$pin);f2Check(true,'Native PHP verifies '.$file);
}
foreach(['tampered.xml','properties.xml'] as $file)f2Reject(fn()=>f2VerifyRequest(file_get_contents($argv[1].'/'.$file),$crt,$pin),'Native PHP rejects '.$file);
f2Reject(fn()=>f2VerifyRequest($result['xml'],$crt,str_repeat('0',64)),'Native PHP rejects wrong pin');
// Test response only: use common signing internals, never send or record as fiscal acceptance.
$serverId='123e4567-e89b-12d3-a456-426614174000';
$response='<eiz:EvidentirajNaplatuOdgovor xmlns:eiz="'.F2_EIZ_NS.'" eiz:id="resp-ci"><eiz:datumVrijemeSlanja>2026-12-05T10:00:00.0000</eiz:datumVrijemeSlanja><eiz:Odgovor><eiz:idZahtjeva>'.$serverId.'</eiz:idZahtjeva><eiz:prihvacenZahtjev>true</eiz:prihvacenZahtjev></eiz:Odgovor></eiz:EvidentirajNaplatuOdgovor>';
$reply=f2SignProfile($response,$pem,$crt,true)['xml'];
$r=f2InspectResponse($reply,'EvidentirajNaplatuZahtjev',$crt,$pin);
f2Check($r['reported_accepted']&&$r['server_request_id']===$serverId&&!$r['correlated'],'Signed response verified but not correlated');
f2Reject(fn()=>f2InspectResponse($reply,'EvidentirajOdbijanjeZahtjev',$crt,$pin),'Wrong response operation rejected');
f2Reject(fn()=>f2InspectResponse(str_replace($serverId,'123e4567-e89b-12d3-a456-426614174001',$reply),'EvidentirajNaplatuZahtjev',$crt,$pin),'Tampered response UUID rejected');
f2Reject(fn()=>f2InspectResponse($response,'EvidentirajNaplatuZahtjev',$crt,$pin),'Unsigned response rejected');

require dirname(__DIR__).'/app/f2_educ_transport.php';
f2Check(f2EducAction()==='','Official F2 empty SOAP action');
$wire=f2EducEnvelope(file_get_contents($argv[1].'/fiscal-I.xml'));
$d=f2Document($wire);$inner=f2One(f2One($d->documentElement,F2_SOAP,'Body'),F2_NS,'EvidentirajERacunZahtjev');
$copy=new DOMDocument();$copy->appendChild($copy->importNode($inner,true));f2VerifyRequest($copy->saveXML(),$crt,$pin);
f2Check(true,'SOAP wrapping preserves request signature');
f2Reject(fn()=>f2EducExtract('<soap:Envelope xmlns:soap="'.F2_SOAP.'"><soap:Body><soap:Fault/></soap:Body></soap:Envelope>'),'SOAP Fault rejected');
f2Reject(fn()=>f2EducExtract('<soap:Envelope xmlns:soap="'.F2_SOAP.'"><soap:Body/><soap:Body/></soap:Envelope>'),'Duplicate SOAP Body rejected');
f2Reject(fn()=>f2EducEnvelope($result['xml']),'Unsupported reporting operation not transmitted');

// Potpisani lokalni odgovor, bez mrežnog poziva, bez upisa statusa prihvata.
$clock=time();$stamp=(new DateTimeImmutable('@'.$clock))->setTimezone(new DateTimeZone('Europe/Zagreb'))->format('Y-m-d\TH:i:s').'.0000';
$fiscalReply='<efis:EvidentirajERacunOdgovor xmlns:efis="'.F2_NS.'" efis:id="ci-fiscal-response"><efis:datumVrijemeSlanja>'.$stamp.'</efis:datumVrijemeSlanja><efis:Odgovor><efis:idZahtjeva>'.$serverId.'</efis:idZahtjeva><efis:prihvacenZahtjev>true</efis:prihvacenZahtjev></efis:Odgovor></efis:EvidentirajERacunOdgovor>';
$replySigned=f2SignProfile($fiscalReply,$pem,$crt,true)['xml'];
$wrap=static function(string $xml):string{$d=f2Document($xml);return '<soap:Envelope xmlns:soap="'.F2_SOAP.'"><soap:Header/><soap:Body>'.$d->saveXML($d->documentElement).'</soap:Body></soap:Envelope>';};
$body=$wrap($replySigned);
$evidence=f2EducResponseEvidence($body,$crt,$pin,$clock-1,$clock+1);
f2Check($evidence['verified']['reported_accepted']&&$evidence['verified']['server_request_id']===$serverId&&!$evidence['verified']['correlated'],'Signed fiscal SOAP response and timestamp verified');
f2Reject(fn()=>f2EducResponseEvidence($body,$crt,$pin,$clock+400,$clock+401),'Old signed response rejected');
f2Reject(fn()=>f2EducResponseEvidence($body,$crt,str_repeat('0',64),$clock-1,$clock+1),'Untrusted SOAP response rejected');
f2Reject(fn()=>f2EducResponseEvidence($wrap(str_replace('>true<','>false<',$replySigned)),$crt,$pin,$clock-1,$clock+1),'Changed SOAP response rejected');
$localClaim=['token'=>str_repeat('a',64),'sha256'=>hash('sha256',$wire)];
$localRow=['state'=>'review','started_at'=>$clock,'lease_until'=>$clock+120,'lease_token'=>$localClaim['token'],'request_sha256'=>$localClaim['sha256']];
f2CheckAttempt($localRow,$localClaim,$clock,$clock+1);f2Check(true,'Response attempt token and request hash match');
foreach(['state'=>'retry','lease_token'=>str_repeat('b',64),'request_sha256'=>str_repeat('0',64),'started_at'=>$clock-1,'lease_until'=>$clock] as $field=>$val)f2Reject(fn()=>f2CheckAttempt(array_replace($localRow,[$field=>$val]),$localClaim,$clock,$clock+1),'Mismatched attempt '.$field.' rejected');

require_once dirname(__DIR__).'/app/f2_authorization.php';
f2Check(f2AuthorizationAction()==='','Official authorization SOAP action');
$auth=f2AuthorizationCandidate($buyer,$pem,$crt);
f2Check(f2ValidateCandidate($auth['xml'])&&!$auth['transport_allowed'],'Signed scoped authorization request passes official XSD');
$all=f2AuthorizationCandidate(null,$pem,$crt);
f2Check(f2ValidateCandidate($all['xml'])&&!str_contains($all['xml'],'<eiz:oib>'),'Signed unscoped authorization request passes official XSD');
f2Reject(fn()=>f2AuthorizationCandidate('00000000000',$pem,$crt),'Invalid authorization OIB rejected');
f2Check(str_contains(f2AuthorizationEnvelope($auth['xml']),'soap:Body'),'Authorization SOAP envelope');
$clock=time();$stamp=(new DateTimeImmutable('@'.$clock))->setTimezone(new DateTimeZone('Europe/Zagreb'))->format('Y-m-d\TH:i:s').'.0000';
$authReply='<eiz:OvlastenjaFiskalizacijeOdgovor xmlns:eiz="'.F2_EIZ_NS.'" eiz:id="auth-response-ci"><eiz:datumVrijemeSlanja>'.$stamp.'</eiz:datumVrijemeSlanja><eiz:ovlasteniOib>'.$buyer.'</eiz:ovlasteniOib></eiz:OvlastenjaFiskalizacijeOdgovor>';
$authSigned=f2SignProfile($authReply,$pem,$crt,true)['xml'];
$authResult=f2AuthorizationInspect($authSigned,$crt,$pin,$buyer,$clock-1,$clock+1);
f2Check($authResult['oibs']===[$buyer]&&!$authResult['authorization_granted']&&!$authResult['correlated'],'Verified authorization evidence never grants authority');
f2Reject(fn()=>f2AuthorizationInspect($authSigned,$crt,$pin,'12345678903',$clock-1,$clock+1),'Foreign scoped authorization response rejected');
f2Reject(fn()=>f2AuthorizationInspect($authSigned,$crt,$pin,$buyer,$clock+400,$clock+401),'Stale authorization response rejected');
f2Reject(fn()=>f2AuthorizationInspect($authReply,$crt,$pin,$buyer,$clock-1,$clock+1),'Unsigned authorization response rejected');
$empty=str_replace('<eiz:ovlasteniOib>'.$buyer.'</eiz:ovlasteniOib>','',$authReply);
f2Reject(fn()=>f2AuthorizationInspect(f2SignProfile($empty,$pem,$crt,true)['xml'],$crt,$pin,$buyer,$clock-1,$clock+1),'Empty authorization response fails pinned XSD');

$authWire=$wrap($authSigned);
$extracted=f2EducExtract($authWire,'OvlastenjaFiskalizacijeOdgovor');
f2Check(f2AuthorizationInspect($extracted,$crt,$pin,$buyer,$clock-1,$clock+1)['oibs']===[$buyer],'SOAP extraction preserves authorization signature');
f2Reject(fn()=>f2EducExtract($authWire),'Authorization response cannot masquerade as invoice response');
