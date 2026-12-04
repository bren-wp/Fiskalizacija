<?php
declare(strict_types=1);
require_once __DIR__.'/core.php';
// Za standardne hrvatske stope, iznosi u centima. Nije sveobuhvatni porezni modul.
function standardTaxSummary(array $lines):array {
 if(count($lines)<1||count($lines)>50)throw new DomainException('Neispravan broj stavki.');
 $groups=[];$totals=['net'=>0,'tax'=>0,'gross'=>0];
 foreach($lines as $l){
  if(!is_array($l)||!is_int($l['qty']??null)||!is_int($l['price']??null)||!is_int($l['vat']??null)||!in_array($l['vat'],[5,13,25],true))throw new DomainException('Podržane su samo standardne oporezive stavke.');
  $expected=lineTotal($l['qty'],$l['price'],$l['vat']);foreach($expected as $key=>$v)if(($l[$key]??null)!==$v)throw new DomainException('Neusklađeni porezni iznosi stavke.');
  $r=$l['vat'];$groups[$r]??=['net'=>0,'tax'=>0];$groups[$r]['net']+=$expected['net'];$groups[$r]['tax']+=$expected['tax'];foreach($totals as $key=>$v)$totals[$key]+=$expected[$key];
 }
 foreach($groups as $r=>$g)if(roundDiv($g['net']*$r,100)!==$g['tax'])throw new DomainException('Zaokruživanje PDV-a stavki nije jednako grupnom obračunu. Priprema je zaustavljena.');
 ksort($groups);return ['groups'=>$groups,'totals'=>$totals];
}
