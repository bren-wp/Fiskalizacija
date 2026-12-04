<?php
declare(strict_types=1);
require_once __DIR__.'/fiscal_outbox.php';require_once __DIR__.'/cis_response.php';
const DELIVERY_MAX=5;
function deliveryDelay(int $attempt):int {if($attempt<1||$attempt>DELIVERY_MAX)throw new DomainException('Neispravan pokušaj.');return min(3600,30*2**($attempt-1));}
function deliveryFailure(int $attempt,bool $definitelyNotSent):array {if($attempt<1||$attempt>DELIVERY_MAX)throw new DomainException('Neispravan pokušaj.');return ['state'=>!$definitelyNotSent?'review':($attempt>=DELIVERY_MAX?'blocked':'retry'),'delay'=>$definitelyNotSent&&$attempt<DELIVERY_MAX?deliveryDelay($attempt):0];}
function deliveryEvent(int $id,string $event):void {query('INSERT INTO fiscal_demo_delivery_events(outbox_id,event) VALUES(?,?)',[$id,$event]);}
function deliveryEnqueue(int $company,int $actor,int $id):void {
 requireCompanyPermission($company,$actor,'fiscal');demoOutboxXml($company,$actor,$id);$d=db();$d->beginTransaction();try{
 fiscalLockActor($company,$actor);demoOutboxXml($company,$actor,$id);
 $s=query('INSERT IGNORE INTO fiscal_demo_delivery(outbox_id) VALUES(?)',[$id]);if($s->rowCount()===1)deliveryEvent($id,'queued');$d->commit();}catch(Throwable $e){if($d->inTransaction())$d->rollBack();throw $e;}
}
// Istek leasea je nejasan ishod, nikada automatski ponovni pokušaj.
function deliveryClaim(int $company,int $actor,int $id,int $now):?array {
 requireCompanyPermission($company,$actor,'fiscal');$d=db();$d->beginTransaction();try{
 fiscalLockActor($company,$actor);
 $r=query('SELECT q.*,o.request_xml,o.request_sha256,o.message_id FROM fiscal_demo_delivery q JOIN fiscal_demo_outbox o ON o.id=q.outbox_id WHERE o.company_id=? AND o.id=? FOR UPDATE',[$company,$id])->fetch();if(!$r)throw new DomainException('Zahtjev nije dostupan.');
 if($r['state']==='leased'&&(int)$r['lease_until']<=$now){query("UPDATE fiscal_demo_delivery SET state='review',lease_token=NULL,lease_until=NULL,last_code='lease_expired' WHERE outbox_id=?",[$id]);deliveryEvent($id,'lease_expired');$d->commit();return null;}
 if(!in_array($r['state'],['queued','retry'],true)||(int)$r['next_attempt']>$now||(int)$r['attempts']>=DELIVERY_MAX){$d->commit();return null;}
 if(!hash_equals($r['request_sha256'],hash('sha256',$r['request_xml'])))throw new DomainException('Narušen integritet zahtjeva.');$token=bin2hex(random_bytes(32));
 query("UPDATE fiscal_demo_delivery SET state='leased',attempts=attempts+1,lease_token=?,lease_until=? WHERE outbox_id=?",[$token,$now+120,$id]);deliveryEvent($id,'leased');$d->commit();return ['token'=>$token,'attempt'=>(int)$r['attempts']+1,'xml'=>$r['request_xml'],'message_id'=>$r['message_id']];
 }catch(Throwable $e){if($d->inTransaction())$d->rollBack();throw $e;}
}
function deliveryFinish(int $company,int $actor,int $id,string $token,int $now,bool $notSent):void {
 requireCompanyPermission($company,$actor,'fiscal');$d=db();$d->beginTransaction();try{
 fiscalLockActor($company,$actor);
 $r=query('SELECT q.* FROM fiscal_demo_delivery q JOIN fiscal_demo_outbox o ON o.id=q.outbox_id WHERE o.company_id=? AND o.id=? FOR UPDATE',[$company,$id])->fetch();if(!$r||$r['state']!=='leased'||!hash_equals((string)$r['lease_token'],$token)||(int)$r['lease_until']<=$now)throw new DomainException('Pokušaj više nije aktivan.');
 $f=deliveryFailure((int)$r['attempts'],$notSent);query('UPDATE fiscal_demo_delivery SET state=?,next_attempt=?,lease_token=NULL,lease_until=NULL,last_code=? WHERE outbox_id=?',[$f['state'],$now+$f['delay'],$notSent?'preflight_failed':'outcome_unknown',$id]);deliveryEvent($id,$f['state']);$d->commit();
 }catch(Throwable $e){if($d->inTransaction())$d->rollBack();throw $e;}
}
function deliveryAcceptResponse(int $company,int $actor,int $id,string $xml,string $pem,string $pin,string $schema):array {
 requireCompanyPermission($company,$actor,'fiscal');$d=db();$d->beginTransaction();try{
 fiscalLockActor($company,$actor);
 $r=query('SELECT q.state,o.message_id FROM fiscal_demo_delivery q JOIN fiscal_demo_outbox o ON o.id=q.outbox_id WHERE o.company_id=? AND o.id=? FOR UPDATE',[$company,$id])->fetch();if(!$r||$r['state']!=='review')throw new DomainException('Zahtjev nije u postupku usklađivanja.');
 if(!validateCisXml($xml,$schema))throw new DomainException('Odgovor nije u skladu s XSD.');$v=cisVerifiedResponse($xml,$pem,$pin,$r['message_id']);
 query('UPDATE fiscal_demo_delivery SET state=?,response_xml=?,response_sha256=?,jir=?,last_code=? WHERE outbox_id=?',[$v['status'],$xml,hash('sha256',$xml),$v['jir'],'verified_response',$id]);deliveryEvent($id,$v['status']);$d->commit();return $v;
 }catch(Throwable $e){if($d->inTransaction())$d->rollBack();throw $e;}
}
