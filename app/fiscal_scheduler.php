<?php
declare(strict_types=1);
require_once __DIR__.'/cis_educ_transport.php';
function schedulerLimit(string $value):int {
 if(!preg_match('/^[1-9][0-9]?$/D',$value)||(int)$value>20)throw new DomainException('Dopušteno je 1–20 zahtjeva po pokretanju.');return (int)$value;
}
function schedulerDue(int $company,int $actor,int $now,int $limit):array {
 requireCompanyPermission($company,$actor,'fiscal');if($limit<1||$limit>20)throw new DomainException('Neispravan limit.');
 return array_map('intval',query("SELECT q.outbox_id FROM fiscal_demo_delivery q JOIN fiscal_demo_outbox o ON o.id=q.outbox_id WHERE o.company_id=? AND ((q.state IN ('queued','retry') AND q.next_attempt<=? AND q.attempts<5) OR (q.state='leased' AND q.lease_until<=?)) ORDER BY q.next_attempt,q.outbox_id LIMIT ".$limit,[$company,$now,$now])->fetchAll(PDO::FETCH_COLUMN));
}
function schedulerPreflight(array $c):void {
 if(($c['enabled']??false)!==true||getenv('FAKTIVO_ENABLE_EDUC')!=='YES')throw new LogicException('EDUC je isključen.');
 foreach(['pdo_mysql','dom','curl','openssl','sodium'] as $ext)if(!extension_loaded($ext))throw new LogicException('Nedostaje obvezna PHP ekstenzija.');
 vaultKey(getenv('FAKTIVO_VAULT_KEY')?:'');
 educSoapAction(educPinnedFile($c['wsdl'],$c['wsdl_sha256']));educPinnedFile($c['schema'],$c['schema_sha256']);cisPinnedSchemas($c['schema']);$pem=educPinnedFile($c['response_cert'],$c['response_cert_file_sha256']);
 $cert=openssl_x509_read($pem);if(!$cert||!hash_equals($c['response_cert_fingerprint'],openssl_x509_fingerprint($cert,'sha256')))throw new DomainException('Certifikat odgovora nije potvrđen.');
}
