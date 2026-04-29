<?php
include '../config/db.php';

// Check login
if (!isset($_SESSION['user'])) {
    header("Location: ../auth/login.php");
    exit;
}

// Get ID
$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

// Fetch medicine
$res = $conn->query("SELECT * FROM medicines WHERE id=$id");
$data = $res->fetch_assoc();

if (!$data) {
    die("Medicine not found");
}

// Update
if (isset($_POST['update'])) {

    // Get values safely
    $name = trim($_POST['name'] ?? '');
    $price = floatval($_POST['price'] ?? 0);
    $quantity = intval($_POST['quantity'] ?? 0);

    // FIXED VALIDATION
    if ($name === '' || $price < 0 || $quantity < 0) {
        echo "<div class='alert alert-danger'>Invalid input!</div>";
    } else {
        
        // Track what changed
        $changes = [];
        if ($data['name'] != $name) $changes[] = "Name: {$data['name']} → $name";
        if ($data['price'] != $price) $changes[] = "Price: ₹{$data['price']} → ₹$price";
        if ($data['quantity'] != $quantity) $changes[] = "Qty: {$data['quantity']} → $quantity";

        $conn->query("
        UPDATE medicines SET
            name='$name',
            price='$price',
            quantity='$quantity'
        WHERE id=$id
        ");
        
        // Log activity
        $change_desc = implode(', ', $changes);
        logActivity($conn, 'EDIT', $id, $name, $change_desc);

        header("Location: medicines.php");
        exit;
    }
}
?>

<!DOCTYPE html>
<html>
<head>
<title>Edit Medicine</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
</head>

<body class="bg-light">

<div class="container mt-5">

<div class="card p-4 mx-auto" style="max-width:500px; border-radius:15px;">
<h3 class="mb-4 text-center">✏️ Edit Medicine</h3>

<form method="POST">

<label class="form-label">Medicine Name</label>
<input type="text" name="name" class="form-control mb-3"
value="<?php echo htmlspecialchars($data['name']); ?>" required>

<label class="form-label">Price (₹)</label>
<input type="number" step="0.01" name="price" class="form-control mb-3"
value="<?php echo $data['price']; ?>" required>

<label class="form-label">Quantity</label>
<input type="number" name="quantity" class="form-control mb-3"
value="<?php echo $data['quantity']; ?>" required>

<button name="update" class="btn btn-success w-100">Update</button>

<a href="medicines.php" class="btn btn-secondary w-100 mt-2">Cancel</a>

</form>

</div>

</div>

</body>
</html>