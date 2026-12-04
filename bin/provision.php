<?php
declare(strict_types=1);
require dirname(__DIR__).'/app/core.php';
if(PHP_SAPI!=='cli')exit(1);
if($argc!==4){fwrite(STDERR,"Uporaba: php bin/provision.php email OIB 'Naziv subjekta'\nLozinku predati kroz STDIN.\n");exit(1);}
try{[$script,$email,$oib,$name]=$argv;$email=strtolower($email);if(!filter_var($email,FILTER_VALIDATE_EMAIL)||!oibValid($oib))throw new DomainException('Neispravan email ili OIB.');$name=inputText($name,255);$password=rtrim((string)fgets(STDIN),"\r\n");if(strlen($password)<14||strlen($password)>72)throw new DomainException('Lozinka mora imati 14–72 bajta.');$d=db();$d->beginTransaction();query('INSERT INTO companies(name,oib) VALUES(?,?)',[$name,$oib]);$company=(int)$d->lastInsertId();query('INSERT INTO users(company_id,email,password_hash) VALUES(?,?,?)',[$company,$email,password_hash($password,PASSWORD_DEFAULT)]);query('INSERT INTO user_roles(user_id,role) VALUES(?,?)',[(int)$d->lastInsertId(),'owner']);$d->commit();echo "Korisnički račun kreiran.\n";}catch(Throwable $x){if(isset($d)&&$d->inTransaction())$d->rollBack();fwrite(STDERR,"Kreiranje nije uspjelo. Provjerite konfiguraciju i ulazne podatke.\n");exit(1);}
