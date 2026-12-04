<?php
declare(strict_types=1);
require_once __DIR__.'/invoices.php';
function ibanValid(string $iban): bool {
 if(!preg_match('/^HR[0-9]{19}$/D',$iban))return false;
 $s=substr($iban,4).substr($iban,0,4);$r=0;
 foreach(str_split($s) as $ch)foreach(str_split(ctype_digit($ch)?$ch:(string)(ord($ch)-55)) as $digit)$r=($r*10+(int)$digit)%97;
 return $r===1;
}
function quoteNumber(int $year,int $n): string {
 if($year<2000||$year>9999||$n<1)throw new DomainException('Neispravan broj ponude.');
 return 'P-'.$year.'-'.str_pad((string)$n,6,'0',STR_PAD_LEFT);
}
function quotePayload(array $draft): array {
 if($draft['kind']!=='quote')throw new DomainException('Ova radnja dostupna je samo za ponude.');
 $s=json_decode($draft['snapshot'],true,512,JSON_THROW_ON_ERROR);
 if(!oibValid($s['seller']['oib']??'')||trim($s['seller']['address']??'')===''||trim($s['seller']['city']??'')==='')throw new DomainException('Prije izdavanja ponude unesite potpune poslovne podatke i ponovno spremite nacrt.');
 if(($s['seller']['iban']??'')!==''&&!ibanValid($s['seller']['iban']))throw new DomainException('IBAN izdavatelja nije valjan.');
 $t=['net'=>0,'tax'=>0,'gross'=>0];
 foreach($s['lines'] as $l){$a=lineTotal($l['qty'],$l['price'],$l['vat']);foreach($t as $k=>$v){if($a[$k]!==$l[$k])throw new DomainException('Neusklađena stavka.');$t[$k]+=$a[$k];}if(!$s['seller']['vat_payer']&&$l['vat']!==0)throw new DomainException('Neusklađen PDV.');}
 if(!$s['lines']||$t!==['net'=>(int)$draft['net_cents'],'tax'=>(int)$draft['tax_cents'],'gross'=>(int)$draft['gross_cents']])throw new DomainException('Neusklađeni ukupni iznosi.');
 $issue=dateValue($draft['issue_date']);$due=dateValue($draft['due_date']);if($due<$issue)throw new DomainException('Neispravan rok ponude.');
 return ['seller'=>$s['seller'],'buyer'=>$s['buyer'],'lines'=>$s['lines'],'totals'=>$t,'issue_date'=>$issue,'due_date'=>$due,'currency'=>'EUR'];
}
function existingQuote(int $company,int $draft): ?array {
 return query('SELECT * FROM issued_quotes WHERE company_id=? AND source_draft_id=?',[$company,$draft])->fetch()?:null;
}
function lockEditableDraft(int $company,int $draft): array {
 $row=query('SELECT * FROM drafts WHERE company_id=? AND id=? FOR UPDATE',[$company,$draft])->fetch();
 if(!$row)throw new DomainException('Dokument nije pronađen.');
 if(existingQuote($company,$draft)||existingPreparation($company,$draft))throw new DomainException('Zaključani dokument ne može se mijenjati ili brisati.');
 return $row;
}
function issueQuote(int $company,int $user,int $id): int {
 assertCompanyActor($company,$user);$d=db();$d->beginTransaction();try{
 // Zajednički redoslijed zaključavanja: subjekt, nacrt, brojač.
 query('SELECT id FROM companies WHERE id=? FOR UPDATE',[$company]);assertCompanyActor($company,$user);
 $r=query('SELECT * FROM drafts WHERE company_id=? AND id=? FOR UPDATE',[$company,$id])->fetch();if(!$r)throw new DomainException('Dokument nije pronađen.');
 $existing=existingQuote($company,$id);if($existing){$d->commit();return (int)$existing['id'];}
 if(existingPreparation($company,$id))throw new DomainException('Dokument je zaključan.');$payload=quotePayload($r);$year=(int)substr($payload['issue_date'],0,4);
 query('INSERT INTO quote_sequences(company_id,document_year,last_number) VALUES(?,?,0) ON DUPLICATE KEY UPDATE last_number=last_number',[$company,$year]);
 $n=(int)query('SELECT last_number FROM quote_sequences WHERE company_id=? AND document_year=? FOR UPDATE',[$company,$year])->fetchColumn()+1;
 $number=quoteNumber($year,$n);$payload['number']=$number;
 $json=json_encode($payload,JSON_THROW_ON_ERROR|JSON_UNESCAPED_UNICODE);
 query('UPDATE quote_sequences SET last_number=? WHERE company_id=? AND document_year=?',[$n,$company,$year]);
 query('INSERT INTO issued_quotes(company_id,source_draft_id,document_year,sequence_number,number,snapshot,snapshot_sha256) VALUES(?,?,?,?,?,?,?)',[$company,$id,$year,$n,$number,$json,hash('sha256',$json)]);
 $qid=(int)$d->lastInsertId();audit($company,$user,'quote.issued',$qid);$d->commit();return $qid;
 }catch(Throwable $x){if($d->inTransaction())$d->rollBack();throw $x;}
}
function quoteSnapshot(array $row): array {
 if(!hash_equals($row['snapshot_sha256'],hash('sha256',$row['snapshot'])))throw new RuntimeException('Oštećen zapis ponude.');
 return json_decode($row['snapshot'],true,512,JSON_THROW_ON_ERROR);
}
