<?php
declare(strict_types=1);
if(PHP_SAPI!=='cli')exit(1);
require dirname(__DIR__).'/app/core.php';
$checks=[];foreach(['pdo_mysql','dom','soap','curl','openssl','sodium','mbstring'] as $e)$checks['php_'.$e]=extension_loaded($e);
$checks['composer_vendor']=is_file(dirname(__DIR__).'/vendor/autoload.php');$checks['mysql_connection']=false;
if($checks['php_pdo_mysql']&&is_file(dirname(__DIR__).'/config.php'))try{$checks['mysql_connection']=db()->query('SELECT 1')->fetchColumn()==1;}catch(Throwable $e){}
$checks['production_enabled']=false;echo json_encode($checks,JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE)."\n";
exit(in_array(false,array_diff_key($checks,['production_enabled'=>true]),true)?1:0);
