<?php
declare(strict_types=1);
require_once __DIR__.'/f2_educ_transport.php';
// Dospjeli zahtjevi samo za jednog obveznika i pregledani certifikat.
function f2SchedulerDue(int $company,int $actor,string $pin,int $now,int $limit):array {
 requireCompanyPermission($company,$actor,'fiscal');
 if(!preg_match('/^[a-f0-9]{64}$/D',$pin)||$limit<1||$limit>5)throw new DomainException('Neispravan parametar rasporeda.');
 return array_map('intval',query("SELECT q.candidate_id FROM fiscal_f2_delivery q JOIN fiscal_f2_candidates c ON c.id=q.candidate_id WHERE c.company_id=? AND c.state='blocked' AND c.certificate_fingerprint=? AND ((q.state IN ('queued','retry') AND q.next_attempt<=? AND q.attempts<5) OR (q.state='leased' AND q.lease_until<=?)) ORDER BY CASE WHEN q.state='leased' THEN 0 ELSE 1 END,q.next_attempt,q.candidate_id LIMIT ".$limit,[$company,$pin,$now,$now])->fetchAll(PDO::FETCH_COLUMN));
}
function f2SchedulerLockName(int $company):string {
 return 'faktivo:f2:'.substr(hash('sha256',(string)query('SELECT DATABASE()')->fetchColumn().':'.$company),0,48);
}
// Named lock je vezan uz PDO vezu, automatski se oslobađa pri padu procesa.
function f2SchedulerRun(int $company,int $actor,array $config,string $key,int $limit):array {
 requireCompanyPermission($company,$actor,'fiscal');
 if(($config['scheduler_enabled']??false)!==true||strlen($key)!==32||$limit<1||$limit>5)throw new DomainException('Pozadinska dostava nije odobrena.');
 $pin=(string)($config['client_fingerprint']??'');f2EducConfig($config,$company,$pin);
 $name=f2SchedulerLockName($company);
 if((int)query('SELECT GET_LOCK(?,0)',[$name])->fetchColumn()!==1)return ['state'=>'busy'];
 $run=null;$processed=0;$errors=0;
 try{
  $run=f2DeliveryTransaction($company,$actor,function()use($company,$actor){
   query("UPDATE fiscal_f2_scheduler_runs SET state='interrupted',finished_at=? WHERE company_id=? AND state='running'",[time(),$company]);
   query("INSERT INTO fiscal_f2_scheduler_runs(company_id,actor_id,state,started_at) VALUES(?,?,'running',?)",[$company,$actor,time()]);
   return (int)db()->lastInsertId();
  });
  $ids=f2SchedulerDue($company,$actor,$pin,time(),$limit);
  query('UPDATE fiscal_f2_scheduler_runs SET selected_count=? WHERE id=?',[count($ids),$run]);
  foreach($ids as $id){
   try{
    requireCompanyPermission($company,$actor,'fiscal');
    F2EducWorker::send($company,$actor,$id,$config,$key);$processed++;
   }catch(Throwable $e){$errors++;}
   query('UPDATE fiscal_f2_scheduler_runs SET processed_count=?,error_count=? WHERE id=?',[$processed,$errors,$run]);
  }
  $state=$errors?'failed':'completed';
  query('UPDATE fiscal_f2_scheduler_runs SET state=?,finished_at=? WHERE id=?',[$state,time(),$run]);
  return ['state'=>$state,'run_id'=>$run,'selected'=>count($ids),'processed'=>$processed,'errors'=>$errors];
 }catch(Throwable $e){
  if($run!==null)query("UPDATE fiscal_f2_scheduler_runs SET state='failed',finished_at=? WHERE id=?",[time(),$run]);
  throw $e;
 }finally{query('SELECT RELEASE_LOCK(?)',[$name]);}
}
function f2SchedulerHistory(int $company,int $actor):array {
 requireCompanyPermission($company,$actor,'fiscal');
 return query('SELECT id,state,started_at,finished_at,selected_count,processed_count,error_count FROM fiscal_f2_scheduler_runs WHERE company_id=? ORDER BY id DESC LIMIT 50',[$company])->fetchAll();
}
