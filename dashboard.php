<?php require '../config.php'; need('admin');
$states = ['Pending', 'Accepted', 'On the Way', 'Completed', 'Rejected'];
$notice = ''; $error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  if (isset($_POST['approve'])) {
    $providerId = filter_var($_POST['id'] ?? null, FILTER_VALIDATE_INT);
    $approved = filter_var($_POST['approve'], FILTER_VALIDATE_INT);
    if (!$providerId || !in_array($approved, [0, 1], true)) $error = 'Invalid provider approval request.';
    else {
      q("UPDATE users SET approved=? WHERE id=? AND role IN('mechanic','shop')", 'ii', $approved, $providerId);
      $notice = $approved ? 'Provider approved.' : 'Provider suspended.';
    }
  } elseif (isset($_POST['update_status'])) {
    $recordId = filter_var($_POST['id'] ?? null, FILTER_VALIDATE_INT);
    $status = (string)($_POST['status'] ?? '');
    $entity = (string)($_POST['entity'] ?? '');
    if (!$recordId || !in_array($status, $states, true)) $error = 'Choose a valid record and status.';
    elseif ($entity === 'request') {
      $target = rows(q("SELECT user_id FROM requests WHERE id=?", 'i', $recordId))[0] ?? null;
      q("UPDATE requests SET status=? WHERE id=?", 'si', $status, $recordId);
      if ($target) notify_user((int)$target['user_id'], 'Repair request update', "Your repair request #$recordId status is now $status.", 'track.php');
      $notice = 'Repair request status updated.';
    } elseif ($entity === 'order') {
      $target = rows(q("SELECT user_id FROM orders WHERE id=?", 'i', $recordId))[0] ?? null;
      q("UPDATE orders SET status=? WHERE id=?", 'si', $status, $recordId);
      if ($target) notify_user((int)$target['user_id'], 'Parts order update', "Your parts order #$recordId status is now $status.", 'track.php');
      $notice = 'Parts order status updated.';
    } else $error = 'Unknown record type.';
  } elseif (isset($_POST['brand'])) {
    $brand = trim((string)$_POST['brand']);
    $type = (string)($_POST['type'] ?? '');
    if ($brand === '' || !in_array($type, ['Car', 'Bike'], true)) $error = 'Enter a valid vehicle name and type.';
    else { q("INSERT INTO brands(name,type) VALUES(?,?)", 'ss', $brand, $type); $notice = 'Vehicle added.'; }
  } elseif (isset($_POST['part'])) {
    $brandId = filter_var($_POST['brand_id'] ?? null, FILTER_VALIDATE_INT);
    $part = trim((string)$_POST['part']);
    $price = filter_var($_POST['price'] ?? null, FILTER_VALIDATE_FLOAT);
    if (!$brandId || $part === '' || $price === false || $price <= 0) $error = 'Enter a valid vehicle, part name, and price.';
    else { q("INSERT INTO parts(brand_id,name,price) VALUES(?,?,?)", 'isd', $brandId, $part, (float)$price); $notice = 'Spare part added.'; }
  }
}
$sections = ['overview' => 'Overview', 'providers' => 'Providers', 'requests' => 'Repair requests', 'orders' => 'Parts orders', 'catalog' => 'Vehicle & parts'];
$statIcons = ['Users' => 'fa-users', 'Mechanics' => 'fa-screwdriver-wrench', 'Shops' => 'fa-store',
  'Repair requests' => 'fa-life-ring', 'Parts orders' => 'fa-box', 'Completed sales (₹)' => 'fa-indian-rupee-sign'];
$activeTab = (string)($_POST['active_tab'] ?? $_GET['tab'] ?? 'overview');
if (!isset($sections[$activeTab])) $activeTab = 'overview';
$stats = ['Users' => "SELECT COUNT(*) n FROM users WHERE role='user'", 'Mechanics' => "SELECT COUNT(*) n FROM users WHERE role='mechanic' AND approved=1",
  'Shops' => "SELECT COUNT(*) n FROM users WHERE role='shop' AND approved=1", 'Repair requests' => "SELECT COUNT(*) n FROM requests",
  'Parts orders' => "SELECT COUNT(*) n FROM orders", 'Completed sales (₹)' => "SELECT IFNULL(SUM(total),0) n FROM orders WHERE status='Completed'"];
foreach ($stats as $label => $sql) $stats[$label] = rows(q($sql))[0]['n'];
$prov = rows(q("SELECT * FROM users WHERE role IN('mechanic','shop') ORDER BY approved,id DESC"));
$brands = rows(q("SELECT b.*,COUNT(p.id) n FROM brands b LEFT JOIN parts p ON p.brand_id=b.id GROUP BY b.id ORDER BY b.type,b.name"));
$requests = rows(q("SELECT r.*,u.name AS customer,m.name AS mechanic FROM requests r JOIN users u ON u.id=r.user_id JOIN users m ON m.id=r.mechanic_id ORDER BY r.id DESC"));
$orders = rows(q("SELECT o.*,u.name AS customer,s.name AS shop FROM orders o JOIN users u ON u.id=o.user_id JOIN users s ON s.id=o.shop_id ORDER BY o.id DESC"));
$pendingProviders = count(array_filter($prov, function ($p) { return !(int)$p['approved']; }));
$statusClass = function ($status) {
  return ['Pending' => 'bg-warning text-dark', 'Accepted' => 'bg-primary', 'On the Way' => 'bg-info text-dark',
    'Completed' => 'bg-success', 'Rejected' => 'bg-danger'][$status] ?? 'bg-secondary';
};
$sectionIcons = ['overview' => 'fa-gauge-high', 'providers' => 'fa-user-check', 'requests' => 'fa-screwdriver-wrench',
  'orders' => 'fa-box-open', 'catalog' => 'fa-gears'];
require '../includes/header.php'; ?>
<div class="container-fluid admin-shell my-4"><div class="mb-3 d-flex gap-2 flex-wrap"><a class="btn btn-outline-dark" href="reports.php">Admin reports</a><a class="btn btn-amber" href="../billing.php">Create / view invoices</a></div>
<header class="admin-hero mb-3">
<div><span class="admin-kicker">ONWAY ASSIST <span> / CONTROL CENTER</span></span><h2 class="fw-bold mb-1">Admin workspace</h2>
<p class="mb-0">Manage providers, service activity, and the vehicle catalog.</p></div>
<span class="admin-role"><i class="fa-solid fa-shield-halved"></i> Administrator</span>
</header>
<?php if ($notice): ?><div class="alert alert-success py-2"><?= h($notice) ?></div><?php endif; ?>
<?php if ($error): ?><div class="alert alert-danger py-2"><?= h($error) ?></div><?php endif; ?>
<section class="admin-workflow card p-3 mb-3">
<div class="d-flex justify-content-between align-items-center mb-2"><div><h5 class="fw-bold mb-0">Management steps</h5><small class="text-muted">Choose a section to get started</small></div>
<span class="small text-muted">01 — 05</span></div>
<nav class="admin-tab-grid" role="tablist" aria-label="Admin sections">
<?php $step = 0; foreach ($sections as $id => $label): $step++; ?>
<button class="admin-tab-button <?= $activeTab === $id ? 'active' : '' ?>" data-section="<?= h($id) ?>" id="<?= h($id) ?>-tab" data-bs-toggle="pill" data-bs-target="#<?= h($id) ?>" type="button" role="tab" aria-controls="<?= h($id) ?>" aria-selected="<?= $activeTab === $id ? 'true' : 'false' ?>">
<span class="admin-tab-icon"><i class="fa-solid <?= h($sectionIcons[$id]) ?>"></i></span>
<span class="admin-tab-label"><small>STEP 0<?= $step ?></small><strong><?= h($label) ?></strong></span>
<?php if ($id === 'providers' && $pendingProviders): ?><span class="admin-tab-count"><?= $pendingProviders ?></span>
<?php elseif ($id === 'requests' && $requests): ?><span class="admin-tab-count"><?= count($requests) ?></span>
<?php elseif ($id === 'orders' && $orders): ?><span class="admin-tab-count"><?= count($orders) ?></span><?php endif; ?>
</button>
<?php endforeach; ?>
</nav>
<p class="small text-muted mb-0 mt-2">Only the selected section is shown below.</p>
</section>
<main>
<div class="tab-content">
<section class="tab-pane fade <?= $activeTab === 'overview' ? 'show active' : '' ?>" id="overview" role="tabpanel" aria-labelledby="overview-tab">
<div class="card p-3 p-md-4 mb-3"><h5 class="fw-bold mb-1">Overview</h5><p class="text-muted mb-0">Review platform activity, then use the numbered workflow to manage providers, service requests, orders, and catalog data.</p></div>
<div class="row g-3"><?php foreach ($stats as $label => $value): ?><div class="col-6 col-xl-4"><div class="stat admin-stat"><div class="admin-stat-top"><i class="fa-solid <?= h($statIcons[$label]) ?>"></i><b><?= number_format($value) ?></b></div><div class="small"><?= h($label) ?></div></div></div><?php endforeach; ?></div>
<div class="card p-3 mt-3"><h6 class="fw-bold">Suggested workflow</h6><ol class="mb-0 ps-3">
<li>Approve registered mechanics and shops.</li><li>Review and update repair requests.</li><li>Approve or update parts deliveries.</li><li>Add vehicle models and spare parts to the catalog.</li></ol></div>
</section>

<section class="tab-pane fade <?= $activeTab === 'providers' ? 'show active' : '' ?>" id="providers" role="tabpanel" aria-labelledby="providers-tab">
<div class="card p-3"><div class="d-flex justify-content-between align-items-center mb-3"><div><h5 class="fw-bold mb-1">Providers</h5><p class="text-muted small mb-0">Approve new mechanics and shops, or suspend an active listing.</p></div><span class="badge text-bg-warning"><?= $pendingProviders ?> waiting</span></div>
<?php if (!$prov): ?><p class="text-muted mb-0">No providers have registered yet.</p><?php else: ?><div class="admin-table-scroll table-responsive"><table class="table table-hover align-middle mb-0"><thead><tr><th>Name</th><th>Type</th><th>Phone</th><th>Approval</th><th>Action</th></tr></thead><tbody>
<?php foreach ($prov as $p): ?><tr><td class="fw-semibold"><?= h($p['name']) ?></td><td><?= h(ucfirst($p['role'])) ?></td><td><?= h($p['phone']) ?></td><td><span class="badge <?= $p['approved'] ? 'text-bg-success' : 'text-bg-warning' ?>"><?= $p['approved'] ? 'Approved' : 'Waiting' ?></span></td>
<td><form method="post"><input type="hidden" name="active_tab" value="providers"><input type="hidden" name="id" value="<?= (int)$p['id'] ?>"><input type="hidden" name="approve" value="<?= 1 - (int)$p['approved'] ?>">
<button class="btn btn-sm <?= $p['approved'] ? 'btn-outline-danger' : 'btn-amber' ?>"><?= $p['approved'] ? 'Suspend' : 'Approve' ?></button></form></td></tr><?php endforeach; ?>
</tbody></table></div><?php endif; ?></div>
</section>

<section class="tab-pane fade <?= $activeTab === 'requests' ? 'show active' : '' ?>" id="requests" role="tabpanel" aria-labelledby="requests-tab">
<div class="card p-3"><div class="mb-3"><h5 class="fw-bold mb-1">Repair requests</h5><p class="text-muted small mb-0">Review the customer's issue and map pin; update the request status.</p></div>
<?php if (!$requests): ?><p class="text-muted mb-0">No repair requests yet.</p><?php else: ?><div class="admin-table-scroll table-responsive"><table class="table table-hover align-middle mb-0"><thead><tr><th>Customer / issue</th><th>Mechanic</th><th>Location</th><th>Status</th><th>Update</th></tr></thead><tbody>
<?php foreach ($requests as $r): ?><tr><td><b><?= h($r['customer']) ?></b><br><small><?= h($r['issue']) ?></small></td><td><?= h($r['mechanic']) ?></td>
<td><a target="_blank" rel="noopener" href="https://www.openstreetmap.org/?mlat=<?= (float)$r['lat'] ?>&mlon=<?= (float)$r['lng'] ?>#map=16/<?= (float)$r['lat'] ?>/<?= (float)$r['lng'] ?>">View pin</a></td>
<td><span class="badge <?= $statusClass($r['status']) ?>"><?= h($r['status']) ?></span></td><td><form method="post" class="d-flex gap-2"><input type="hidden" name="active_tab" value="requests"><input type="hidden" name="entity" value="request"><input type="hidden" name="id" value="<?= (int)$r['id'] ?>">
<select class="form-select form-select-sm" name="status"><?php foreach ($states as $state): ?><option value="<?= h($state) ?>" <?= $state === $r['status'] ? 'selected' : '' ?>><?= h($state) ?></option><?php endforeach; ?></select><button class="btn btn-sm btn-navy" name="update_status" value="1">Save</button></form></td></tr><?php endforeach; ?>
</tbody></table></div><?php endif; ?></div>
</section>

<section class="tab-pane fade <?= $activeTab === 'orders' ? 'show active' : '' ?>" id="orders" role="tabpanel" aria-labelledby="orders-tab">
<div class="card p-3"><div class="mb-3"><h5 class="fw-bold mb-1">Parts orders</h5><p class="text-muted small mb-0">Review the shop, delivery address, and location pin; update the order status.</p></div>
<?php if (!$orders): ?><p class="text-muted mb-0">No parts orders yet.</p><?php else: ?><div class="admin-table-scroll table-responsive"><table class="table table-hover align-middle mb-0"><thead><tr><th>Order</th><th>Customer / address</th><th>Shop</th><th>Pin</th><th>Status</th><th>Update</th></tr></thead><tbody>
<?php foreach ($orders as $o): ?><tr><td>#<?= (int)$o['id'] ?><br>₹<?= number_format($o['total']) ?> COD</td><td><b><?= h($o['customer']) ?></b><br><small><?= h($o['address']) ?></small></td><td><?= h($o['shop']) ?></td>
<td><?php if ($o['delivery_lat'] !== null && $o['delivery_lng'] !== null): ?><a target="_blank" rel="noopener" href="https://www.openstreetmap.org/?mlat=<?= (float)$o['delivery_lat'] ?>&mlon=<?= (float)$o['delivery_lng'] ?>#map=16/<?= (float)$o['delivery_lat'] ?>/<?= (float)$o['delivery_lng'] ?>">View pin</a><?php else: ?>Not set<?php endif; ?></td>
<td><span class="badge <?= $statusClass($o['status']) ?>"><?= h($o['status']) ?></span></td><td><form method="post" class="d-flex gap-2"><input type="hidden" name="active_tab" value="orders"><input type="hidden" name="entity" value="order"><input type="hidden" name="id" value="<?= (int)$o['id'] ?>">
<select class="form-select form-select-sm" name="status"><?php foreach ($states as $state): ?><option value="<?= h($state) ?>" <?= $state === $o['status'] ? 'selected' : '' ?>><?= h($state) ?></option><?php endforeach; ?></select><button class="btn btn-sm btn-navy" name="update_status" value="1">Save</button></form></td></tr><?php endforeach; ?>
</tbody></table></div><?php endif; ?></div>
</section>

<section class="tab-pane fade <?= $activeTab === 'catalog' ? 'show active' : '' ?>" id="catalog" role="tabpanel" aria-labelledby="catalog-tab">
<div class="card p-3 mb-3"><h5 class="fw-bold mb-1">Vehicle &amp; parts catalog</h5><p class="text-muted small mb-0">Add vehicle models first, then add compatible spare parts and prices.</p></div>
<div class="row g-3 mb-3"><div class="col-xl-6"><div class="card p-3 h-100"><h6 class="fw-bold">Add vehicle brand / model</h6><form method="post"><input type="hidden" name="active_tab" value="catalog">
<label class="form-label" for="vehicleName">Vehicle name</label><input id="vehicleName" class="form-control mb-2" name="brand" placeholder="e.g. Honda Activa 6G" required>
<label class="form-label" for="vehicleType">Vehicle type</label><select class="form-select mb-3" id="vehicleType" name="type"><option>Car</option><option>Bike</option></select><button class="btn btn-navy">Add vehicle</button></form></div></div>
<div class="col-xl-6"><div class="card p-3 h-100"><h6 class="fw-bold">Add spare part</h6><form method="post"><input type="hidden" name="active_tab" value="catalog">
<label class="form-label" for="partVehicle">Vehicle</label><select class="form-select mb-2" id="partVehicle" name="brand_id" required><?php foreach ($brands as $b): ?><option value="<?= (int)$b['id'] ?>"><?= h($b['name']) ?> (<?= (int)$b['n'] ?> parts)</option><?php endforeach; ?></select>
<label class="form-label" for="partName">Part name</label><input id="partName" class="form-control mb-2" name="part" placeholder="e.g. Front brake pad set" required>
<label class="form-label" for="partPrice">Price (₹)</label><input id="partPrice" class="form-control mb-3" name="price" type="number" min="1" step="0.01" placeholder="Price" required><button class="btn btn-amber">Add part</button></form></div></div></div>
<div class="card p-3"><h6 class="fw-bold">Current vehicles and catalog size</h6><div class="admin-table-scroll table-responsive"><table class="table table-hover align-middle mb-0"><thead><tr><th>Vehicle</th><th>Type</th><th>Parts</th></tr></thead><tbody>
<?php foreach ($brands as $b): ?><tr><td><?= h($b['name']) ?></td><td><?= h($b['type']) ?></td><td><?= (int)$b['n'] ?></td></tr><?php endforeach; ?>
</tbody></table></div></div>
</section>
</div></main></div>
<?php require '../includes/footer.php'; ?>
