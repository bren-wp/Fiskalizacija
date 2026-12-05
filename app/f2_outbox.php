<?php
declare(strict_types=1);
require_once __DIR__.'/f2_invoice.php';
require_once __DIR__.'/f2_verify.php';
require_once __DIR__.'/fiscal_outbox.php';
// Trajna priprema, nikada red za automatsko slanje. Samo postojeći vanjski UBL 380.
function f2StageInvoice(int $company,int $actor,string $source,string $direction,string $fingerprint,string $vaultKey):int {
 requireCompanyPermission($company,$actor,'fiscal');$d=db();$d->beginTransaction();
 try{
  fiscalLockActor($company,$actor);
  $owner=(string)query('SELECT oib FROM companies WHERE id=?',[$company])->fetchColumn();
  $rid='req-'.cisUuid();
  $mapped=f2InvoicePreview($source,$owner,$direction,new DateTimeImmutable(),$rid);
  $doc=f2Document($mapped['xml']);$root=$doc->documentElement;$invoice=f2One($root,F2_NS,'ERacun');
  $identity=hash('sha256',json_encode([f2One($invoice,F2_NS,'brojDokumenta')->textContent,f2One($invoice,F2_NS,'datumIzdavanja')->textContent,f2One($invoice,F2_NS,'vrstaDokumenta')->textContent,f2One(f2One($invoice,F2_NS,'Izdavatelj'),F2_NS,'oibPorezniBroj')->textContent],JSON_THROW_ON_ERROR));
  $old=query('SELECT * FROM fiscal_f2_candidates WHERE company_id=? AND direction=? AND identity_sha256=?',[$company,$direction,$identity])->fetch();
  if($old){
   f2CandidateIntegrity($old);
   if(!hash_equals($old['source_sha256'],$mapped['source_sha256'])||!hash_equals($old['certificate_fingerprint'],$fingerprint)||$old['state']!=='blocked')throw new DomainException('Identitet već postoji; potrebna je ručna provjera.');
   $d->commit();return (int)$old['id'];
  }
  $cert=query('SELECT sealed,expires_at FROM fiscal_demo_certificates WHERE company_id=? AND fingerprint=?',[$company,$fingerprint])->fetch();
  if(!$cert||$cert['expires_at']<=time())throw new DomainException('DEMO certifikat nije dostupan.');
  $bundle=json_decode(vaultOpen($cert['sealed'],$vaultKey,$company,$fingerprint),true,512,JSON_THROW_ON_ERROR);
  $signed=f2SignCandidate($mapped['xml'],$bundle['private'],$bundle['cert']);
  f2VerifyRequest($signed['xml'],$bundle['cert'],$fingerprint);
  query('INSERT INTO fiscal_f2_candidates(company_id,created_by,direction,identity_sha256,source_sha256,source_xml,request_id,request_xml,request_sha256,certificate_fingerprint) VALUES(?,?,?,?,?,?,?,?,?,?)',[$company,$actor,$direction,$identity,$mapped['source_sha256'],$source,$rid,$signed['xml'],$signed['sha256'],$fingerprint]);
  $id=(int)$d->lastInsertId();audit($company,$actor,'fiscal.f2_candidate_staged',$id);$d->commit();return $id;
 }catch(Throwable $e){if($d->inTransaction())$d->rollBack();throw $e;}
}
function f2CandidateIntegrity(array $r):void {
 foreach(['source','request'] as $k)if(!hash_equals($r[$k.'_sha256'],hash('sha256',$r[$k.'_xml'])))throw new DomainException('Narušen integritet arhive.');
}
function f2Candidate(int $company,int $actor,int $id):array {
 requireCompanyPermission($company,$actor,'fiscal');
 $r=query('SELECT * FROM fiscal_f2_candidates WHERE company_id=? AND id=?',[$company,$id])->fetch();
 if(!$r)throw new DomainException('Priprema nije dostupna.');
 f2CandidateIntegrity($r);return $r;
}
function f2CancelCandidate(int $company,int $actor,int $id,string $reason):void {
 $reason=inputText($reason,255);requireCompanyPermission($company,$actor,'fiscal');
 $d=db();$d->beginTransaction();try{
  fiscalLockActor($company,$actor);$r=f2Candidate($company,$actor,$id);
  if($r['state']!=='blocked')throw new DomainException('Priprema više nije aktivna.');
  $delivery=query('SELECT state FROM fiscal_f2_delivery WHERE candidate_id=?',[$id])->fetchColumn();
  if($delivery!==false&&!in_array($delivery,['queued','retry','blocked'],true))throw new DomainException('Dostava je započela ili zahtijeva usklađivanje.');
  if($delivery!==false){
   query("UPDATE fiscal_f2_delivery SET state='cancelled',last_code='cancelled' WHERE candidate_id=?",[$id]);
   query("INSERT INTO fiscal_f2_delivery_events(candidate_id,actor_id,event,attempt) SELECT candidate_id,?,'cancelled',attempts FROM fiscal_f2_delivery WHERE candidate_id=?",[$actor,$id]);
  }
  query("UPDATE fiscal_f2_candidates SET state='cancelled',cancelled_at=CURRENT_TIMESTAMP,cancelled_by=?,cancel_reason=? WHERE company_id=? AND id=?",[$actor,$reason,$company,$id]);
  audit($company,$actor,'fiscal.f2_candidate_cancelled',$id);$d->commit();
 }catch(Throwable $e){if($d->inTransaction())$d->rollBack();throw $e;}
}
