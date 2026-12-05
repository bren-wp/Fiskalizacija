<?php
declare(strict_types=1);
// Isključivo jednokratna CI baza. Nikad ne pokretati nad poslovnim podacima.
if(PHP_SAPI!=='cli'||getenv('FAKTIVO_TEST_DB')!=='1')exit(1);
require dirname(__DIR__).'/app/core.php';require dirname(__DIR__).'/app/documents.php';require dirname(__DIR__).'/app/actions.php';
function ok(bool $b,string $label):void{if(!$b)throw new RuntimeException($label);echo "PASS $label\n";}
function reject(callable $f,string $label):void{try{$f();}catch(DomainException $x){ok(true,$label);return;}throw new RuntimeException($label);}
$d=db();if($d->query('SELECT DATABASE()')->fetchColumn()!=='faktivo_ci'||(int)$d->query("SELECT COUNT(*) FROM information_schema.tables WHERE table_schema=DATABASE()")->fetchColumn()!==0)throw new RuntimeException('Testovi zahtijevaju praznu bazu faktivo_ci.');$old=file_get_contents(dirname(__DIR__).'/database/schema.sql');$old=explode('CREATE TABLE IF NOT EXISTS quote_sequences',$old,2)[0];foreach(explode(';',$old) as $s)if(trim($s)!=='')$d->exec($s);
$ids=[];for($i=1;$i<=2;$i++){query('INSERT INTO companies(name,oib,address,city,vat_payer) VALUES(?,?,?,?,?)',['Test '.$i,'12345678903','Test 1','Zadar',1]);$c=(int)$d->lastInsertId();query('INSERT INTO users(company_id,email,password_hash) VALUES(?,?,?)',[$c,"test$i@example.invalid",password_hash('test password only',PASSWORD_DEFAULT)]);$u=(int)$d->lastInsertId();query('INSERT INTO clients(company_id,name) VALUES(?,?)',[$c,'Test client']);$cl=(int)$d->lastInsertId();$ids[]=[$c,$u,$cl];}
foreach(explode(';',file_get_contents(dirname(__DIR__).'/database/upgrade-0.6.0.sql')) as $s)if(trim($s)!=='')$d->exec($s);
$epochSql=strstr(file_get_contents(dirname(__DIR__).'/database/upgrade-0.16.0.sql'),'CREATE TABLE IF NOT EXISTS user_session_epochs');$d->exec($epochSql);
[$c,$u,$cl]=$ids[0];[$c2,$u2,$cl2]=$ids[1];$post=['client'=>$cl,'kind'=>'quote','issue'=>'2026-12-04','due'=>'2026-12-19','lines'=>[['name'=>'Test','qty'=>'1','price'=>'100','vat'=>'25','kpd'=>'']]];$id=saveDraft($c,$u,$post);$before=getDraft($c,$id);$upgrade=file_get_contents(dirname(__DIR__).'/database/upgrade-0.2.0.sql').file_get_contents(dirname(__DIR__).'/database/upgrade-0.3.0.sql').file_get_contents(dirname(__DIR__).'/database/upgrade-0.4.0.sql').file_get_contents(dirname(__DIR__).'/database/upgrade-0.5.0.sql').file_get_contents(dirname(__DIR__).'/database/upgrade-0.6.0.sql').file_get_contents(dirname(__DIR__).'/database/upgrade-0.7.0.sql').file_get_contents(dirname(__DIR__).'/database/upgrade-0.8.0.sql');for($i=0;$i<2;$i++)foreach(explode(';',$upgrade) as $s)if(trim($s)!=='')$d->exec($s);ok(getDraft($c,$id)===$before,'Migration preserves old draft; repeatable');
reject(fn()=>getDraft($c2,$id),'Cross-tenant read blocked');reject(fn()=>saveDraft($c2,$u2,$post),'Cross-tenant client blocked');reject(fn()=>issueQuote($c2,$u2,$id),'Cross-tenant issuance blocked');$qid=issueQuote($c,$u,$id);ok(issueQuote($c,$u,$id)===$qid,'Repeat issuance idempotent');ok(existingQuote($c2,$id)===null,'Cross-tenant archive hidden');reject(fn()=>saveDraft($c,$u,['id'=>$id]+$post),'Issued draft update blocked');try{query('DELETE FROM drafts WHERE company_id=? AND id=?',[$c,$id]);throw new RuntimeException('Delete succeeded');}catch(PDOException $x){ok($x->getCode()==='23000','Foreign key protects source');}
$id2=saveDraft($c,$u,$post);issueQuote($c,$u,$id2);ok(existingQuote($c,$id2)['number']==='P-2026-000002','Sequential numbering');$post['client']=$cl2;$id3=saveDraft($c2,$u2,$post);issueQuote($c2,$u2,$id3);ok(existingQuote($c2,$id3)['number']==='P-2026-000001','Tenant sequence isolated');
query('UPDATE companies SET name=? WHERE id=?',['Changed name',$c]);ok(quoteSnapshot(existingQuote($c,$id))['seller']['name']==='Test 1','Historical seller snapshot preserved');echo "MySQL integration checks passed.\n";

query('UPDATE companies SET iban=? WHERE id=?',['HR1210010051863000160',$c]);
query('UPDATE clients SET oib=?,address=?,city=? WHERE id=?',['12345678903','Test 2','Zadar',$cl]);
$post['client']=$cl;$post['kind']='invoice';$post['lines'][0]['kpd']='62.10.11';
$inv=saveDraft($c,$u,$post);$p=prepareInvoice($c,$u,$inv);
ok(prepareInvoice($c,$u,$inv)===$p,'Preparation idempotent');
ok(existingPreparation($c,$inv)['number']==='PR-2026-000001','Independent preparation sequence');
reject(fn()=>prepareInvoice($c,$u2,$inv),'Foreign actor denied');
reject(fn()=>prepareInvoice($c2,$u2,$inv),'Foreign tenant denied');
reject(fn()=>saveDraft($c,$u,['id'=>$inv]+$post),'Locked preparation cannot be edited');
reject(fn()=>issueQuote($c,$u,$inv),'Locked preparation cannot become quote');
ok(existingPreparation($c2,$inv)===null,'Archive tenant isolation');
$inv2=saveDraft($c,$u,$post);prepareInvoice($c,$u,$inv2);ok(existingPreparation($c,$inv2)['number']==='PR-2026-000002','Preparation numbering sequential');
require_once dirname(__DIR__).'/app/fiscal_outbox.php';
$key=openssl_pkey_new(['private_key_type'=>OPENSSL_KEYTYPE_RSA,'private_key_bits'=>2048]);$csr=openssl_csr_new(['commonName'=>'Local CI test'],$key);$cert=openssl_csr_sign($csr,null,$key,1);openssl_pkcs12_export($cert,$p12,$key,'test-only');$vk=random_bytes(32);$fp=demoImport($c,$u,$p12,'test-only',$vk);
ok(query('SELECT COUNT(*) FROM fiscal_demo_certificates WHERE company_id=? AND fingerprint=?',[$c,$fp])->fetchColumn()==1,'Certificate persisted');
reject(fn()=>demoImport($c,$u2,$p12,'test-only',$vk),'Cross-tenant certificate import blocked');
reject(fn()=>demoOutboxXml($c,$u2,1),'Cross-tenant outbox access blocked');
$before=(int)query('SELECT COUNT(*) FROM fiscal_demo_sequences WHERE company_id=?',[$c])->fetchColumn();
try{demoQueue($c,$u,$inv,$fp,'12345678903','P1','1','T',$vk,'/missing-schema.xsd');throw new RuntimeException('Unexpected staging success');}catch(LogicException $ex){ok(true,'Missing XSD prevents staging');}
ok((int)query('SELECT COUNT(*) FROM fiscal_demo_sequences WHERE company_id=?',[$c])->fetchColumn()===$before,'Failed staging rolls back sequence');
require_once dirname(__DIR__).'/app/fiscal_delivery.php';
// Stvarno lokalno potpisivanje i trajna pohrana u jednokratnoj CI bazi, bez slanja.
$schemas=glob(dirname(__DIR__).'/resources/official/educ/*/*/schema/FiskalizacijaSchema.xsd');ok(count($schemas)===1,'Official CIS schema installed');$schema=$schemas[0];
$oid=demoQueue($c,$u,$inv,$fp,'12345678903','P1','1','T',$vk,$schema);ok(demoQueue($c,$u,$inv,$fp,'12345678903','P1','1','T',$vk,$schema)===$oid,'Real signed staging idempotent');
$fixture=demoOutboxXml($c,$u,$oid);ok(validateCisXml($fixture,$schema),'Persisted signed request passes CIS XSD');openssl_x509_export($cert,$pem);ok(cisVerifySignedRoot($fixture,'RacunZahtjev',$pem,$fp)->documentElement->localName==='RacunZahtjev','Persisted signature verified');
deliveryEnqueue($c,$u,$oid);deliveryEnqueue($c,$u,$oid);ok(query('SELECT COUNT(*) FROM fiscal_demo_delivery_events WHERE outbox_id=?',[$oid])->fetchColumn()==1,'Idempotent enqueue');
reject(fn()=>deliveryClaim($c2,$u2,$oid,1000),'Cross-tenant claim denied');$claim=deliveryClaim($c,$u,$oid,1000);ok($claim['attempt']===1,'First claim');ok(deliveryClaim($c,$u,$oid,1001)===null,'Concurrent lease denied');
reject(fn()=>deliveryFinish($c,$u,$oid,str_repeat('0',64),1001,true),'Wrong lease token denied');deliveryFinish($c,$u,$oid,$claim['token'],1001,true);ok(deliveryClaim($c,$u,$oid,1030)===null,'Retry delay enforced');$claim=deliveryClaim($c,$u,$oid,1031);ok($claim['attempt']===2,'Second claim');ok(deliveryClaim($c,$u,$oid,1151)===null,'Expired lease requires review');ok(query('SELECT state FROM fiscal_demo_delivery WHERE outbox_id=?',[$oid])->fetchColumn()==='review','Crash recovery does not resend');ok(deliveryClaim($c,$u,$oid,2000)===null,'Review blocks further claims');

require_once dirname(__DIR__).'/app/fiscal_scheduler.php';
require_once dirname(__DIR__).'/app/kpd_repository.php';
$viewer=tenantCreateUser($c,$u,'viewer@example.invalid','viewer test password','viewer');
$operator=tenantCreateUser($c,$u,'operator@example.invalid','operator test password','operator');
ok(companyRole($c,$viewer)==='viewer','Viewer assigned');
reject(fn()=>saveDraft($c,$viewer,$post),'Viewer cannot write');
reject(fn()=>saveMaster('settings',$c,$operator,[]),'Operator cannot modify settings');
reject(fn()=>deliveryClaim($c,$operator,$oid,2000),'Operator cannot send fiscal requests');
reject(fn()=>tenantSetRole($c,$u,$u2,'viewer'),'Cross-tenant role mutation denied');
reject(fn()=>tenantSetRole($c,$operator,$viewer,'disabled'),'Operator cannot change roles');
reject(fn()=>tenantSetRole($c,$u,$viewer,'owner'),'Cannot escalate owner via tenant panel');
tenantSetRole($c,$u,$viewer,'disabled');ok(companyRole($c,$viewer)==='disabled','User disabled');
reject(fn()=>platformOverview($u),'Tenant owner is not platform admin');
query('INSERT INTO platform_admins(user_id,enabled) VALUES(?,1)',[$u]);reject(fn()=>platformOverview($u),'Platform access denied without MFA');
require_once dirname(__DIR__).'/app/mfa.php';putenv('FAKTIVO_MFA_KEY='.base64_encode(random_bytes(32)));$secret=random_bytes(20);$now=1800000000;$step=intdiv($now,30);mfaConfigure($u,$secret,$step-1);$m=mfaState($u);ok((bool)$m['enabled'],'MFA enabled');ok(mfaVerifyUser($u,mfaCode($secret,$step),$m['revision'],$now),'Valid MFA login');ok(!mfaVerifyUser($u,mfaCode($secret,$step),$m['revision'],$now),'MFA replay blocked');ok(!mfaVerifyUser($u2,mfaCode($secret,$step),$m['revision'],$now),'Cross-user MFA blocked');ok(platformOverview($u)['companies']===2,'Authorized platform aggregate');
for($i=0;$i<4;$i++)mfaVerifyUser($u,'invalid',$m['revision'],$now);ok(!mfaVerifyUser($u,mfaCode($secret,$step+1),$m['revision'],$now+30),'MFA lockout persists across sessions');mfaConfigure($u,null,null);ok(!isPlatformAdmin($u),'MFA revoke removes platform privilege');ok(mfaState($u)['revision']!==$m['revision'],'MFA revoke invalidates session revision');ok(!mfaVerifyUser($u,mfaCode($secret,$step+1),$m['revision'],$now+30),'Old enrollment invalid');putenv('FAKTIVO_MFA_KEY');
reject(fn()=>platformOverview($viewer),'Disabled user has no platform access');
ok(schedulerDue($c,$u,2000,5)===[],'Uncertain requests never scheduled');
reject(fn()=>schedulerDue($c,$operator,2000,5),'Scheduler scope permission');
// Sintetički katalog samo u CI bazi, nije službeni katalog.
$csv="code;name;valid_from;valid_to\n62.10.11;Test 2026;2026-01-01;\n";
kpdImport($csv,hash('sha256',$csv),'2026-01-01','CI test');
$csv2="code;name;valid_from;valid_to\n62.10.11;Test 2027;2027-01-01;\n";
kpdImport($csv2,hash('sha256',$csv2),'2027-01-01','CI test 2');
ok(kpdLookup('62.10.11','2026-12-31')['name']==='Test 2026','Historical KPD release');
ok(kpdLookup('62.10.11','2027-01-01')['name']==='Test 2027','Effective KPD release');
ok(kpdLookup('99.99.99','2027-01-01')===null,'Unknown KPD rejected');

ok(count(kpdSearch('Test 2027','2027-01-01'))===1,'KPD search active catalog');
ok(kpdSearch('%','2027-01-01')===[],'KPD literal wildcard search');

putenv('FAKTIVO_MFA_KEY='.base64_encode(random_bytes(32)));$recoverySecret=random_bytes(20);$recoveryNow=1800000900;$recoveryStep=intdiv($recoveryNow,30);
mfaConfigure($operator,$recoverySecret,$recoveryStep-1);$rstate=mfaState($operator);$codes=mfaRecoveryIssue($operator,mfaCode($recoverySecret,$recoveryStep),$recoveryNow);
ok(count(array_unique($codes))===8,'Eight unique recovery codes');ok(mfaVerifyUser($operator,$codes[0],$rstate['revision'],$recoveryNow+30),'Recovery code consumed');ok(!mfaVerifyUser($operator,$codes[0],$rstate['revision'],$recoveryNow+30),'Recovery replay rejected');
ok(!mfaVerifyUser($u2,$codes[1],$rstate['revision'],$recoveryNow+30),'Foreign recovery code rejected');mfaConfigure($operator,null,null);ok(!query('SELECT 1 FROM user_mfa_recovery WHERE user_id=?',[$operator])->fetchColumn(),'Revocation deletes recovery codes');putenv('FAKTIVO_MFA_KEY');
// Dodatna autorizacija i agregirana operativna statistika.
reject(fn()=>platformOperationalStatus($u2),'Operational status denied to tenant owner');
reject(fn()=>platformOperationalStatus($u),'Operational status denied after MFA revocation');

// Dodatna provjera stvarnog uvoza 3.359 stavki u praznoj CI bazi.
require_once dirname(__DIR__).'/app/kpd_bundled.php';
$bundleCsv=file_get_contents(dirname(__DIR__).'/resources/kpd/kpd-2025.csv');
$bundleId=kpdImport($bundleCsv,BUNDLED_KPD_SHA,'2025-01-01',BUNDLED_KPD_SOURCE);
ok((int)query('SELECT COUNT(*) FROM kpd_entries WHERE release_id=?',[$bundleId])->fetchColumn()===3359,'Complete bundled KPD persisted');
ok(kpdLookup('01.11.11','2025-01-01')['name']==='Tvrda pšenica','Bundled KPD historical lookup from DB');
$beforeCount=(int)query('SELECT COUNT(*) FROM kpd_entries')->fetchColumn();
try{kpdImport($bundleCsv,BUNDLED_KPD_SHA,'2025-01-01',BUNDLED_KPD_SOURCE);throw new RuntimeException('Duplicate import accepted');}catch(PDOException $x){ok($x->getCode()==='23000','Duplicate bundled release refused');}
ok((int)query('SELECT COUNT(*) FROM kpd_entries')->fetchColumn()===$beforeCount,'Failed import preserves entries');

require_once dirname(__DIR__).'/app/expenses.php';
foreach(explode(';',file_get_contents(dirname(__DIR__).'/database/upgrade-0.13.0.sql')) as $sql)if(trim($sql)!=='')$d->exec($sql);
$supplier=supplierCreate($c,$u,['name'=>'Testni dobavljač','oib'=>'12345678903']);
$cost=['supplier'=>$supplier,'reference'=>'TEST-001','date'=>'2026-12-04','description'=>'Test','net'=>'100','tax'=>'25','gross'=>'125'];
$expense=expenseCreate($c,$u,$cost);
reject(fn()=>expenseCreate($c,$u,$cost),'Expense duplicate rejected');
reject(fn()=>expenseCreate($c2,$u2,$cost),'Foreign tenant supplier rejected');
$expenseViewer=tenantCreateUser($c,$u,'expense-viewer@example.invalid','viewer test password','viewer');
reject(fn()=>expenseCreate($c,$expenseViewer,$cost),'Viewer cannot record expense');
reject(fn()=>expenseVoid($c,$operator,$expense,'Test'),'Operator cannot void expense');
reject(fn()=>expenseVoid($c2,$u2,$expense,'Test'),'Foreign tenant expense cannot be voided');
ok((int)expenseMonthly($c,$u,'2026-12')['totals']['gross']===12500,'Expense monthly total');
expenseVoid($c,$u,$expense,'Correction');
ok((int)expenseMonthly($c,$u,'2026-12')['totals']['gross']===0,'Void excluded from totals');
ok(count(expenseMonthly($c,$u,'2026-12')['rows'])===1,'Void preserves history');

reject(fn()=>platformExpenseCounters($u2),'Expense platform counters denied to tenant owner');

require_once dirname(__DIR__).'/app/business.php';
for($i=0;$i<2;$i++)foreach(explode(';',file_get_contents(dirname(__DIR__).'/database/upgrade-0.14.0.sql')) as $sql)if(trim($sql)!=='')$d->exec($sql);
for($i=0;$i<2;$i++)foreach(explode(';',file_get_contents(dirname(__DIR__).'/database/upgrade-0.15.0.sql')) as $sql)if(trim($sql)!=='')$d->exec($sql);
for($i=0;$i<2;$i++)foreach(explode(';',file_get_contents(dirname(__DIR__).'/database/upgrade-0.16.0.sql')) as $sql)if(trim($sql)!=='')$d->exec($sql);
$external=['client'=>$cl,'reference'=>'EXT-01','issue'=>'2020-01-01','due'=>'2020-02-01','gross'=>'125'];
$rid=externalReceivableCreate($c,$u,$external);
reject(fn()=>externalReceivableCreate($c,$u,$external),'Duplicate external invoice rejected');
reject(fn()=>externalReceivableCreate($c2,$u2,$external),'Cross-tenant receivable client denied');
reject(fn()=>externalReceivableCreate($c,$expenseViewer,$external),'Read-only accountant cannot create receivable');
$pay=['receivable'=>$rid,'date'=>'2020-01-02','amount'=>'50','method'=>'bank','reference'=>'PAY-1'];
$pid=paymentCreate($c,$u,$pay);reject(fn()=>paymentCreate($c,$u,$pay),'Duplicate payment denied');
reject(fn()=>paymentCreate($c2,$u2,$pay),'Foreign receivable payment denied');
reject(fn()=>paymentCreate($c,$u,array_replace($pay,['amount'=>'75.01','reference'=>'PAY-2'])),'Overpayment denied');
ok((int)receivablesList($c,$expenseViewer)[0]['paid']===5000,'Accountant sees own payments');
ok(receivablesList($c2,$u2)===[],'Accountant data tenant isolated');
$pid2=paymentCreate($c,$u,array_replace($pay,['amount'=>'75','reference'=>'PAY-2']));
ok(reportTotals(paymentRows($c,$u,'2020-01'))['total']===12500,'Payment settlement total');
reject(fn()=>paymentVoid($c,$operator,$pid,'CI'),'Operator cannot void payment');paymentVoid($c,$u,$pid,'CI correction');
ok(reportTotals(paymentRows($c,$u,'2020-01'))['total']===7500,'Voided payment excluded');
ok(count(businessExport($c,$expenseViewer,'payments','2020-01')[1])===2,'Accountant export retains history');
$today=date('Y-m-d');$rid2=recurringCreate($c,$u,['draft'=>$inv,'label'=>'CI recurring','next'=>$today,'days'=>'15']);
$generated=recurringGenerate($c,$u,$rid2,$today);ok(is_int($generated)&&getDraft($c,$generated)['kind']==='invoice','Recurring generates real draft');
ok(recurringGenerate($c,$u,$rid2,$today)===null,'Recurring idempotent for date');
reject(fn()=>recurringToggle($c2,$u2,$rid2,false),'Cross-tenant recurring mutation denied');
recurringToggle($c,$u,$rid2,false);ok(recurringGenerate($c,$u,$rid2,'2099-12-31')===null,'Paused schedule never runs');
supplierUpdate($c,$u,$supplier,['name'=>'Novi naziv','oib'=>'12345678903']);ok(query('SELECT name FROM suppliers WHERE id=?',[$supplier])->fetchColumn()==='Novi naziv','Supplier edited');
reject(fn()=>supplierUpdate($c2,$u2,$supplier,['name'=>'Foreign']),'Foreign supplier edit denied');
// Simulacija postojeće arhive prije nedestruktivne migracije.
$legacyXml='legacy CI fixture';query('INSERT INTO incoming_xml_archive(company_id,supplier_oib,reference,issue_date,currency,xml_data,xml_sha256,created_by) VALUES(?,?,?,?,?,?,?,?)',[$c,'12345678903','CI-LEGACY','2026-12-04','EUR',$legacyXml,hash('sha256',$legacyXml),$u]);$legacyId=(int)$d->lastInsertId();
for($i=0;$i<2;$i++)foreach(explode(';',file_get_contents(dirname(__DIR__).'/database/upgrade-0.19.0.sql')) as $sql)if(trim($sql)!=='')$d->exec($sql);
ok(incomingDownload($c,$expenseViewer,$legacyId)===$legacyXml,'Incoming migration preserves existing archived bytes');
$fixture=ublPreview(preparationSnapshot(existingPreparation($c,$inv)));$fixture=str_replace(['PR-2026-000001','INTERNA PRIPREMA – NIJE IZDANI RAČUN – NE SLATI'],['CI-INCOMING-001','CI test'], $fixture);
$inid=incomingArchive($c,$u,$fixture);ok(incomingDownload($c,$expenseViewer,$inid)===$fixture,'Incoming exact XML archived');
reject(fn()=>incomingArchive($c,$u,$fixture),'Incoming duplicate denied');reject(fn()=>incomingDownload($c2,$u2,$inid),'Foreign XML archive denied');
incomingReview($c,$u,$inid,'disputed','CI dispute');reject(fn()=>incomingReview($c,$u,$inid,'reviewed','CI'),'Archive review immutable');
reject(fn()=>planAssign($u2,$c,'pro',$today,'CI'),'Tenant cannot assign platform plan');
echo "MySQL v0.14.0 checks passed.\n";
$av=['client'=>$cl,'reference'=>'ADV-01','date'=>'2019-12-01','amount'=>'30','method'=>'bank'];$aid=advanceCreate($c,$u,$av);
reject(fn()=>advanceCreate($c,$u,$av),'Duplicate advance rejected');
reject(fn()=>advanceCreate($c2,$u2,$av),'Cross-tenant advance rejected');
$adjust=['kind'=>'advance','receivable'=>$rid,'advance'=>$aid,'reference'=>'ALLOC-01','date'=>'2020-01-03','amount'=>'30','note'=>'CI'];$alloc=adjustmentCreate($c,$u,$adjust);
reject(fn()=>adjustmentCreate($c,$u,array_replace($adjust,['reference'=>'ALLOC-02','amount'=>'1'])),'Advance cannot be allocated twice');
$credit=['kind'=>'credit','receivable'=>$rid,'reference'=>'CREDIT-01','date'=>'2020-01-04','amount'=>'20','note'=>'CI'];$creditId=adjustmentCreate($c,$u,$credit);
reject(fn()=>paymentCreate($c,$u,array_replace($pay,['reference'=>'PAY-03','amount'=>'0.01'])),'Settled invoice rejects additional payment');
reject(fn()=>adjustmentVoid($c2,$u2,$creditId,'CI'),'Cross-tenant void rejected');
reject(fn()=>adjustmentVoid($c,$operator,$creditId,'CI'),'Operator cannot void adjustment');
adjustmentVoid($c,$u,$creditId,'CI');ok(adjustmentTotal($c,$rid)===3000,'Credit void reopens balance');
ok(reportTotals(paymentRows($c,$u,'2020-01'))['total']===7500,'Allocation is not counted twice as payment');
reject(fn()=>paymentCreate($c,$u,array_replace($pay,['reference'=>'ADV-01','amount'=>'1'])),'Advance receipt cannot be reused as payment');
ok(count(businessExport($c,$expenseViewer,'adjustments','2020-01')[1])===2,'Adjustment export keeps voided history');
echo "MySQL v0.15.0 checks passed.\n";
$refund=['advance'=>$aid,'reference'=>'REF-01','date'=>'2020-01-05','amount'=>'10','method'=>'bank','note'=>'CI'];
reject(fn()=>advanceRefundCreate($c,$u,$refund),'Allocated advance cannot be refunded');
adjustmentVoid($c,$u,$alloc,'CI reallocation');
reject(fn()=>advanceRefundCreate($c2,$u2,$refund),'Foreign advance refund denied');
reject(fn()=>advanceRefundCreate($c,$operator,$refund),'Operator cannot refund');
$fid=advanceRefundCreate($c,$u,$refund);
reject(fn()=>advanceRefundCreate($c,$u,$refund),'Duplicate refund rejected');
reject(fn()=>advanceRefundCreate($c,$u,array_replace($refund,['reference'=>'REF-02','amount'=>'20.01'])),'Over-refund denied');
reject(fn()=>adjustmentCreate($c,$u,array_replace($adjust,['reference'=>'ALLOC-03','amount'=>'30'])),'Refunded funds cannot be allocated');
reject(fn()=>advanceCreate($c,$u,array_replace($av,['reference'=>'REF-01'])),'Refund reference cannot be reused as receipt');
ok(cashMovementTotals(cashMovementRows($c,$u,'2019-12'))['net']===3000,'Advance counted in receipt month');
ok(cashMovementTotals(cashMovementRows($c,$u,'2020-01'))['net']===6500,'Cash report subtracts refund in its month');
reject(fn()=>advanceRefundVoid($c2,$u2,$fid,'CI'),'Foreign refund void denied');
advanceRefundVoid($c,$u,$fid,'CI correction');
ok(cashMovementTotals(cashMovementRows($c,$u,'2020-01'))['net']===7500,'Refund correction preserves cash balance');
ok(count(advanceRefundRows($c,$u))===1,'Refund history preserved');
ok(count(businessExport($c,$expenseViewer,'cash_annual','2020-01')[1])===12,'Annual cash export complete');
echo "MySQL v0.16.0 checks passed.\n";

$epochBefore=sessionEpoch($operator);tenantSetRole($c,$u,$operator,'disabled');tenantSetRole($c,$u,$operator,'operator');ok(!sessionEpochValid(['role_epoch'=>$epochBefore],sessionEpoch($operator)),'Reactivation does not revive old session');

require_once __DIR__.'/credit_note_fixture.php';
$creditXml=creditNoteFixture($fixture,'CI-CN-001','CI-INCOMING-001');
$cn=incomingArchive($c,$u,$creditXml);
$detail=query('SELECT * FROM incoming_document_details WHERE archive_id=?',[$cn])->fetch();
ok($detail['document_kind']==='credit_note'&&$detail['type_code']==='381'&&$detail['original_reference']==='CI-INCOMING-001','CreditNote persisted with reference');
ok(incomingDownload($c,$expenseViewer,$cn)===$creditXml,'Original CreditNote bytes preserved');
reject(fn()=>incomingArchive($c,$u,$creditXml),'Duplicate CreditNote rejected');
reject(fn()=>incomingArchive($c,$expenseViewer,$creditXml),'Viewer cannot archive CreditNote');
reject(fn()=>incomingDownload($c2,$u2,$cn),'CreditNote tenant isolation');
incomingReview($c,$u,$cn,'reviewed','CI review');reject(fn()=>incomingReview($c,$u,$cn,'disputed','CI'),'CreditNote review remains immutable');
ok(query('SELECT document_kind FROM incoming_document_details WHERE archive_id=?',[$inid])->fetchColumn()==='invoice','Invoice type persisted');

require_once dirname(__DIR__).'/app/f2_outbox.php';
require_once dirname(__DIR__).'/app/f2_educ_transport.php';
for($i=0;$i<2;$i++)foreach(explode(';',file_get_contents(dirname(__DIR__).'/database/upgrade-0.21.0.sql')) as $sql)if(trim($sql)!=='')$d->exec($sql);
for($i=0;$i<2;$i++)foreach(explode(';',file_get_contents(dirname(__DIR__).'/database/upgrade-0.22.0.sql')) as $sql)if(trim($sql)!=='')$d->exec($sql);
$bp=preparationSnapshot(existingPreparation($c,$inv));
$buyer='';for($digit=0;$digit<10;$digit++)if(oibValid('9876543210'.$digit)){$buyer='9876543210'.$digit;break;}
$bp['buyer']['oib']=$buyer;
$hr=['issue_time'=>'15:10:05','profile'=>'P1','operator_oib'=>'12345678903','operator_name'=>'CI operator','buyer_vat_confirmed'=>true,'seller_scheme'=>'9934','seller_endpoint'=>'12345678903','buyer_scheme'=>'9934','buyer_endpoint'=>$buyer];
$src=str_replace([$bp['number'],'INTERNA PRIPREMA – NIJE IZDANI RAČUN – NE SLATI'],['CI-OUTBOX-001','Samo CI dokument'],ublPreview($bp,$hr));
$f2id=f2StageInvoice($c,$u,$src,'I',$fp,$vk);
$r=f2Candidate($c,$u,$f2id);
ok($r['state']==='blocked'&&$r['source_xml']===$src,'F2 blocked candidate and exact source persisted');
ok(f2StageInvoice($c,$u,$src,'I',$fp,$vk)===$f2id,'F2 stage idempotent');
reject(fn()=>f2StageInvoice($c,$u,str_replace('Samo CI dokument','Promjena CI',$src),'I',$fp,$vk),'F2 changed source same identity rejected');
reject(fn()=>f2Candidate($c2,$u2,$f2id),'F2 tenant isolation');
reject(fn()=>f2StageInvoice($c,$operator,$src,'I',$fp,$vk),'F2 operator cannot stage');
reject(fn()=>f2CancelCandidate($c,$operator,$f2id,'CI'),'F2 operator cannot cancel');
query('UPDATE fiscal_f2_candidates SET request_xml=? WHERE id=?',['corrupt',$f2id]);reject(fn()=>f2Candidate($c,$u,$f2id),'F2 corrupt candidate blocked');
query('UPDATE fiscal_f2_candidates SET request_xml=? WHERE id=?',[$r['request_xml'],$f2id]);
f2CancelCandidate($c,$u,$f2id,'CI cancellation');
ok(f2Candidate($c,$u,$f2id)['state']==='cancelled','F2 cancellation preserves archive');
reject(fn()=>f2StageInvoice($c,$u,$src,'I',$fp,$vk),'F2 cancelled identity cannot silently restage');
ok(incomingDownload($c,$expenseViewer,$legacyId)===$legacyXml,'F2 migration preserves old XML');

$di=f2StageInvoice($c,$u,str_replace('CI-OUTBOX-001','CI-OUTBOX-002',$src),'I',$fp,$vk);
f2Enqueue($c,$u,$di);f2Enqueue($c,$u,$di);
ok((int)query("SELECT COUNT(*) FROM fiscal_f2_delivery_events WHERE candidate_id=? AND event='queued'",[$di])->fetchColumn()===1,'F2 enqueue idempotent');
reject(fn()=>f2Enqueue($c2,$u2,$di),'F2 delivery tenant isolation');
reject(fn()=>f2Claim($c,$operator,$di,1000),'F2 unauthorized claim');
$lease=f2Claim($c,$u,$di,1000);ok($lease['attempt']===1&&f2Claim($c,$u,$di,1001)===null,'F2 exclusive lease');
reject(fn()=>f2PreflightFailure($c,$u,$di,str_repeat('0',64),1002),'F2 wrong token rejected');
f2PreflightFailure($c,$u,$di,$lease['token'],1002);
ok(f2DeliveryStatus($c,$u,$di)['state']==='retry'&&f2Claim($c,$u,$di,1031)===null,'F2 preflight backoff');
$lease=f2Claim($c,$u,$di,1032);
f2BeginNetwork($c,$u,$di,$lease['token'],1033,$lease['sha256']);
ok(f2DeliveryStatus($c,$u,$di)['state']==='review'&&f2Claim($c,$u,$di,9999)===null,'F2 unknown outcome never retransmitted');
reject(fn()=>f2PreflightFailure($c,$u,$di,$lease['token'],1034),'F2 no retry after network starts');
reject(fn()=>f2CancelCandidate($c,$u,$di,'CI'),'F2 cannot cancel unknown outcome');
$di2=f2StageInvoice($c,$u,str_replace('CI-OUTBOX-001','CI-OUTBOX-003',$src),'I',$fp,$vk);
f2Enqueue($c,$u,$di2);$l=f2Claim($c,$u,$di2,1000);
ok(f2Claim($c,$u,$di2,1120)===null&&f2DeliveryStatus($c,$u,$di2)['state']==='review','F2 expired lease moves to review');
$di3=f2StageInvoice($c,$u,str_replace('CI-OUTBOX-001','CI-OUTBOX-004',$src),'I',$fp,$vk);
f2Enqueue($c,$u,$di3);f2CancelCandidate($c,$u,$di3,'CI');
ok(f2DeliveryStatus($c,$u,$di3)['state']==='cancelled','F2 queued cancellation atomic');
$di4=f2StageInvoice($c,$u,str_replace('CI-OUTBOX-001','CI-OUTBOX-005',$src),'I',$fp,$vk);
f2Enqueue($c,$u,$di4);$clock=2000;
for($n=1;$n<=5;$n++){$l=f2Claim($c,$u,$di4,$clock);ok($l['attempt']===$n,'F2 retry attempt '.$n);f2PreflightFailure($c,$u,$di4,$l['token'],$clock+1);$clock+=1000;}
ok(f2DeliveryStatus($c,$u,$di4)['state']==='blocked'&&f2Claim($c,$u,$di4,$clock)===null,'F2 retry limit enforced');
ok(f2EducAction()===''&&str_starts_with(f2EducEnvelope($r['request_xml']),'<soap:Envelope'),'Pinned F2 SOAP action and envelope');
reject(fn()=>F2EducWorker::send($c,$u,$di4,[],$vk),'F2 disabled network configuration rejected');

require_once dirname(__DIR__).'/app/f2_scheduler.php';
for($i=0;$i<2;$i++)foreach(explode(';',file_get_contents(dirname(__DIR__).'/database/upgrade-0.23.0.sql')) as $sql)if(trim($sql)!=='')$d->exec($sql);
$sd=f2StageInvoice($c,$u,str_replace('CI-OUTBOX-001','CI-OUTBOX-006',$src),'I',$fp,$vk);f2Enqueue($c,$u,$sd);
ok(f2SchedulerDue($c,$u,$fp,3000,5)===[$sd],'Scheduler selects only eligible queued candidate');
ok(f2SchedulerDue($c,$u,str_repeat('0',64),3000,5)===[],'Scheduler certificate isolation');
ok(f2SchedulerDue($c2,$u2,$fp,3000,5)===[],'Scheduler tenant isolation');
reject(fn()=>f2SchedulerDue($c,$operator,$fp,3000,5),'Scheduler unauthorized actor denied');
reject(fn()=>f2SchedulerDue($c,$u,$fp,3000,6),'Scheduler bounded batch');
$sl=f2Claim($c,$u,$sd,3000);
ok(f2SchedulerDue($c,$u,$fp,3119,5)===[],'Scheduler excludes active lease');
ok(f2SchedulerDue($c,$u,$fp,3120,5)===[$sd],'Scheduler discovers expired lease');
f2Claim($c,$u,$sd,3120);
ok(f2SchedulerDue($c,$u,$fp,9999,5)===[],'Scheduler never selects review');
reject(fn()=>f2SchedulerRun($c,$u,[],$vk,1),'Scheduler disabled by default');
ok(f2SchedulerHistory($c,$u)===[],'Disabled scheduler creates no run');
reject(fn()=>f2SchedulerHistory($c,$operator),'Scheduler history access enforced');
ok(f2SchedulerLockName($c)!==f2SchedulerLockName($c2),'Scheduler distinct tenant locks');

require_once dirname(__DIR__).'/app/f2_authorization.php';
reject(fn()=>f2AuthorizationQuery($c,$u,[],$vk),'Authorization network requires explicit intermediary approval');
// Izvršni scheduler test bez mrežnog prometa: certifikat odgovora je isključivo CI fixture,
// a fingerprint klijenta ne pripada nijednom kandidatu. Nikada ne šaljemo testne podatke PU.
if(getenv('CI')==='true'){
 $schedKey=openssl_pkey_new(['private_key_type'=>OPENSSL_KEYTYPE_RSA,'private_key_bits'=>2048]);
 $schedCsr=openssl_csr_new(['commonName'=>'fiskalcistest'],$schedKey,['digest_alg'=>'sha256']);
 $schedCert=openssl_csr_sign($schedCsr,null,$schedKey,1,['digest_alg'=>'sha256']);
 openssl_x509_export($schedCert,$schedPem);
 $certFile=tempnam(sys_get_temp_dir(),'f2-scheduler-ci-');
 if($certFile===false)throw new RuntimeException('CI certificate file unavailable');
 file_put_contents($certFile,$schedPem);chmod($certFile,0600);
 $emptyPin=str_repeat('0',64);
 $cfg=['enabled'=>true,'scheduler_enabled'=>true,'environment'=>'EDUC','reviewed_demo_certificate'=>true,'company_id'=>$c,'client_fingerprint'=>$emptyPin,'response_cert'=>$certFile,'response_cert_fingerprint'=>openssl_x509_fingerprint($schedCert,'sha256')];
 $oldEnv=getenv('FAKTIVO_ENABLE_F2_EDUC');
 try{
  putenv('FAKTIVO_ENABLE_F2_EDUC=YES');
  ok(f2SchedulerDue($c,$u,$emptyPin,time(),5)===[],'CI scheduler fixture has no network candidates');
  $dbc=require dirname(__DIR__).'/config.php';
  $second=new PDO($dbc['dsn'],$dbc['user'],$dbc['password'],[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION]);
  $lock=f2SchedulerLockName($c);$q=$second->prepare('SELECT GET_LOCK(?,0)');$q->execute([$lock]);ok((int)$q->fetchColumn()===1,'Separate connection holds scheduler lock');
  try{ok(f2SchedulerRun($c,$u,$cfg,$vk,1)['state']==='busy','Concurrent scheduler skips locked tenant');}
  finally{$q=$second->prepare('SELECT RELEASE_LOCK(?)');$q->execute([$lock]);$q->fetchColumn();$second=null;}
  query("INSERT INTO fiscal_f2_scheduler_runs(company_id,actor_id,state,started_at) VALUES(?,?,'running',?)",[$c,$u,time()-600]);
  $oldRun=(int)$d->lastInsertId();
  $done=f2SchedulerRun($c,$u,$cfg,$vk,1);
  ok($done['state']==='completed'&&$done['selected']===0&&$done['processed']===0,'Actual empty scheduler run completed without network');
  ok(query('SELECT state FROM fiscal_f2_scheduler_runs WHERE id=?',[$oldRun])->fetchColumn()==='interrupted','Interrupted scheduler recovered persistently');
  ok(f2SchedulerHistory($c,$u)[0]['state']==='completed'&&f2SchedulerHistory($c2,$u2)===[],'Scheduler run history persisted and tenant scoped');
 }finally{if($oldEnv===false)putenv('FAKTIVO_ENABLE_F2_EDUC');else putenv('FAKTIVO_ENABLE_F2_EDUC='.$oldEnv);unlink($certFile);}
}
