<?php
final class Database {
    private PDO $pdo;

    public function __construct() {
        $host = getenv('SHOP_HOST') ?: '127.0.0.1';
        $port = getenv('SHOP_PORT') ?: '3306';
        $this->pdo = new PDO("mysql:host=$host;port=$port;dbname=forma_shop;charset=utf8mb4",
            getenv('SHOP_USER') ?: 'root', getenv('SHOP_PASSWORD') ?: '', [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => false
            ]);
    }

    public function query(string $sql, array $params=[]): PDOStatement {
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt;
    }

    public function one(string $sql, array $params=[]): ?array {
        return $this->query($sql,$params)->fetch() ?: null;
    }

    public function id(): int {
        return (int)$this->pdo->lastInsertId();
    }

    public function transaction(callable $work): mixed {
        $this->pdo->beginTransaction();
        try {
            $result = $work();
            $this->pdo->commit();
            return $result;
        } catch (Throwable $e) {
            $this->pdo->rollBack();
            throw $e;
        }
    }
}
