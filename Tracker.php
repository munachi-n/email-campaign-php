<?php
class Tracker {
    private $db;
    private $table = 'campaign_tracking';

    public function __construct($db) {
        $this->db = $db;
    }

    public function trackOpen($campaign_id, $subscriber_id) {
        $sql = "INSERT INTO {$this->table} (campaign_id, subscriber_id, event_type, event_time)
                VALUES (:campaign_id, :subscriber_id, 'open', NOW())
                ON DUPLICATE KEY UPDATE event_time = NOW()";
        
        $stmt = $this->db->prepare($sql);
        return $stmt->execute([
            'campaign_id' => $campaign_id,
            'subscriber_id' => $subscriber_id
        ]);
    }

    public function trackClick($campaign_id, $subscriber_id, $url) {
        $sql = "INSERT INTO {$this->table} (campaign_id, subscriber_id, event_type, event_time, url)
                VALUES (:campaign_id, :subscriber_id, 'click', NOW(), :url)";
        
        $stmt = $this->db->prepare($sql);
        return $stmt->execute([
            'campaign_id' => $campaign_id,
            'subscriber_id' => $subscriber_id,
            'url' => $url
        ]);
    }

    public function getCampaignStats($campaign_id) {
        $sql = "SELECT 
                    event_type, 
                    COUNT(*) as count 
                FROM {$this->table} 
                WHERE campaign_id = :campaign_id 
                GROUP BY event_type";
        
        $stmt = $this->db->prepare($sql);
        $stmt->execute(['campaign_id' => $campaign_id]);
        
        $stats = ['opens' => 0, 'clicks' => 0];
        while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
            if ($row['event_type'] === 'open') {
                $stats['opens'] = $row['count'];
            } elseif ($row['event_type'] === 'click') {
                $stats['clicks'] = $row['count'];
            }
        }
        
        return $stats;
    }

    public function getSubscriberActivity($subscriber_id) {
        $sql = "SELECT * FROM {$this->table} WHERE subscriber_id = :subscriber_id ORDER BY event_time DESC";
        $stmt = $this->db->prepare($sql);
        $stmt->execute(['subscriber_id' => $subscriber_id]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}

class Report {
    private $db;

    public function __construct($db) {
        $this->db = $db;
    }

    public function generateCampaignReport($campaign_id) {
        $campaign = new Campaign($this->db);
        $tracker = new Tracker($this->db);
        $queue = new QueueWorker($this->db);

        $campaign_data = $campaign->getById($campaign_id);
        $stats = $tracker->getCampaignStats($campaign_id);
        $queue_stats = $queue->getStats($campaign_id);

        $delivered = 0;
        $failed = 0;
        foreach ($queue_stats as $s) {
            if ($s['status'] === 'sent') $delivered = $s['count'];
            if ($s['status'] === 'failed') $failed = $s['count'];
        }

        return [
            'campaign' => $campaign_data,
            'delivered' => $delivered,
            'failed' => $failed,
            'opens' => $stats['opens'],
            'clicks' => $stats['clicks'],
            'open_rate' => $delivered > 0 ? round(($stats['opens'] / $delivered) * 100, 2) : 0,
            'click_rate' => $delivered > 0 ? round(($stats['clicks'] / $delivered) * 100, 2) : 0
        ];
    }
}
