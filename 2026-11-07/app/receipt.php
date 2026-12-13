<?php defined('ADMIN_PAGES') || exit; ?>
<h1><?=$admin?'Order':'Order confirmation'?> #<?=$id?></h1>
<p><?=h($order['created_at'])?> · <?=$order['status']?> · Cash on delivery · <?=$order['payment_status']?></p>
<h3>Delivery to <?=h($order['recipient'])?></h3>
<p><?=h($order['email'])?> · <?=h($order['phone'])?><br><?=h($order['address'])?></p>
<?php foreach ($db->query('SELECT * FROM order_items WHERE order_id=?',[$id]) as $line): ?>
<div class="bar line"><span><?=h($line['product_name'])?> × <?=$line['quantity']?> at <?=money($line['unit_price'])?></span>
<strong><?=money($line['quantity']*$line['unit_price'])?></strong></div>
<?php endforeach ?>
<h2 class="mt-4">Total <?=money($order['total'])?></h2>
<?php if ($admin && $order['status']!=='Delivered'): ?>
<form method="post"><?=token('status',$id)?>
<label>Order status<select class="form-select" name="status">
<?php foreach (Admin::STATES as $state): ?><option <?=$state===$order['status']?'selected':''?>><?=$state?></option><?php endforeach ?>
</select></label><p>Choose Delivered only after collecting cash. This marks the order Paid and closes it.</p>
<button class="btn">Update status</button></form>
<?php endif ?>
<a class="d-inline-block mt-4" href="?p=<?=$admin?'orders':'profile'?>">Back to orders</a>
