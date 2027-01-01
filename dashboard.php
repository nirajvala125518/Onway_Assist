<?php require '../config.php'; need('mechanic', 'shop'); $id = $_SESSION['uid']; $isM = $_SESSION['role'] == 'mechanic';
[$t, $col] = $isM ? ['requests', 'mechanic_id'] : ['orders', 'shop_id'];
$next = ['Pending' => ['Accepted', 'Rejected'], 'Accepted' => ['On the Way'], 'On the Way' => ['Completed']];
if ($_POST && in_array($_POST['status'] ?? '', ['Accepted', 'Rejected', 'On the Way', 'Completed'])) {
  $rid = (int)($_POST['id'] ?? 0);
  $owner = rows(q("SELECT user_id FROM $t WHERE id=? AND $col=?", 'ii', $rid, $id))[0] ?? null;
  if ($owner) {
    q("UPDATE $t SET status=? WHERE id=? AND $col=?", 'sii', $_POST['status'], $rid, $id);
    notify_user((int)$owner['user_id'], 'Service/order update', 'Your ' . ($isM ? 'repair request' : 'parts order') . ' #' . $rid . ' status is now ' . $_POST['status'] . '.', 'track.php');
  }
}
$ok = rows(q("SELECT approved FROM users WHERE id=?", 'i', $id))[0]['approved'];
$list = rows(q($isM ? "SELECT r.*,u.name,u.phone FROM requests r JOIN users u ON u.id=r.user_id WHERE mechanic_id=? ORDER BY r.id DESC"
                    : "SELECT o.*,u.name,u.phone FROM orders o JOIN users u ON u.id=o.user_id WHERE shop_id=? ORDER BY o.id DESC", 'i', $id));
require '../includes/header.php'; ?>
<div class="container my-4" style="max-width:800px"><h4 class="fw-bold"><?= $isM ? 'Repair requests' : 'Parts orders' ?></h4>
<?php if (!$ok) echo "<div class='alert alert-warning'>Your listing is waiting for admin approval. Customers cannot see you yet.</div>";
if (!$list) echo "<p class='text-muted'>No requests yet.</p>"; foreach ($list as $r): ?>
<div class="card p-3 mb-3 shadow-sm"><div class="d-flex justify-content-between"><b><?= h($r['name']) ?></b><span class="badge bg-dark"><?= $r['status'] ?></span></div>
<?php if ($isM): ?><p class="mb-1"><?= h($r['issue']) ?></p>
<a class="small" target="_blank" href="https://www.openstreetmap.org/?mlat=<?= $r['lat'] ?>&mlon=<?= $r['lng'] ?>#map=17/<?= $r['lat'] ?>/<?= $r['lng'] ?>"><i class="fa-solid fa-location-dot"></i> View customer location</a>
<?php else: foreach (rows(q("SELECT p.name,i.qty FROM order_items i JOIN parts p ON p.id=i.part_id WHERE order_id=?", 'i', $r['id'])) as $i) echo '<div>' . h($i['name']) . ' &times; ' . $i['qty'] . '</div>'; ?>
<small class="text-muted"><?= h($r['address']) ?> &bull; ₹<?= number_format($r['total']) ?> COD</small>
<?php if ($r['delivery_lat'] !== null && $r['delivery_lng'] !== null): ?>
<a class="small d-block" target="_blank" rel="noopener" href="https://www.openstreetmap.org/?mlat=<?= (float)$r['delivery_lat'] ?>&mlon=<?= (float)$r['delivery_lng'] ?>#map=17/<?= (float)$r['delivery_lat'] ?>/<?= (float)$r['delivery_lng'] ?>"><i class="fa-solid fa-location-dot"></i> View delivery pin</a>
<?php endif; ?><?php endif; ?>
<div class="d-flex gap-2 mt-2"><a class="btn btn-sm btn-outline-dark" href="tel:<?= h($r['phone']) ?>"><i class="fa-solid fa-phone"></i> Call customer</a>
<?php foreach ($next[$r['status']] ?? [] as $s): ?><form method="post"><input type="hidden" name="id" value="<?= $r['id'] ?>"><input type="hidden" name="status" value="<?= $s ?>">
<button class="btn btn-sm <?= $s == 'Rejected' ? 'btn-outline-danger' : 'btn-amber' ?>"><?= $s ?></button></form><?php endforeach; ?></div></div><?php endforeach; ?></div>
<?php require '../includes/footer.php'; ?>
