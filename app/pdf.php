<?php
declare(strict_types=1);
function documentPdfHtml(array $draft,?array $quote,?array $preparation=null):string {
 $s=$preparation?preparationSnapshot($preparation):($quote?quoteSnapshot($quote):json_decode($draft['snapshot'],true,512,JSON_THROW_ON_ERROR));
 $totals=($quote||$preparation)?$s['totals']:['net'=>$draft['net_cents'],'tax'=>$draft['tax_cents'],'gross'=>$draft['gross_cents']];
 $heading=$preparation?'Interna priprema '.$s['number']:($quote?'Ponuda '.$s['number']:($draft['kind']==='quote'?'Nacrt ponude':'Nacrt računa').' #'.$draft['id']);
 $party=static function(array $p):string{return '<strong>'.e($p['name']).'</strong><br>'.e($p['address']??'').'<br>'.e($p['city']??'').'<br>OIB: '.e($p['oib']??'—');};
 $html='<!doctype html><html lang="hr"><meta charset="utf-8"><style>@page{margin:38pt}body{font-family:DejaVu Sans,sans-serif;font-size:10pt;color:#183737}h1{font-size:23pt}table{width:100%;border-collapse:collapse}th,td{text-align:left;padding:7pt;border-bottom:1px solid #d5e0dc;vertical-align:top}th{background:#e8f4ee}tr{page-break-inside:avoid}thead{display:table-header-group}.right{text-align:right}.note{font-size:9pt;color:#555} .totals{margin-top:20pt;width:46%;margin-left:auto}</style><h1>'.e($heading).'</h1><p class="note">'.($preparation?'INTERNA PRIPREMA — NIJE IZDANI RAČUN.':($quote?'Ponuda — nije račun niti dokaz o plaćanju.':'NACRT — nije izdani račun.')).'</p><table><tr><td>IZDAVATELJ<br>'.$party($s['seller']).'<br>IBAN: '.e($s['seller']['iban']??'').'</td><td>KLIJENT<br>'.$party($s['buyer']).'</td></tr></table><p>Datum: '.e(($quote||$preparation)?$s['issue_date']:$draft['issue_date']).' · Rok: '.e(($quote||$preparation)?$s['due_date']:$draft['due_date']).'</p><table><thead><tr><th>Opis</th><th>Količina</th><th>Cijena</th><th>PDV</th><th>Ukupno</th></tr></thead><tbody>';
 foreach($s['lines'] as $l)$html.='<tr><td>'.e($l['name']).'</td><td>'.e(number_format($l['qty']/1000,3,',','.')).'</td><td>'.e(money($l['price'])).'</td><td>'.e($l['vat']).'%</td><td>'.e(money($l['gross'])).'</td></tr>';
 $html.='</tbody></table><table class="totals">';foreach(['net'=>'Osnovica','tax'=>'PDV','gross'=>'Ukupno'] as $key=>$label)$html.='<tr><td>'.e($label).'</td><td class="right">'.e(money($totals[$key])).'</td></tr>';return $html.'</table></html>';
}
function sendDocumentPdf(array $draft,?array $quote,?array $preparation=null):never {
 $autoload=dirname(__DIR__).'/vendor/autoload.php';if(!is_file($autoload))throw new LogicException('PDF dodatak nije instaliran. Koristite ispis iz preglednika.');require_once $autoload;
 $options=new Dompdf\Options();$options->set('isRemoteEnabled',false);$options->set('isPhpEnabled',false);$options->set('isJavascriptEnabled',false);$options->set('chroot',dirname(__DIR__).'/vendor');
 $pdf=new Dompdf\Dompdf($options);$pdf->loadHtml(documentPdfHtml($draft,$quote,$preparation),'UTF-8');$pdf->setPaper('A4');$pdf->render();
 header('Content-Type: application/pdf');header('Content-Disposition: attachment; filename="faktivo-dokument-'.(int)$draft['id'].'.pdf"');echo $pdf->output();exit;
}
