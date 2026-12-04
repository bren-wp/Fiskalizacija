<?php
declare(strict_types=1);
require_once __DIR__.'/kpd_catalog.php';
function kpdImport(string $csv,string $sha,string $effective,string $source):int {
 $effective=dateValue($effective);$source=inputText($source,255);$catalog=kpdCatalog($csv,$sha);
 $d=db();$d->beginTransaction();try{
 query('INSERT INTO kpd_releases(effective_from,source_sha256,source_label) VALUES(?,?,?)',[$effective,$sha,$source]);$id=(int)$d->lastInsertId();
 foreach($catalog as $code=>$rows)foreach($rows as $r)query('INSERT INTO kpd_entries(release_id,code,valid_from,valid_to,name) VALUES(?,?,?,?,?)',[$id,$code,$r['from'],$r['to'],$r['name']]);
 $d->commit();return $id;
 }catch(Throwable $e){if($d->inTransaction())$d->rollBack();throw $e;}
}
function kpdLookup(string $code,string $date):?array {
 if(!preg_match('/^\d{2}\.\d{2}\.\d{2}$/D',$code))throw new DomainException('Neispravna KPD oznaka.');$date=dateValue($date);
 $row=query('SELECT e.code,e.name,e.valid_from,e.valid_to,r.effective_from,r.source_sha256,r.source_label FROM kpd_entries e JOIN kpd_releases r ON r.id=e.release_id WHERE r.id=(SELECT id FROM kpd_releases WHERE effective_from<=? ORDER BY effective_from DESC LIMIT 1) AND e.code=? AND e.valid_from<=? AND (e.valid_to IS NULL OR e.valid_to>=?)',[$date,$code,$date,$date])->fetch();return $row?:null;
}
// Search only the most recent catalog valid on the requested date.
function kpdSearch(string $term,string $date):array {
 $date=dateValue($date);$term=inputText($term,120);$needle='%'.strtr($term,['!'=>'!!','%'=>'!%','_'=>'!_']).'%';
 return query("SELECT e.code,e.name,r.effective_from,r.source_label FROM kpd_entries e JOIN kpd_releases r ON r.id=e.release_id WHERE r.id=(SELECT id FROM kpd_releases WHERE effective_from<=? ORDER BY effective_from DESC LIMIT 1) AND e.valid_from<=? AND (e.valid_to IS NULL OR e.valid_to>=?) AND (e.code LIKE ? ESCAPE '!' OR e.name LIKE ? ESCAPE '!') ORDER BY e.code LIMIT 100",[$date,$date,$date,$needle,$needle])->fetchAll();
}
