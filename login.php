<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
if (isset($_SESSION['login_id'])) {
    header('Location: index.php?page=home');
    exit;
}

include('./db_connect.php');

$dbNeedsSetup = false;
$dbConnectFailed = false;

if (!isset($_SESSION['system']) || !is_array($_SESSION['system'])) {
    $_SESSION['system'] = ['name' => 'Simple Cafe Billing System'];
}

if ($conn instanceof mysqli && $conn->connect_errno === 0) {
    $qry = $conn->query("SELECT * FROM system_settings LIMIT 1");
    if ($qry && $qry instanceof mysqli_result) {
        if ($qry->num_rows > 0) {
            $system = $qry->fetch_assoc();
            if (is_array($system)) {
                foreach ($system as $k => $v) {
                    $_SESSION['system'][$k] = $v;
                }
            }
        }
    } else {
        $dbNeedsSetup = true;
    }

    if (!$dbNeedsSetup) {
        $userChk = $conn->query("SELECT id FROM users LIMIT 1");
        if (!$userChk || !($userChk instanceof mysqli_result)) {
            $dbNeedsSetup = true;
        }
    }
} else {
    $dbConnectFailed = true;
}

$systemName = $_SESSION['system']['name'] ?? 'Simple Cafe Billing System';
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta content="width=device-width, initial-scale=1.0" name="viewport">

  <title><?php echo htmlspecialchars($systemName, ENT_QUOTES, 'UTF-8'); ?></title>

<?php include('./header.php'); ?>

</head>
<style>
	body{
		width: 100%;
	    height: calc(100%);
	    position: fixed;
	    top:0;
	    left: 0;
	}
	main#main{
		width:100%;
		height: calc(100%);
		display: flex;
	}
</style>

<body class="bg-dark">

  <main id="main">
  		<div class="align-self-center w-100">
		<h4 class="text-white text-center"><b><?php echo htmlspecialchars($systemName, ENT_QUOTES, 'UTF-8'); ?></b></h4>
  		<div id="login-center" class="bg-dark row justify-content-center">
  			<div class="card col-md-4">
  				<div class="card-body">
                    <?php if ($dbConnectFailed): ?>
                    <div class="alert alert-warning">
                        Database connection unavailable. Check environment variables or open
                        <a href="db_setup.php" class="alert-link">Database Setup &amp; Health Check</a>.
                    </div>
                    <?php elseif ($dbNeedsSetup): ?>
                    <div class="alert alert-info">
                        Database tables are not imported yet.
                        <a href="db_setup.php" class="alert-link">Click here to run 1-Click DB Setup</a>.
                    </div>
                    <?php endif; ?>
  					<form id="login-form">
  						<div class="form-group">
  							<label for="username" class="control-label">Username</label>
  							<input type="text" id="username" name="username" class="form-control" required>
  						</div>
  						<div class="form-group">
  							<label for="password" class="control-label">Password</label>
  							<input type="password" id="password" name="password" class="form-control" required>
  						</div>
  						<center><button type="submit" class="btn-sm btn-block btn-wave col-md-4 btn-primary">Login</button></center>
  					</form>
                    <div class="text-center mt-3">
                        <small><a href="db_setup.php" class="text-muted">Database Setup / Health Check</a></small>
                    </div>
  				</div>
  			</div>
  		</div>
  		</div>
  </main>

  <a href="#" class="back-to-top"><i class="icofont-simple-up"></i></a>

</body>
<script>
	$('#login-form').submit(function(e){
		e.preventDefault();
		var btn = $('#login-form button[type="submit"]');
		btn.attr('disabled', true).html('Logging in...');
		if($(this).find('.alert-danger').length > 0)
			$(this).find('.alert-danger').remove();
		$.ajax({
			url:'ajax.php?action=login',
			method:'POST',
			data:$(this).serialize(),
			error:err=>{
				console.log(err);
				$('#login-form').prepend('<div class="alert alert-danger">Connection error. Please try again.</div>');
				btn.removeAttr('disabled').html('Login');
			},
			success:function(resp){
				if(String(resp).trim() == '1'){
					location.href = 'index.php?page=home';
				}else{
					$('#login-form').prepend('<div class="alert alert-danger">Username or password is incorrect.</div>');
					btn.removeAttr('disabled').html('Login');
				}
			}
		});
	});
</script>
</html>
