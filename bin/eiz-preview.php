<?php
declare(strict_types=1);
if(PHP_SAPI!=='cli')exit(1);
require dirname(__DIR__).'/app/eizvjestavanje.php';
// Ulaz kroz STDIN, bez mrežnog slanja i bez upisa poslovnih podataka.
try{
 if($argc!==3||!in_array($argv[1],['payment','rejection'],true))throw new DomainException('Neispravni argumenti.');
 $input=stream_get_contents(STDIN,16385);if(strlen($input)>16384)throw new DomainException('Prevelik ulaz.');
 $data=json_decode($input,true,32,JSON_THROW_ON_ERROR);
 if(!is_array($data))throw new DomainException('Neispravan JSON.');
 $out=eizPreview($argv[1],$data,$argv[2],new DateTimeImmutable(),'req-'.cisUuid());
 echo json_encode($out,JSON_THROW_ON_ERROR|JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES|JSON_PRETTY_PRINT)."\n";
}catch(Throwable $e){fwrite(STDERR,"Priprema nije izvršena. Uporaba: php bin/eiz-preview.php payment|rejection OIB < privatni-ulaz.json\n");exit(1);}
