<?php include '../partials/header.php'; ?>

<h3 class="mb-4">📈 Sales Reports</h3>

<form method="GET" class="row mb-3">
<div class="col">
<input type="date" name="from" class="form-control" value="<?php echo $_GET['from'] ?? ''; ?>">
</div>

<div class="col">
<input type="date" name="to" class="form-control" value="<?php echo $_GET['to'] ?? ''; ?>">
</div>

<div class="col">
<button class="btn btn-dark">Filter</button>
</div>
</form>

<?php
$where = "";

if(isset($_GET['from']) && $_GET['from']){
    $f = $_GET['from'];
    $t = $_GET['to'];
    $where = "WHERE DATE(created_at) BETWEEN '$f' AND '$t'";
}

// Pagination settings
$items_per_page = 50;
$page = (int)($_GET['page'] ?? 1);
$offset = ($page - 1) * $items_per_page;

// Get total count
$count_res = $conn->query("SELECT COUNT(*) as total FROM sales $where");
$count_row = $count_res->fetch_assoc();
$total_items = $count_row['total'];
$total_pages = ceil($total_items / $items_per_page);

// Get paginated results
$res = $conn->query("SELECT * FROM sales $where ORDER BY id DESC LIMIT $items_per_page OFFSET $offset");
?>

<table class="table">
<tr>
<th>Invoice</th>
<th>Date</th>
<th>Total</th>
<th>Action</th>
</tr>

<?php while($r = $res->fetch_assoc()): ?>
<tr>
<td><?php echo $r['invoice_no']; ?></td>
<td><?php echo $r['created_at']; ?></td>
<td>₹<?php echo $r['total']; ?></td>
<td><a href='invoice_pdf.php?id=<?php echo $r['id']; ?>' class='btn btn-sm btn-primary'>PDF</a></td>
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
            <a class="page-link" href="?page=1<?php echo isset($_GET['from']) ? '&from='.$_GET['from'].'&to='.$_GET['to'] : ''; ?>">First</a>
        </li>
        <li class="page-item">
            <a class="page-link" href="?page=<?php echo $page-1; ?><?php echo isset($_GET['from']) ? '&from='.$_GET['from'].'&to='.$_GET['to'] : ''; ?>">Previous</a>
        </li>
        <?php endif; ?>

        <!-- Page Numbers -->
        <?php for($i = max(1, $page-2); $i <= min($total_pages, $page+2); $i++): ?>
        <li class="page-item <?php echo ($i == $page) ? 'active' : ''; ?>">
            <a class="page-link" href="?page=<?php echo $i; ?><?php echo isset($_GET['from']) ? '&from='.$_GET['from'].'&to='.$_GET['to'] : ''; ?>"><?php echo $i; ?></a>
        </li>
        <?php endfor; ?>

        <!-- Next Button -->
        <?php if($page < $total_pages): ?>
        <li class="page-item">
            <a class="page-link" href="?page=<?php echo $page+1; ?><?php echo isset($_GET['from']) ? '&from='.$_GET['from'].'&to='.$_GET['to'] : ''; ?>">Next</a>
        </li>
        <li class="page-item">
            <a class="page-link" href="?page=<?php echo $total_pages; ?><?php echo isset($_GET['from']) ? '&from='.$_GET['from'].'&to='.$_GET['to'] : ''; ?>">Last</a>
        </li>
        <?php endif; ?>
    </ul>
</nav>
<div class="text-center text-muted small mt-2">
    Showing page <?php echo $page; ?> of <?php echo $total_pages; ?> (<?php echo $total_items; ?> total records)
</div>
<?php endif; ?>

<?php include '../partials/footer.php'; ?>