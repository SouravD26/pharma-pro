<?php
include '../config/db.php';

// ADMIN ONLY
if(!isset($_SESSION['role']) || $_SESSION['role'] != 'admin'){
    die("Access Denied");
}

// SAVE DATA
if(isset($_POST['save'])){

    $name = $_POST['name'] ?? '';
    $company = $_POST['company'] ?? '';
    $batch = $_POST['batch'] ?? '';
    $hsn = $_POST['hsn'] ?? ''; // ✅ FIXED
    $price = floatval($_POST['price'] ?? 0);
    $qty = intval($_POST['qty'] ?? 0);
    $exp = $_POST['exp'] ?? '';

    if($name == '' || $price <= 0){
        $error = "Please fill required fields!";
    } else {

        $conn->query("
        INSERT INTO medicines(name,hsn,company,batch,price,quantity,expiry_date)
        VALUES('$name','$hsn','$company','$batch','$price','$qty','$exp')
        ");
        
        // Log activity
        $med_id = $conn->insert_id;
        logActivity($conn, 'ADD', $med_id, $name, "Added new medicine - Qty: $qty, Price: ₹$price");

        header("Location: medicines.php");
        exit;
    }
}
?>

<?php include '../partials/header.php'; ?>

<div class="container">

<h3 class="mb-3">➕ Add Medicine</h3>

<?php if(isset($error)){ ?>
<div class="alert alert-danger"><?php echo $error; ?></div>
<?php } ?>

<form method="POST">

<input name="name" class="form-control mb-2" placeholder="Medicine Name" required>

<input name="company" class="form-control mb-2" placeholder="Company">

<input name="batch" class="form-control mb-2" placeholder="Batch No">

<!-- ✅ FIXED HSN -->
<input name="hsn" class="form-control mb-2" placeholder="HSN No">

<input type="number" step="0.01" name="price" class="form-control mb-2" placeholder="Price" required>

<input type="number" name="qty" class="form-control mb-2" placeholder="Quantity">

<input type="date" name="exp" class="form-control mb-3">

<button name="save" class="btn btn-success w-100">
💾 Save Medicine
</button>

</form>

</div>

<?php include '../partials/footer.php'; ?>