<?php
declare(strict_types=1);
require_once __DIR__.'/core.php';
function roleAllows(string $role,string $permission):bool {
 return in_array($permission,match($role){
  'owner'=>['read','write','settings','fiscal','manage_users'],
  'operator'=>['read','write'], 'viewer'=>['read'], default=>[]},true);
}
function companyRole(int $company,int $user):string {
 $role=query('SELECT r.role FROM users u JOIN user_roles r ON r.user_id=u.id WHERE u.company_id=? AND u.id=?',[$company,$user])->fetchColumn();
 return is_string($role)?$role:'disabled';
}
function requireCompanyPermission(int $company,int $user,string $permission):void {
 if(!roleAllows(companyRole($company,$user),$permission))throw new DomainException('Pristup nije dopušten.');
}
function isPlatformAdmin(int $user):bool {
 return (bool)query("SELECT 1 FROM platform_admins a JOIN user_roles r ON r.user_id=a.user_id JOIN user_mfa m ON m.user_id=a.user_id WHERE a.user_id=? AND a.enabled=1 AND r.role='owner' AND m.enabled=1",[$user])->fetchColumn();
}
function platformOverview(int $user):array {
 if(!isPlatformAdmin($user))throw new DomainException('Pristup nije dopušten.');
 query('INSERT INTO platform_access_events(user_id,event) VALUES(?,?)',[$user,'overview.viewed']);
 return ['companies'=>(int)query('SELECT COUNT(*) FROM companies')->fetchColumn(),'users'=>(int)query('SELECT COUNT(*) FROM users')->fetchColumn(),'mfa'=>(int)query('SELECT COUNT(*) FROM user_mfa WHERE enabled=1')->fetchColumn(),'review'=>(int)query("SELECT COUNT(*) FROM fiscal_demo_delivery WHERE state='review'")->fetchColumn(),'queued'=>(int)query("SELECT COUNT(*) FROM fiscal_demo_delivery WHERE state IN ('queued','retry')")->fetchColumn(),'blocked'=>(int)query("SELECT COUNT(*) FROM fiscal_demo_delivery WHERE state='blocked'")->fetchColumn(),'disabled'=>(int)query("SELECT COUNT(*) FROM user_roles WHERE role='disabled'")->fetchColumn(),'catalogs'=>(int)query('SELECT COUNT(*) FROM kpd_releases')->fetchColumn()];
}
// Promjena uloge opoziva i sesije koje nisu pristupale sustavu tijekom deaktivacije.
function sessionEpoch(int $uid):string {
 $v=query('SELECT epoch FROM user_session_epochs WHERE user_id=?',[$uid])->fetchColumn();return is_string($v)?$v:'initial';
}
function sessionEpochValid(array $session,string $epoch):bool {
 return is_string($session['role_epoch']??null)&&hash_equals($epoch,$session['role_epoch']);
}
function rotateSessionEpoch(int $uid):void {
 $epoch=bin2hex(random_bytes(32));query('INSERT INTO user_session_epochs(user_id,epoch) VALUES(?,?) ON DUPLICATE KEY UPDATE epoch=?',[$uid,$epoch,$epoch]);
}
function tenantSetRole(int $company,int $actor,int $target,string $role):void {
 if(!in_array($role,['operator','viewer','disabled'],true)||$actor===$target)throw new DomainException('Nedopuštena promjena uloge.');
 $d=db();$d->beginTransaction();try{
 query('SELECT id FROM companies WHERE id=? FOR UPDATE',[$company]);requireCompanyPermission($company,$actor,'manage_users');
 $current=companyRole($company,$target);if($current==='owner'||!query('SELECT id FROM users WHERE company_id=? AND id=?',[$company,$target])->fetchColumn())throw new DomainException('Nedopuštena promjena uloge.');
 query('INSERT INTO user_roles(user_id,role) VALUES(?,?) ON DUPLICATE KEY UPDATE role=?',[$target,$role,$role]);rotateSessionEpoch($target);audit($company,$actor,'user.role_changed',$target);$d->commit();
 }catch(Throwable $e){if($d->inTransaction())$d->rollBack();throw $e;}
}
function tenantCreateUser(int $company,int $actor,string $email,string $password,string $role):int {
 if(!in_array($role,['operator','viewer'],true)||!filter_var($email,FILTER_VALIDATE_EMAIL)||strlen($email)>254||strlen($password)<14||strlen($password)>72)throw new DomainException('Provjerite e-mail, ulogu i lozinku (14–72 bajta).');
 $d=db();$d->beginTransaction();try{query('SELECT id FROM companies WHERE id=? FOR UPDATE',[$company]);requireCompanyPermission($company,$actor,'manage_users');
 query('INSERT INTO users(company_id,email,password_hash) VALUES(?,?,?)',[$company,strtolower($email),password_hash($password,PASSWORD_DEFAULT)]);$id=(int)$d->lastInsertId();query('INSERT INTO user_roles(user_id,role) VALUES(?,?)',[$id,$role]);audit($company,$actor,'user.created',$id);$d->commit();return $id;
 }catch(Throwable $e){if($d->inTransaction())$d->rollBack();throw $e;}
}

// Samo agregirano stanje, bez podataka dokumenata, OIB-a i certifikata drugih subjekata.
function platformOperationalStatus(int $user):array {
 if(!isPlatformAdmin($user))throw new DomainException('Pristup nije dopušten.');
 $states=[];foreach(query('SELECT state, COUNT(*) AS total FROM fiscal_demo_delivery GROUP BY state ORDER BY state')->fetchAll() as $row)$states[$row['state']]=(int)$row['total'];
 return ['delivery'=>$states,'last_catalog'=>query('SELECT effective_from, imported_at FROM kpd_releases ORDER BY effective_from DESC LIMIT 1')->fetch()?:null,'platform_access_count'=>(int)query('SELECT COUNT(*) FROM platform_access_events')->fetchColumn()];
}
