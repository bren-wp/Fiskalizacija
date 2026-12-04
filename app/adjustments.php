<?php
declare(strict_types=1);
require_once __DIR__.'/business.php';
require_once __DIR__.'/advance_refunds.php';
// Evidencija stvarno primljenog novca i vanjskih odobrenja, ne izdavanje poreznih dokumenata.
function settlementRemaining(int $gross,int $paid,int $credit,int $allocated,int $new=0):int {
 if($new<0||$credit<0||$allocated<0||$paid<0||$gross<1||$credit>$gross||$allocated>$gross-$credit)throw new DomainException('Neispravno stanje potraživanja.');
 return paymentRemaining($gross,$paid,$credit+$allocated+$new);
}
function adjustmentPayload(array $p):array {
 $kind=inputText($p['kind']??'',10);if(!in_array($kind,['credit','advance'],true))throw new DomainException('Neispravna vrsta usklađenja.');
 $date=dateValue($p['date']??'');if($date>date('Y-m-d'))throw new DomainException('Datum ne smije biti u budućnosti.');
 return ['kind'=>$kind,'receivable'=>positiveId($p['receivable']??null),'advance'=>$kind==='advance'?positiveId($p['advance']??null):null,'reference'=>inputText($p['reference']??'',120),'date'=>$date,'amount'=>businessAmount($p['amount']??''),'note'=>inputText($p['note']??'',255)];
}
function advancePayload(array $p):array {
 $method=inputText($p['method']??'',10);if(!in_array($method,['bank','cash','card','other'],true))throw new DomainException('Neispravan način naplate.');$date=dateValue($p['date']??'');if($date>date('Y-m-d'))throw new DomainException('Datum ne smije biti u budućnosti.');
 return [positiveId($p['client']??null),inputText($p['reference']??'',120),$date,businessAmount($p['amount']??''),$method];
}
function advanceCreate(int $c,int $u,array $p):int {
 $v=advancePayload($p);return expenseTransaction($c,$u,'write',function()use($c,$u,$v){
 if(!query('SELECT id FROM clients WHERE company_id=? AND id=?',[$c,$v[0]])->fetchColumn())throw new DomainException('Klijent nije pronađen.');
 if(cashReferenceExists($c,$v[1]))throw new DomainException('Oznaka uplate već postoji.');
 query('INSERT INTO advance_receipts(company_id,client_id,reference,received_date,amount_cents,method,created_by) VALUES(?,?,?,?,?,?,?)',[$c,...$v,$u]);$id=(int)db()->lastInsertId();audit($c,$u,'advance.received',$id);return $id;
 });
}
function adjustmentTotal(int $c,int $rid):int {return (int)query('SELECT COALESCE(SUM(amount_cents),0) FROM receivable_adjustments WHERE company_id=? AND receivable_id=? AND voided_at IS NULL',[$c,$rid])->fetchColumn();}
function adjustmentCreate(int $c,int $u,array $p):int {
 $v=adjustmentPayload($p);return expenseTransaction($c,$u,'settings',function()use($c,$u,$v){
 $r=query('SELECT * FROM external_receivables WHERE company_id=? AND id=? FOR UPDATE',[$c,$v['receivable']])->fetch();if(!$r||$v['date']<$r['issue_date'])throw new DomainException('Račun ili datum nije valjan.');
 if(query('SELECT id FROM receivable_adjustments WHERE company_id=? AND reference=?',[$c,$v['reference']])->fetchColumn()||query('SELECT id FROM external_receivables WHERE company_id=? AND reference=?',[$c,$v['reference']])->fetchColumn())throw new DomainException('Oznaka dokumenta već postoji.');
 $paid=(int)query('SELECT COALESCE(SUM(amount_cents),0) FROM payment_register WHERE company_id=? AND receivable_id=? AND voided_at IS NULL',[$c,$v['receivable']])->fetchColumn();
 settlementRemaining((int)$r['gross_cents'],$paid,adjustmentTotal($c,$v['receivable']),0,$v['amount']);
 if($v['kind']==='advance'){$a=query('SELECT * FROM advance_receipts WHERE company_id=? AND id=? FOR UPDATE',[$c,$v['advance']])->fetch();if(!$a||(int)$a['client_id']!==(int)$r['client_id']||$v['date']<$a['received_date'])throw new DomainException('Predujam ne pripada klijentu ili datum nije valjan.');$used=(int)query('SELECT COALESCE(SUM(amount_cents),0) FROM receivable_adjustments WHERE company_id=? AND advance_id=? AND voided_at IS NULL',[$c,$v['advance']])->fetchColumn();advanceAvailable((int)$a['amount_cents'],$used,advanceRefunded($c,$v['advance']),$v['amount']);}
 query('INSERT INTO receivable_adjustments(company_id,receivable_id,kind,advance_id,reference,effective_date,amount_cents,note,created_by) VALUES(?,?,?,?,?,?,?,?,?)',[$c,$v['receivable'],$v['kind'],$v['advance'],$v['reference'],$v['date'],$v['amount'],$v['note'],$u]);$id=(int)db()->lastInsertId();audit($c,$u,'settlement.created',$id);return $id;
 });
}
function adjustmentVoid(int $c,int $u,int $id,string $reason):void {
 $reason=inputText($reason,255);expenseTransaction($c,$u,'settings',function()use($c,$u,$id,$reason){if(query('UPDATE receivable_adjustments SET voided_at=CURRENT_TIMESTAMP,voided_by=?,void_reason=? WHERE company_id=? AND id=? AND voided_at IS NULL',[$u,$reason,$c,$id])->rowCount()!==1)throw new DomainException('Aktivno usklađenje nije pronađeno.');audit($c,$u,'settlement.voided',$id);});
}
function advanceRows(int $c,int $u):array {requireCompanyPermission($c,$u,'read');return query('SELECT a.*,cl.name AS client_name,COALESCE((SELECT SUM(x.amount_cents) FROM receivable_adjustments x WHERE x.company_id=a.company_id AND x.advance_id=a.id AND x.voided_at IS NULL),0) AS allocated,COALESCE((SELECT SUM(f.amount_cents) FROM advance_refunds f WHERE f.company_id=a.company_id AND f.advance_id=a.id AND f.voided_at IS NULL),0) AS refunded FROM advance_receipts a JOIN clients cl ON cl.company_id=a.company_id AND cl.id=a.client_id WHERE a.company_id=? ORDER BY a.id DESC LIMIT 200',[$c])->fetchAll();}
function adjustmentRows(int $c,int $u):array {requireCompanyPermission($c,$u,'read');return query('SELECT a.*,r.reference AS invoice_reference FROM receivable_adjustments a JOIN external_receivables r ON r.company_id=a.company_id AND r.id=a.receivable_id WHERE a.company_id=? ORDER BY a.id DESC LIMIT 200',[$c])->fetchAll();}
