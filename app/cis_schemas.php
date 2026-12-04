<?php
declare(strict_types=1);
require_once __DIR__.'/fiscal.php';
// Ovaj profil je vezan uz korisnički priloženi WSDL v1.10. Promjena verzije zahtijeva pregled cijelog paketa.
const CIS_SCHEMA_PINS = [
 'FiskalizacijaSchema.xsd'=>'cb353823699e5f84f22f8b3bc7092c9442b7750edc95f10df7f650001dbb0a4c',
 'xmldsig-core-schema.xsd'=>'b5dc8ff871278af321723ce0ea0489ee8a3b95e282254f9fd774f91ed4fc0932'
];
const CIS_EDUC_WSDL_PIN='3f6afbf077925b0f9c88318fc340ab7ffd26d4e95cb8b1a638005e7622304570';
function cisPinnedSchemas(string $schema):array {
 if(basename($schema)!=='FiskalizacijaSchema.xsd')throw new DomainException('Očekuje se CIS XSD v1.10.');
 $files=[];foreach(CIS_SCHEMA_PINS as $name=>$pin){$path=dirname($schema).DIRECTORY_SEPARATOR.$name;
 if(!is_file($path)||!is_readable($path)||filesize($path)>2000000)throw new DomainException('Nedostaje CIS shema.');
 $data=file_get_contents($path);if($data===false||!hash_equals($pin,hash('sha256',$data)))throw new DomainException('CIS shema nije iz odobrenog paketa.');$files[$name]=$data;}
 return $files;
}
function validateCisXml(string $xml,string $schema):bool {
 $files=cisPinnedSchemas($schema);
 // Privatna kopija prethodno verificiranih bajtova: izbjegava zamjenu ovisnosti tijekom validacije.
 $dir=sys_get_temp_dir().DIRECTORY_SEPARATOR.'faktivo-cis-'.bin2hex(random_bytes(16));
 if(!mkdir($dir,0700))throw new RuntimeException('Privatna validacija nije dostupna.');
 try{foreach($files as $name=>$data){$path=$dir.DIRECTORY_SEPARATOR.$name;if(file_put_contents($path,$data)!==strlen($data))throw new RuntimeException('Neuspjela pohrana sheme.');}
 return validateLocalXml($xml,$dir.DIRECTORY_SEPARATOR.'FiskalizacijaSchema.xsd');}
 finally{foreach(array_keys($files) as $name){$path=$dir.DIRECTORY_SEPARATOR.$name;if(is_file($path))unlink($path);}rmdir($dir);}
}
