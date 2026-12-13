<?php
require __DIR__.'/app/Database.php';
require __DIR__.'/app/Auth.php';
require __DIR__.'/app/Media.php';
require __DIR__.'/app/Admin.php';
require __DIR__.'/app/Cart.php';

const ADMIN_PAGES = ['dashboard','products','categories','orders','order'];
$admin = defined('ADMIN_AREA');
$base = $admin ? '../' : './';
$path = dirname($_SERVER['SCRIPT_NAME'],$admin?2:1);
session_name('forma_session');
session_start(['cookie_httponly'=>true,'cookie_samesite'=>'Lax','use_strict_mode'=>true,
    'cookie_secure'=>!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS']!=='off',
    'cookie_path'=>rtrim(str_replace('\\','/',$path),'/').'/']);
header('X-Content-Type-Options: nosniff');
header("Content-Security-Policy: default-src 'self'; img-src 'self' data:; frame-ancestors 'none'; form-action 'self'; base-uri 'none'");
header('Cache-Control: no-store');

function h($s): string { return htmlspecialchars((string)$s,ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8'); }
function money($n): string { return number_format((float)$n,2).' JD'; }
function positive($n): int {
    return filter_var($n,FILTER_VALIDATE_INT,['options'=>['min_range'=>1]]) ?: throw new DomainException('Invalid number.');
}
function field(string $key,int $max): string {
    $v = $_POST[$key] ?? '';
    if (!is_string($v) || trim($v)==='' || mb_strlen($v)>$max)
        throw new DomainException("Check the $key field (maximum $max characters).");
    return trim($v);
}
function go(string $url): never { header('Location: '.$url,true,303); exit; }
function token(string $action,int $id=0): string {
    return '<input type="hidden" name="csrf" value="'.h($_SESSION['csrf']).'">
        <input type="hidden" name="action" value="'.h($action).'">
        <input type="hidden" name="id" value="'.$id.'">';
}
function stop(int $code,string $message): never { http_response_code($code); exit(h($message)); }

try {
    $db = new Database();
    $auth = new Auth($db);
    $user = $auth->current();
} catch (PDOException $e) {
    stop(503,'Database unavailable. Import database.sql and check the connection settings in README.md.');
}
if ($admin && ($user['role'] ?? '')!=='admin') stop(403,'Administrator access required.');
$page = $_GET['p'] ?? ($admin?'dashboard':'shop');
if (!in_array($page,$admin?ADMIN_PAGES:['shop','product','cart','checkout','receipt','login','register','profile'],true))
    stop(404,'Page not found.');
if (!$user && in_array($page,['profile','checkout','receipt'])) go('?p=login');
$_SESSION['csrf'] ??= bin2hex(random_bytes(32));
$cart = new Cart($db);
$error = '';
if ($_SERVER['REQUEST_METHOD']==='POST') {
    if (!$_POST) stop(413,'Upload too large. Choose an image up to 2 MB.');
    if (!is_string($_POST['csrf'] ?? null) || !hash_equals($_SESSION['csrf'],$_POST['csrf']))
        stop(403,'Session expired. Reload the page.');
    $action = $_POST['action'] ?? '';
    try {
        $id = ($_POST['id'] ?? '0')==='0' ? 0 : positive($_POST['id']);
        if ($action==='logout') {
            $auth->logout();
            go($base);
        }
        if ($admin && is_string($action)) go('?p='.(new Admin($db))->handle($action,$id));
        if (in_array($action,['login','register'],true) && !$user) {
            $auth->authenticate($action==='register');
            go(empty($_SESSION['cart'])?'?p=profile':'?p=checkout');
        }
        if (in_array($action,['add','update','remove'],true)) {
            $cart->change($id,$action);
            go('?p=cart');
        }
        if ($action==='checkout' && $user) go('?p=receipt&id='.$cart->checkout($user['id']));
        stop(403,'Action unavailable.');
    } catch (DomainException $e) {
        $error = $e->getMessage();
    } catch (PDOException $e) {
        $error = match ($e->errorInfo[1] ?? null) {
            1062=>'Email or category name already in use.',
            1451=>'Move the products to another category before deleting this one.',
            default=>'Could not save changes. Check your entries and try again.'
        };
    }
}
$id = filter_var($_GET['id'] ?? 0,FILTER_VALIDATE_INT) ?: 0;
if ($page==='receipt' || $page==='order') {
    $order = $db->one('SELECT o.*, u.email FROM orders o JOIN users u ON u.id=o.user_id WHERE o.id=?',[$id]);
    if (!$order || (!$admin && $order['user_id']!=$user['id'])) stop(404,'Order not found.');
}
if ($page==='product') {
    $product = $db->one('SELECT * FROM products WHERE id=?',[$id]) ?: stop(404,'Product not found.');
}
$categories = $db->query('SELECT * FROM categories ORDER BY id')->fetchAll();
[$items,$total] = $cart->summary();
require __DIR__.'/app/layout.php';
