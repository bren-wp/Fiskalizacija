<?php
declare(strict_types=1);
require_once __DIR__.'/access.php';
require_once __DIR__.'/tax_summary.php';
require_once __DIR__.'/kpd_bundled.php';
// Priprema je interna, nije izdani račun. Brojač nije zakonski broj računa.
function assertCompanyActor(int $company,int $user):void {
 requireCompanyPermission($company,$user,'write');
}
function preparationNumber(int $year,int $n):string {
 if($year<2000||$year>9999||$n<1)throw new DomainException('Neispravan interni broj.');
 return 'PR-'.$year.'-'.str_pad((string)$n,6,'0',STR_PAD_LEFT);
}
function invoicePayload(array $draft):array {
 if($draft['kind']!=='invoice')throw new DomainException('Dokument nije nacrt računa.');
 $p=quotePayload(array_replace($draft,['kind'=>'quote']));
 foreach(['seller','buyer'] as $side){$party=$p[$side];if(!oibValid($party['oib']??'')||trim($party['name']??'')===''||trim($party['address']??'')===''||trim($party['city']??'')==='')throw new DomainException('Za B2B pripremu unesite potpune podatke i OIB obiju strana.');}
 if(!$p['seller']['vat_payer'])throw new DomainException('Ova priprema podržava samo standardne oporezive B2B stavke.');
 if(!ibanValid($p['seller']['iban']??''))throw new DomainException('Potreban je valjan hrvatski IBAN izdavatelja.');
 foreach($p['lines'] as $l){if(!preg_match('/^\d{2}\.\d{2}\.\d{2}$/D',$l['kpd']??''))throw new DomainException('Unesite KPD oznaku svake stavke.');if(!bundledKpdAvailable($p['issue_date'])||kpdAt(bundledKpdCatalog(),$l['kpd'],$p['issue_date'])===null)throw new DomainException('KPD oznaka nije potvrđena u priloženom katalogu za datum interne pripreme.');}
 $summary=standardTaxSummary($p['lines']);if($summary['totals']!==$p['totals'])throw new DomainException('Neusklađeni porezni zbrojevi.');$p['vat_groups']=$summary['groups'];$p['purpose']='internal_preparation';return $p;
}
function existingPreparation(int $company,int $draft):?array {
 return query('SELECT * FROM invoice_preparations WHERE company_id=? AND source_draft_id=?',[$company,$draft])->fetch()?:null;
}
function prepareInvoice(int $company,int $user,int $id):int {
 assertCompanyActor($company,$user);$d=db();$d->beginTransaction();try{
 query('SELECT id FROM companies WHERE id=? FOR UPDATE',[$company]);assertCompanyActor($company,$user);
 $r=query('SELECT * FROM drafts WHERE company_id=? AND id=? FOR UPDATE',[$company,$id])->fetch();if(!$r)throw new DomainException('Dokument nije pronađen.');
 $existing=existingPreparation($company,$id);if($existing){$d->commit();return (int)$existing['id'];}
 if(existingQuote($company,$id))throw new DomainException('Ponuda je već izdana.');
 $p=invoicePayload($r);$year=(int)substr($p['issue_date'],0,4);
 query('INSERT INTO invoice_preparation_sequences(company_id,document_year,last_number) VALUES(?,?,0) ON DUPLICATE KEY UPDATE last_number=last_number',[$company,$year]);
 $n=(int)query('SELECT last_number FROM invoice_preparation_sequences WHERE company_id=? AND document_year=? FOR UPDATE',[$company,$year])->fetchColumn()+1;
 $p['number']=preparationNumber($year,$n);$json=json_encode($p,JSON_THROW_ON_ERROR|JSON_UNESCAPED_UNICODE);
 query('UPDATE invoice_preparation_sequences SET last_number=? WHERE company_id=? AND document_year=?',[$n,$company,$year]);
 query('INSERT INTO invoice_preparations(company_id,source_draft_id,document_year,sequence_number,number,snapshot,snapshot_sha256) VALUES(?,?,?,?,?,?,?)',[$company,$id,$year,$n,$p['number'],$json,hash('sha256',$json)]);
 $new=(int)$d->lastInsertId();audit($company,$user,'invoice.prepared',$new);$d->commit();return $new;
 }catch(Throwable $x){if($d->inTransaction())$d->rollBack();throw $x;}
}
function preparationSnapshot(array $row):array {
 $p=quoteSnapshot($row);if(($p['purpose']??null)!=='internal_preparation'||!hash_equals($row['number'],$p['number']))throw new RuntimeException('Neispravna arhiva pripreme.');return $p;
}
