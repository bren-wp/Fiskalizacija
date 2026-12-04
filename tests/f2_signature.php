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
