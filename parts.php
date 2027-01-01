<?php require 'config.php';
$type = in_array($_GET['type'] ?? '', ['Bike', 'Car'], true) ? $_GET['type'] : '';
$search = trim((string)($_GET['q'] ?? ''));
$brands = $type
    ? rows(q("SELECT * FROM brands WHERE type=? ORDER BY name", 's', $type))
    : rows(q("SELECT * FROM brands ORDER BY type,name"));
$b = (int)($_GET['b'] ?? ($brands[0]['id'] ?? 0));
if ($b && !in_array($b, array_map('intval', array_column($brands, 'id')), true)) $b = (int)($brands[0]['id'] ?? 0);

if (isset($_GET['add'])) {
  $partId = (int)$_GET['add'];
  if ($partId > 0 && rows(q("SELECT id FROM parts WHERE id=?", 'i', $partId))) {
    $_SESSION['cart'][$partId] = ($_SESSION['cart'][$partId] ?? 0) + 1;
  }
  $return = ['b' => $b];
  if ($type) $return['type'] = $type;
  if ($search !== '') $return['q'] = $search;
  header('Location: parts.php?' . http_build_query($return)); exit;
}

if ($search !== '') {
  $pattern = '%' . $search . '%';
  $parts = rows(q("SELECT p.*,b.name AS vehicle_name,b.type AS vehicle_type FROM parts p
    JOIN brands b ON b.id=p.brand_id
    WHERE (p.name LIKE ? OR b.name LIKE ?) AND (?='' OR b.type=?)
    ORDER BY b.type,b.name,p.name", 'ssss', $pattern, $pattern, $type, $type));
} else {
  $parts = $b
    ? rows(q("SELECT p.*,b.name AS vehicle_name,b.type AS vehicle_type FROM parts p JOIN brands b ON b.id=p.brand_id WHERE p.brand_id=? ORDER BY p.name", 'i', $b))
    : [];
}
require 'includes/header.php'; ?>
<div class="container my-4">
<h4 class="fw-bold">Indian car &amp; bike spare parts</h4>
<p class="text-muted">Browse common service parts by vehicle or search for a part such as tyre, clutch, coolant, or indicator.</p>
<div class="btn-group mb-3">
<a class="btn <?= $type === '' ? 'btn-amber' : 'btn-outline-dark' ?>" href="parts.php">All vehicles</a>
<a class="btn <?= $type === 'Bike' ? 'btn-amber' : 'btn-outline-dark' ?>" href="?type=Bike">Bikes &amp; scooters</a>
<a class="btn <?= $type === 'Car' ? 'btn-amber' : 'btn-outline-dark' ?>" href="?type=Car">Cars</a>
</div>
<form method="get" class="input-group mb-3">
<?php if ($type): ?><input type="hidden" name="type" value="<?= h($type) ?>"><?php endif; ?>
<input class="form-control" type="search" name="q" value="<?= h($search) ?>" placeholder="Search parts or vehicle model">
<button class="btn btn-navy" type="submit"><i class="fa-solid fa-magnifying-glass"></i> Search parts</button>
</form>
<?php if ($search === ''): ?>
<div class="d-flex flex-wrap gap-2 mb-3"><?php foreach ($brands as $x): ?>
<a class="btn btn-sm <?= $x['id'] == $b ? 'btn-amber' : 'btn-outline-dark' ?>" href="?<?= http_build_query(['type' => $type, 'b' => $x['id']]) ?>">
<i class="fa-solid fa-<?= $x['type'] == 'Car' ? 'car' : 'motorcycle' ?>"></i> <?= h($x['name']) ?></a><?php endforeach; ?></div>
<?php endif; ?>
<?php if (!$parts): ?><p class="text-muted">No matching parts found. Try another part name or vehicle.</p><?php else: ?>
<div class="row g-3"><?php foreach ($parts as $p): ?><div class="col-md-4"><div class="card p-3 h-100 shadow-sm">
<i class="fa-solid fa-gears fa-2x text-amber mb-2"></i><b><?= h($p['name']) ?></b>
<small class="text-muted"><?= h($p['vehicle_name']) ?></small>
<div class="d-flex justify-content-between align-items-center mt-auto pt-2"><span class="fw-bold">₹<?= number_format($p['price']) ?></span>
<a class="btn btn-sm btn-navy" href="?<?= http_build_query(['add' => $p['id'], 'b' => $p['brand_id'], 'type' => $type, 'q' => $search]) ?>"><i class="fa-solid fa-cart-plus"></i> Add to cart</a></div></div></div><?php endforeach; ?></div>
<?php endif; ?></div>
<?php require 'includes/footer.php'; ?>
