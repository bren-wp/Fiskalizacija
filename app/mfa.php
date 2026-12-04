<?php
declare(strict_types=1);
require_once __DIR__.'/access.php';
// RFC 4226/6238: 6 digits, SHA-1, 30-second period, +/- 1 time step.
function mfaBase32(string $bytes):string {
 $alphabet='ABCDEFGHIJKLMNOPQRSTUVWXYZ234567';$buf=0;$bits=0;$out='';foreach(unpack('C*',$bytes)?:[] as $b){$buf=($buf<<8)|$b;$bits+=8;while($bits>=5){$bits-=5;$out.=$alphabet[($buf>>$bits)&31];}$buf&=(1<<$bits)-1;}if($bits)$out.=$alphabet[($buf<<(5-$bits))&31];return $out;
}
function mfaCode(string $secret,int $step):string {
 if(strlen($secret)<20||$step<0)throw new DomainException('Neispravan autentifikacijski ključ.');$hash=hash_hmac('sha1',pack('N2',intdiv($step,4294967296),$step%4294967296),$secret,true);$offset=ord($hash[19])&15;$n=unpack('N',substr($hash,$offset,4))[1]&0x7fffffff;return str_pad((string)($n%1000000),6,'0',STR_PAD_LEFT);
}
function mfaMatch(string $secret,string $code,int $now,int $last=-1):?int {
 if(!preg_match('/^[0-9]{6}$/D',$code)||$now<30)return null;$step=intdiv($now,30);$match=null;foreach([$step-1,$step,$step+1] as $s)if(hash_equals(mfaCode($secret,$s),$code)&&$s>$last)$match=$s;return $match;
}
function mfaKey():string {
 $key=base64_decode(getenv('FAKTIVO_MFA_KEY')?:'',true);if($key===false||strlen($key)!==32)throw new LogicException('Nedostaje zasebni ključ za višefaktorsku autentikaciju.');return $key;
}
function mfaSeal(string $secret,string $key,int $uid,string $revision):string {
 if(strlen($key)!==32||strlen($secret)!==20||$uid<1||!preg_match('/^[a-f0-9]{64}$/D',$revision))throw new DomainException('Neispravni podaci autentikacije.');$nonce=random_bytes(24);return base64_encode($nonce.sodium_crypto_aead_xchacha20poly1305_ietf_encrypt($secret,"faktivo-mfa-v1:$uid:$revision",$nonce,$key));
}
function mfaOpen(string $sealed,string $key,int $uid,string $revision):string {
 $raw=base64_decode($sealed,true);if($raw===false||strlen($raw)!==60||strlen($key)!==32)throw new DomainException('Neispravan zapis autentikacije.');$secret=sodium_crypto_aead_xchacha20poly1305_ietf_decrypt(substr($raw,24),"faktivo-mfa-v1:$uid:$revision",substr($raw,0,24),$key);if($secret===false||strlen($secret)!==20)throw new DomainException('Neispravan zapis autentikacije.');return $secret;
}
function mfaState(int $uid):array {
 return query('SELECT revision,enabled FROM user_mfa WHERE user_id=?',[$uid])->fetch()?:['revision'=>'legacy','enabled'=>0];
}
function mfaSessionValid(array $session,array $state,int $now,bool $privileged):bool {
 return isset($session['auth_revision'],$session['authenticated_at'],$session['last_active'])&&$session['auth_revision']===$state['revision']&&is_int($session['authenticated_at'])&&is_int($session['last_active'])&&$session['authenticated_at']<=$now&&$session['last_active']<=$now&&$now-$session['authenticated_at']<=28800&&$now-$session['last_active']<=1800&&(!(bool)$state['enabled']||($session['mfa_verified']??false)===true)&&(!$privileged||((bool)$state['enabled']&&($session['mfa_verified']??false)===true&&($session['mfa_method']??'')==='totp'));
}
function mfaVerifyUser(int $uid,string $code,string $revision,int $now):bool {
 $d=db();$d->beginTransaction();try{
 $r=query("SELECT m.* FROM user_mfa m JOIN user_roles r ON r.user_id=m.user_id WHERE m.user_id=? AND r.role<>'disabled' FOR UPDATE",[$uid])->fetch();
 if(!$r||!(bool)$r['enabled']||!hash_equals($r['revision'],$revision)){$d->rollBack();return false;}
 $fail=(int)$r['failed_attempts'];$window=(int)$r['failure_window'];if($now-$window>=900){$fail=0;$window=$now;}if($fail>=5){$d->rollBack();return false;}
 $step=null;$recovered=false;
 if(preg_match('/^[a-f0-9]{32}$/D',$code)){
  // Recovery is never sufficient for platform administration.
  if(!isPlatformAdmin($uid)){$digest=mfaRecoveryDigest($code,mfaKey(),$uid,$revision);$recovered=query('UPDATE user_mfa_recovery SET used_at=? WHERE user_id=? AND revision=? AND code_digest=? AND used_at IS NULL',[$now,$uid,$revision,$digest])->rowCount()===1;}
 }else{$secret=mfaOpen($r['sealed'],mfaKey(),$uid,$revision);try{$step=mfaMatch($secret,$code,$now,(int)$r['last_step']);}finally{sodium_memzero($secret);}}
 if($recovered){query('UPDATE user_mfa SET failed_attempts=0,failure_window=? WHERE user_id=?',[$now,$uid]);$company=(int)query('SELECT company_id FROM users WHERE id=?',[$uid])->fetchColumn();audit($company,$uid,'mfa.recovery.used',$uid);$d->commit();return true;}
 if($step===null){query('UPDATE user_mfa SET failed_attempts=?,failure_window=? WHERE user_id=?',[$fail+1,$window,$uid]);$d->commit();return false;}
 query('UPDATE user_mfa SET last_step=?,failed_attempts=0,failure_window=? WHERE user_id=?',[$step,$now,$uid]);$d->commit();return true;
 }catch(Throwable $e){if($d->inTransaction())$d->rollBack();throw $e;}
}
// CLI-only enrollment/reset. Revision changes revoke all existing sessions.
function mfaConfigure(int $uid,?string $secret,?int $step):void {
 if(PHP_SAPI!=='cli')throw new LogicException('Dopušten samo lokalni CLI.');$d=db();$d->beginTransaction();try{
 $u=query('SELECT company_id FROM users WHERE id=? FOR UPDATE',[$uid])->fetch();if(!$u)throw new DomainException('Korisnik nije pronađen.');$revision=bin2hex(random_bytes(32));$enabled=$secret!==null;if($enabled&&($step===null||$step<0))throw new DomainException('Potreban je potvrđeni jednokratni kod.');$sealed=$enabled?mfaSeal($secret,mfaKey(),$uid,$revision):null;
 query('INSERT INTO user_mfa(user_id,revision,enabled,sealed,last_step) VALUES(?,?,?,?,?) ON DUPLICATE KEY UPDATE revision=?,enabled=?,sealed=?,last_step=?,failed_attempts=0,failure_window=0',[$uid,$revision,(int)$enabled,$sealed,$step??-1,$revision,(int)$enabled,$sealed,$step??-1]);
 query('DELETE FROM user_mfa_recovery WHERE user_id=?',[$uid]);
 if(!$enabled)query('UPDATE platform_admins SET enabled=0 WHERE user_id=?',[$uid]);audit((int)$u['company_id'],$uid,$enabled?'mfa.enrolled.local':'mfa.revoked.local',$uid);$d->commit();
 }catch(Throwable $e){if($d->inTransaction())$d->rollBack();throw $e;}
}

// 128-bit random codes; only context-bound HMAC digests are retained.
function mfaRecoveryDigest(string $code,string $key,int $uid,string $revision):string {
 if(!preg_match('/^[a-f0-9]{32}$/D',$code)||strlen($key)!==32||$uid<1||!preg_match('/^[a-f0-9]{64}$/D',$revision))throw new DomainException('Neispravan kod za oporavak.');
 return hash_hmac('sha256',"faktivo-mfa-recovery-v1:$uid:$revision:$code",$key);
}
function mfaRecoveryIssue(int $uid,string $totp,int $now):array {
 if(PHP_SAPI!=='cli')throw new LogicException('Dopušten samo lokalni CLI.');
 $d=db();$d->beginTransaction();try{
  $r=query("SELECT m.*,u.company_id FROM user_mfa m JOIN users u ON u.id=m.user_id JOIN user_roles r ON r.user_id=m.user_id WHERE m.user_id=? AND m.enabled=1 AND r.role<>'disabled' FOR UPDATE",[$uid])->fetch();
  if(!$r||isPlatformAdmin($uid))throw new DomainException('Oporavak nije dostupan za ovaj račun.');
  $fail=(int)$r['failed_attempts'];$window=(int)$r['failure_window'];if($now-$window>=900){$fail=0;$window=$now;}if($fail>=5)throw new DomainException('Previše pokušaja.');
  $key=mfaKey();$secret=mfaOpen($r['sealed'],$key,$uid,$r['revision']);try{$step=mfaMatch($secret,$totp,$now,(int)$r['last_step']);}finally{sodium_memzero($secret);}
  if($step===null){query('UPDATE user_mfa SET failed_attempts=?,failure_window=? WHERE user_id=?',[$fail+1,$window,$uid]);$d->commit();throw new DomainException('Kod nije valjan.');}
  query('DELETE FROM user_mfa_recovery WHERE user_id=?',[$uid]);$codes=[];
  for($i=0;$i<8;$i++){$code=bin2hex(random_bytes(16));query('INSERT INTO user_mfa_recovery(user_id,revision,code_digest) VALUES(?,?,?)',[$uid,$r['revision'],mfaRecoveryDigest($code,$key,$uid,$r['revision'])]);$codes[]=$code;}
  query('UPDATE user_mfa SET last_step=?,failed_attempts=0,failure_window=? WHERE user_id=?',[$step,$now,$uid]);audit((int)$r['company_id'],$uid,'mfa.recovery.rotated',$uid);$d->commit();return $codes;
 }catch(Throwable $e){if($d->inTransaction())$d->rollBack();throw $e;}
}
