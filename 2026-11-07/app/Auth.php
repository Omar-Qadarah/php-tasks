<?php
final class Auth {
    public function __construct(private Database $db) {}

    public function current(): ?array {
        return isset($_SESSION['uid'])
            ? $this->db->one('SELECT id,name,email,role FROM users WHERE id=?',[$_SESSION['uid']]) : null;
    }

    public function authenticate(bool $register): void {
        $email = field('email',190);
        $password = $_POST['password'] ?? '';
        if (!filter_var($email,FILTER_VALIDATE_EMAIL) || !is_string($password) || str_contains($password,"\0"))
            throw new DomainException('Check your email and password.');
        if ($register) {
            if (strlen($password)<8 || strlen($password)>72)
                throw new DomainException('Use a password between 8 and 72 bytes.');
            $this->db->query('INSERT INTO users(name,email,password_hash) VALUES(?,?,?)',
                [field('name',100),$email,password_hash($password,PASSWORD_DEFAULT)]);
            $id = $this->db->id();
        } else {
            $user = $this->db->one('SELECT * FROM users WHERE email=?',[$email]);
            if (!$user || !password_verify($password,$user['password_hash']))
                throw new DomainException('Incorrect email or password.');
            $id = $user['id'];
        }
        session_regenerate_id(true);
        $_SESSION = ['uid'=>$id,'cart'=>$_SESSION['cart'] ?? []];
    }

    public function logout(): void {
        $_SESSION = [];
        setcookie(session_name(),'',time()-3600,session_get_cookie_params()['path']);
        session_destroy();
    }
}
