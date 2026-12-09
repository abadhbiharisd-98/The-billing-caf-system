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
  <title><?php echo htmlspecialchars($systemName, ENT_QUOTES, 'UTF-8'); ?> - Login</title>
  <?php include('./header.php'); ?>
  <style>
    * {
      box-sizing: border-box;
    }
    body.cafe-login-body {
      margin: 0;
      min-height: 100vh;
      font-family: 'Poppins', 'Open Sans', sans-serif;
      background:
        linear-gradient(135deg, rgba(22, 12, 8, 0.78) 0%, rgba(48, 26, 16, 0.68) 50%, rgba(28, 16, 10, 0.84) 100%),
        url('assets/uploads/cafe-login-bg.jpg') center center / cover no-repeat fixed;
      display: flex;
      align-items: center;
      justify-content: center;
      padding: 24px 16px;
    }
    .login-wrapper {
      width: 100%;
      max-width: 920px;
      border-radius: 20px;
      overflow: hidden;
      box-shadow: 0 28px 65px rgba(0, 0, 0, 0.55);
      border: 1px solid rgba(255, 224, 185, 0.18);
      background: #fffcf8;
      display: flex;
      flex-wrap: wrap;
    }
    .login-showcase {
      flex: 1 1 46%;
      min-height: 440px;
      position: relative;
      background:
        linear-gradient(180deg, rgba(24, 13, 8, 0.22) 0%, rgba(24, 13, 8, 0.86) 100%),
        url('assets/uploads/cafe-login-bg.jpg') center center / cover no-repeat;
      color: #fff8f0;
      padding: 36px 32px;
      display: flex;
      flex-direction: column;
      justify-content: space-between;
    }
    .brand-pill {
      display: inline-flex;
      align-items: center;
      gap: 8px;
      background: rgba(217, 119, 6, 0.9);
      color: #fff;
      font-size: 12px;
      font-weight: 600;
      letter-spacing: 0.5px;
      padding: 6px 14px;
      border-radius: 999px;
      width: fit-content;
      box-shadow: 0 4px 14px rgba(0,0,0,0.25);
    }
    .showcase-bottom h2 {
      font-weight: 700;
      font-size: 1.85rem;
      margin-bottom: 10px;
      color: #fff;
      text-shadow: 0 2px 10px rgba(0,0,0,0.45);
    }
    .showcase-bottom p {
      font-size: 0.92rem;
      color: #f3e5d8;
      margin-bottom: 0;
      line-height: 1.55;
    }
    .login-panel {
      flex: 1 1 54%;
      padding: 42px 38px;
      background: #fffcf8;
      display: flex;
      flex-direction: column;
      justify-content: center;
    }
    .login-icon-badge {
      width: 52px;
      height: 52px;
      border-radius: 14px;
      background: linear-gradient(135deg, #6f4e37, #b45309);
      color: #fff;
      display: flex;
      align-items: center;
      justify-content: center;
      font-size: 22px;
      margin-bottom: 16px;
      box-shadow: 0 8px 20px rgba(180, 83, 9, 0.25);
    }
    .login-panel h3 {
      font-weight: 700;
      color: #2c1810;
      margin-bottom: 6px;
      font-size: 1.55rem;
    }
    .login-subtitle {
      color: #7c685d;
      font-size: 0.9rem;
      margin-bottom: 24px;
    }
    .cafe-input-group .input-group-text {
      background: #f6efe8;
      border: 1px solid #e2d5c8;
      border-right: none;
      color: #7c4a2d;
      border-radius: 10px 0 0 10px;
      padding: 0 14px;
    }
    .cafe-input-group .form-control {
      border: 1px solid #e2d5c8;
      border-left: none;
      background: #fff;
      border-radius: 0 10px 10px 0;
      height: 44px;
      font-size: 0.95rem;
      color: #2c1810;
    }
    .cafe-input-group .form-control:focus {
      box-shadow: none;
      border-color: #b45309;
    }
    .cafe-input-group:focus-within .input-group-text {
      border-color: #b45309;
      color: #b45309;
    }
    .form-group label {
      font-weight: 600;
      color: #4a2c1d;
      font-size: 0.86rem;
      margin-bottom: 6px;
    }
    .btn-cafe-login {
      background: linear-gradient(135deg, #6f4e37 0%, #b45309 100%);
      border: none;
      color: #fff;
      font-weight: 600;
      font-size: 0.98rem;
      height: 46px;
      border-radius: 10px;
      letter-spacing: 0.3px;
      box-shadow: 0 10px 22px rgba(180, 83, 9, 0.28);
      transition: transform 0.15s ease, box-shadow 0.15s ease;
    }
    .btn-cafe-login:hover, .btn-cafe-login:focus {
      background: linear-gradient(135deg, #5a3d2b 0%, #92400e 100%);
      color: #fff;
      transform: translateY(-1px);
      box-shadow: 0 12px 26px rgba(146, 64, 14, 0.35);
    }
    .setup-footer-link {
      color: #7c685d;
      font-size: 0.84rem;
      text-decoration: none;
      transition: color 0.15s ease;
    }
    .setup-footer-link:hover {
      color: #b45309;
      text-decoration: underline;
    }
    @media (max-width: 767px) {
      .login-showcase {
        min-height: 210px;
        padding: 24px 22px;
      }
      .login-panel {
        padding: 28px 22px;
      }
    }
  </style>
</head>
<body class="cafe-login-body">

  <div class="login-wrapper">
    <div class="login-showcase">
      <div>
        <span class="brand-pill"><i class="fas fa-mug-hot"></i> Cafe POS &amp; Billing</span>
      </div>
      <div class="showcase-bottom">
        <h2><?php echo htmlspecialchars($systemName, ENT_QUOTES, 'UTF-8'); ?></h2>
        <p>Fast table &amp; counter billing, menu management, and real-time sales insights powered by Aiven Cloud MySQL.</p>
      </div>
    </div>

    <div class="login-panel">
      <div class="login-icon-badge">
        <i class="fas fa-coffee"></i>
      </div>
      <h3>Welcome Back</h3>
      <p class="login-subtitle">Sign in to manage orders, menu items, and daily cafe sales.</p>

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
          <label for="username">Username</label>
          <div class="input-group cafe-input-group">
            <div class="input-group-prepend">
              <span class="input-group-text"><i class="fas fa-user"></i></span>
            </div>
            <input type="text" id="username" name="username" class="form-control" placeholder="Enter your username" required autocomplete="username">
          </div>
        </div>

        <div class="form-group mb-4">
          <label for="password">Password</label>
          <div class="input-group cafe-input-group">
            <div class="input-group-prepend">
              <span class="input-group-text"><i class="fas fa-lock"></i></span>
            </div>
            <input type="password" id="password" name="password" class="form-control" placeholder="Enter your password" required autocomplete="current-password">
          </div>
        </div>

        <button type="submit" class="btn btn-cafe-login btn-block">
          <i class="fas fa-sign-in-alt mr-2"></i>Login to Dashboard
        </button>
      </form>

      <div class="text-center mt-4 pt-2 border-top" style="border-color: #efe5da !important;">
        <a href="db_setup.php" class="setup-footer-link">
          <i class="fas fa-database mr-1"></i> Database Setup &amp; Health Check
        </a>
      </div>
    </div>
  </div>

  <a href="#" class="back-to-top"><i class="icofont-simple-up"></i></a>

</body>
<script>
	$('#login-form').submit(function(e){
		e.preventDefault();
		var btn = $('#login-form button[type="submit"]');
		btn.attr('disabled', true).html('<i class="fas fa-spinner fa-spin mr-2"></i>Logging in...');
		if($(this).find('.alert-danger').length > 0)
			$(this).find('.alert-danger').remove();
		$.ajax({
			url:'ajax.php?action=login',
			method:'POST',
			data:$(this).serialize(),
			error:err=>{
				console.log(err);
				$('#login-form').prepend('<div class="alert alert-danger">Connection error. Please try again.</div>');
				btn.removeAttr('disabled').html('<i class="fas fa-sign-in-alt mr-2"></i>Login to Dashboard');
			},
			success:function(resp){
				if(String(resp).trim() == '1'){
					location.href = 'index.php?page=home';
				}else{
					$('#login-form').prepend('<div class="alert alert-danger">Username or password is incorrect.</div>');
					btn.removeAttr('disabled').html('<i class="fas fa-sign-in-alt mr-2"></i>Login to Dashboard');
				}
			}
		});
	});
</script>
</html>
