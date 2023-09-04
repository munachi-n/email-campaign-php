<?php
require_once 'Database.php';
require_once 'Campaign.php';
require_once 'Subscriber.php';
require_once 'QueueWorker.php';
require_once 'Tracker.php';

$db = new Database();
$pdo = $db->getConnection();

$campaign = new Campaign($pdo);
$subscriber = new Subscriber($pdo);
$queue = new QueueWorker($pdo);
$tracker = new Tracker($pdo);

$action = $_GET['action'] ?? 'index';

switch ($action) {
    case 'index':
        $campaigns = $campaign->getAll();
        $subscribers = $subscriber->getActive();
        include 'views/index.php';
        break;
        
    case 'create_campaign':
        $data = [
            'name' => $_POST['name'],
            'subject' => $_POST['subject'],
            'body' => $_POST['body'],
            'status' => $_POST['status'] ?? 'draft',
            'scheduled_at' => $_POST['scheduled_at'] ?? null
        ];
        
        if ($campaign->create($data)) {
            echo json_encode(['success' => true, 'id' => $pdo->lastInsertId()]);
        } else {
            echo json_encode(['success' => false]);
        }
        break;
        
    case 'send_campaign':
        $campaign_id = $_POST['campaign_id'];
        
        $campaign->update($campaign_id, ['status' => 'sending']);
        
        $subscribers = $subscriber->getActive();
        foreach ($subscribers as $sub) {
            $queue->enqueue($campaign_id, $sub['id'], $sub['email']);
        }
        
        echo json_encode(['success' => true, 'queued' => count($subscribers)]);
        break;
        
    case 'get_campaigns':
        $campaigns = $campaign->getAll();
        echo json_encode($campaigns);
        break;
        
    case 'get_subscribers':
        $subscribers = $subscriber->getAll();
        echo json_encode($subscribers);
        break;
        
    case 'add_subscriber':
        $data = [
            'email' => $_POST['email'],
            'name' => $_POST['name'] ?? '',
            'status' => 'active'
        ];
        
        if ($subscriber->create($data)) {
            echo json_encode(['success' => true]);
        } else {
            echo json_encode(['success' => false]);
        }
        break;
        
    case 'process_queue':
        $smtp_config = [
            'from_email' => 'noreply@example.com'
        ];
        
        $processed = $queue->processQueue($smtp_config);
        echo json_encode(['processed' => $processed]);
        break;
        
    case 'get_stats':
        $campaign_id = $_GET['campaign_id'];
        $report = new Report($pdo);
        echo json_encode($report->generateCampaignReport($campaign_id));
        break;
        
    default:
        echo json_encode(['error' => 'Invalid action']);
}
