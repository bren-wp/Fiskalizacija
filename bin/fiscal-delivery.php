<?php
declare(strict_types=1);
if(PHP_SAPI!=='cli')exit(1);
require dirname(__DIR__).'/app/fiscal_scheduler.php';
// Privilegirani lokalni operater. Nikad ne izlagati webu ni korisničkom shellu.
try{
 $mode=$argv[1]??'';if($argc!==5&&$argc!==6)throw new DomainException('Neispravni argumenti.');
 foreach(array_slice($argv,2,3) as $v)if(!preg_match('/^[1-9][0-9]{0,17}$/D',$v))throw new DomainException('Neispravan ID.');
 [$company,$actor,$id]=array_map('intval',array_slice($argv,2,3));
 if($mode==='enqueue'&&$argc===5){deliveryEnqueue($company,$actor,$id);echo "EDUC zahtjev u redu.\n";exit;}
 if($mode==='status'&&$argc===5){requireCompanyPermission($company,$actor,'fiscal');$r=query('SELECT q.state,q.attempts,q.next_attempt,q.last_code FROM fiscal_demo_delivery q JOIN fiscal_demo_outbox o ON o.id=q.outbox_id WHERE o.company_id=? AND o.id=?',[$company,$id])->fetch();if(!$r)throw new DomainException('Zahtjev nije pronađen.');echo json_encode($r,JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE)."\n";exit;}
 if(!in_array($mode,['send','reconcile'],true)||$argc!==6)throw new DomainException('Neispravna operacija.');
 $config=dirname(__DIR__).'/educ.config.php';if(!is_file($config))throw new LogicException('Nedostaje privatna EDUC konfiguracija.');$c=require $config;
 if(($c['enabled']??false)!==true)throw new LogicException('EDUC nije omogućen.');
 $schema=$c['schema'];educPinnedFile($schema,$c['schema_sha256']);$pem=educPinnedFile($c['response_cert'],$c['response_cert_file_sha256']);
 if($mode==='reconcile'){$xml=educPinnedFile($argv[5],hash_file('sha256',$argv[5]));$r=deliveryAcceptResponse($company,$actor,$id,$xml,$pem,$c['response_cert_fingerprint'],$schema);echo $r['status']." (EDUC)\n";exit;}
 if($argv[5]!=='EDUC-ONLY'||getenv('FAKTIVO_ENABLE_EDUC')!=='YES')throw new LogicException('Potrebna je izričita EDUC potvrda.');
 schedulerPreflight($c);
 $claim=deliveryClaim($company,$actor,$id,time());if(!$claim){echo "Zahtjev nije spreman za pokušaj.\n";exit;}
 try{$action=educSoapAction(educPinnedFile($c['wsdl'],$c['wsdl_sha256']));if(!validateCisXml($claim['xml'],$schema))throw new DomainException('Neispravan XSD.');
 $stored=query('SELECT c.sealed,c.fingerprint,c.expires_at FROM fiscal_demo_outbox o JOIN fiscal_demo_certificates c ON c.company_id=o.company_id AND c.fingerprint=o.certificate_fingerprint WHERE o.company_id=? AND o.id=?',[$company,$id])->fetch();if(!$stored||$stored['expires_at']<=time())throw new DomainException('Certifikat zahtjeva nije dostupan.');
 $bundle=json_decode(vaultOpen($stored['sealed'],vaultKey(getenv('FAKTIVO_VAULT_KEY')?:''),$company,$stored['fingerprint']),true,512,JSON_THROW_ON_ERROR);$verified=cisVerifySignedRoot($claim['xml'],'RacunZahtjev',$bundle['cert'],$stored['fingerprint']);$xp=new DOMXPath($verified);$xp->registerNamespace('c',CIS_NS);if(!hash_equals($claim['message_id'],cisOne($xp,'/c:RacunZahtjev/c:Zaglavlje/c:IdPoruke')->textContent))throw new DomainException('Identifikator zahtjeva nije valjan.');unset($bundle);
 $envelope=educEnvelope($claim['xml']);if(!extension_loaded('curl'))throw new LogicException('Nedostaje cURL.');
 }catch(Throwable $e){deliveryFinish($company,$actor,$id,$claim['token'],time(),true);throw $e;}
 // Trajno označavanje nepoznatog ishoda PRIJE mrežnog poziva: pad procesa ne ponavlja slanje.
 deliveryFinish($company,$actor,$id,$claim['token'],time(),false);
 $xml=educSend($envelope,$action);$r=deliveryAcceptResponse($company,$actor,$id,$xml,$pem,$c['response_cert_fingerprint'],$schema);echo $r['status']." (EDUC)\n";
}catch(Throwable $e){fwrite(STDERR,'Operacija nije izvršena: '.get_class($e)."\nUporaba: enqueue|status COMPANY USER OUTBOX; send COMPANY USER OUTBOX EDUC-ONLY; reconcile COMPANY USER OUTBOX RESPONSE_XML\n");exit(1);}
