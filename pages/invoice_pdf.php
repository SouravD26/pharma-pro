<?php
ob_start();
require_once(__DIR__.'/../lib/tcpdf/tcpdf.php');
include '../config/db.php';

/* =========================
   NUMBER TO WORDS
========================= */
function numberToWords($number){
    $words = [
        0 => '', 1 => 'One', 2 => 'Two', 3 => 'Three', 4 => 'Four',
        5 => 'Five', 6 => 'Six', 7 => 'Seven', 8 => 'Eight',
        9 => 'Nine', 10 => 'Ten', 11 => 'Eleven', 12 => 'Twelve',
        13 => 'Thirteen', 14 => 'Fourteen', 15 => 'Fifteen',
        16 => 'Sixteen', 17 => 'Seventeen', 18 => 'Eighteen',
        19 => 'Nineteen', 20 => 'Twenty', 30 => 'Thirty',
        40 => 'Forty', 50 => 'Fifty', 60 => 'Sixty',
        70 => 'Seventy', 80 => 'Eighty', 90 => 'Ninety'
    ];

    if($number < 21) return $words[$number];
    if($number < 100) return $words[10 * floor($number/10)] . " " . $words[$number % 10];
    if($number < 1000) return $words[floor($number/100)] . " Hundred " . numberToWords($number % 100);
    if($number < 100000) return numberToWords(floor($number/1000)) . " Thousand " . numberToWords($number % 1000);
    if($number < 10000000) return numberToWords(floor($number/100000)) . " Lakh " . numberToWords($number % 100000);
    return numberToWords(floor($number/10000000)) . " Crore " . numberToWords($number % 10000000);
}

/* =========================
   DATA FETCH
========================= */
$id = $_GET['id'] ?? 0;
$disc_percent = floatval($_GET['disc'] ?? 0);
$cash_percent = floatval($_GET['cash'] ?? 0);

$row = $conn->query("SELECT * FROM sales WHERE id=$id")->fetch_assoc();

$items = $conn->query("
    SELECT si.*, m.name, m.price AS mrp
    FROM sales_items si 
    JOIN medicines m ON si.medicine_id = m.id 
    WHERE si.sale_id = $id
");

/* =========================
   PDF START
========================= */
$pdf = new TCPDF();
$pdf->SetMargins(10, 10, 10);
$pdf->setPrintHeader(false);
$pdf->setPrintFooter(false);
$pdf->AddPage();
$pdf->SetFont('helvetica', '', 8);

/* =========================
   INVOICE BUILDER
========================= */
function buildInvoice($copyName, $row, $items, $disc_percent, $cash_percent){

$html = '
<table width="100%">
<tr>
<td width="60%">
<b style="font-size:12px;">CURE-O-LAB</b><br><br>
CITY OFFICE : 3 CANAL STREET, KOLKATA - 700014<br>
GSTIN: 19AHNPD2917K2Z2
</td>
<td width="40%" align="right">
<b>D.L No:</b> WB/KOL/BIO/W/640225 | WB/KOL/NBO/W/640225<br>
<b>INV:</b> '.$row['invoice_no'].'
</td>
</tr>
</table>

<hr>

<table width="100%">
<tr>
<td width="50%"><b>'.$copyName.'</b></td>
<td width="50%" align="right">
<b>DATE:</b> '.date('d-m-Y').'<br>
<b>CUST. D.L No:</b> '.$row['cust_dl'].'
</td>
</tr>
</table>

<table width="100%">
<tr>
<td>
<b>'.$row['customer_name'].'</b><br>
'.$row['customer_address'].'<br>
Mobile: '.$row['customer_mobile'].'<br>
GST: '.$row['customer_gst'].'
</td>
</tr>
</table>

<table border="1" cellpadding="3" width="100%">
<tr style="font-weight:bold; background-color:#f2f2f2;">
<td width="5%">#</td>
<td width="23%">Product</td>
<td width="8%">HSN</td>
<td width="9%">Batch</td>
<td width="8%">Exp</td>
<td width="7%">Qty</td>
<td width="7%">Free</td>
<td width="11%">MRP</td>
<td width="11%">Rate</td>
<td width="11%">Amt</td>
</tr>
';

$i = 1;
$subtotal = 0;
mysqli_data_seek($items, 0);

while($it = $items->fetch_assoc()){
    $amt = $it['rate'] * $it['qty'];
    $subtotal += $amt;

    $html .= '
    <tr>
    <td>'.$i++.'</td>
    <td>'.$it['name'].'</td>
    <td>'.$it['hsn'].'</td>
    <td>'.$it['batch_no'].'</td>
    <td>'.date('m-y', strtotime($it['expiry_date'])).'</td>
    <td>'.$it['qty'].'</td>
    <td>'.$it['free_qty'].'</td>
    <td>'.number_format($it['mrp'],2).'</td>
    <td>'.number_format($it['rate'],2).'</td>
    <td>'.number_format($amt,2).'</td>
    </tr>'; 
}

$html .= '</table>';

/* ===== CALCULATIONS ===== */
$disc_amt = ($subtotal * $disc_percent)/100;
$cash_amt = ($subtotal * $cash_percent)/100;

$taxable = $subtotal - $disc_amt - $cash_amt;

$cgst = round($taxable * 0.025, 2);
$sgst = round($taxable * 0.025, 2);

$grand = round($taxable + $cgst + $sgst);

$words = numberToWords((int)$grand);

/* ===== TOTAL SECTION ===== */
$html .= '
<table width="100%">
<tr>
<td width="60%">
<br><b>Amount in Words:</b><br>
Rupees '.$words.' Only
</td>

<td width="40%">
<table width="100%">

<tr><td>Subtotal</td>
<td align="right">'.number_format($subtotal,2).'</td></tr>

<tr><td>Discount ('.$disc_percent.'%)</td>
<td align="right">-'.number_format($disc_amt,2).'</td></tr>

<tr><td>Cash Discount ('.$cash_percent.'%)</td>
<td align="right">-'.number_format($cash_amt,2).'</td></tr>

<tr><td><b>Taxable</b></td>
<td align="right">'.number_format($taxable,2).'</td></tr>

<tr><td>CGST (2.5%)</td>
<td align="right">'.number_format($cgst,2).'</td></tr>

<tr><td>SGST (2.5%)</td>
<td align="right">'.number_format($sgst,2).'</td></tr>

<tr><td><b>Total</b></td>
<td align="right"><b>'.number_format($grand,2).'</b></td></tr>

</table>
</td>
</tr>
</table>

<br><br><br>

<div align="right">For CURE-O-LAB: Authorized Signatory</div>
';

return $html;
}

/* =========================
   PRINT BOTH COPIES
========================= */

// Customer Copy
$pdf->writeHTML(buildInvoice("CUSTOMER COPY", $row, $items, $disc_percent, $cash_percent), true, false, true, false, '');

// Divider
$pdf->Ln(20);
$pdf->writeHTML('<hr style="border-top:1px dashed #000;">', true, false, false, false, '');
$pdf->Ln(25);

// Office Copy
$pdf->writeHTML(buildInvoice("OFFICE COPY", $row, $items, $disc_percent, $cash_percent), true, false, true, false, '');

$pdf->Output('invoice.pdf', 'I');
?>