<?php
declare(strict_types=1);
// Evidentira stvarno izvršeni povrat neraspoređenog predujma, ne izvršava bankovnu transakciju.
function advanceAvailable(int $received,int $allocated,int $refunded,int $new=0):int {
 if($received<=0||$allocated<0||$refunded<0||$new<0||$allocated>$received||$refunded>$received-$allocated||$new>$received-$allocated-$refunded)throw new DomainException('Iznos premašuje raspoloživi predujam.');
 return $received-$allocated-$refunded-$new;
}
function advanceRefunded(int $c,int $id):int {
 return (int)query('SELECT COALESCE(SUM(amount_cents),0) FROM advance_refunds WHERE company_id=? AND advance_id=? AND voided_at IS NULL',[$c,$id])->fetchColumn();
}
function cashReferenceExists(int $c,string $reference):bool {
 foreach(['advance_receipts','payment_register','advance_refunds'] as $table){if(query('SELECT id FROM '.$table.' WHERE company_id=? AND reference=?',[$c,$reference])->fetchColumn())return true;}
 return false;
}
function advanceRefundPayload(array $p):array {
 $date=dateValue($p['date']??'');if($date>date('Y-m-d'))throw new DomainException('Datum povrata ne smije biti u budućnosti.');
 $method=inputText($p['method']??'',10);if(!in_array($method,['bank','cash','card','other'],true))throw new DomainException('Neispravan način povrata.');
 return ['advance'=>positiveId($p['advance']??null),'reference'=>inputText($p['reference']??'',120),'date'=>$date,'amount'=>businessAmount($p['amount']??''),'method'=>$method,'note'=>inputText($p['note']??'',255)];
}
function advanceRefundCreate(int $c,int $u,array $p):int {
 $v=advanceRefundPayload($p);return expenseTransaction($c,$u,'settings',function()use($c,$u,$v){
  $a=query('SELECT * FROM advance_receipts WHERE company_id=? AND id=? FOR UPDATE',[$c,$v['advance']])->fetch();
  if(!$a||$v['date']<$a['received_date'])throw new DomainException('Predujam ili datum povrata nije valjan.');
  if(cashReferenceExists($c,$v['reference']))throw new DomainException('Oznaka novčanog prometa već postoji.');
  $allocated=(int)query('SELECT COALESCE(SUM(amount_cents),0) FROM receivable_adjustments WHERE company_id=? AND advance_id=? AND voided_at IS NULL',[$c,$v['advance']])->fetchColumn();
  advanceAvailable((int)$a['amount_cents'],$allocated,advanceRefunded($c,$v['advance']),$v['amount']);
  query('INSERT INTO advance_refunds(company_id,advance_id,reference,refunded_date,amount_cents,method,note,created_by) VALUES(?,?,?,?,?,?,?,?)',[$c,$v['advance'],$v['reference'],$v['date'],$v['amount'],$v['method'],$v['note'],$u]);
  $id=(int)db()->lastInsertId();audit($c,$u,'advance.refunded',$id);return $id;
 });
}
function advanceRefundVoid(int $c,int $u,int $id,string $reason):void {
 $reason=inputText($reason,255);expenseTransaction($c,$u,'settings',function()use($c,$u,$id,$reason){
 if(query('UPDATE advance_refunds SET voided_at=CURRENT_TIMESTAMP,voided_by=?,void_reason=? WHERE company_id=? AND id=? AND voided_at IS NULL',[$u,$reason,$c,$id])->rowCount()!==1)throw new DomainException('Aktivni povrat nije pronađen.');audit($c,$u,'advance.refund_voided',$id);
 });
}
function advanceRefundRows(int $c,int $u):array {
 requireCompanyPermission($c,$u,'read');return query('SELECT f.*,a.reference AS advance_reference FROM advance_refunds f JOIN advance_receipts a ON a.company_id=f.company_id AND a.id=f.advance_id WHERE f.company_id=? ORDER BY f.refunded_date DESC,f.id DESC LIMIT 200',[$c])->fetchAll();
}
// Ujedinjeni radni pregled novčanih tokova: raspodjele predujmova i odobrenja nisu primitci.
function cashMovementRows(int $c,int $u,string $month):array {
 requireCompanyPermission($c,$u,'read');[$from,$to]=expensePeriod($month);$p=[$c,$from,$to];
 return query("SELECT paid_date AS movement_date,reference,method,amount_cents,voided_at,'payment' AS kind FROM payment_register WHERE company_id=? AND paid_date>=? AND paid_date<? UNION ALL SELECT received_date,reference,method,amount_cents,NULL,'advance' FROM advance_receipts WHERE company_id=? AND received_date>=? AND received_date<? UNION ALL SELECT refunded_date,reference,method,amount_cents,voided_at,'refund' FROM advance_refunds WHERE company_id=? AND refunded_date>=? AND refunded_date<? ORDER BY movement_date,kind,reference",[...$p,...$p,...$p])->fetchAll();
}
function cashMovementTotals(array $rows):array {
 $tot=['payment'=>0,'advance'=>0,'refund'=>0,'net'=>0];foreach($rows as $r){if($r['voided_at']!==null)continue;$kind=$r['kind'];$n=filter_var($r['amount_cents'],FILTER_VALIDATE_INT,['options'=>['min_range'=>1]]);if(!in_array($kind,['payment','advance','refund'],true)||$n===false||$n>PHP_INT_MAX-$tot[$kind])throw new DomainException('Neispravan novčani promet.');$tot[$kind]+=$n;}
 if($tot['payment']>PHP_INT_MAX-$tot['advance'])throw new DomainException('Preveliki zbroj primitaka.');$tot['net']=$tot['payment']+$tot['advance']-$tot['refund'];return $tot;
}
