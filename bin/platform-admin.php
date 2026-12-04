<?php
declare(strict_types=1);
if(PHP_SAPI!=='cli')exit(1);
require dirname(__DIR__).'/app/access.php';
try {
 if($argc!==4||!in_array($argv[1],['grant','revoke'],true)||!preg_match('/^[1-9][0-9]{0,17}$/D',$argv[2])||$argv[3]!=='CONFIRM-LOCAL-ADMIN')throw new DomainException('Uporaba: grant|revoke USER_ID CONFIRM-LOCAL-ADMIN');
 $id=(int)$argv[2];$enabled=$argv[1]==='grant'?1:0;$d=db();$d->beginTransaction();
 if(!query('SELECT u.id FROM users u JOIN user_roles r ON r.user_id=u.id WHERE u.id=? FOR UPDATE',[$id])->fetchColumn())throw new DomainException('Korisnik nije pronađen.');
 if($enabled&&!query("SELECT 1 FROM user_roles WHERE user_id=? AND role='owner'",[$id])->fetchColumn())throw new DomainException('Administracija zahtijeva vlasnički račun.');
 if($enabled&&!query('SELECT 1 FROM user_mfa WHERE user_id=? AND enabled=1',[$id])->fetchColumn())throw new DomainException('Prvo aktivirajte MFA.');
 query('INSERT INTO platform_admins(user_id,enabled) VALUES(?,?) ON DUPLICATE KEY UPDATE enabled=?',[$id,$enabled,$enabled]);query('INSERT INTO platform_access_events(user_id,event) VALUES(?,?)',[$id,$enabled?'local.grant':'local.revoke']);$d->commit();echo "Promjena spremljena.\n";
}catch(Throwable $e){if(isset($d)&&$d->inTransaction())$d->rollBack();fwrite(STDERR,"Promjena nije izvršena.\n");exit(1);}
