<?php
declare(strict_types=1);
// Isključivo prazna, privremena baza za stvarne snimke zaslona u CI-u.
if(PHP_SAPI!=='cli'||getenv('FAKTIVO_VISUAL_DB')!=='1'||getenv('CI')!=='true')exit(1);
require dirname(__DIR__).'/app/core.php';
require dirname(__DIR__).'/app/actions.php';
require dirname(__DIR__).'/app/documents.php';
$d=db();
if($d->query('SELECT DATABASE()')->fetchColumn()!=='faktivo_visual'||(int)$d->query("SELECT COUNT(*) FROM information_schema.tables WHERE table_schema=DATABASE()")->fetchColumn()!==0)throw new RuntimeException('Potrebna je prazna faktivo_visual baza.');
foreach(explode(';',file_get_contents(dirname(__DIR__).'/database/schema.sql')) as $sql)if(trim($sql)!=='')$d->exec($sql);
query('INSERT INTO companies(name,oib,address,city,vat_payer) VALUES(?,?,?,?,?)',['Primjer poslovanja','12345678903','Primjer adrese 1','Zadar',1]);
$c=(int)$d->lastInsertId();
query('INSERT INTO users(company_id,email,password_hash) VALUES(?,?,?)',[$c,'preview@example.invalid',password_hash('visual-fixture-only-2026',PASSWORD_DEFAULT)]);
$u=(int)$d->lastInsertId();
query('INSERT INTO user_roles(user_id,role) VALUES(?,?)',[$u,'owner']);
query('INSERT INTO clients(company_id,name,address,city) VALUES(?,?,?,?)',[$c,'Primjer klijenta','Primjer adrese 2','Split']);
$client=(int)$d->lastInsertId();
query('INSERT INTO products(company_id,name,price_cents,vat,kpd) VALUES(?,?,?,?,?)',[$c,'Izrada web stranice',24000,25,'62.10.11']);
$post=['client'=>$client,'kind'=>'quote','issue'=>date('Y-m-d'),'due'=>date('Y-m-d',strtotime('+15 days')),'lines'=>[['name'=>'Izrada web stranice','qty'=>'1','price'=>'240','vat'=>'25','kpd'=>'62.10.11']]];
$id=saveDraft($c,$u,$post);
issueQuote($c,$u,$id);
$post['kind']='invoice';$post['lines'][0]['name']='Održavanje web stranice';$post['lines'][0]['price']='80';
saveDraft($c,$u,$post);
echo "Izolirani podaci za vizualni test spremni.\n";
