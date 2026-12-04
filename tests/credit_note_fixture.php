<?php
declare(strict_types=1);
// Isključivo testna XML konstrukcija iz postojećeg UBL kandidata.
function creditNoteFixture(string $invoice,string $reference,string $original):string {
 $xml=str_replace(
 ['<Invoice xmlns="urn:oasis:names:specification:ubl:schema:xsd:Invoice-2"','</Invoice>','cbc:InvoiceTypeCode>380','</cbc:InvoiceTypeCode>','cac:InvoiceLine','cbc:InvoicedQuantity'],
 ['<CreditNote xmlns="urn:oasis:names:specification:ubl:schema:xsd:CreditNote-2"','</CreditNote>','cbc:CreditNoteTypeCode>381','</cbc:CreditNoteTypeCode>','cac:CreditNoteLine','cbc:CreditedQuantity'],
 $invoice);
 $xml=preg_replace('~<cbc:DueDate>[^<]+</cbc:DueDate>~','',$xml);
 $xml=preg_replace('~<cbc:ID>[^<]+</cbc:ID>~','<cbc:ID>'.xmlValue($reference).'</cbc:ID>',$xml,1);
 return str_replace('<cac:AccountingSupplierParty>','<cac:BillingReference><cac:InvoiceDocumentReference><cbc:ID>'.xmlValue($original).'</cbc:ID></cac:InvoiceDocumentReference></cac:BillingReference><cac:AccountingSupplierParty>',$xml);
}
