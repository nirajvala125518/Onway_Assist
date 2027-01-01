<?php
require 'config.php'; need('user');
$uid=(int)$_SESSION['uid'];
$items=rows(q("SELECT r.*,m.name AS mechanic,m.phone AS mechanic_phone,i.id AS invoice_id,i.total AS invoice_total,rv.rating AS my_rating FROM requests r JOIN users m ON m.id=r.mechanic_id LEFT JOIN invoices i ON i.request_id=r.id LEFT JOIN reviews rv ON rv.request_id=r.id WHERE r.user_id=? ORDER BY r.created DESC",'i',$uid));
require 'includes/header.php'; ?>
<div class="container my-4" style="max-width:900px"><h3 class="fw-bold">Service history</h3><p class="text-muted">Your previous and current vehicle repair requests.</p>
<?php if(!$items): ?><div class="card p-4">No service requests yet. <a href="index.php">Find a nearby mechanic</a>.</div><?php endif; ?>
<?php foreach($items as $r): ?><div class="card p-3 mb-3 shadow-sm"><div class="d-flex justify-content-between flex-wrap gap-2"><div><b>Request #<?= (int)$r['id'] ?> · <?= h($r['mechanic']) ?></b><div class="small text-muted"><?= h($r['created']) ?> · <?= h($r['issue']) ?></div></div><span class="badge text-bg-<?= $r['status']==='Completed'?'success':($r['status']==='Rejected'?'danger':'primary') ?> align-self-start"><?= h($r['status']) ?></span></div>
<div class="mt-2 d-flex flex-wrap gap-2"><?php if($r['invoice_id']): ?><a class="btn btn-sm btn-outline-success" href="billing.php">Invoice <?= (int)$r['invoice_id'] ?> · <?= money($r['invoice_total']) ?></a><?php endif; ?><?php if($r['status']==='Completed' && !$r['my_rating']): ?><a class="btn btn-sm btn-amber" href="review.php?request_id=<?= (int)$r['id'] ?>">Rate mechanic</a><?php elseif($r['my_rating']): ?><span class="small text-muted">Your rating: <?= (int)$r['my_rating'] ?>/5</span><?php endif; ?><a class="btn btn-sm btn-outline-dark" href="tel:<?= h($r['mechanic_phone']) ?>">Contact mechanic</a></div></div><?php endforeach; ?></div>
<?php require 'includes/footer.php'; ?>
