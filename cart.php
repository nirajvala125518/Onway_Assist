<?php require 'config.php'; need('user');
if (isset($_GET['del'])) { unset($_SESSION['cart'][(int)$_GET['del']]); header('Location: cart.php'); exit; }
$items = []; $total = 0; $err = ''; $locationHelp = false;
$notice = $_SESSION['cart_notice'] ?? '';
unset($_SESSION['cart_notice']);
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_cart'])) {
  $quantities = $_POST['qty'] ?? null;
  if (!is_array($quantities)) $err = 'Cart quantities were not submitted correctly.';
  else {
    foreach ($_SESSION['cart'] ?? [] as $pid => $currentQty) {
      if (!array_key_exists($pid, $quantities)) continue;
      $qty = filter_var($quantities[$pid], FILTER_VALIDATE_INT);
      if ($qty === false || $qty < 1 || $qty > 99) {
        $err = 'Choose a quantity between 1 and 99 for each part.';
        break;
      }
    }
    if (!$err) {
      foreach ($_SESSION['cart'] ?? [] as $pid => $currentQty) {
        if (array_key_exists($pid, $quantities)) $_SESSION['cart'][$pid] = (int)$quantities[$pid];
      }
      $_SESSION['cart_notice'] = 'Cart quantities updated.';
      header('Location: cart.php'); exit;
    }
  }
}
$selectedLat = filter_var($_COOKIE['lat'] ?? null, FILTER_VALIDATE_FLOAT);
$selectedLng = filter_var($_COOKIE['lng'] ?? null, FILTER_VALIDATE_FLOAT);
$hasLocation = $selectedLat !== false && $selectedLng !== false &&
  $selectedLat >= -90 && $selectedLat <= 90 && $selectedLng >= -180 && $selectedLng <= 180;
foreach ($_SESSION['cart'] ?? [] as $pid => $qty) {
  $p = rows(q("SELECT * FROM parts WHERE id=?", 'i', (int)$pid))[0] ?? null;
  if (!$p) { unset($_SESSION['cart'][$pid]); continue; }
  $p['qty'] = max(1, (int)$qty); $items[] = $p; $total += $p['price'] * $p['qty'];
}
if ($_POST && !isset($_POST['update_cart']) && $items) {    // Cash on Delivery checkout -> nearest shop within 5 km
  $address = trim((string)($_POST['address'] ?? ''));
  if (!$hasLocation) {
    $err = 'Choose your live location on the Find Help page before placing an order.';
    $locationHelp = true;
  }
  elseif ($address === '') $err = 'Enter a delivery address or landmark.';
  else {
    $shop = near('shop', (float)$selectedLat, (float)$selectedLng)[0] ?? null;
    if (!$shop) {
      $err = 'No approved shop is available within 5 km of the selected location.';
      $locationHelp = true;
    }
    else {
      $oid = q("INSERT INTO orders(user_id,shop_id,total,address,delivery_lat,delivery_lng) VALUES(?,?,?,?,?,?)", 'iidsdd',
        $_SESSION['uid'], $shop['id'], $total, $address, (float)$selectedLat, (float)$selectedLng)->insert_id;
      foreach ($items as $p) q("INSERT INTO order_items(order_id,part_id,qty,price) VALUES(?,?,?,?)", 'iiid', $oid, $p['id'], $p['qty'], $p['price']);
      notify_user((int)$shop['id'], 'New spare-parts order', 'A customer placed parts order #' . $oid . '.', 'provider/dashboard.php');
      unset($_SESSION['cart']); header('Location: track.php'); exit;
    }
  }
}
require 'includes/header.php'; ?>
<div class="container my-4" style="max-width:720px"><h4 class="fw-bold">Your cart</h4>
<?php if ($notice): ?><div class="alert alert-success"><?= h($notice) ?></div><?php endif; ?>
<?php if ($err): ?><div class="alert alert-warning"><?= h($err) ?></div><?php endif; ?>
<?php if ($locationHelp): ?><div class="d-flex flex-wrap gap-2 mb-3">
<a class="btn btn-sm btn-navy" href="index.php"><i class="fa-solid fa-location-dot"></i> Change / detect location</a>
<a class="btn btn-sm btn-outline-dark" href="index.php?demo_location=marwadi">Use Marwadi University demo location</a>
</div><?php endif; ?>
<?php if (!$items): ?><p class="text-muted">Cart is empty. <a href="parts.php">Browse spare parts</a></p><?php else: ?>
<form method="post" class="card p-3 mb-3">
<?php foreach ($items as $p): ?><div class="d-flex flex-wrap justify-content-between align-items-center border-bottom py-2 gap-2">
<span><?= h($p['name']) ?></span><div class="d-flex align-items-center gap-2">
<input class="form-control form-control-sm" style="width:82px" type="number" min="1" max="99" name="qty[<?= (int)$p['id'] ?>]" value="<?= (int)$p['qty'] ?>" aria-label="Quantity for <?= h($p['name']) ?>" required>
<span class="text-nowrap">₹<?= number_format($p['price'] * $p['qty']) ?></span>
<a class="text-danger" href="?del=<?= (int)$p['id'] ?>" aria-label="Remove <?= h($p['name']) ?>"><i class="fa-solid fa-trash"></i></a></div></div><?php endforeach; ?>
<div class="d-flex justify-content-between pt-2 fw-bold"><span>Total (Cash on Delivery)</span><span>₹<?= number_format($total) ?></span></div>
<button class="btn btn-sm btn-outline-dark mt-2 align-self-end" type="submit" name="update_cart" value="1">Update quantities</button></form>
<form method="post"><label class="form-label" for="deliveryAddress">Delivery address</label>
<textarea class="form-control mb-2" id="deliveryAddress" name="address" placeholder="Enter your full delivery address / landmark" required></textarea>
<p class="small text-muted">The shop is selected within 5 km of the location you last selected on Find Help. The map pin is shared with the shop.
<?php if ($hasLocation): ?> <a target="_blank" rel="noopener" href="https://www.openstreetmap.org/?mlat=<?= (float)$selectedLat ?>&mlon=<?= (float)$selectedLng ?>#map=16/<?= (float)$selectedLat ?>/<?= (float)$selectedLng ?>">View selected pin</a><?php else: ?> No location is selected yet.<?php endif; ?></p>
<button class="btn btn-amber w-100">Place order (Cash on Delivery)</button></form><?php endif; ?></div>
<?php require 'includes/footer.php'; ?>
