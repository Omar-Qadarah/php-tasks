<?php defined('ADMIN_PAGES') || exit; ?>
<!doctype html>
<html lang="en" data-type="product">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<meta name="description" content="Explore furniture, lighting and decor from Forma. Pay in cash on delivery.">
<meta name="page-type" content="product"><meta name="site-kind" content="other">
<title>Forma | <?=ucfirst($page)?></title>
<link rel="stylesheet" href="<?=$base?>assets/bootstrap.min.css">
<link rel="stylesheet" href="<?=$base?>assets/shop.css">
</head>
<body>
<a class="visually-hidden-focusable" href="#main">Skip to content</a>
<header><nav class="wrap">
<a class="logo" href="<?=$base?>">forma<span>.</span></a>
<?php if ($admin): ?>
<?php foreach (['dashboard','products','categories','orders'] as $link): ?>
<a href="?p=<?=$link?>"><?=ucfirst($link)?></a>
<?php endforeach ?>
<a href="../">Store</a>
<?php else: ?>
<a href="./#collection">Shop</a>
<?php if (($user['role']??'')==='admin'): ?><a href="admin/">Admin</a><?php endif ?>
<a href="?p=<?=$user?'profile':'login'?>"><?=$user?'Account':'Sign in'?></a>
<a class="bag" href="?p=cart">Bag (<?=array_sum($_SESSION['cart']??[])?>)</a>
<?php endif ?>
</nav></header>
<main id="main" class="wrap">
<?php if ($error): ?><div role="alert" class="alert alert-danger"><?=h($error)?></div><?php endif ?>
<?php require __DIR__.'/'.(in_array($page,['receipt','order'])?'receipt':($admin?'manage':'store')).'.php'; ?>
</main>
<footer class="wrap">Forma &nbsp; / &nbsp; Furniture and lighting <span>Cash on delivery</span></footer>
</body></html>
