<?php defined('ADMIN_PAGES') || exit;
if ($page==='dashboard'):
    $metrics = [
        'Total revenue'=>money($db->query("SELECT COALESCE(SUM(total),0) FROM orders WHERE payment_status='Paid'")->fetchColumn()),
        'Orders'=>$db->query('SELECT COUNT(*) FROM orders')->fetchColumn(),
        'Products'=>$db->query('SELECT COUNT(*) FROM products')->fetchColumn(),
        'Customers'=>$db->query("SELECT COUNT(*) FROM users WHERE role='customer'")->fetchColumn()
    ]; ?>
<h1>Dashboard</h1><div class="row g-3 mb-5">
<?php foreach ($metrics as $name=>$value): ?><div class="col-md-3"><div class="metric"><?=$name?><h2><?=$value?></h2></div></div><?php endforeach ?>
</div><?php endif ?>
<?php if ($page==='dashboard'||$page==='orders'): ?>
<h2><?=$page==='dashboard'?'Recent orders':'All orders'?></h2>
<div class="table-responsive"><table class="table"><thead><tr><th>Order</th><th>Customer</th><th>Date</th><th>Status</th><th>Payment</th><th>Total</th></tr></thead><tbody>
<?php foreach ($db->query('SELECT o.*,u.name FROM orders o JOIN users u ON u.id=o.user_id ORDER BY o.id DESC'.($page==='dashboard'?' LIMIT 5':'')) as $o): ?>
<tr><td><a href="?p=order&amp;id=<?=$o['id']?>">View #<?=$o['id']?></a></td><td><?=h($o['name'])?></td>
<td><?=$o['created_at']?></td><td><?=$o['status']?></td><td><?=$o['payment_status']?></td><td><?=money($o['total'])?></td></tr>
<?php endforeach ?></tbody></table></div>
<?php else:
$isProduct = $page==='products';
$label = $isProduct?'product':'category';
$edit = $id ? $db->one("SELECT * FROM $page WHERE id=?",[$id]) : null;
?>
<h1><?=ucfirst($page)?></h1>
<div class="row g-4">
<div class="col-lg-4"><form class="editor" method="post" enctype="multipart/form-data">
<h2><?=$edit?'Edit':'New'?> <?=$label?></h2>
<?=token('save',$edit['id']??0)?><input type="hidden" name="type" value="<?=$page?>">
<label>Name<input class="form-control" name="name" maxlength="100" value="<?=h($edit['name']??'')?>" required></label>
<label>Description<textarea class="form-control" name="description" maxlength="5000" required><?=h($edit['description']??'')?></textarea></label>
<?php if ($isProduct): ?>
<label>Category<select name="category_id" class="form-select" required>
<?php foreach ($categories as $c): ?><option value="<?=$c['id']?>" <?=($edit['category_id']??0)==$c['id']?'selected':''?>><?=h($c['name'])?></option><?php endforeach ?>
</select></label>
<label>Price (JD)<input class="form-control" name="price" type="number" min="0.01" max="99999999.99" step="0.01" value="<?=h($edit['price']??'')?>" required></label>
<label>Stock<input class="form-control" name="stock" type="number" min="0" max="9999999" value="<?=h($edit['stock']??'')?>" required></label>
<?php endif ?>
<label>Image · JPG, PNG or WebP up to 2 MB
<input class="form-control" type="file" name="image" accept="image/jpeg,image/png,image/webp" <?=$edit?'':'required'?>></label>
<?php if ($edit): ?><p>Leave blank to keep the current image.</p><?php endif ?>
<button class="btn">Save <?=$label?></button> <?php if ($edit): ?><a href="?p=<?=$page?>">Cancel</a><?php endif ?>
</form></div>
<div class="col-lg-8 table-responsive"><table class="table align-middle">
<thead><tr><th>Image</th><th>Details</th><?php if ($isProduct): ?><th>Price</th><th>Stock</th><?php endif ?><th>Actions</th></tr></thead><tbody>
<?php foreach ($db->query($isProduct?'SELECT p.*,c.name category FROM products p JOIN categories c ON p.category_id=c.id ORDER BY p.id DESC':'SELECT * FROM categories ORDER BY id DESC') as $row): ?>
<tr><td><img class="thumb" src="../<?=h($row['image'])?>" alt="<?=h($row['name'])?>"></td>
<td><strong><?=h($row['name'])?></strong><br><?=h($row['description'])?>
<?php if ($isProduct): ?><br><?=h($row['category'])?></td><td><?=money($row['price'])?></td><td><?=$row['stock']?><?php endif ?></td>
<td><a href="?p=<?=$page?>&amp;id=<?=$row['id']?>">Edit</a>
<details><summary>Delete</summary><form method="post"><?=token('delete',$row['id'])?><input type="hidden" name="type" value="<?=$page?>"><button class="link">Confirm deletion</button></form></details>
</td></tr>
<?php endforeach ?></tbody></table></div></div>
<?php endif ?>
