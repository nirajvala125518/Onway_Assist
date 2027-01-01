<?php $r = $_SESSION['role'] ?? ''; ?>
<!DOCTYPE html><html lang="en"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>OnWay Assist</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css" rel="stylesheet">
<link href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" rel="stylesheet">
<link href="<?= BASE ?>assets/style.css?v=<?= filemtime(__DIR__ . '/../assets/style.css') ?>" rel="stylesheet"></head><body>
<nav class="navbar navbar-expand-lg navbar-dark nav-navy sticky-top"><div class="container">
<a class="navbar-brand fw-bold" href="<?= BASE ?>index.php"><i class="fa-solid fa-truck-medical text-amber"></i> OnWay <span class="text-amber">Assist</span></a>
<button class="navbar-toggler" data-bs-toggle="collapse" data-bs-target="#m"><span class="navbar-toggler-icon"></span></button>
<div class="collapse navbar-collapse" id="m"><ul class="navbar-nav ms-auto align-items-lg-center gap-lg-2">
<li><a class="nav-link" href="<?= BASE ?>index.php">Find Help</a></li>
<li><a class="nav-link" href="<?= BASE ?>parts.php">Spare Parts</a></li>
<?php if ($r == 'user'): ?><li><a class="nav-link" href="<?= BASE ?>history.php">Service history</a></li><li><a class="nav-link" href="<?= BASE ?>billing.php">Invoices</a></li><li><a class="nav-link" href="<?= BASE ?>notifications.php">Notifications</a></li><li><a class="nav-link" href="<?= BASE ?>cart.php"><i class="fa-solid fa-cart-shopping"></i> Cart</a></li>
<li><a class="nav-link" href="<?= BASE ?>track.php">My Requests</a></li>
<?php elseif ($r == 'admin'): ?><li><a class="nav-link" href="<?= BASE ?>admin/dashboard.php">Admin</a></li><li><a class="nav-link" href="<?= BASE ?>admin/reports.php">Reports</a></li><li><a class="nav-link" href="<?= BASE ?>notifications.php">Notifications</a></li>
<?php elseif ($r): ?><li><a class="nav-link" href="<?= BASE ?>provider/dashboard.php">Dashboard</a></li><li><a class="nav-link" href="<?= BASE ?>notifications.php">Notifications</a></li><?php endif; ?>
<?php if ($r): ?><li><a class="nav-link" href="<?= BASE ?>change_password.php">Change password</a></li><li><a class="btn btn-sm btn-amber" href="<?= BASE ?>logout.php">Logout (<?= h($_SESSION['name']) ?>)</a></li>
<?php else: ?><li><a class="nav-link" href="<?= BASE ?>login.php">Login</a></li><li><a class="btn btn-sm btn-amber" href="<?= BASE ?>register.php">Register</a></li><?php endif; ?>
</ul></div></div></nav>
