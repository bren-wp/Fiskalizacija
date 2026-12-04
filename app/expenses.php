<?php
declare(strict_types=1);
require_once __DIR__.'/access.php';
// Evidencija zaprimljenih dokumenata, ne porezna knjiga niti računovodstveno knjiženje.
function expensePayload(array $p):array {
 $supplier=filter_var($p['supplier']??null,FILTER_VALIDATE_INT,['options'=>['min_range'=>1]]);
 if($supplier===false)throw new DomainException('Odaberite dobavljača.');
 $net=decimal(inputText($p['net']??'',30),2,10000000000);
 $tax=decimal(inputText($p['tax']??'',30),2,10000000000);
 $gross=decimal(inputText($p['gross']??'',30),2,20000000000);
 if($gross<=0||$net+$tax!==$gross)throw new DomainException('Osnovica i PDV moraju odgovarati ukupnom iznosu dokumenta.');
 return ['supplier'=>$supplier,'reference'=>inputText($p['reference']??'',120),'date'=>dateValue($p['date']??''),'description'=>inputText($p['description']??'',500),'net'=>$net,'tax'=>$tax,'gross'=>$gross];
}
function expensePeriod(string $month):array {
 if(!preg_match('/^\d{4}-\d{2}$/D',$month))throw new DomainException('Neispravan mjesec.');
 $from=dateValue($month.'-01');$until=(new DateTimeImmutable($from))->modify('+1 month')->format('Y-m-d');return [$from,$until];
}
function expenseTransaction(int $company,int $actor,string $permission,callable $fn):mixed {
 $d=db();$d->beginTransaction();try{if(!query('SELECT id FROM companies WHERE id=? FOR UPDATE',[$company])->fetchColumn())throw new DomainException('Poslovni subjekt nije pronađen.');requireCompanyPermission($company,$actor,$permission);$result=$fn();$d->commit();return $result;}catch(Throwable $e){if($d->inTransaction())$d->rollBack();throw $e;}
}
function supplierCreate(int $company,int $actor,array $p):int {
 $name=inputText($p['name']??'',255);$oib=inputText($p['oib']??'',11,false);if($oib!==''&&!oibValid($oib))throw new DomainException('OIB nije valjan.');
 return expenseTransaction($company,$actor,'write',function()use($company,$actor,$name,$oib){if($oib!==''&&query('SELECT id FROM suppliers WHERE company_id=? AND oib=?',[$company,$oib])->fetchColumn())throw new DomainException('Dobavljač s tim OIB-om već postoji.');query('INSERT INTO suppliers(company_id,name,oib) VALUES(?,?,?)',[$company,$name,$oib?:null]);$id=(int)db()->lastInsertId();audit($company,$actor,'supplier.created',$id);return $id;});
}
function expenseCreate(int $company,int $actor,array $p):int {
 $v=expensePayload($p);return expenseTransaction($company,$actor,'write',function()use($company,$actor,$v){
 if(!query('SELECT id FROM suppliers WHERE company_id=? AND id=?',[$company,$v['supplier']])->fetchColumn())throw new DomainException('Dobavljač nije pronađen.');
 if(query('SELECT id FROM expense_register WHERE company_id=? AND supplier_id=? AND reference=?',[$company,$v['supplier'],$v['reference']])->fetchColumn())throw new DomainException('Dokument s tim brojem već je evidentiran.');
 query('INSERT INTO expense_register(company_id,supplier_id,reference,document_date,description,net_cents,tax_cents,gross_cents,created_by) VALUES(?,?,?,?,?,?,?,?,?)',[$company,$v['supplier'],$v['reference'],$v['date'],$v['description'],$v['net'],$v['tax'],$v['gross'],$actor]);$id=(int)db()->lastInsertId();audit($company,$actor,'expense.created',$id);return $id;});
}
function expenseVoid(int $company,int $actor,int $id,string $reason):void {
 $reason=inputText($reason,255);expenseTransaction($company,$actor,'settings',function()use($company,$actor,$id,$reason){$r=query('UPDATE expense_register SET voided_at=CURRENT_TIMESTAMP,voided_by=?,void_reason=? WHERE company_id=? AND id=? AND voided_at IS NULL',[$actor,$reason,$company,$id]);if($r->rowCount()!==1)throw new DomainException('Aktivni zapis nije pronađen.');audit($company,$actor,'expense.voided',$id);});
}
function expenseMonthly(int $company,int $actor,string $month):array {
 requireCompanyPermission($company,$actor,'read');[$from,$until]=expensePeriod($month);$params=[$company,$from,$until];
 $totals=query('SELECT COUNT(*) AS n,COALESCE(SUM(net_cents),0) AS net,COALESCE(SUM(tax_cents),0) AS tax,COALESCE(SUM(gross_cents),0) AS gross FROM expense_register WHERE company_id=? AND document_date>=? AND document_date<? AND voided_at IS NULL',$params)->fetch();
 $rows=query('SELECT e.*,s.name AS supplier_name FROM expense_register e JOIN suppliers s ON s.company_id=e.company_id AND s.id=e.supplier_id WHERE e.company_id=? AND e.document_date>=? AND e.document_date<? ORDER BY e.document_date DESC,e.id DESC LIMIT 200',$params)->fetchAll();return ['totals'=>$totals,'rows'=>$rows];
}

function platformExpenseCounters(int $user):array {
 if(!isPlatformAdmin($user))throw new DomainException('Pristup nije dopušten.');
 return ['suppliers'=>(int)query('SELECT COUNT(*) FROM suppliers')->fetchColumn(),'active'=>(int)query('SELECT COUNT(*) FROM expense_register WHERE voided_at IS NULL')->fetchColumn(),'voided'=>(int)query('SELECT COUNT(*) FROM expense_register WHERE voided_at IS NOT NULL')->fetchColumn()];
}
