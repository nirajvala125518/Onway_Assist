<?php
require 'config.php'; need('user','mechanic','shop','admin'); $uid=(int)$_SESSION['uid'];
if(isset($_GET['read'])) { q("UPDATE notifications SET is_read=1 WHERE id=? AND user_id=?",'ii',(int)$_GET['read'],$uid); header('Location: notifications.php'); exit; }
if(isset($_GET['all'])) { q("UPDATE notifications SET is_read=1 WHERE user_id=?",'i',$uid); header('Location: notifications.php'); exit; }
$list=rows(q("SELECT * FROM notifications WHERE user_id=? ORDER BY created_at DESC LIMIT 100",'i',$uid));
require 'includes/header.php'; ?>
<div class="container my-4" style="max-width:850px"><div class="d-flex justify-content-between align-items-center"><h3 class="fw-bold">Notifications</h3><a class="btn btn-sm btn-outline-dark" href="?all=1">Mark all as read</a></div><?php if(!$list): ?><div class="card p-4">You have no notifications yet.</div><?php endif; ?><?php foreach($list as $n): ?><div class="card p-3 mb-2 <?= $n['is_read']?'':'border border-warning' ?>"><div class="d-flex justify-content-between gap-2"><b><?= h($n['title']) ?></b><small class="text-muted"><?= h($n['created_at']) ?></small></div><p class="mb-2"><?= h($n['message']) ?></p><div class="d-flex gap-3 small"><?php if($n['link']): ?><a href="<?= h($n['link']) ?>">Open</a><?php endif; ?><?php if(!$n['is_read']): ?><a href="?read=<?= (int)$n['id'] ?>">Mark as read</a><?php else: ?><span class="text-muted">Read</span><?php endif; ?></div></div><?php endforeach; ?></div>
<?php require 'includes/footer.php'; ?>
