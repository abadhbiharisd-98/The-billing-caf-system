<?php 
include 'db_connect.php';
$orderId = isset($_GET['id']) ? (int) $_GET['id'] : 0;
$amount_tendered = 0;
$total_amount = 0;
$ref_no = '';
$date_created = date('Y-m-d H:i:s');
$order_number = '';
$items = false;
if ($conn instanceof mysqli && $conn->connect_errno === 0 && $orderId > 0) {
    $order = $conn->query("SELECT * FROM orders where id = {$orderId}");
    if ($order && $order instanceof mysqli_result && $order->num_rows > 0) {
        foreach($order->fetch_assoc() as $k => $v){
            $$k= $v;
        }
        $items = $conn->query("SELECT o.*,p.name FROM order_items o inner join products p on p.id = o.product_id where o.order_id = {$orderId} ");
    }
}
?>

<style>
	.flex{
		display: inline-flex;
		width: 100%;
	}
	.w-50{
		width: 50%;
	}
	.text-center{
		text-align:center;
	}
	.text-right{
		text-align:right;
	}
	table.wborder{
		width: 100%;
		border-collapse: collapse;
	}
	table.wborder>tbody>tr, table.wborder>tbody>tr>td{
		border:1px solid;
	}
	p{
		margin:unset;
	}

</style>
<div class="container-fluid">
	<p class="text-center"><b><?php echo $amount_tendered > 0 ? "Receipt" : "Bill" ?></b></p>
	<hr>
	<div class="flex">
		<div class="w-100">
			<?php if($amount_tendered > 0): ?>
			<p>Invoice Number: <b><?php echo $ref_no ?></b></p>
		<?php endif; ?>
			<p>Date: <b><?php echo date("M d, Y",strtotime($date_created)) ?></b></p>
		</div>
	</div>
	<hr>
	<p><b>Order List</b></p>
	<table width="100%">
		<thead>
			<tr>
				<td><b>QTY</b></td>
				<td><b>Order</b></td>
				<td class="text-right"><b>Amount</b></td>
			</tr>
		</thead>
		<tbody>
			<?php 
			if ($items && $items instanceof mysqli_result):
			while($row = $items->fetch_assoc()):
			?>
			<tr>
				<td><?php echo $row['qty'] ?></td>
				<td><p><?php echo $row['name'] ?></p><?php if($row['qty'] > 0): ?><small>(<?php echo number_format($row['price'],2) ?>)</small> <?php endif; ?></td>
				<td class="text-right"><?php echo number_format($row['amount'],2) ?></td>
			</tr>
			<?php endwhile; endif; ?>
		</tbody>
	</table>
	<hr>
	<table width="100%">
		<tbody>
			<tr>
				<td><b>Total Amount</b></td>
				<td class="text-right"><b><?php echo number_format($total_amount,2) ?></b></td>
			</tr>
			<?php if($amount_tendered > 0): ?>


			<tr>
				<td><b>Amount Tendered</b></td>
				<td class="text-right"><b><?php echo number_format($amount_tendered,2) ?></b></td>
			</tr>
			<tr>
				<td><b>Change</b></td>
				<td class="text-right"><b><?php echo number_format($amount_tendered - $total_amount,2) ?></b></td>
			</tr>
		<?php endif; ?>
			
		</tbody>
	</table>
	<hr>
	<p class="text-center"><b>Order No.</b></p>
	<h4 class="text-center"><b><?php echo $order_number ?></b></h4>
</div>