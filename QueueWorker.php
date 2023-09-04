<?php
class QueueWorker {
    private $db;
    private $table = 'email_queue';

    public function __construct($db) {
        $this->db = $db;
    }

    public function enqueue($campaign_id, $subscriber_id, $recipient_email) {
        $sql = "INSERT INTO {$this->table} (campaign_id, subscriber_id, recipient_email, status, created_at)
                VALUES (:campaign_id, :subscriber_id, :recipient_email, 'pending', NOW())";
        
        $stmt = $this->db->prepare($sql);
        return $stmt->execute([
            'campaign_id' => $campaign_id,
            'subscriber_id' => $subscriber_id,
            'recipient_email' => $recipient_email
        ]);
    }

    public function getPending($limit = 10) {
        $sql = "SELECT * FROM {$this->table} WHERE status = 'pending' ORDER BY created_at ASC LIMIT :limit";
        $stmt = $this->db->prepare($sql);
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function markSent($id) {
        $sql = "UPDATE {$this->table} SET status = 'sent', sent_at = NOW() WHERE id = :id";
        $stmt = $this->db->prepare($sql);
        return $stmt->execute(['id' => $id]);
    }

    public function markFailed($id, $error) {
        $sql = "UPDATE {$this->table} SET status = 'failed', error_message = :error WHERE id = :id";
        $stmt = $this->db->prepare($sql);
        return $stmt->execute(['id' => $id, 'error' => $error]);
    }

    public function getStats($campaign_id) {
        $sql = "SELECT status, COUNT(*) as count FROM {$this->table} WHERE campaign_id = :campaign_id GROUP BY status";
        $stmt = $this->db->prepare($sql);
        $stmt->execute(['campaign_id' => $campaign_id]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function processQueue($smtp_config) {
        $pending = $this->getPending(10);
        $processed = 0;

        foreach ($pending as $job) {
            $result = $this->sendEmail($job['recipient_email'], $job['campaign_id'], $smtp_config);
            
            if ($result['success']) {
                $this->markSent($job['id']);
            } else {
                $this->markFailed($job['id'], $result['error']);
            }
            
            $processed++;
            sleep(1);
        }

        return $processed;
    }

    private function sendEmail($to, $campaign_id, $config) {
        $campaign = new Campaign($this->db);
        $campaign_data = $campaign->getById($campaign_id);
        
        if (!$campaign_data) {
            return ['success' => false, 'error' => 'Campaign not found'];
        }

        $headers = "From: {$config['from_email']}\r\n";
        $headers .= "Content-Type: text/html; charset=UTF-8\r\n";
        $headers .= "MIME-Version: 1.0\r\n";

        $subject = $campaign_data['subject'];
        $body = $campaign_data['body'];

        if (mail($to, $subject, $body, $headers)) {
            return ['success' => true];
        } else {
            return ['success' => false, 'error' => 'Failed to send email'];
        }
    }
}
