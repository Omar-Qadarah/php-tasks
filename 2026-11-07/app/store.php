<?php defined('ADMIN_PAGES') || exit;
if ($page==='shop'):
    $q = is_string($_GET['q']??null)?mb_substr(trim($_GET['q']),0,100):'';
    $cat = filter_var($_GET['cat']??0,FILTER_VALIDATE_INT) ?: 0;
    $products = $db->query('SELECT * FROM products WHERE LOCATE(?, name)>0 AND (?=0 OR category_id=?) ORDER BY id',[$q,$cat,$cat])->fetchAll();
    if (!$q && !$cat): ?>
<section class="hero" data-enter>
<div><small>FORMA &nbsp; / &nbsp; HOME COLLECTION</small>
<h1>Room to<br>slow down.</h1>
<a class="btn" href="#collection">Shop the collection &nbsp; ↓</a></div>
<img src="assets/0.jpg" alt="Sunlit living room with natural wood and linen furniture">
</section>
<?php endif ?>
<section id="collection">
<div class="bar"><h2>Shop furniture</h2>
<form method="get" class="d-flex gap-2" action="./#collection">
<input type="hidden" name="cat" value="<?=$cat?>">
<input class="form-control" name="q" aria-label="Search products" placeholder="Search by name" value="<?=h($q)?>">
<button class="btn">Search</button></form></div>
<div class="filters">
<?php foreach (array_merge([['id'=>0,'name'=>'All pieces']],$categories) as $c): ?>
<a class="<?=$cat==$c['id']?'active':''?>" href="?cat=<?=$c['id']?>&amp;q=<?=rawurlencode($q)?>#collection">
<?php if ($c['id']): ?><img src="<?=h($c['image'])?>" alt=""><?php endif ?><?=h($c['name'])?></a>
<?php endforeach ?></div>
<?php if (!$products): ?><p>No matching pieces. <a href="./#collection">Clear filters</a></p><?php endif ?>
<div class="row g-4">
<?php foreach ($products as $p): ?>
<article class="col-md-6 col-lg-4">
<a class="piece" href="?p=product&amp;id=<?=$p['id']?>">
<div><img src="<?=h($p['image'])?>" alt="<?=h($p['name'])?>"></div>
<div class="bar"><h3><?=h($p['name'])?></h3><span><?=money($p['price'])?></span></div>
<?php if (!$p['stock']): ?>Sold out<?php endif ?></a></article>
<?php endforeach ?></div></section>
<?php elseif ($page==='product'): ?>
<a href="./#collection">← Collection</a>
<section class="row g-5 align-items-center mt-1">
<div class="col-md-6"><img class="detail" src="<?=h($product['image'])?>" alt="<?=h($product['name'])?>"></div>
<div class="col-md-6"><h1><?=h($product['name'])?></h1>
<h3><?=money($product['price'])?></h3><p><?=nl2br(h($product['description']))?></p>
<p><?=$product['stock']?> available</p>
<?php if ($product['stock']): ?>
<form method="post" class="d-flex gap-2"><?=token('add',$id)?>
<input type="number" class="form-control qty" aria-label="Quantity" name="quantity" min="1" max="<?=min(999,$product['stock'])?>" value="1" required>
<button class="btn">Add to bag</button></form><?php endif ?></div></section>
<?php elseif (in_array($page,['login','register'])): $new=$page==='register'; ?>
<section class="panel"><h1><?=$new?'Create account':'Sign in'?></h1>
<?php if ($user): ?><a href="?p=profile">View profile</a><?php else: ?>
<form method="post"><?=token($page)?>
<?php if ($new): ?><label>Name<input class="form-control" name="name" maxlength="100" required></label><?php endif ?>
<label>Email<input type="email" class="form-control" name="email" maxlength="190" required></label>
<label>Password<input type="password" class="form-control" name="password" minlength="8" maxlength="72" required></label>
<button class="btn w-100 mb-3"><?=$new?'Register':'Sign in'?></button>
<a href="?p=<?=$new?'login':'register'?>"><?=$new?'Sign in instead':'Create account'?></a></form>
<?php endif ?></section>
<?php elseif ($page==='profile'): ?>
<div class="bar"><h1><?=h($user['name'])?></h1><form method="post"><?=token('logout')?><button class="btn">Sign out</button></form></div>
<p><?=h($user['email'])?></p><h2>Your orders</h2>
<?php $orders=$db->query('SELECT * FROM orders WHERE user_id=? ORDER BY id DESC',[$user['id']])->fetchAll();
if (!$orders): ?><p>No orders yet. <a href="./#collection">Browse furniture</a></p><?php endif ?>
<?php foreach ($orders as $o): ?><a class="bar line" href="?p=receipt&amp;id=<?=$o['id']?>">Order #<?=$o['id']?> · <?=$o['status']?> <span><?=money($o['total'])?></span></a><?php endforeach ?>
<?php else: ?>
<h1><?=$page==='cart'?'Your bag':'Checkout'?></h1>
<?php if (!$items): ?><p>Your bag is empty. <a href="./#collection">Continue shopping</a></p>
<?php else: ?>
<?php foreach ($items as $i): ?>
<div class="line bar"><div><img class="thumb" src="<?=h($i['image'])?>" alt=""> <?=h($i['name'])?> · <?=money($i['price'])?> × <?=$i['quantity']?></div>
<?php if ($page==='cart'): ?>
<div class="d-flex gap-2 flex-wrap">
<form method="post" class="d-flex gap-2"><?=token('update',$i['id'])?>
<input class="form-control qty" aria-label="Quantity" name="quantity" type="number" min="1" max="<?=min(999,$i['stock'])?>" value="<?=$i['quantity']?>" required>
<button class="btn">Update</button></form><form method="post"><?=token('remove',$i['id'])?><button class="link">Remove</button></form></div>
<?php endif ?><strong><?=money($i['subtotal']/100)?></strong></div>
<?php endforeach ?>
<p class="mt-4">Subtotal <?=money($total/100)?> · Free delivery</p>
<h3>Total <?=money($total/100)?></h3>
<?php if ($page==='cart'): ?><a class="btn" href="?p=checkout">Checkout</a> &nbsp; <a href="./#collection">Continue shopping</a>
<?php else: ?>
<form method="post" class="panel"><?=token('checkout')?>
<input type="hidden" name="total" value="<?=$total?>">
<h2>Delivery details</h2>
<label>Recipient<input class="form-control" name="recipient" value="<?=h($user['name'])?>" maxlength="100" required></label>
<label>Phone<input class="form-control" name="phone" type="tel" maxlength="25" required></label>
<label>City, street and building<textarea class="form-control" name="address" maxlength="500" required></textarea></label>
<label><input type="radio" name="payment" value="COD" checked> Cash on delivery</label>
<button class="btn">Place order</button> &nbsp; <a href="?p=cart">Edit bag</a></form>
<?php endif; endif; endif ?>
