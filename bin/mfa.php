<?php
declare(strict_types=1);
if(PHP_SAPI!=='cli')exit(1);
require dirname(__DIR__).'/app/mfa.php';
try {
 if($argc!==4||!in_array($argv[1],['enroll','revoke','recovery'],true)||!preg_match('/^[1-9][0-9]{0,17}$/D',$argv[2])||$argv[3]!=='CONFIRM-LOCAL-MFA'||!stream_isatty(STDIN)||!stream_isatty(STDOUT))throw new DomainException('Uporaba u privatnom interaktivnom terminalu: php bin/mfa.php enroll|revoke|recovery USER_ID CONFIRM-LOCAL-MFA');
 $uid=(int)$argv[2];if($argv[1]==='revoke'){mfaConfigure($uid,null,null);echo "MFA opozvan; sesije i ovlast superadministracije opozvane.\n";exit;}
 if($argv[1]==='recovery'){echo "Unesite novi TOTP kod: ";$code=trim((string)fgets(STDIN));$codes=mfaRecoveryIssue($uid,$code,time());echo "Pohranite kodove na sigurno mjesto. Prikazuju se samo jednom; prethodni kodovi više ne vrijede.\n".implode("\n",$codes)."\n";exit;}
 mfaKey();if(!query('SELECT id FROM users WHERE id=?',[$uid])->fetchColumn())throw new DomainException('Korisnik nije pronađen.');$secret=random_bytes(20);try{
 echo "Unesite ključ u aplikaciju za autentikaciju (TOTP, SHA-1, 6 znamenki, 30 sekundi). Ne snimajte ovaj terminal.\n".mfaBase32($secret)."\nUnesite trenutni kod: ";$code=trim((string)fgets(STDIN));$step=mfaMatch($secret,$code,time());if($step===null)throw new DomainException('Kod nije valjan.');mfaConfigure($uid,$secret,$step);echo "MFA aktiviran. Pričekajte sljedeći kod za prijavu.\n";
 }finally{sodium_memzero($secret);}
}catch(Throwable $e){fwrite(STDERR,"Postupak nije izvršen. Provjerite konfiguraciju i unos.\n");exit(1);}
