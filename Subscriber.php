<?php
class Subscriber {
    private $db;
    private $table = 'subscribers';

    public function __construct($db) {
        $this->db = $db;
    }

    public function create($data) {
        $sql = "INSERT INTO {$this->table} (email, name, status, created_at)
                VALUES (:email, :name, :status, NOW())";
        
        $stmt = $this->db->prepare($sql);
        return $stmt->execute($data);
    }

    public function getAll() {
        $sql = "SELECT * FROM {$this->table} ORDER BY created_at DESC";
        $stmt = $this->db->query($sql);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getActive() {
        $sql = "SELECT * FROM {$this->table} WHERE status = 'active'";
        $stmt = $this->db->query($sql);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getById($id) {
        $sql = "SELECT * FROM {$this->table} WHERE id = :id";
        $stmt = $this->db->prepare($sql);
        $stmt->execute(['id' => $id]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    public function update($id, $data) {
        $fields = [];
        foreach ($data as $key => $value) {
            $fields[] = "$key = :$key";
        }
        $sql = "UPDATE {$this->table} SET " . implode(', ', $fields) . " WHERE id = :id";
        $data['id'] = $id;
        
        $stmt = $this->db->prepare($sql);
        return $stmt->execute($data);
    }

    public function delete($id) {
        $sql = "DELETE FROM {$this->table} WHERE id = :id";
        $stmt = $this->db->prepare($sql);
        return $stmt->execute(['id' => $id]);
    }

    public function unsubscribe($email) {
        return $this->db->prepare("UPDATE {$this->table} SET status = 'unsubscribed' WHERE email = ?")->execute([$email]);
    }

    public function importFromCSV($filepath) {
        $count = 0;
        if (($handle = fopen($filepath, 'r')) !== FALSE) {
            while (($data = fgetcsv($handle, 1000, ',')) !== FALSE) {
                $email = $data[0];
                $name = $data[1] ?? '';
                
                $stmt = $this->db->prepare("INSERT IGNORE INTO {$this->table} (email, name, status, created_at) VALUES (?, ?, 'active', NOW())");
                if ($stmt->execute([$email, $name])) {
                    $count++;
                }
            }
            fclose($handle);
        }
        return $count;
    }
}
