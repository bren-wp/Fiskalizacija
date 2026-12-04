<?php
declare(strict_types=1);
if(PHP_SAPI!=='cli')exit(1);
require dirname(__DIR__).'/app/business.php';date_default_timezone_set('Europe/Zagreb');
try{$today=date('Y-m-d');$rows=query('SELECT id,company_id,actor_id FROM recurring_templates WHERE enabled=1 AND next_date<=? ORDER BY next_date,id LIMIT 100',[$today])->fetchAll();$errors=0;foreach($rows as $r){try{$id=recurringGenerate((int)$r['company_id'],(int)$r['actor_id'],(int)$r['id'],$today);if($id!==null)echo "Nacrt #$id izrađen.\n";}catch(Throwable $x){$errors++;fwrite(STDERR,'Raspored #'.(int)$r['id']." nije obrađen.\n");}}exit($errors?1:0);}catch(Throwable $x){fwrite(STDERR,"Obrada rasporeda nije dostupna.\n");exit(1);}
