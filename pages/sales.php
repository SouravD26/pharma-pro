<?php include '../partials/header.php'; ?>

<h3>Sales Report</h3>

<table class="table">
<tr><th>Date</th><th>Total</th></tr>

<?php
$res=$conn->query("SELECT DATE(created_at) d, SUM(total) t FROM sales GROUP BY d");

while($r=$res->fetch_assoc()){
echo "<tr>
<td>{$r['d']}</td>
<td>₹{$r['t']}</td>
</tr>";
}
?>

</table>

<?php include '../partials/footer.php'; ?>