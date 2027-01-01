<?php require 'config.php'; need('user'); $uid = $_SESSION['uid']; $S = ['Pending', 'Accepted', 'On the Way', 'Completed'];
function bar($s) { global $S; if ($s == 'Rejected') return '<div class="alert alert-danger py-1 mb-0">Rejected. Please try another provider.</div>';
  $i = array_search($s, $S); $o = '<div class="steps">';
  foreach ($S as $k => $x) $o .= '<div class="step ' . ($k <= $i ? 'done' : '') . '"><i class="fa-solid fa-circle-check"></i><small>' . $x . '</small></div>';
  return $o . '</div>'; }
$rq = rows(q("SELECT r.*,u.name,u.phone FROM requests r JOIN users u ON u.id=r.mechanic_id WHERE r.user_id=? ORDER BY r.id DESC", 'i', $uid));
$od = rows(q("SELECT o.*,u.name,u.phone FROM orders o JOIN users u ON u.id=o.shop_id WHERE o.user_id=? ORDER BY o.id DESC", 'i', $uid));
require 'includes/header.php'; ?>
<div class="container my-4" style="max-width:760px"><h4 class="fw-bold">Live status</h4><p><a href="history.php">View service history</a> · <a href="billing.php">View invoices</a> · <a href="notifications.php">Notifications</a></p>
<?php if (!$rq && !$od) echo "<p class='text-muted'>Nothing yet. <a href='index.php'>Find a mechanic</a> or <a href='parts.php'>order parts</a>.</p>"; ?>
<?php foreach ($rq as $r): ?><div class="card p-3 mb-3 shadow-sm"><div class="d-flex justify-content-between"><b><i class="fa-solid fa-wrench text-amber"></i> <?= h($r['name']) ?></b>
<a class="btn btn-sm btn-amber" href="tel:<?= h($r['phone']) ?>"><i class="fa-solid fa-phone"></i> Call</a></div><small class="text-muted mb-2"><?= h($r['issue']) ?></small><?= bar($r['status']) ?><?php if ($r['status'] === 'Completed'): ?><div class="mt-2 d-flex gap-2 flex-wrap"><a class="btn btn-sm btn-outline-dark" href="history.php">Service history</a><a class="btn btn-sm btn-amber" href="review.php?request_id=<?= (int)$r['id'] ?>">Rate mechanic</a></div><?php endif; ?></div><?php endforeach; ?>
<?php foreach ($od as $o): ?><div class="card p-3 mb-3 shadow-sm"><div class="d-flex justify-content-between"><b><i class="fa-solid fa-box text-amber"></i> Order #<?= $o['id'] ?> from <?= h($o['name']) ?></b><span>₹<?= number_format($o['total']) ?> COD</span></div>
<small class="text-muted mb-2 d-block"><?= h($o['address']) ?></small>
<?php if ($o['delivery_lat'] !== null && $o['delivery_lng'] !== null): ?><a class="small d-block mb-2" target="_blank" rel="noopener" href="https://www.openstreetmap.org/?mlat=<?= (float)$o['delivery_lat'] ?>&mlon=<?= (float)$o['delivery_lng'] ?>#map=17/<?= (float)$o['delivery_lat'] ?>/<?= (float)$o['delivery_lng'] ?>"><i class="fa-solid fa-location-dot"></i> View delivery location</a><?php endif; ?>
<?= bar($o['status']) ?></div><?php endforeach; ?></div>
<script>setTimeout(() => location.reload(), 15000)</script>
<?php require 'includes/footer.php'; ?>
