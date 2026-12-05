<?php
declare(strict_types=1);
require_once __DIR__.'/f2_outbox.php';
const F2_MAX_ATTEMPTS=5;
function f2DeliveryEvent(int $id,int $actor,string $event,int $attempt):void {
 query('INSERT INTO fiscal_f2_delivery_events(candidate_id,actor_id,event,attempt) VALUES(?,?,?,?)',[$id,$actor,$event,$attempt]);
}
function f2DeliveryTransaction(int $company,int $actor,callable $fn):mixed {
 requireCompanyPermission($company,$actor,'fiscal');$d=db();$d->beginTransaction();
 try{fiscalLockActor($company,$actor);$result=$fn();$d->commit();return $result;}
 catch(Throwable $e){if($d->inTransaction())$d->rollBack();throw $e;}
}
function f2DeliveryLocked(int $company,int $id):array {
 $r=query('SELECT q.*,c.state AS candidate_state,c.request_xml,c.request_id,c.certificate_fingerprint,c.source_sha256,c.source_xml,c.request_sha256 AS archive_sha256 FROM fiscal_f2_delivery q JOIN fiscal_f2_candidates c ON c.id=q.candidate_id WHERE c.company_id=? AND c.id=? FOR UPDATE',[$company,$id])->fetch();
 if(!$r||$r['candidate_state']!=='blocked'||!hash_equals($r['archive_sha256'],$r['request_sha256']))throw new DomainException('Dostava nije dostupna.');
 f2CandidateIntegrity($r);return $r;
}
function f2Enqueue(int $company,int $actor,int $id):void {
 f2DeliveryTransaction($company,$actor,function()use($company,$actor,$id){
  $r=f2Candidate($company,$actor,$id);if($r['state']!=='blocked')throw new DomainException('Priprema nije aktivna.');
  $old=query('SELECT candidate_id FROM fiscal_f2_delivery WHERE candidate_id=?',[$id])->fetchColumn();
  if($old)return;
  query('INSERT INTO fiscal_f2_delivery(candidate_id,request_sha256) VALUES(?,?)',[$id,$r['request_sha256']]);f2DeliveryEvent($id,$actor,'queued',0);
 });
}
function f2Claim(int $company,int $actor,int $id,int $now):?array {
 return f2DeliveryTransaction($company,$actor,function()use($company,$actor,$id,$now){
  $r=f2DeliveryLocked($company,$id);$n=(int)$r['attempts'];
  if($r['state']==='leased'&&(int)$r['lease_until']<=$now){
   // Lease se nikada ne ponavlja automatski nakon pada procesa.
   query("UPDATE fiscal_f2_delivery SET state='review',lease_token=NULL,lease_until=NULL,last_code='lease_expired' WHERE candidate_id=?",[$id]);f2DeliveryEvent($id,$actor,'lease_expired',$n);return null;
  }
  if(!in_array($r['state'],['queued','retry'],true)||(int)$r['next_attempt']>$now||$n>=F2_MAX_ATTEMPTS)return null;
  $token=bin2hex(random_bytes(32));
  query("UPDATE fiscal_f2_delivery SET state='leased',attempts=attempts+1,lease_token=?,lease_until=?,started_at=NULL WHERE candidate_id=?",[$token,$now+120,$id]);
  f2DeliveryEvent($id,$actor,'leased',$n+1);
  return ['token'=>$token,'xml'=>$r['request_xml'],'sha256'=>$r['request_sha256'],'fingerprint'=>$r['certificate_fingerprint'],'request_id'=>$r['request_id'],'attempt'=>$n+1];
 });
}
function f2RequireLease(array $r,string $token,int $now):void {
 if($r['state']!=='leased'||!hash_equals((string)$r['lease_token'],$token)||(int)$r['lease_until']<=$now)throw new DomainException('Pokušaj više nije aktivan.');
}
// Poziva se isključivo prije curl_exec. Neizvjesni mrežni ishod ne ulazi u retry.
function f2PreflightFailure(int $company,int $actor,int $id,string $token,int $now):void {
 f2DeliveryTransaction($company,$actor,function()use($company,$actor,$id,$token,$now){
  $r=f2DeliveryLocked($company,$id);f2RequireLease($r,$token,$now);$n=(int)$r['attempts'];$state=$n>=F2_MAX_ATTEMPTS?'blocked':'retry';
  query('UPDATE fiscal_f2_delivery SET state=?,next_attempt=?,lease_token=NULL,lease_until=NULL,last_code=? WHERE candidate_id=?',[$state,$now+($state==='retry'?30*2**($n-1):0),'preflight_failed',$id]);f2DeliveryEvent($id,$actor,$state,$n);
 });
}
function f2BeginNetwork(int $company,int $actor,int $id,string $token,int $now,string $sha):void {
 f2DeliveryTransaction($company,$actor,function()use($company,$actor,$id,$token,$now,$sha){
  $r=f2DeliveryLocked($company,$id);f2RequireLease($r,$token,$now);
  if(!hash_equals($r['request_sha256'],$sha))throw new DomainException('Zahtjev je izmijenjen.');
  // Stanje review je trajno prije mreže, token ostaje samo za korelaciju istog pokušaja.
  query("UPDATE fiscal_f2_delivery SET state='review',started_at=?,last_code='outcome_unknown' WHERE candidate_id=?",[$now,$id]);f2DeliveryEvent($id,$actor,'network_started',(int)$r['attempts']);
 });
}
function f2DeliveryStatus(int $company,int $actor,int $id):array {
 requireCompanyPermission($company,$actor,'fiscal');
 $r=query('SELECT q.state,q.attempts,q.next_attempt,q.last_code,q.server_request_id FROM fiscal_f2_delivery q JOIN fiscal_f2_candidates c ON c.id=q.candidate_id WHERE c.company_id=? AND c.id=?',[$company,$id])->fetch();
 if(!$r)throw new DomainException('Dostava nije dostupna.');return $r;
}
