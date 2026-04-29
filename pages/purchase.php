<?php include '../partials/header.php'; ?>

<h3>Add Stock</h3>

<form method="POST">
<select name="med_id" class="form-control mb-2">
<?php
$res=$conn->query("SELECT * FROM medicines");
while($r=$res->fetch_assoc()){
echo "<option value='{$r['id']}'>{$r['name']}</option>";
}
?>
</select>

<input type="number" name="qty" class="form-control mb-2" placeholder="Quantity">
<button name="add" class="btn btn-success">Add Stock</button>
</form>

<?php
if(isset($_POST['add'])){
$id=$_POST['med_id'];
$q=$_POST['qty'];

// Get current quantity and medicine name
$res = $conn->query("SELECT name, quantity FROM medicines WHERE id=$id");
$med = $res->fetch_assoc();
$old_qty = $med['quantity'];

$conn->query("UPDATE medicines SET quantity=quantity+$q WHERE id=$id");

// Log activity
logActivity($conn, 'QUANTITY_UPDATE', $id, $med['name'], "Stock added: +$q items (was: $old_qty, now: " . ($old_qty + $q) . ")");

echo "<div class='alert alert-success mt-2'>Stock Updated</div>";
}
?>