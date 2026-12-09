<style>
	.logo {
    margin: auto;
    font-size: 20px;
    background: white;
    padding: 7px 11px;
    border-radius: 50% 50%;
    color: #000000b3;
}
</style>

<nav class="navbar navbar-dark fixed-top cafe-topbar px-3">
  <div class="container-fluid d-flex justify-content-between align-items-center">
      <a href="index.php?page=home" class="brand-title text-decoration-none">
        <span class="brand-icon"><i class="fas fa-mug-hot"></i></span>
        <span><?php echo htmlspecialchars($_SESSION['system']['name'] ?? 'Simple Cafe Billing System', ENT_QUOTES, 'UTF-8'); ?></span>
      </a>
      <div class="dropdown">
          <a href="#" class="dropdown-toggle cafe-user-pill text-decoration-none" id="account_settings" data-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
            <i class="fas fa-user-circle mr-1"></i>
            <?php echo htmlspecialchars($_SESSION['login_name'] ?? 'User', ENT_QUOTES, 'UTF-8'); ?>
          </a>
          <div class="dropdown-menu dropdown-menu-right shadow-sm" aria-labelledby="account_settings">
            <a class="dropdown-item" href="javascript:void(0)" id="manage_my_account"><i class="fa fa-cog mr-2 text-muted"></i> Manage Account</a>
            <div class="dropdown-divider"></div>
            <a class="dropdown-item text-danger" href="ajax.php?action=logout"><i class="fa fa-power-off mr-2"></i> Logout</a>
          </div>
      </div>
  </div>
</nav>

<script>
  $('#manage_my_account').click(function(){
    uni_modal("Manage Account","manage_user.php?id=<?php echo (int) ($_SESSION['login_id'] ?? 0); ?>&mtype=own")
  })
</script>
