<?php
final class Cart {
    public function __construct(private Database $db) {}

    public function change(int $id, string $action): void {
        if ($action === 'remove') {
            unset($_SESSION['cart'][$id]);
            return;
        }
        $product = $this->db->one('SELECT stock FROM products WHERE id=?',[$id]);
        $qty = positive($_POST['quantity'] ?? null);
        if ($action === 'add') $qty += $_SESSION['cart'][$id] ?? 0;
        if (!$product || $qty > min(999,$product['stock']))
            throw new DomainException('Quantity exceeds available stock or the limit of 999.');
        $_SESSION['cart'][$id] = $qty;
    }

    public function summary(bool $lock=false): array {
        $items = [];
        $total = 0;
        $cart = $_SESSION['cart'] ?? [];
        ksort($cart);
        foreach ($cart as $id=>$qty) {
            $row = $this->db->one('SELECT * FROM products WHERE id=?'.($lock?' FOR UPDATE':''),[$id]);
            if (!$row) {
                unset($_SESSION['cart'][$id]);
                if ($lock) throw new DomainException('A product was removed. Review your bag.');
                continue;
            }
            if ($lock && $qty > $row['stock'])
                throw new DomainException('Insufficient stock for '.$row['name'].'. Update your bag.');
            $row['quantity'] = $qty;
            $row['subtotal'] = (int)str_replace('.','',$row['price']) * $qty;
            $total += $row['subtotal'];
            $items[] = $row;
        }
        return [$items,$total];
    }

    public function checkout(int $user): int {
        $phone = field('phone',25);
        if (!preg_match('/^\+?[0-9][0-9 -]{6,23}$/D',$phone) || strlen(preg_replace('/\D/','',$phone))<7)
            throw new DomainException('Enter a valid delivery phone number.');
        $order = $this->db->transaction(function () use ($user,$phone) {
            [$items,$total] = $this->summary(true);
            if (!$items) throw new DomainException('Your bag is empty.');
            if ((string)$total !== ($_POST['total'] ?? ''))
                throw new DomainException('Your total changed. Review it before ordering.');
            $this->db->query('INSERT INTO orders(user_id,recipient,phone,address,total) VALUES(?,?,?,?,?)',
                [$user,field('recipient',100),$phone,field('address',500),number_format($total/100,2,'.','')]);
            $id = $this->db->id();
            foreach ($items as $item) {
                $this->db->query('INSERT INTO order_items(order_id,product_id,product_name,unit_price,quantity) VALUES(?,?,?,?,?)',
                    [$id,$item['id'],$item['name'],$item['price'],$item['quantity']]);
                $this->db->query('UPDATE products SET stock=stock-? WHERE id=?',[$item['quantity'],$item['id']]);
            }
            return $id;
        });
        unset($_SESSION['cart']);
        return $order;
    }
}
