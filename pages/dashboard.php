<?php include '../partials/header.php'; ?>

<h2 class="mb-4">📊 Dashboard</h2>

<div class="row mb-4">

<?php
$total_sales = $conn->query("SELECT SUM(total) t FROM sales")->fetch_assoc()['t'] ?? 0;
$total_meds = $conn->query("SELECT COUNT(*) c FROM medicines")->fetch_assoc()['c'];
$low_stock = $conn->query("SELECT COUNT(*) c FROM medicines WHERE quantity < 10")->fetch_assoc()['c'];
?>

<div class="col-md-4">
<div class="card p-4 text-center">
<h5>Total Sales</h5>
<h3>₹<?php echo $total_sales; ?></h3>
</div>
</div>

<div class="col-md-4">
<div class="card p-4 text-center">
<h5>Total Medicines</h5>
<h3><?php echo $total_meds; ?></h3>
</div>
</div>

<div class="col-md-4">
<div class="card p-4 text-center" style="cursor: pointer; transition: 0.3s;" onclick="openPopup('lowStockPopup')" onmouseover="this.style.boxShadow='0 8px 16px rgba(0,0,0,0.2)'" onmouseout="this.style.boxShadow='0 4px 8px rgba(0,0,0,0.1)'">
<h5>Low Stock Items</h5>
<h3><?php echo $low_stock; ?></h3>
</div>
</div>

</div>

<!-- SALES GRAPH -->
<div class="card p-4">
<h4>📈 Daily Sales</h4>
<canvas id="salesChart"></canvas>
</div>

<?php
$data = $conn->query("
SELECT DATE(created_at) d, SUM(total) t 
FROM sales GROUP BY d ORDER BY d ASC
");

$dates = [];
$totals = [];

while($r=$data->fetch_assoc()){
$dates[] = $r['d'];
$totals[] = $r['t'];
}
?>

<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

<script>
const ctx = document.getElementById('salesChart');

new Chart(ctx, {
    type: 'line',
    data: {
        labels: <?php echo json_encode($dates); ?>,
        datasets: [{
            label: 'Sales ₹',
            data: <?php echo json_encode($totals); ?>,
            borderWidth: 2,
            fill: true
        }]
    }
});

// Popup functions
function openPopup(popupId) {
    document.getElementById(popupId).style.display = 'flex';
}

function closePopup(popupId) {
    document.getElementById(popupId).style.display = 'none';
}

window.onclick = function(event) {
    const lowStockPopup = document.getElementById('lowStockPopup');
    if (event.target == lowStockPopup) {
        lowStockPopup.style.display = 'none';
    }
}
</script>

<!-- LOW STOCK POPUP -->
<div id="lowStockPopup" style="display: none; position: fixed; z-index: 1000; left: 0; top: 0; width: 100%; height: 100%; background-color: rgba(0,0,0,0.4); justify-content: center; align-items: center;">
    <div style="background-color: #fefefe; padding: 20px; border: 1px solid #888; border-radius: 8px; width: 90%; max-width: 500px; max-height: 70vh; overflow-y: auto; box-shadow: 0 4px 8px rgba(0,0,0,0.2);">
        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 15px;">
            <h4 style="margin: 0;">📦 Low Stock Items</h4>
            <button onclick="closePopup('lowStockPopup')" style="background: none; border: none; font-size: 24px; cursor: pointer;">&times;</button>
        </div>

        <table style="width: 100%; border-collapse: collapse;">
            <tr style="background-color: #f2f2f2; border-bottom: 2px solid #ddd;">
                <th style="padding: 10px; text-align: left;">Medicine Name</th>
                <th style="padding: 10px; text-align: center;">Quantity</th>
            </tr>
            <?php
            $low_items = $conn->query("SELECT name, quantity FROM medicines WHERE quantity < 10 ORDER BY quantity ASC");
            while($item = $low_items->fetch_assoc()):
            ?>
            <tr style="border-bottom: 1px solid #ddd; <?php echo ($item['quantity'] < 5) ? 'background-color: #ffe6e6;' : ''; ?>">
                <td style="padding: 10px;"><?php echo htmlspecialchars($item['name']); ?></td>
                <td style="padding: 10px; text-align: center;">
                    <span style="display: inline-block; padding: 4px 8px; background-color: <?php echo ($item['quantity'] < 5) ? '#ff4444' : '#ffaa00'; ?>; color: white; border-radius: 4px; font-weight: bold;">
                        <?php echo $item['quantity']; ?>
                    </span>
                </td>
            </tr>
            <?php endwhile; ?>
        </table>
    </div>
</div>

<?php include '../partials/footer.php'; ?>