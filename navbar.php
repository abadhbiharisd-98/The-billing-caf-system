<style>
	.collapse a{
		text-indent:10px;
	}
</style>

<nav id="sidebar" class="mx-lt-5 bg-dark">
		<div class="sidebar-list">
				<a href="index.php?page=home" class="nav-item nav-home"><span class='icon-field'><i class="fa fa-tachometer-alt"></i></span> Dashboard</a>
				<a href="index.php?page=orders" class="nav-item nav-orders"><span class='icon-field'><i class="fa fa-clipboard-list"></i></span> Orders</a>
				<a href="billing/index.php" class="nav-item nav-takeorders"><span class='icon-field'><i class="fa fa-cash-register"></i></span> Take Orders</a>
				<?php if(($_SESSION['login_type'] ?? 0) == 1): ?>

				<div class="sidebar-section-label">Master List</div>
				<a href="index.php?page=categories" class="nav-item nav-categories"><span class='icon-field'><i class="fa fa-tags"></i></span> Categories</a>
				<a href="index.php?page=products" class="nav-item nav-products"><span class='icon-field'><i class="fa fa-coffee"></i></span> Products</a>
				<?php endif; ?>
				<div class="sidebar-section-label">Report</div>
				<a href="index.php?page=sales_report" class="nav-item nav-sales_report"><span class='icon-field'><i class="fa fa-chart-line"></i></span> Sales Report</a>
				<?php if(($_SESSION['login_type'] ?? 0) == 1): ?>
				<div class="sidebar-section-label">Systems</div>
				<a href="index.php?page=users" class="nav-item nav-users"><span class='icon-field'><i class="fa fa-users"></i></span> Users</a>
				<?php endif; ?>
		</div>
</nav>
<script>
	$('.nav_collapse').click(function(){
		$($(this).attr('href')).collapse()
	})
	$('.nav-<?php echo htmlspecialchars(isset($_GET['page']) && $_GET['page'] !== '' ? basename((string)$_GET['page']) : 'home', ENT_QUOTES, 'UTF-8') ?>').addClass('active')
</script>
