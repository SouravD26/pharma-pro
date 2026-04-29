<?php
include '../config/db.php';
include '../partials/header.php';

// SAVE BILL
if(isset($_POST['save'])){

    $name = $_POST['customer_name'] ?? '';
    $mobile = $_POST['customer_mobile'] ?? '';
    $address = $_POST['customer_address'] ?? '';
    $gst_no = $_POST['gst_number'] ?? '';
    $cust_dl = $_POST['cust_dl'] ?? '';

    $disc_percent = floatval($_POST['disc_percent'] ?? 0);
    $cash_percent = floatval($_POST['cash_percent'] ?? 0);

    if($name == '' || $mobile == ''){
        echo "<div class='alert alert-danger'>Name & Mobile required</div>";
    } else {

        $invoice = "INV".time();

        $conn->query("INSERT INTO sales
        (invoice_no, customer_name, customer_mobile, customer_address, customer_gst, cust_dl)
        VALUES
        ('$invoice','$name','$mobile','$address','$gst_no','$cust_dl')");

        $sale_id = $conn->insert_id;
        $subtotal = 0;

        foreach($_POST['medicine_id'] as $i => $mid){

            $qty = (int)($_POST['qty'][$i] ?? 0);
            $free = (int)($_POST['free'][$i] ?? 0);

            if($qty <= 0) continue;

            $m = $conn->query("SELECT * FROM medicines WHERE id=$mid")->fetch_assoc();
            if(!$m) continue;

            // Expiry check
            if($m['expiry_date'] < date('Y-m-d')){
                echo "<div class='alert alert-danger'>Expired medicine!</div>";
                exit;
            }

            $stock = $m['quantity'];

            if($qty > $stock){
                echo "<div class='alert alert-danger'>
                Only {$stock} stock available for {$m['name']}
                </div>";
                exit;
            }

            $mrp = $m['price'];

            // ✅ Trade Price (28.5% less)
            $trade = $mrp - ($mrp * 28.5 / 100);

            $subtotal += $trade * $qty;

            // Insert sale item
            $conn->query("INSERT INTO sales_items
            (sale_id, medicine_id, qty, free_qty, batch_no, expiry_date, rate, hsn)
            VALUES
            ($sale_id, $mid, $qty, $free, '{$m['batch']}', '{$m['expiry_date']}', '$trade', '{$m['hsn']}')");

            // Reduce stock - INCLUDE FREE QUANTITY
            $total_reduction = $qty + $free;
            $conn->query("UPDATE medicines 
            SET quantity = GREATEST(quantity - $total_reduction, 0) 
            WHERE id = $mid");
            
            // Log stock reduction - INCLUDE FREE QUANTITY
            $new_qty = $stock - $total_reduction;
            logActivity($conn, 'QUANTITY_UPDATE', $mid, $m['name'], "Sale: -$qty paid -$free free (Invoice: $invoice, was: $stock, now: $new_qty)");
        }

        // Calculation
        $disc_amt = ($subtotal * $disc_percent) / 100;
        $cash_amt = ($subtotal * $cash_percent) / 100;

        $taxable = $subtotal - $disc_amt - $cash_amt;

        $cgst = round($taxable * 0.025, 2);
        $sgst = round($taxable * 0.025, 2);
        $grand = round($taxable + $cgst + $sgst, 2);

        $conn->query("UPDATE sales SET total=$grand WHERE id=$sale_id");

        header("Location: invoice_pdf.php?id=".$sale_id."&disc=".$disc_percent."&cash=".$cash_percent);
        exit;
    }
}
?>

<div class="container mt-4">
<div class="card p-4 shadow">

<h3 class="mb-3">🧾 Billing</h3>

<form method="POST">

<!-- CUSTOMER -->
<div class="row mb-3">
<div class="col-md-3">
<input type="text" name="customer_name" class="form-control" placeholder="Customer Name" required>
</div>

<div class="col-md-3">
<input type="text" name="customer_mobile" class="form-control" placeholder="Mobile" required>
</div>

<div class="col-md-3">
<input type="text" name="gst_number" class="form-control" placeholder="GST">
</div>

<div class="col-md-3">
<input type="text" name="cust_dl" class="form-control" placeholder="CUST. D.L No">
</div>
</div>

<input type="text" name="customer_address" class="form-control mb-3" placeholder="Address">

<!-- DISCOUNT -->
<div class="row mb-3">
<div class="col-md-4">
<input type="number" step="0.01" name="disc_percent" id="disc_percent" class="form-control" value="0">
<small class="text-muted">Discount</small>
</div>

<div class="col-md-4">
<input type="number" step="0.01" name="cash_percent" id="cash_percent" class="form-control" value="0">
<small class="text-muted">Cash Discount</small>
</div>
</div>

<!-- TABLE -->
<table class="table table-bordered">
<thead class="table-dark">
<tr>
<th>Medicine</th>
<th>HSN</th>
<th>Batch</th>
<th>Expiry</th>
<th>MRP</th>
<th>Trade Price</th>
<th>Qty</th>
<th>Free</th>
<th>Action</th>
</tr>
</thead>

<tbody id="items">

<tr class="item-row">

<td>
<select name="medicine_id[]" class="form-control medicine">
<option value="">Select</option>

<?php
$res = $conn->query("SELECT * FROM medicines WHERE expiry_date >= CURDATE()");
while($m = $res->fetch_assoc()){
$exp = date('m-y', strtotime($m['expiry_date']));

echo "<option value='{$m['id']}'
data-price='{$m['price']}'
data-batch='{$m['batch']}'
data-expiry='{$exp}'
data-hsn='{$m['hsn']}'>
{$m['name']} (Exp: $exp)
</option>";
}
?>

</select>
</td>

<td><input type="text" class="form-control hsn" readonly></td>
<td><input type="text" class="form-control batch" readonly></td>
<td><input type="text" class="form-control expiry" readonly></td>
<td><input type="text" class="form-control price" readonly></td>
<td><input type="text" class="form-control trade" readonly></td>
<td><input type="number" name="qty[]" class="form-control qty" value="1"></td>
<td><input type="number" name="free[]" class="form-control free" value="0"></td>
<td><button type="button" class="btn btn-danger remove">X</button></td>

</tr>

</tbody>
</table>

<button type="button" id="addRow" class="btn btn-primary mb-3">
➕ Add Medicine
</button>

<h5 class="text-end">
Subtotal: ₹ <span id="subtotal">0</span><br>
Discount: ₹ <span id="disc_amt">0</span><br>
Cash Discount: ₹ <span id="cash_amt">0</span><br>
CGST (2.5%): ₹ <span id="cgst">0</span><br>
SGST (2.5%): ₹ <span id="sgst">0</span><br>
<b>Grand Total: ₹ <span id="grand">0</span></b>
</h5>

<button type="submit" name="save" class="btn btn-success w-100 mt-3">
Generate Invoice
</button>

</form>
</div>
</div>

<script>
document.addEventListener("DOMContentLoaded", function () {

    document.getElementById('addRow').addEventListener('click', function(){
        let row = document.querySelector('.item-row').cloneNode(true);

        row.querySelectorAll('input').forEach(i => i.value='');
        row.querySelector('.qty').value = 1;
        row.querySelector('.free').value = 0;
        row.querySelector('.trade').value = '';
        row.querySelector('.hsn').value = '';
        row.querySelector('select').selectedIndex = 0;

        document.getElementById('items').appendChild(row);
    });

    document.addEventListener('click', function(e){
        if(e.target.classList.contains('remove')){
            e.target.closest('tr').remove();
            calculate();
        }
    });

    document.addEventListener('change', function(e){
        if(e.target.classList.contains('medicine')){
            let row = e.target.closest('tr');
            let opt = e.target.options[e.target.selectedIndex];

            let price = parseFloat(opt.dataset.price || 0);
            let trade = price - (price * 28.5 / 100);

            row.querySelector('.price').value = price.toFixed(2);
            row.querySelector('.trade').value = trade.toFixed(2);
            row.querySelector('.batch').value = opt.dataset.batch || '';
            row.querySelector('.expiry').value = opt.dataset.expiry || '';
            row.querySelector('.hsn').value = opt.dataset.hsn || '';

            calculate();
        }
    });

    document.addEventListener('input', function(){
        calculate();
    });

    function calculate(){

        let subtotal = 0;

        document.querySelectorAll('.item-row').forEach(row=>{
            let trade = parseFloat(row.querySelector('.trade').value)||0;
            let qty = parseFloat(row.querySelector('.qty').value)||0;

            subtotal += trade * qty;
        });

        let disc = parseFloat(document.getElementById('disc_percent').value)||0;
        let cash = parseFloat(document.getElementById('cash_percent').value)||0;

        let disc_amt = subtotal * disc / 100;
        let cash_amt = subtotal * cash / 100;

        let taxable = subtotal - disc_amt - cash_amt;

        let cgst = taxable * 0.025;
        let sgst = taxable * 0.025;
        let grand = taxable + cgst + sgst;

        document.getElementById('subtotal').innerText = subtotal.toFixed(2);
        document.getElementById('disc_amt').innerText = disc_amt.toFixed(2);
        document.getElementById('cash_amt').innerText = cash_amt.toFixed(2);
        document.getElementById('cgst').innerText = cgst.toFixed(2);
        document.getElementById('sgst').innerText = sgst.toFixed(2);
        document.getElementById('grand').innerText = grand.toFixed(2);
    }

});
</script>

<?php include '../partials/footer.php'; ?>