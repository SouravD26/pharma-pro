<?php include '../partials/header.php'; ?>

<div class="d-flex justify-content-between align-items-center mb-3">
    <h3>💊 Medicines</h3>

    <?php if(($_SESSION['role'] ?? '') === 'admin'): ?>
    <a href="add_medicine.php" class="btn btn-success">
        ➕ Add Medicine
    </a>
    <?php endif; ?>
</div>

<!-- SEARCH BAR -->
<div class="card p-3 mb-4">
    <form method="GET" class="row g-2">
        <div class="col-md-8">
            <input type="text" name="search" class="form-control" 
            placeholder="🔍 Search medicines by name..." 
            value="<?php echo htmlspecialchars($_GET['search'] ?? ''); ?>">
        </div>
        <div class="col-md-2">
            <button type="submit" class="btn btn-primary w-100">Search</button>
        </div>
        <div class="col-md-2">
            <a href="medicines.php" class="btn btn-secondary w-100">Clear</a>
        </div>
    </form>
</div>

<?php
// Search filter
$search = $_GET['search'] ?? '';
$where = "";
if($search){
    $search = $conn->real_escape_string($search);
    $where = "WHERE name LIKE '%$search%'";
}

// Pagination settings
$items_per_page = 50;
$page = (int)($_GET['page'] ?? 1);
$offset = ($page - 1) * $items_per_page;

// Get total count
$count_res = $conn->query("SELECT COUNT(*) as total FROM medicines $where");
$count_row = $count_res->fetch_assoc();
$total_items = $count_row['total'];
$total_pages = ceil($total_items / $items_per_page);

// Get paginated results
$res = $conn->query("SELECT * FROM medicines $where ORDER BY id DESC LIMIT $items_per_page OFFSET $offset");
?>

<table class="table table-bordered">
<tr>
    <th>Name</th>
    <th>MRP</th>
    <th>Quantity</th>
    <th>Batch No</th>
	<th>HSN</th>
    <th>Expiry Date</th>
    <th>Status</th>
    <th>Action</th>
</tr>

<?php while($r = $res->fetch_assoc()): ?>

<tr>
    <td><?php echo htmlspecialchars($r['name']); ?></td>
    <td>₹<?php echo $r['price']; ?></td>
    <td><?php echo $r['quantity']; ?></td>

    <!-- Batch Number -->
    <td><?php echo $r['batch']; ?></td>
	
	<!-- HSN Number -->
    <td><?php echo $r['hsn']; ?></td>

    <!-- Expiry Date -->
    <td>
        <?php echo date('m-y', strtotime($r['expiry_date'])); ?>
    </td>

    <!-- Status -->
    <td>
        <?php
        $today = date('Y-m-d');

        if (!empty($r['expiry_date'])) {
            if ($r['expiry_date'] < $today) {
                echo "<span class='text-danger fw-bold'>Expired</span>";
            } elseif (strtotime($r['expiry_date']) <= strtotime('+30 days')) {
                echo "<span class='text-warning fw-bold'>Expiring Soon</span>";
            } else {
                echo "<span class='text-success'>Valid</span>";
            }
        } else {
            echo "-";
        }
        ?>
    </td>

    <td>
        <?php if(($_SESSION['role'] ?? '') === 'admin'): ?>
        <a href="edit_medicine.php?id=<?php echo $r['id']; ?>" 
        class="btn btn-warning btn-sm">Edit</a>

        <a href="delete_medicine.php?id=<?php echo $r['id']; ?>" 
        class="btn btn-danger btn-sm"
        onclick="return confirm('Delete this medicine?')">
        Delete
        </a>
        <?php else: ?>
        <span class="text-muted">No actions available</span>
        <?php endif; ?>
    </td>
</tr>

<?php endwhile; ?>

</table>

<!-- PAGINATION -->
<?php if($total_pages > 1): ?>
<nav aria-label="Page navigation" class="d-flex justify-content-center mt-4">
    <ul class="pagination">
        <!-- Previous Button -->
        <?php if($page > 1): ?>
        <li class="page-item">
            <a class="page-link" href="?page=1<?php echo $search ? '&search='.urlencode($search) : ''; ?>">First</a>
        </li>
        <li class="page-item">
            <a class="page-link" href="?page=<?php echo $page-1; ?><?php echo $search ? '&search='.urlencode($search) : ''; ?>">Previous</a>
        </li>
        <?php endif; ?>

        <!-- Page Numbers -->
        <?php for($i = max(1, $page-2); $i <= min($total_pages, $page+2); $i++): ?>
        <li class="page-item <?php echo ($i == $page) ? 'active' : ''; ?>">
            <a class="page-link" href="?page=<?php echo $i; ?><?php echo $search ? '&search='.urlencode($search) : ''; ?>"><?php echo $i; ?></a>
        </li>
        <?php endfor; ?>

        <!-- Next Button -->
        <?php if($page < $total_pages): ?>
        <li class="page-item">
            <a class="page-link" href="?page=<?php echo $page+1; ?><?php echo $search ? '&search='.urlencode($search) : ''; ?>">Next</a>
        </li>
        <li class="page-item">
            <a class="page-link" href="?page=<?php echo $total_pages; ?><?php echo $search ? '&search='.urlencode($search) : ''; ?>">Last</a>
        </li>
        <?php endif; ?>
    </ul>
</nav>
<div class="text-center text-muted small mt-2">
    Showing page <?php echo $page; ?> of <?php echo $total_pages; ?> (<?php echo $total_items; ?> total records)
</div>
<?php endif; ?>

<?php include '../partials/footer.php'; ?>