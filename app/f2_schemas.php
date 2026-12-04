<?php
declare(strict_types=1);
// Byte-identical official schemas and the pinned XMLDSig import; no external resolver.
require_once __DIR__.'/f2_xades.php';
function f2SchemaPath(string $ns):string {
 $base=dirname(__DIR__).'/resources/official/f2/';
 [$folder,$file,$pin]=match($ns){
 F2_NS=>['efis','eFiskalizacijaSchema.xsd','72e2825404f86eba5ade177e055e0ccfc19245f60e312efda7b50477a8045322'],
 F2_EIZ_NS=>['eiz','eIzvjestavanjeSchema.xsd','1d14bafa024bb3b4789413a15462e1acd7ce1b09b1cd094219f5cb7909d2a04f'],
 default=>throw new DomainException('Nepodržana F2 shema.')};
 $dir=$base.$folder.'/schema/';
 foreach([$file=>$pin,'xmldsig-core-schema.xsd'=>'b5dc8ff871278af321723ce0ea0489ee8a3b95e282254f9fd774f91ed4fc0932'] as $name=>$hash){
  $p=$dir.$name;if(!is_file($p)||!hash_equals($hash,hash_file('sha256',$p)))throw new LogicException('Nedostaje potvrđena F2 shema.');
 }
 return $dir.$file;
}
function f2ValidateCandidate(string $xml):bool {
 $doc=f2Document($xml);$r=f2Root($doc);f2Ids($doc);
 return f2ValidateSchemaDocument($doc,$r->namespaceURI);
}
function f2ValidateSchemaDocument(DOMDocument $doc,string $ns):bool {
 $path=f2SchemaPath($ns);
 $old=libxml_use_internal_errors(true);
 try{return $doc->schemaValidate($path);}
 finally{libxml_clear_errors();libxml_use_internal_errors($old);}
}
