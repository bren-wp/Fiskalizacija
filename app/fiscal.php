<?php
declare(strict_types=1);
// RSA-SHA256 komponenta za budući XMLDSig. Ne predstavlja potpis XML dokumenta.
function fiscalRsaSha256(string $canonicalSignedInfo, OpenSSLAsymmetricKey $key): string {
 $details=openssl_pkey_get_details($key);
 if(!$details||$details['type']!==OPENSSL_KEYTYPE_RSA||$details['bits']<2048)throw new DomainException('Potreban je RSA ključ od najmanje 2048 bitova.');
 if($canonicalSignedInfo===''||!openssl_sign($canonicalSignedInfo,$signature,$key,OPENSSL_ALGO_SHA256))throw new RuntimeException('Potpisivanje nije uspjelo.');
 return base64_encode($signature);
}
function fiscalReadiness(): array {
 return ['specification'=>'2.7','wsdl'=>'1.10','reporting'=>'1.17','extensions'=>array_combine(['openssl','dom','soap','curl','pdo_mysql'],array_map('extension_loaded',['openssl','dom','soap','curl','pdo_mysql'])),'production_enabled'=>false];
}
// Uvoz XML-a samo za lokalnu provjeru XSD; ne potvrđuje HR CIUS/Schematron ni fiskalizaciju.
function validateLocalXml(string $xml,string $trustedSchema): bool {
 if(!class_exists('DOMDocument'))throw new LogicException('PHP DOM nije dostupan.');
 if(strlen($xml)>5*1024*1024||str_contains($xml,"\0")||!preg_match('//u',$xml)||preg_match('/<!\s*(DOCTYPE|ENTITY)\b/i',$xml))throw new DomainException('Nedopušten XML.');
 if(!is_file($trustedSchema))throw new LogicException('Nedostaje lokalna službena XSD shema.');
 $old=libxml_use_internal_errors(true);try{$doc=new DOMDocument();$doc->resolveExternals=false;$doc->substituteEntities=false;return $doc->loadXML($xml,LIBXML_NONET)&&!$doc->doctype&&$doc->schemaValidate($trustedSchema);}finally{libxml_clear_errors();libxml_use_internal_errors($old);}
}
