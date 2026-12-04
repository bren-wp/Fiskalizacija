<?php
declare(strict_types=1);
require_once __DIR__.'/documents.php';require_once __DIR__.'/cis_schemas.php';require_once __DIR__.'/cis_sign.php';require_once __DIR__.'/certificate_vault.php';
// Zaključavanje subjekta koristi isti redoslijed kao promjene korisničkih uloga.
function fiscalLockActor(int $company,int $actor):void {
 if(!db()->inTransaction())throw new LogicException('Potrebna je aktivna transakcija.');
 if(!query('SELECT id FROM companies WHERE id=? FOR UPDATE',[$company])->fetchColumn())throw new DomainException('Pristup nije dopušten.');
 requireCompanyPermission($company,$actor,'fiscal');
}
function demoImport(int $company,int $actor,string $p12,string $password,string $key):string {
 requireCompanyPermission($company,$actor,'fiscal');$c=demoCertificate($p12,$password);$f=$c['fingerprint'];$sealed=vaultSeal(json_encode(['cert'=>$c['cert'],'private'=>$c['private']],JSON_THROW_ON_ERROR),$key,$company,$f);
 $d=db();$d->beginTransaction();try{fiscalLockActor($company,$actor);query('INSERT INTO fiscal_demo_certificates(company_id,fingerprint,expires_at,sealed) VALUES(?,?,?,?)',[$company,$f,$c['expires'],$sealed]);audit($company,$actor,'fiscal.demo_certificate_imported');$d->commit();return $f;}catch(Throwable $x){if($d->inTransaction())$d->rollBack();throw $x;}
}
function demoQueue(int $company,int $actor,int $draft,string $fingerprint,string $operator,string $space,string $device,string $payment,string $key,string $schema):int {
 requireCompanyPermission($company,$actor,'fiscal');cisNumber('1',$space,$device);$d=db();$d->beginTransaction();try{
 fiscalLockActor($company,$actor);
 $old=query('SELECT id FROM fiscal_demo_outbox WHERE company_id=? AND source_draft_id=?',[$company,$draft])->fetchColumn();if($old){$d->commit();return (int)$old;}
 $p=existingPreparation($company,$draft);if(!$p)throw new DomainException('Nedostaje interna priprema.');$payload=preparationSnapshot($p);
 $c=query('SELECT * FROM fiscal_demo_certificates WHERE company_id=? AND fingerprint=?',[$company,$fingerprint])->fetch();if(!$c||$c['expires_at']<=time())throw new DomainException('DEMO certifikat nije dostupan.');
 $bundle=json_decode(vaultOpen($c['sealed'],$key,$company,$fingerprint),true,512,JSON_THROW_ON_ERROR);$private=openssl_pkey_get_private($bundle['private']);if(!$private||!hash_equals($fingerprint,openssl_x509_fingerprint($bundle['cert'],'sha256')))throw new DomainException('Neispravan certifikat.');
 $date=new DateTimeImmutable('now',new DateTimeZone('Europe/Zagreb'));$year=(int)$date->format('Y');$stamp=$date->format('d.m.Y H:i:s');
 query('INSERT INTO fiscal_demo_sequences(company_id,document_year,space_code,device_code,last_number) VALUES(?,?,?,?,0) ON DUPLICATE KEY UPDATE last_number=last_number',[$company,$year,$space,$device]);
 $n=(int)query('SELECT last_number FROM fiscal_demo_sequences WHERE company_id=? AND document_year=? AND space_code=? AND device_code=? FOR UPDATE',[$company,$year,$space,$device])->fetchColumn()+1;
 $r=cisRequest($payload,$payload['seller']['oib'],$operator,$stamp,(string)$n,$space,$device,$payment,cisUuid(),$stamp,$private);
 $signed=signCisRequest($r['xml'],$bundle['private'],$bundle['cert']);if(!validateCisXml($signed,$schema))throw new DomainException('CIS XSD provjera nije prošla.');
 query('UPDATE fiscal_demo_sequences SET last_number=? WHERE company_id=? AND document_year=? AND space_code=? AND device_code=?',[$n,$company,$year,$space,$device]);
 query('INSERT INTO fiscal_demo_outbox(company_id,source_draft_id,document_year,number,message_id,certificate_fingerprint,zki,request_xml,request_sha256) VALUES(?,?,?,?,?,?,?,?,?)',[$company,$draft,$year,$r['number'],$r['message_id'],$fingerprint,$r['zki'],$signed,hash('sha256',$signed)]);
 $id=(int)$d->lastInsertId();audit($company,$actor,'fiscal.demo_staged',$id);$d->commit();return $id;
 }catch(Throwable $x){if($d->inTransaction())$d->rollBack();throw $x;}
}
function demoOutboxXml(int $company,int $actor,int $id):string {requireCompanyPermission($company,$actor,'fiscal');$r=query('SELECT request_xml,request_sha256 FROM fiscal_demo_outbox WHERE company_id=? AND id=?',[$company,$id])->fetch();if(!$r||!hash_equals($r['request_sha256'],hash('sha256',$r['request_xml'])))throw new DomainException('Zahtjev nije dostupan ili mu je narušen integritet.');return $r['request_xml'];}
