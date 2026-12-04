<?php
declare(strict_types=1);
require dirname(__DIR__).'/app/core.php';
$n=0;function check(bool $b,string $label):void {global $n;if(!$b)throw new RuntimeException($label);$n++;echo "PASS $label\n";}function rejects(callable $f,string $label):void {try{$f();}catch(DomainException|LogicException $x){check(true,$label);return;}throw new RuntimeException($label);}
check(oibValid('12345678903'),'OIB checksum');check(!oibValid('12345678901'),'OIB invalid checksum');check(!oibValid('abc'),'OIB format');check(decimal('12,34',2,100000)===1234,'Decimal comma');check(decimal('1.125',3,100000)===1125,'Quantity precision');rejects(fn()=>decimal('1.001',2,10000),'Reject excessive precision');rejects(fn()=>decimal('-1',2,10000),'Reject negative');rejects(fn()=>decimal('99999',2,10000),'Reject maximum overflow');check(lineTotal(2000,10000,25)===['net'=>20000,'tax'=>5000,'gross'=>25000],'25% VAT');check(lineTotal(1000,10000,13)['tax']===1300,'13% VAT');check(lineTotal(1000,10000,5)['tax']===500,'5% VAT');check(lineTotal(1500,101,25)===['net'=>152,'tax'=>38,'gross'=>190],'Half up line rounding');rejects(fn()=>lineTotal(0,100,25),'Reject zero quantity');rejects(fn()=>lineTotal(1000,100,20),'Reject unsupported VAT');$row=['name'=>'Usluga','qty'=>'2','price'=>'100','vat'=>'25','kpd'=>'62.10.11'];$result=calculateLines([$row,$row],true);check($result['totals']===['net'=>40000,'tax'=>10000,'gross'=>50000],'Aggregate line amounts');rejects(fn()=>calculateLines([$row],false),'Prevent VAT for non-VAT payer');$row['vat']='0';check(calculateLines([$row],false)['totals']['gross']===20000,'Non-VAT draft');$row['kpd']='INVALID';rejects(fn()=>calculateLines([$row],true),'Reject malformed KPD');rejects(fn()=>calculateLines([],true),'Reject empty lines');rejects(fn()=>calculateLines(array_fill(0,51,$row),true),'Reject excess lines');check(dateValue('2028-02-29')==='2028-02-29','Leap day');rejects(fn()=>dateValue('2026-02-29'),'Reject impossible date');check(e('<script>')==='&lt;script&gt;','HTML escaping');rejects(fn()=>fiscalTransportBlocked(),'Fiscal transport fail closed');echo "$n checks passed.\n";
require dirname(__DIR__).'/app/documents.php';require dirname(__DIR__).'/app/fiscal.php';require dirname(__DIR__).'/app/pdf.php';
check(ibanValid('HR1210010051863000160'),'HR IBAN checksum');check(!ibanValid('HR1210010051863000161'),'Reject incorrect IBAN');check(!ibanValid('DE89370400440532013000'),'Croatian IBAN scope');
check(quoteNumber(2026,1)==='P-2026-000001','Quote sequence format');rejects(fn()=>quoteNumber(2026,0),'Reject zero sequence');
$row=['name'=>'Usluga <script> čćžšđ','qty'=>'1','price'=>'100','vat'=>'25','kpd'=>'62.10.11'];$calc=calculateLines([$row],true);$draft=['id'=>1,'kind'=>'quote','issue_date'=>'2026-12-04','due_date'=>'2026-12-19','net_cents'=>10000,'tax_cents'=>2500,'gross_cents'=>12500,'snapshot'=>json_encode(['seller'=>['name'=>'Faktivo','oib'=>'12345678903','address'=>'Test 1','city'=>'Zadar','iban'=>'HR1210010051863000160','vat_payer'=>true],'buyer'=>['name'=>'Klijent','oib'=>null,'address'=>'','city'=>''],'lines'=>$calc['lines']],JSON_THROW_ON_ERROR)];
$payload=quotePayload($draft);check($payload['totals']['gross']===12500,'Quote totals verified');rejects(fn()=>quotePayload(array_replace($draft,['kind'=>'invoice'])),'Cannot issue invoice as quote');rejects(fn()=>quotePayload(array_replace($draft,['gross_cents'=>1])),'Reject modified totals');
$payload['number']=quoteNumber(2026,1);$j=json_encode($payload,JSON_THROW_ON_ERROR);$q=['snapshot'=>$j,'snapshot_sha256'=>hash('sha256',$j)];check(quoteSnapshot($q)===$payload,'Snapshot integrity');$tamperedRejected=false;try{quoteSnapshot(array_replace($q,['snapshot_sha256'=>str_repeat('0',64)]));}catch(RuntimeException $x){$tamperedRejected=true;}check($tamperedRejected,'Reject modified snapshot');
$html=documentPdfHtml($draft,$q);check(str_contains($html,'P-2026-000001'),'PDF quote number');check(str_contains($html,'&lt;script&gt;')&&!str_contains($html,'<script>'),'PDF HTML escaping');check(str_contains($html,'čćžšđ'),'PDF Croatian text');check(str_contains(documentPdfHtml($draft,null),'NACRT'),'PDF draft warning');
$key=openssl_pkey_new(['private_key_type'=>OPENSSL_KEYTYPE_RSA,'private_key_bits'=>2048]);if(!$key)throw new RuntimeException('RSA generation failed');$signature=fiscalRsaSha256('test',$key);$pub=openssl_pkey_get_details($key)['key'];check(openssl_verify('test',base64_decode($signature,true),$pub,OPENSSL_ALGO_SHA256)===1,'RSA SHA256 real signature');check(openssl_verify('modified',base64_decode($signature,true),$pub,OPENSSL_ALGO_SHA256)===0,'RSA rejects modified message');check(fiscalReadiness()['production_enabled']===false,'Production fiscal transmission blocked');
if(class_exists('DOMDocument')){$tmp=tempnam(sys_get_temp_dir(),'faktivo');file_put_contents($tmp,'<xs:schema xmlns:xs="http://www.w3.org/2001/XMLSchema"><xs:element name="test" type="xs:integer"/></xs:schema>');try{check(validateLocalXml('<test>1</test>',$tmp),'Local XSD valid');check(!validateLocalXml('<test>no</test>',$tmp),'Local XSD invalid');rejects(fn()=>validateLocalXml('<!DOCTYPE test [<!ENTITY x SYSTEM "file:///etc/passwd">]><test>&x;</test>',$tmp),'Reject XML entities');}finally{unlink($tmp);}}else{echo "SKIP DOM/XSD: missing PHP extension\n";}
if(is_file(dirname(__DIR__).'/vendor/autoload.php')){require_once dirname(__DIR__).'/vendor/autoload.php';$opt=new Dompdf\Options();$opt->set('isRemoteEnabled',false);$pdf=new Dompdf\Dompdf($opt);$pdf->loadHtml($html,'UTF-8');$pdf->render();check(str_starts_with($pdf->output(),'%PDF-'),'Server PDF generated');}else{echo "SKIP server PDF: Composer dependencies absent\n";}
echo "$n total checks passed.\n";
require dirname(__DIR__).'/app/ubl.php';require dirname(__DIR__).'/app/xmlsign.php';
$inv=$draft;$inv['kind']='invoice';$s=json_decode($inv['snapshot'],true,512,JSON_THROW_ON_ERROR);$s['buyer']=['name'=>'Klijent & partner','oib'=>'12345678903','address'=>'Test 2','city'=>'Zadar'];$inv['snapshot']=json_encode($s,JSON_THROW_ON_ERROR);
$p=invoicePayload($inv);$p['number']=preparationNumber(2026,1);
check($p['vat_groups'][25]===['net'=>10000,'tax'=>2500],'Tax subtotal');
check($p['purpose']==='internal_preparation','Not an issued invoice');
check($p['number']==='PR-2026-000001','Internal numbering');
rejects(fn()=>preparationNumber(2026,0),'Zero preparation sequence rejected');
rejects(fn()=>invoicePayload($draft),'Quote cannot become invoice preparation');
rejects(fn()=>invoicePayload(array_replace($inv,['snapshot'=>$draft['snapshot']])),'Missing buyer OIB rejected');
$bad=$s;$bad['lines'][0]['kpd']='';rejects(fn()=>invoicePayload(array_replace($inv,['snapshot'=>json_encode($bad)])),'Missing KPD rejected');
$bad=$s;$bad['seller']['vat_payer']=false;rejects(fn()=>invoicePayload(array_replace($inv,['snapshot'=>json_encode($bad)])),'Non-VAT scenario rejected');
check(fixedAmount(123456)==='1234.56'&&fixedAmount(1001,3)==='1.001','Integer XML decimal formatting');
rejects(fn()=>xmlValue("bad\x01"),'XML control character rejected');
$xml=ublPreview($p);check(str_contains($xml,'Klijent &amp; partner'),'Escaped UBL party');check(str_contains($xml,'NIJE IZDANI RAČUN'),'UBL draft warning');check(str_contains($xml,'<cbc:PayableAmount currencyID="EUR">125.00</cbc:PayableAmount>'),'UBL payable amount');
check(!str_contains($xml,'CustomizationID'),'No unverified HR CIUS claim');
$j=json_encode($p,JSON_THROW_ON_ERROR);$pr=['number'=>$p['number'],'snapshot'=>$j,'snapshot_sha256'=>hash('sha256',$j)];check(preparationSnapshot($pr)===$p,'Preparation integrity');check(str_contains(documentPdfHtml($inv,null,$pr),'INTERNA PRIPREMA'),'Preparation PDF label');
if(class_exists('DOMDocument')&&is_file(dirname(__DIR__).'/vendor/autoload.php')){
 $doc=new DOMDocument();check($doc->loadXML($xml,LIBXML_NONET),'UBL well-formed (not XSD validated)');
 $csr=openssl_csr_new(['commonName'=>'Faktivo local test'],$key,['digest_alg'=>'sha256']);$cert=openssl_csr_sign($csr,null,$key,1,['digest_alg'=>'sha256']);openssl_x509_export($cert,$certPem);openssl_pkey_export($key,$privatePem);
 $signed=signXmlPreview('<test><value>123</value></test>',$privatePem,$certPem);$doc=new DOMDocument();$doc->loadXML($signed,LIBXML_NONET);
 $verifier=new RobRichards\XMLSecLibs\XMLSecurityDSig();$verifier->locateSignature($doc);$verifier->canonicalizeSignedInfo();check($verifier->validateReference(),'XMLDSig reference digest verified');$verifyKey=$verifier->locateKey();$verifyKey->loadKey($certPem,false,true);check($verifier->verify($verifyKey)===1,'XMLDSig RSA-SHA256 verified');
 $doc=new DOMDocument();$doc->loadXML(str_replace('>123<','>124<',$signed),LIBXML_NONET);$verifier=new RobRichards\XMLSecLibs\XMLSecurityDSig();$verifier->locateSignature($doc);$caught=false;try{$caught=!$verifier->validateReference();}catch(Exception $e){$caught=true;}check($caught,'XMLDSig modified payload rejected');
}else{rejects(fn()=>signXmlPreview('<test/>','',''),'XMLDSig unavailable fails closed');echo "SKIP XMLDSig integration: dependencies absent\n";}
if(getenv('FAKTIVO_XML_FIXTURE'))file_put_contents(getenv('FAKTIVO_XML_FIXTURE'),$xml);
echo "$n total checks passed (v0.3.0).\n";
require_once dirname(__DIR__).'/app/cis_sign.php';require_once dirname(__DIR__).'/app/certificate_vault.php';
$stamp='04.12.2026 15:10:05';$zki=cisZki('12345678903',$stamp,'1','P1','2',12500,$key);
openssl_sign('12345678903'.$stamp.'1P12'.'125.00',$expected,$key,OPENSSL_ALGO_SHA256);
check($zki===md5($expected),'ZKI v2.7 RSA-SHA256 raw signature digest');
check(cisZki('12345678903',$stamp,'2','P1','2',12500,$key)!==$zki,'ZKI binds invoice number');
check(cisZki('12345678903',$stamp,'1','P1','2',12501,$key)!==$zki,'ZKI binds amount');
check(cisQrUrl($stamp,12500,$zki)==='https://porezna.gov.hr/rn?zki='.$zki.'&datv=20261204_1510&izn=12500','Fiscal QR URL with ZKI');
$jid='12345678-1234-1234-1234-123456789012';check(cisQrUrl($stamp,-10550,$zki,$jid)==='https://porezna.gov.hr/rn?jir='.$jid.'&datv=20261204_1510&izn=-10550','Fiscal QR URL with JIR and negative amount');
rejects(fn()=>cisQrUrl($stamp,1,$zki,'invalid'),'Malformed JIR rejected');rejects(fn()=>cisDate('31.02.2026 15:10:05'),'Impossible fiscal date rejected');rejects(fn()=>cisNumber('0','P1','2'),'Zero fiscal number rejected');rejects(fn()=>cisNumber('1','P/1','2'),'Invalid premises rejected');
check(cisNumber('123','P1','2')==='123/P1/2','Fiscal number format');check(cisAmount(-10550)==='-105.50','Signed amount formatting');
$uuid=cisUuid();check(cisJirValid($uuid)&&$uuid[14]==='4','Random message UUID');
$req=cisRequest($p,'12345678903','12345678903',$stamp,'1','P1','2','T',$uuid,$stamp,$key);check($req['zki']===$zki,'CIS request calculated ZKI');check(str_contains($req['xml'],'<tns:IznosUkupno>125.00</tns:IznosUkupno>'),'CIS amount');check(str_contains($req['xml'],'<tns:DatVrijeme>04.12.2026T15:10:05</tns:DatVrijeme>'),'CIS timestamp');check(str_contains($req['xml'],'Id="RacunZahtjev"'),'CIS root reference');check(!str_contains($req['xml'],'<tns:Jir>'),'No fake JIR');rejects(fn()=>cisRequest($p,'12345678903','12345678903',$stamp,'1','P1','2','C',$uuid,$stamp,$key),'Unsupported payment rejected');
$vk=random_bytes(32);$fp=hash('sha256','test');$sealed=vaultSeal('secret',$vk,1,$fp);check(vaultOpen($sealed,$vk,1,$fp)==='secret','Vault authenticated roundtrip');check(vaultSeal('secret',$vk,1,$fp)!==$sealed,'Vault random nonce');rejects(fn()=>vaultOpen($sealed,$vk,2,$fp),'Cross-company vault decrypt rejected');rejects(fn()=>vaultOpen($sealed,$vk,1,hash('sha256','wrong')),'Cross-certificate vault decrypt rejected');rejects(fn()=>vaultOpen($sealed,random_bytes(32),1,$fp),'Incorrect vault key rejected');$tamper=base64_decode($sealed);$tamper[30]=chr(ord($tamper[30])^1);rejects(fn()=>vaultOpen(base64_encode($tamper),$vk,1,$fp),'Tampered vault rejected');rejects(fn()=>vaultKey('bad'),'Invalid vault key rejected');
$csr=openssl_csr_new(['commonName'=>'Faktivo local test'],$key,['digest_alg'=>'sha256']);$cert=openssl_csr_sign($csr,null,$key,1,['digest_alg'=>'sha256']);openssl_x509_export($cert,$certPem);openssl_pkey_export($key,$privatePem);openssl_pkcs12_export($cert,$p12,$key,'test-only');$import=demoCertificate($p12,'test-only');check($import['fingerprint']===openssl_x509_fingerprint($cert,'sha256'),'PKCS12 import and fingerprint');rejects(fn()=>demoCertificate($p12,'wrong'),'Wrong PKCS12 password rejected');rejects(fn()=>demoCertificate($p12,'test-only',time()+172800),'Expired certificate rejected');
if(class_exists('DOMDocument')&&is_file(dirname(__DIR__).'/vendor/autoload.php')){
 $signedCis=signCisRequest($req['xml'],$privatePem,$certPem);if(($dir=getenv('FAKTIVO_SIGNED_FIXTURE_DIR'))!==false){if(!is_dir($dir))throw new RuntimeException('Missing fixture directory');file_put_contents($dir.'/php-signed.xml',$signedCis);file_put_contents($dir.'/php-cert.pem',$certPem);}$doc=new DOMDocument();$doc->loadXML($signedCis,LIBXML_NONET);$xp=new DOMXPath($doc);$xp->registerNamespace('ds','http://www.w3.org/2000/09/xmldsig#');check($xp->evaluate('string(//ds:Reference/@URI)')==='#RacunZahtjev','CIS fragment reference');$v=new RobRichards\XMLSecLibs\XMLSecurityDSig();$v->idKeys=['Id'];$v->locateSignature($doc);$v->canonicalizeSignedInfo();check($v->validateReference(),'CIS digest verification');$k=$v->locateKey();$k->loadKey($certPem,false,true);check($v->verify($k)===1,'CIS signature verification');
}else{rejects(fn()=>signCisRequest($req['xml'],$privatePem,$certPem),'CIS signing missing dependency fails closed');echo "SKIP CIS XMLDSig end-to-end: dependencies absent\n";}
if(getenv('FAKTIVO_CIS_FIXTURE'))file_put_contents(getenv('FAKTIVO_CIS_FIXTURE'),$req['xml']);
echo "$n total checks passed (v0.4.0).\n";
require_once dirname(__DIR__).'/app/kpd_catalog.php';
// Sintetički test, nije službeni katalog.
$csv="code;name;valid_from;valid_to\n99.99.99;Test A;2026-01-01;2026-12-31\n99.99.99;Test B;2027-01-01;\n";$cat=kpdCatalog($csv,hash('sha256',$csv));check(kpdAt($cat,'99.99.99','2026-12-31')['name']==='Test A','KPD historical version');check(kpdAt($cat,'99.99.99','2027-01-01')['name']==='Test B','KPD new version');check(kpdAt($cat,'99.99.99','2025-12-31')===null,'KPD validity range');rejects(fn()=>kpdCatalog($csv,str_repeat('0',64)),'KPD checksum mismatch');$duplicate=$csv."99.99.99;Overlap;2027-01-01;\n";rejects(fn()=>kpdCatalog($duplicate,hash('sha256',$duplicate)),'KPD overlapping versions rejected');echo "$n total checks passed including KPD (v0.4.0).\n";
require_once dirname(__DIR__).'/app/cis_educ_transport.php';
check(deliveryDelay(1)===30,'First retry delay');check(deliveryDelay(4)===240,'Exponential retry delay');rejects(fn()=>deliveryDelay(0),'Invalid retry attempt');check(deliveryFailure(1,true)===['state'=>'retry','delay'=>30],'Confirmed no send can retry');check(deliveryFailure(5,true)===['state'=>'blocked','delay'=>0],'Retry limit enforced');check(deliveryFailure(1,false)===['state'=>'review','delay'=>0],'Unknown outcome cannot retry');check(deliveryFailure(5,false)['state']==='review','Uncertain final attempt requires review');
$tmp=tempnam(sys_get_temp_dir(),'educ');file_put_contents($tmp,'fixture');try{check(educPinnedFile($tmp,hash('sha256','fixture'))==='fixture','Pinned file verified');rejects(fn()=>educPinnedFile($tmp,str_repeat('0',64)),'Changed integration file rejected');}finally{unlink($tmp);}
check(EDUC_URL==='https://cistest.apis-it.hr:8449/FiskalizacijaServiceTest','Fixed EDUC URL');putenv('FAKTIVO_ENABLE_EDUC=NO');rejects(fn()=>educSend('',''),'Network disabled by default');
if(class_exists('DOMDocument')){
 // Lokalna sintetička XMLDSig provjera, ne CIS odgovor.
 $d=cisParseXml('<c:RacunOdgovor xmlns:c="'.CIS_NS.'" Id="RacunOdgovor"><c:Zaglavlje><c:IdPoruke>'.$uuid.'</c:IdPoruke><c:DatumVrijeme>04.12.2026T15:10:05</c:DatumVrijeme></c:Zaglavlje><c:Jir>'.$jid.'</c:Jir></c:RacunOdgovor>');$root=$d->documentElement;$digest=base64_encode(hash('sha256',$root->C14N(true,false),true));
 $sigdoc=cisParseXml('<ds:Signature xmlns:ds="'.CIS_DS.'"><ds:SignedInfo><ds:CanonicalizationMethod Algorithm="'.CIS_EXC.'"/><ds:SignatureMethod Algorithm="'.CIS_RSA.'"/><ds:Reference URI="#RacunOdgovor"><ds:Transforms><ds:Transform Algorithm="'.CIS_DS.'enveloped-signature"/><ds:Transform Algorithm="'.CIS_EXC.'"/></ds:Transforms><ds:DigestMethod Algorithm="'.CIS_SHA.'"/><ds:DigestValue>'.$digest.'</ds:DigestValue></ds:Reference></ds:SignedInfo><ds:SignatureValue/></ds:Signature>');$sig=$root->appendChild($d->importNode($sigdoc->documentElement,true));$si=$sig->getElementsByTagNameNS(CIS_DS,'SignedInfo')[0];openssl_sign($si->C14N(true,false),$rs,$key,OPENSSL_ALGO_SHA256);$sig->getElementsByTagNameNS(CIS_DS,'SignatureValue')[0]->textContent=base64_encode($rs);$response=$d->saveXML();$pin=openssl_x509_fingerprint($cert,'sha256');
 check(cisVerifiedResponse($response,$certPem,$pin,$uuid)===['status'=>'accepted','jir'=>$jid],'Synthetic signed response accepted');rejects(fn()=>cisVerifiedResponse($response,$certPem,$pin,cisUuid()),'Wrong response correlation rejected');rejects(fn()=>cisVerifiedResponse(str_replace($jid,cisUuid(),$response),$certPem,$pin,$uuid),'Tampered response rejected');rejects(fn()=>cisVerifiedResponse($response,$certPem,str_repeat('0',64),$uuid),'Untrusted signer rejected');rejects(fn()=>cisParseXml('<!DOCTYPE a><a/>'),'DTD rejected');
 check(str_contains(educEnvelope($req['xml']),'soap:Body'),'SOAP envelope generated');check(str_contains(educResponseXml('<s:Envelope xmlns:s="'.SOAP11.'"><s:Body>'.$d->saveXML($root).'</s:Body></s:Envelope>'),$jid),'SOAP response extraction');
}else{rejects(fn()=>cisVerifiedResponse('','','',$uuid),'Missing DOM fails closed');echo "SKIP signed response and SOAP integration: DOM absent\n";}
echo "$n total checks passed (v0.5.0).\n";

require_once dirname(__DIR__).'/app/fiscal_scheduler.php';
check(roleAllows('owner','manage_users'),'Owner manages users');check(roleAllows('owner','fiscal'),'Owner fiscal permission');
check(roleAllows('operator','write'),'Operator writes');check(!roleAllows('operator','settings'),'Operator settings denied');check(!roleAllows('operator','fiscal'),'Operator fiscal denied');
check(roleAllows('viewer','read'),'Viewer reads');check(!roleAllows('viewer','write'),'Viewer write denied');check(!roleAllows('disabled','read'),'Disabled denied');check(!roleAllows('unknown','read'),'Unknown role denied');check(!roleAllows('owner','platform'),'No implicit platform authority');
check(schedulerLimit('1')===1,'Minimum batch');check(schedulerLimit('20')===20,'Maximum batch');foreach(['0','21','-1','1;foo','01',''] as $bad)rejects(fn()=>schedulerLimit($bad),'Invalid scheduler batch '.json_encode($bad));
rejects(fn()=>schedulerPreflight(['enabled'=>false]),'Disabled scheduler fails closed');
echo "$n total checks passed (v0.6.0).\n";

require_once dirname(__DIR__).'/app/mfa.php';
// RFC 6238 SHA-1 vectors (six-digit truncation of eight-digit vectors).
$secret='12345678901234567890';foreach([59=>'287082',1111111109=>'081804',1111111111=>'050471',1234567890=>'005924',2000000000=>'279037',20000000000=>'353130'] as $timestamp=>$code)check(mfaCode($secret,intdiv($timestamp,30))===$code,'RFC 6238 vector '.$timestamp);
foreach(['f'=>'MY','fo'=>'MZXQ','foo'=>'MZXW6','foob'=>'MZXW6YQ','fooba'=>'MZXW6YTB','foobar'=>'MZXW6YTBOI'] as $plain=>$encoded)check(mfaBase32($plain)===$encoded,'RFC 4648 Base32 '.$plain);
$now=1800000000;$step=intdiv($now,30);check(mfaMatch($secret,mfaCode($secret,$step),$now)===$step,'Current TOTP accepted');check(mfaMatch($secret,mfaCode($secret,$step-1),$now)===$step-1,'Previous TOTP accepted');check(mfaMatch($secret,mfaCode($secret,$step+1),$now)===$step+1,'Next TOTP accepted');check(mfaMatch($secret,mfaCode($secret,$step),$now,$step)===null,'Replay rejected');check(mfaMatch($secret,'invalid',$now)===null,'Malformed code rejected');check(mfaMatch($secret,mfaCode($secret,$step-2),$now)===null,'Expired code rejected');
$key=random_bytes(32);$rev=bin2hex(random_bytes(32));$blob=mfaSeal($secret,$key,1,$rev);check(mfaOpen($blob,$key,1,$rev)===$secret,'MFA encrypted secret roundtrip');check(mfaSeal($secret,$key,1,$rev)!==$blob,'MFA unique nonce');rejects(fn()=>mfaOpen($blob,$key,2,$rev),'MFA cross-user secret rejected');rejects(fn()=>mfaOpen($blob,$key,1,str_repeat('0',64)),'MFA cross-revision secret rejected');rejects(fn()=>mfaOpen($blob,random_bytes(32),1,$rev),'Wrong encryption key rejected');$raw=base64_decode($blob);$raw[30]=chr(ord($raw[30])^1);rejects(fn()=>mfaOpen(base64_encode($raw),$key,1,$rev),'Tampered MFA secret rejected');putenv('FAKTIVO_MFA_KEY');rejects(fn()=>mfaKey(),'Missing MFA key fails closed');
$state=['enabled'=>1,'revision'=>$rev];$sess=['auth_revision'=>$rev,'authenticated_at'=>$now-60,'last_active'=>$now-30,'mfa_verified'=>true,'mfa_method'=>'totp'];check(mfaSessionValid($sess,$state,$now,true),'MFA session accepted');check(!mfaSessionValid(array_replace($sess,['mfa_verified'=>false]),$state,$now,true),'Password-only platform session denied');check(!mfaSessionValid($sess,['enabled'=>1,'revision'=>'changed'],$now,false),'Revoked session denied');check(!mfaSessionValid(array_replace($sess,['last_active'=>$now-1801]),$state,$now,false),'Idle timeout');check(!mfaSessionValid(array_replace($sess,['authenticated_at'=>$now-28801]),$state,$now,false),'Absolute timeout');check(!mfaSessionValid(['uid'=>1],$state,$now,false),'Legacy session denied');check(!mfaSessionValid($sess,['enabled'=>0,'revision'=>$rev],$now,true),'Unenrolled platform session denied');
echo "$n total checks passed (v0.7.0).\n";

$key=random_bytes(32);$code=bin2hex(random_bytes(16));$rev=bin2hex(random_bytes(32));$digest=mfaRecoveryDigest($code,$key,1,$rev);
check(strlen($digest)===64,'Recovery digest length');check($digest===mfaRecoveryDigest($code,$key,1,$rev),'Recovery digest deterministic');check($digest!==mfaRecoveryDigest($code,$key,2,$rev),'Recovery digest user bound');check($digest!==mfaRecoveryDigest($code,$key,1,str_repeat('0',64)),'Recovery digest revision bound');check($digest!==mfaRecoveryDigest($code,random_bytes(32),1,$rev),'Recovery digest key bound');rejects(fn()=>mfaRecoveryDigest('123456',$key,1,$rev),'Invalid recovery code rejected');
$recoverySession=array_replace($sess,['mfa_method'=>'recovery']);check(mfaSessionValid($recoverySession,$state,$now,false),'Recovery session allowed for regular user');check(!mfaSessionValid($recoverySession,$state,$now,true),'Recovery session denied for superadmin');
echo "$n total checks passed (v0.8.0).\n";

$schemaPaths=glob(dirname(__DIR__).'/resources/official/educ/*/*/schema/FiskalizacijaSchema.xsd');check(count($schemaPaths)===1,'Official CIS schema located');$officialSchema=$schemaPaths[0];check(count(cisPinnedSchemas($officialSchema))===2,'CIS schema and dependency pinned');
$dir=sys_get_temp_dir().'/faktivo-test-'.bin2hex(random_bytes(12));mkdir($dir,0700);try{foreach(cisPinnedSchemas($officialSchema) as $name=>$bytes)file_put_contents($dir.'/'.$name,$bytes);file_put_contents($dir.'/xmldsig-core-schema.xsd','modified');rejects(fn()=>cisPinnedSchemas($dir.'/FiskalizacijaSchema.xsd'),'Reject modified imported signature schema');unlink($dir.'/xmldsig-core-schema.xsd');rejects(fn()=>cisPinnedSchemas($dir.'/FiskalizacijaSchema.xsd'),'Reject missing imported signature schema');}finally{foreach(glob($dir.'/*') as $f)unlink($f);rmdir($dir);}
rejects(fn()=>educSoapAction('modified'),'Reject unapproved EDUC WSDL before parsing');
if(class_exists('DOMDocument')&&isset($signedCis)){check(validateCisXml($signedCis,$officialSchema),'PHP signed CIS passes pinned XSD');check(validateCisXml($response,$officialSchema),'Synthetic signed response passes pinned XSD');$w=glob(dirname(__DIR__).'/resources/official/educ/*/*/wsdl/FiskalizacijaService.wsdl')[0];check(str_ends_with(educSoapAction(file_get_contents($w)),'/racuni'),'Official EDUC operation resolved');}else{echo "SKIP official PHP signed XSD acceptance\n";}
echo "$n total checks passed (v0.10.0).\n";

$noMethod=$sess;unset($noMethod['mfa_method']);check(!mfaSessionValid($noMethod,$state,$now,true),'Platform session without explicit TOTP method denied');echo "$n total checks passed (v0.10.0).\n";

require_once dirname(__DIR__).'/app/kpd_validator.php';
check(count(hrValidatorKpdCodes())===3359,'Pinned HR validator code membership count');
check(hrValidatorKpdContains('62.10.11','2026-12-04'),'Known KPD from supplied rules');
check(!hrValidatorKpdContains('99.99.99','2026-12-04'),'Reject unknown KPD membership');
rejects(fn()=>hrValidatorKpdContains('62.10.11','2027-01-01'),'Do not apply March 2026 list to 2027');
rejects(fn()=>hrValidatorKpdContains('62.10.11','2026-01-01'),'Do not backdate March 2026 validator');
$hrMeta=['issue_time'=>'15:10:05','profile'=>'P1','operator_oib'=>'12345678903','operator_name'=>'Testni operater','buyer_vat_confirmed'=>true,'seller_scheme'=>'9934','buyer_scheme'=>'9934','seller_endpoint'=>'12345678903','buyer_endpoint'=>'12345678903'];
$hrXml=ublPreview($p,$hrMeta);
check(str_contains($hrXml,'<cbc:IssueTime>15:10:05</cbc:IssueTime>'),'HR candidate issue time');
check(str_contains($hrXml,'<cbc:ProfileID>P1</cbc:ProfileID>'),'HR candidate process');
check(str_contains($hrXml,'<cbc:CustomizationID>urn:cen.eu:en16931:2017#compliant#urn:mfin.gov.hr:cius-2025:1.0#conformant#urn:mfin.gov.hr:ext-2025:1.0</cbc:CustomizationID>'),'HR candidate customization');
check(substr_count($hrXml,'<cbc:EndpointID schemeID="9934">')===2,'HR candidate endpoints');
check(str_contains($hrXml,'<cac:SellerContact><cbc:ID>12345678903</cbc:ID><cbc:Name>Testni operater</cbc:Name>'),'HR candidate operator');
check(substr_count($hrXml,'<cac:PartyTaxScheme>')===2,'HR candidate buyer VAT identifier');
check(str_contains($hrXml,'<cbc:ItemClassificationCode listID="CG">62.10.11</cbc:ItemClassificationCode>'),'HR candidate KPD scheme');
check(str_contains($hrXml,'NIJE IZDANI RAČUN'),'HR candidate retains internal warning');
rejects(fn()=>ublPreview($p,array_replace($hrMeta,['issue_time'=>'24:00:00'])),'Invalid HR time rejected');
rejects(fn()=>ublPreview($p,array_replace($hrMeta,['buyer_vat_confirmed'=>false])),'Unconfirmed buyer VAT rejected');
rejects(fn()=>ublPreview($p,array_replace($hrMeta,['operator_oib'=>'12345678901'])),'Invalid operator OIB rejected');
$badHr=$p;$badHr['lines'][0]['kpd']='99.99.99';rejects(fn()=>ublPreview($badHr,$hrMeta),'Unknown KPD cannot enter HR candidate');
if(getenv('FAKTIVO_HR_FIXTURE'))file_put_contents(getenv('FAKTIVO_HR_FIXTURE'),$hrXml);
echo "$n total checks passed (v0.11.0).\n";
// Sintetički nazivi samo za test potpunosti skupa, nikada za stvarni katalog.
$full=[];foreach(hrValidatorKpdCodes() as $c=>$_)$full[$c]=[['name'=>'Testni naziv','from'=>'2026-03-15','to'=>null]];
hrValidatorCheckCatalog($full,'2026-12-04');check(true,'Complete 3359 code membership verified');
$partial=$full;unset($partial['62.10.11']);rejects(fn()=>hrValidatorCheckCatalog($partial,'2026-12-04'),'Incomplete descriptive catalogue rejected');
$extra=$full;$extra['99.99.99']=[['name'=>'Test','from'=>'2026-03-15','to'=>null]];rejects(fn()=>hrValidatorCheckCatalog($extra,'2026-12-04'),'Extra invalid code rejected');
rejects(fn()=>hrValidatorCheckCatalog($full,'2027-01-01'),'2027 catalogue requires updated source');
echo "$n total checks passed (v0.11.0 final).\n";

require_once dirname(__DIR__).'/app/kpd_bundled.php';require_once dirname(__DIR__).'/app/tax_summary.php';
$bundled=bundledKpdCatalog();check(count($bundled)===3359,'Bundled descriptive KPD matches official rule code set');
check(kpdAt($bundled,'01.11.11','2025-01-01')['name']==='Tvrda pšenica','Croatian name from supplied workbook');
check(kpdAt($bundled,'74.14.01','2026-12-31')!==null,'Trim source code trailing whitespace');
check(str_contains(kpdAt($bundled,'10.51.11','2026-12-31')['name'],'≤'),'Preserve Excel mathematical symbol');
check(kpdAt($bundled,'01.11.11','2027-01-01')===null,'No automatic extension to 2027');
check(bundledKpdSearch('TVRDA PŠENICA','2026-12-31')[0]['code']==='01.11.11','Unicode case insensitive lookup');
check(bundledKpdSearch('01.11.11','2026-12-31')[0]['name']==='Tvrda pšenica','Exact code lookup');
check(bundledKpdSearch('.*','2026-12-31')===[],'Search is literal not regex injection');
check(bundledKpdSearch('01.11.11','2027-01-01')[0]['name']==='Tvrda pšenica','Descriptive 2027 search retains unchanged entry');
check(count(bundledKpd2027())===3354,'2027 descriptive catalogue count');
check(bundledKpdSearch('06.10.11','2027-01-01')===[],'Removed code not searchable in 2027');
check(bundledKpdSearch('06.10.10','2027-01-01')[0]['code']==='06.10.10','New code searchable');
check(bundledKpdSearch('69.20.29','2027-01-01')[0]['name']==='Računovodstvene usluge, d. n.','Amended name');
check(bundledKpdSearch('pšenica','2028-01-01')===[],'Future descriptive catalog not automatically extended');
check(!bundledKpdAvailable('2024-12-31'),'No use before baseline');
$next=kpd2027ExpectedCodes();check(count($next)===3354,'2027 expected code count');check(isset($next['06.10.10'])&&!isset($next['06.10.11']),'2027 add/remove codes');
$changes=kpd2027Changes();check(count($changes['remove'])===17&&count($changes['add'])===12,'2027 amendment operation counts');
rejects(fn()=>kpd2027CheckCatalog($bundled),'2026 cannot pass 2027 code checks');
// Synthetic data only to exercise the strict validator, never imported or distributed as catalogue.
$nextTest=[];foreach($next as $c=>$_)$nextTest[$c]=[['name'=>'Testni naziv','from'=>'2027-01-01','to'=>null]];kpd2027CheckCatalog($nextTest);check(true,'2027 exact code/date validation');unset($nextTest['06.10.10']);rejects(fn()=>kpd2027CheckCatalog($nextTest),'2027 missing code rejected');
$mix=calculateLines([['name'=>'A','qty'=>'1','price'=>'100','vat'=>'25','kpd'=>'62.10.11'],['name'=>'B','qty'=>'1','price'=>'20','vat'=>'13','kpd'=>'62.10.11']],true);$taxSummary=standardTaxSummary($mix['lines']);check($taxSummary['totals']===$mix['totals']&&$taxSummary['groups'][13]['tax']===260,'Multiple standard VAT rates');
$altered=$mix['lines'];$altered[0]['tax']++;rejects(fn()=>standardTaxSummary($altered),'Reject modified VAT amounts');
$small=calculateLines(array_fill(0,2,['name'=>'A','qty'=>'1','price'=>'0.02','vat'=>'25','kpd'=>'62.10.11']),true);rejects(fn()=>standardTaxSummary($small['lines']),'Reject inconsistent group rounding');
$unknown=$inv;$bad=$s;$bad['lines'][0]['kpd']='99.99.99';$unknown['snapshot']=json_encode($bad);rejects(fn()=>invoicePayload($unknown),'Unknown KPD cannot be locked into preparation');
$future=$inv;$future['issue_date']='2027-01-01';$future['due_date']='2027-01-10';rejects(fn()=>invoicePayload($future),'Future preparation blocked pending reviewed catalogue');
echo "$n total checks passed (v0.12.0).\n";

require_once dirname(__DIR__).'/app/expenses.php';
$cost=['supplier'=>'1','reference'=>'R-1','date'=>'2026-12-04','description'=>'Trošak','net'=>'100,00','tax'=>'25,00','gross'=>'125,00'];
check(expensePayload($cost)['gross']===12500,'Expense exact integer cents');
rejects(fn()=>expensePayload(array_replace($cost,['gross'=>'124,99'])),'Expense total mismatch');
rejects(fn()=>expensePayload(array_replace($cost,['supplier'=>'0'])),'Expense invalid supplier');
rejects(fn()=>expensePayload(array_replace($cost,['net'=>'-1'])),'Expense negative amount');
rejects(fn()=>expensePayload(array_replace($cost,['reference'=>''])),'Expense missing reference');
check(expensePeriod('2026-12')===['2026-12-01','2027-01-01'],'Expense year boundary');
check(expensePeriod('2024-02')===['2024-02-01','2024-03-01'],'Expense leap year month');
rejects(fn()=>expensePeriod('2026-13'),'Invalid expense month');
echo "$n total checks passed (v0.13.0).\n";

require_once dirname(__DIR__).'/app/business.php';require_once dirname(__DIR__).'/app/backup.php';
check(receivablePayload(['client'=>'1','reference'=>'R1','issue'=>'2026-01-01','due'=>'2026-02-01','gross'=>'125,00'])[4]===12500,'Receivable exact cents');
rejects(fn()=>receivablePayload(['client'=>'1','reference'=>'R1','issue'=>'2026-02-01','due'=>'2026-01-01','gross'=>'125']),'Receivable invalid due date');
rejects(fn()=>businessAmount('0'),'Zero payment rejected');
check(paymentRemaining(12500,5000,2500)===5000,'Partial payment exact remainder');
check(paymentRemaining(12500,5000,7500)===0,'Full settlement');
rejects(fn()=>paymentRemaining(12500,5000,7501),'Overpayment rejected');
rejects(fn()=>paymentRemaining(12500,-1),'Negative paid amount rejected');
rejects(fn()=>paymentPayload(['receivable'=>'1','date'=>'2026-02-01','amount'=>'10','method'=>'unknown','reference'=>'R']),'Unknown payment method');
check(nextRecurringDate('2026-01-31',31)==='2026-02-28','Recurring month-end clamp');
check(nextRecurringDate('2026-02-28',31)==='2026-03-31','Recurring restores anchor day');
check(nextRecurringDate('2028-01-31',31)==='2028-02-29','Recurring leap day');
check(nextRecurringDate('2026-12-15',15)==='2027-01-15','Recurring year boundary');
rejects(fn()=>nextRecurringDate('2026-12-15',0),'Invalid recurring anchor');
check(reportTotals([['method'=>'bank','amount_cents'=>5000,'voided_at'=>null],['method'=>'cash','amount_cents'=>1000,'voided_at'=>null],['method'=>'card','amount_cents'=>9000,'voided_at'=>'2026-02-01']])===['bank'=>5000,'cash'=>1000,'card'=>0,'other'=>0,'total'=>6000],'Reports exclude voided payments');
check(csvSafe('=2+2')==="'=2+2"&&csvSafe(' +cmd')==="' +cmd"&&csvSafe('Normal')==='Normal','CSV formula injection protection');
check(incomingOib('HR12345678903')==='12345678903','Incoming OIB prefix normalized');
rejects(fn()=>incomingOib('12345678901'),'Incoming invalid OIB');
rejects(fn()=>incomingXmlGuard('<!DOCTYPE x><x/>'),'Incoming DTD rejected');
rejects(fn()=>incomingXmlGuard("<x>\0</x>"),'Incoming NUL rejected');
rejects(fn()=>incomingXmlGuard(str_repeat('x',2000001)),'Incoming XML size bounded');
if(!class_exists('DOMDocument')){rejects(fn()=>incomingMetadata('<x/>','12345678903'),'Incoming import fails closed without DOM');echo "SKIP incoming UBL DOM integration: missing PHP extension\n";}
else{$incomingFixture=str_replace(['PR-2026-000001','INTERNA PRIPREMA – NIJE IZDANI RAČUN – NE SLATI'],['CI-INVOICE-001','Samo lokalni testni dokument'],$hrXml);check(incomingMetadata($incomingFixture,'12345678903')===['12345678903','CI-INVOICE-001','2026-12-04','EUR'],'Incoming UBL XSD and metadata acceptance');rejects(fn()=>incomingMetadata($incomingFixture,'00000000000'),'Incoming wrong recipient rejected');rejects(fn()=>incomingMetadata($hrXml,'12345678903'),'Internal preparation rejected as incoming invoice');}
$bk=random_bytes(32);$source=fopen('php://temp','w+b');$encrypted=fopen('php://temp','w+b');$plain=fopen('php://temp','w+b');$original=random_bytes(200000);fwrite($source,$original);rewind($source);backupEncrypt($source,$encrypted,$bk);rewind($encrypted);$cipher=stream_get_contents($encrypted);rewind($encrypted);backupDecrypt($encrypted,$plain,$bk);rewind($plain);check(stream_get_contents($plain)===$original,'Authenticated backup multi-chunk roundtrip');
function testBackupRejected(string $cipher,string $key):void {$a=fopen('php://temp','w+b');$b=fopen('php://temp','w+b');try{fwrite($a,$cipher);rewind($a);backupDecrypt($a,$b,$key);}finally{fclose($a);fclose($b);}}
rejects(fn()=>testBackupRejected(substr($cipher,0,-1),$bk),'Truncated backup rejected');
rejects(fn()=>testBackupRejected($cipher.'x',$bk),'Trailing backup bytes rejected');
rejects(fn()=>testBackupRejected($cipher,random_bytes(32)),'Wrong backup key rejected');
$changed=$cipher;$changed[100]=chr(ord($changed[100])^1);rejects(fn()=>testBackupRejected($changed,$bk),'Modified backup rejected');
check(backupKey(base64_encode($bk))===$bk,'Backup key decoding');rejects(fn()=>backupKey('invalid'),'Invalid backup key rejected');
foreach([$source,$encrypted,$plain] as $fp)fclose($fp);
echo "$n total checks passed (v0.14.0).\n";
check(settlementRemaining(12500,3000,2000,4000)===3500,'Combined payment, credit and advance balance');
check(settlementRemaining(12500,3000,2000,4000,3500)===0,'Exact settlement');
rejects(fn()=>settlementRemaining(12500,3000,2000,4000,3501),'Combined over-settlement rejected');
rejects(fn()=>settlementRemaining(12500,3000,2000,4000,-1),'Negative new adjustment rejected');
rejects(fn()=>settlementRemaining(12500,3000,-1,4000),'Negative credit rejected');
check(advancePayload(['client'=>'1','reference'=>'ADV','date'=>'2020-01-01','amount'=>'125,00','method'=>'bank'])[3]===12500,'Advance exact cents');
rejects(fn()=>advancePayload(['client'=>'1','reference'=>'ADV','date'=>'2099-01-01','amount'=>'125','method'=>'bank']),'Future advance rejected');
$adj=['kind'=>'credit','receivable'=>'1','reference'=>'CN-1','date'=>'2020-02-01','amount'=>'25','note'=>'Odobrenje'];
check(adjustmentPayload($adj)['advance']===null,'Credit independent of advance');
rejects(fn()=>adjustmentPayload(array_replace($adj,['kind'=>'advance'])),'Allocation requires advance');
check(adjustmentPayload(array_replace($adj,['kind'=>'advance','advance'=>'2']))['advance']===2,'Advance allocation parsed');
rejects(fn()=>adjustmentPayload(array_replace($adj,['kind'=>'unknown'])),'Unknown adjustment rejected');
echo "$n total checks passed (v0.15.0).\n";
require_once dirname(__DIR__).'/app/database_backup.php';
check(backupDatabaseName('faktivo')==='faktivo','Safe backup database name');
check(backupDatabaseName('faktivo_restore_ci',true)==='faktivo_restore_ci','Isolated restore database name');
rejects(fn()=>backupDatabaseName('faktivo',true),'Production restore name rejected');
rejects(fn()=>backupDatabaseName('--all-databases'),'Command argument injection rejected');
$cfg=tempnam(sys_get_temp_dir(),'faktivo-test-');chmod($cfg,0600);try{check(in_array('--single-transaction',databaseBackupCommand($cfg,'faktivo'),true),'Consistent InnoDB dump command');check(databaseRestoreCommand($cfg,'faktivo_restore_ci')[0]==='mysql','Restore command uses separate target');chmod($cfg,0644);rejects(fn()=>backupClientConfig($cfg),'Public client config rejected');}finally{unlink($cfg);}
echo "$n total checks passed (v0.15.0 including backup guards).\n";
check(advanceAvailable(10000,3000,2000)===5000,'Advance available subtracts allocations and refunds');
check(advanceAvailable(10000,3000,2000,5000)===0,'Full remaining advance refund allowed');
rejects(fn()=>advanceAvailable(10000,3000,2000,5001),'Over-refund rejected');
rejects(fn()=>advanceAvailable(10000,9000,2000),'Inconsistent advance rejected');
rejects(fn()=>advanceAvailable(10000,-1,0),'Negative allocation rejected');
$refundPayload=['advance'=>1,'reference'=>'REF-1','date'=>'2020-01-03','amount'=>'12,50','method'=>'bank','note'=>'Povrat'];
check(advanceRefundPayload($refundPayload)['amount']===1250,'Refund exact cents');
rejects(fn()=>advanceRefundPayload(array_replace($refundPayload,['amount'=>'0'])),'Zero refund rejected');
rejects(fn()=>advanceRefundPayload(array_replace($refundPayload,['date'=>'2099-01-01'])),'Future refund rejected');
rejects(fn()=>advanceRefundPayload(array_replace($refundPayload,['method'=>'invalid'])),'Unknown refund method rejected');
$cashRows=[['kind'=>'payment','amount_cents'=>5000,'voided_at'=>null],['kind'=>'advance','amount_cents'=>3000,'voided_at'=>null],['kind'=>'refund','amount_cents'=>1000,'voided_at'=>null],['kind'=>'refund','amount_cents'=>500,'voided_at'=>'2020-02-01']];
check(cashMovementTotals($cashRows)===['payment'=>5000,'advance'=>3000,'refund'=>1000,'net'=>7000],'Cash flow combines receipts once and subtracts refunds');
check(cashMovementTotals([$cashRows[2]])['net']===-1000,'Negative monthly cash flow retained');
rejects(fn()=>cashMovementTotals([['kind'=>'allocation','amount_cents'=>1000,'voided_at'=>null]]),'Allocation cannot enter cash flow');
rejects(fn()=>cashMovementTotals([['kind'=>'advance','amount_cents'=>-1,'voided_at'=>null]]),'Negative receipt rejected');
echo "$n total checks passed (v0.16.0).\n";
check(sessionEpochValid(['role_epoch'=>'initial'],'initial'),'Fresh session epoch accepted');
check(!sessionEpochValid([],'initial'),'Pre-upgrade session rejected');
check(!sessionEpochValid(['role_epoch'=>'initial'],str_repeat('a',64)),'Revoked role session rejected');
check(!sessionEpochValid(['role_epoch'=>123],'initial'),'Invalid epoch type rejected');
echo "$n total checks passed (v0.16.0 including session revocation).\n";

require_once __DIR__.'/credit_note_fixture.php';
if(class_exists('DOMDocument')){
 $creditXml=creditNoteFixture($incomingFixture,'CI-CN-001','CI-INVOICE-001');
 $creditMeta=incomingDocumentMetadata($creditXml,'12345678903');
 check($creditMeta['kind']==='credit_note'&&$creditMeta['type_code']==='381'&&$creditMeta['original_reference']==='CI-INVOICE-001','CreditNote official XSD and reference acceptance');
 rejects(fn()=>incomingDocumentMetadata($creditXml,'00000000000'),'CreditNote foreign recipient rejected');
 rejects(fn()=>incomingDocumentMetadata(creditNoteFixture($incomingFixture,'CI-CN-001','CI-CN-001'),'12345678903'),'Self-referencing CreditNote rejected');
 rejects(fn()=>incomingDocumentMetadata(str_replace('<cbc:CreditNoteTypeCode>381</cbc:CreditNoteTypeCode>','<cbc:CreditNoteTypeCode>999</cbc:CreditNoteTypeCode>',$creditXml),'12345678903'),'Unsupported credit note code rejected');
 rejects(fn()=>incomingDocumentMetadata(preg_replace('~<cac:BillingReference>.*?</cac:BillingReference>~s','',$creditXml),'12345678903'),'Missing original reference rejected');
 check(incomingKindLabel('credit_note','381')==='Odobrenje'&&incomingKindLabel('invoice','386')==='Račun za predujam','Incoming document labels');
}
echo "$n total checks passed (v0.19.0).\n";

// Neovisni testovi roka valjanosti certifikata, bez mrežnog slanja.
$preflightKey=openssl_pkey_new(['private_key_type'=>OPENSSL_KEYTYPE_RSA,'private_key_bits'=>2048]);
$preflightCsr=openssl_csr_new(['commonName'=>'Faktivo CI only'],$preflightKey,['digest_alg'=>'sha256']);
$preflightCert=openssl_csr_sign($preflightCsr,null,$preflightKey,1,['digest_alg'=>'sha256']);
openssl_x509_export($preflightCert,$preflightPem);
$preflightPin=openssl_x509_fingerprint($preflightCert,'sha256');$preflightInfo=openssl_x509_parse($preflightCert);
check(cisTrustedCertificate($preflightPem,$preflightPin,$preflightInfo['validFrom_time_t']) instanceof OpenSSLAsymmetricKey,'Trusted RSA certificate accepted at validity start');
rejects(fn()=>cisTrustedCertificate($preflightPem,$preflightPin,$preflightInfo['validFrom_time_t']-1),'Future certificate rejected');
rejects(fn()=>cisTrustedCertificate($preflightPem,$preflightPin,$preflightInfo['validTo_time_t']),'Expired certificate rejected before sending');
rejects(fn()=>cisTrustedCertificate($preflightPem,str_repeat('0',64)),'Untrusted certificate pin rejected');
echo "$n total checks passed (v0.19.0 certificate preflight).\n";

require_once dirname(__DIR__).'/app/eizvjestavanje.php';
$eizTime=new DateTimeImmutable('2026-12-05 10:20:30',new DateTimeZone('Europe/Zagreb'));
$otherOib='';for($digit=0;$digit<10;$digit++){if(oibValid('9876543210'.$digit)){$otherOib='9876543210'.$digit;break;}}
$eizData=['seller'=>'12345678903','buyer'=>$otherOib,'reference'=>'1/P1/1','issue_date'=>'2026-12-01','event_date'=>'2026-12-04','amount_cents'=>12500,'currency'=>'EUR','method'=>'T'];
$eiz=eizPreview('payment',$eizData,'12345678903',$eizTime,'req-ci-1');
check($eiz['status']==='unsigned_preview'&&!$eiz['transport_allowed'],'F2 preview cannot be transmitted');
check(hash_equals($eiz['sha256'],hash('sha256',$eiz['xml'])),'F2 preview digest');
check(str_contains($eiz['xml'],'<eiz:naplaceniIznos>125.00</eiz:naplaceniIznos>'),'F2 exact payment cents');
check(str_contains($eiz['xml'],'<eiz:nacinPlacanja>T</eiz:nacinPlacanja>'),'F2 payment code');
rejects(fn()=>eizPreview('payment',$eizData,$otherOib,$eizTime,'req-ci-2'),'F2 wrong reporting party rejected');
foreach(['method'=>'G','currency'=>'USD','amount_cents'=>0,'event_date'=>'2026-12-06','reference'=>'PR-2026-000001','issue_date'=>'2025-12-31'] as $field=>$value)rejects(fn()=>eizPreview('payment',array_replace($eizData,[$field=>$value]),'12345678903',$eizTime,'req-ci-2'),'F2 invalid '.$field.' rejected');
$rejectData=$eizData+['reason_code'=>'U','reason'=>'Porez & iznos'];
$eizReject=eizPreview('rejection',$rejectData,$otherOib,$eizTime,'req-ci-3');
check(str_contains($eizReject['xml'],'<eiz:vrstaRazlogaOdbijanja>U</eiz:vrstaRazlogaOdbijanja>'),'F2 rejection category');
check(str_contains($eizReject['xml'],'Porez &amp; iznos'),'F2 rejection XML escapes text');
rejects(fn()=>eizPreview('rejection',array_replace($rejectData,['reason_code'=>'X']),$otherOib,$eizTime,'req-ci-4'),'F2 invalid rejection code');
rejects(fn()=>eizPreview('rejection',$rejectData,'12345678903',$eizTime,'req-ci-4'),'F2 issuer cannot report recipient rejection in this profile');
if(class_exists('DOMDocument')){
 $doc=new DOMDocument();check($doc->loadXML($eiz['xml'],LIBXML_NONET)&&$doc->documentElement->namespaceURI===EIZ_NS&&$doc->documentElement->localName==='EvidentirajNaplatuZahtjev','F2 well formed payment XML and namespace');
 check($doc->loadXML($eizReject['xml'],LIBXML_NONET)&&$doc->documentElement->localName==='EvidentirajOdbijanjeZahtjev','F2 well formed rejection XML');
}
$badF1=$p;$badF1['totals']['tax']++;
$f1TestKey=openssl_pkey_new(['private_key_type'=>OPENSSL_KEYTYPE_RSA,'private_key_bits'=>2048]);
rejects(fn()=>cisRequest($badF1,'12345678903','12345678903',$stamp,'1','P1','2','T',$uuid,$stamp,$f1TestKey),'F1 tampered tax total rejected');
$badF1=$p;$badF1['vat_groups'][25]['net']++;
rejects(fn()=>cisRequest($badF1,'12345678903','12345678903',$stamp,'1','P1','2','T',$uuid,$stamp,$f1TestKey),'F1 tampered group rejected');
echo "$n total checks passed (v0.19.0 F1 and F2 preview).\n";
