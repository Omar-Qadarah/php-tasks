<?php
final class Admin {
    public const STATES = ['Pending','Processing','Shipped','Delivered'];

    public function __construct(private Database $db) {}

    public function handle(string $action, int $id): string {
        if ($action === 'status') {
            $status = $_POST['status'] ?? '';
            if (!in_array($status,self::STATES,true)) throw new DomainException('Invalid status.');
            $this->db->query("UPDATE orders SET status=?, payment_status=? WHERE id=? AND status<>'Delivered'",
                [$status,$status==='Delivered'?'Paid':'Unpaid',$id]);
            return 'order&id='.$id;
        }
        $table = $_POST['type'] ?? '';
        if (!in_array($table,['products','categories'],true) || !in_array($action,['save','delete'],true))
            throw new DomainException('Invalid management action.');
        $old = $id ? $this->db->one("SELECT * FROM $table WHERE id=?",[$id]) : null;
        if ($id && !$old) throw new DomainException('Record no longer exists.');
        if ($action === 'delete') {
            $this->db->query("DELETE FROM $table WHERE id=?",[$id]);
            Media::remove($old['image'] ?? null);
            return $table;
        }
        $data = ['name'=>field('name',100),'description'=>field('description',5000)];
        if ($table === 'products') {
            $price = field('price',11);
            $stock = field('stock',7);
            if (!preg_match('/^\d{1,8}(\.\d{1,2})?$/D',$price) || (float)$price<=0 || !ctype_digit($stock))
                throw new DomainException('Enter a positive price and whole stock quantity.');
            $data += ['price'=>$price,'stock'=>$stock,'category_id'=>positive($_POST['category_id'] ?? null)];
        }
        $new = Media::upload();
        $data['image'] = $new ?? $old['image'] ?? throw new DomainException('Select an image.');
        try {
            $columns = array_keys($data);
            $values = array_values($data);
            if ($old) {
                $set = implode('=?,',$columns).'=?';
                $this->db->query("UPDATE $table SET $set WHERE id=?",[...$values,$id]);
            } else {
                $names = implode(',',$columns);
                $marks = implode(',',array_fill(0,count($values),'?'));
                $this->db->query("INSERT INTO $table ($names) VALUES ($marks)",$values);
            }
        } catch (Throwable $e) {
            Media::remove($new);
            throw $e;
        }
        if ($new) Media::remove($old['image'] ?? null);
        return $table;
    }
}
