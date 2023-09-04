<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Email Campaign Manager</title>
    <style>
        * { box-sizing: border-box; margin: 0; padding: 0; }
        body { font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif; background: #f5f5f5; padding: 20px; }
        .container { max-width: 1200px; margin: 0 auto; }
        h1 { color: #333; margin-bottom: 20px; }
        .grid { display: grid; grid-template-columns: 1fr 1fr; gap: 20px; }
        .card { background: white; padding: 20px; border-radius: 8px; box-shadow: 0 2px 4px rgba(0,0,0,0.1); }
        .form-group { margin-bottom: 15px; }
        label { display: block; margin-bottom: 5px; color: #555; font-weight: 500; }
        input, select, textarea { width: 100%; padding: 10px; border: 1px solid #ddd; border-radius: 4px; font-size: 14px; }
        textarea { min-height: 150px; }
        button { background: #28a745; color: white; padding: 12px 24px; border: none; border-radius: 4px; cursor: pointer; font-size: 14px; }
        button:hover { background: #218838; }
        button.secondary { background: #6c757d; }
        button.secondary:hover { background: #5a6268; }
        table { width: 100%; border-collapse: collapse; }
        th, td { padding: 12px; text-align: left; border-bottom: 1px solid #eee; }
        th { background: #f8f9fa; font-weight: 600; }
        .status-draft { color: #6c757d; }
        .status-scheduled { color: #ffc107; }
        .status-sending { color: #17a2b8; }
        .status-sent { color: #28a745; }
        .badge { display: inline-block; padding: 4px 8px; border-radius: 4px; font-size: 12px; background: #e9ecef; }
    </style>
</head>
<body>
    <div class="container">
        <h1>Email Campaign Manager</h1>
        
        <div class="grid">
            <div class="card">
                <h2>Create Campaign</h2>
                <form id="campaignForm">
                    <div class="form-group">
                        <label>Campaign Name</label>
                        <input type="text" name="name" required>
                    </div>
                    <div class="form-group">
                        <label>Subject</label>
                        <input type="text" name="subject" required>
                    </div>
                    <div class="form-group">
                        <label>Email Body (HTML)</label>
                        <textarea name="body" required></textarea>
                    </div>
                    <div class="form-group">
                        <label>Schedule</label>
                        <input type="datetime-local" name="scheduled_at">
                    </div>
                    <button type="submit">Create Campaign</button>
                </form>
            </div>
            
            <div class="card">
                <h2>Add Subscriber</h2>
                <form id="subscriberForm">
                    <div class="form-group">
                        <label>Email</label>
                        <input type="email" name="email" required>
                    </div>
                    <div class="form-group">
                        <label>Name</label>
                        <input type="text" name="name">
                    </div>
                    <button type="submit">Add Subscriber</button>
                </form>
            </div>
        </div>
        
        <div class="card" style="margin-top: 20px;">
            <h2>Campaigns</h2>
            <table>
                <thead>
                    <tr>
                        <th>Name</th>
                        <th>Subject</th>
                        <th>Status</th>
                        <th>Created</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody id="campaignsTable">
                    <?php foreach ($campaigns as $c): ?>
                    <tr>
                        <td><?= htmlspecialchars($c['name']) ?></td>
                        <td><?= htmlspecialchars($c['subject']) ?></td>
                        <td class="status-<?= $c['status'] ?>"><?= ucfirst($c['status']) ?></td>
                        <td><?= $c['created_at'] ?></td>
                        <td>
                            <?php if ($c['status'] === 'draft'): ?>
                            <button onclick="sendCampaign(<?= $c['id'] ?>)">Send</button>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        
        <div class="card" style="margin-top: 20px;">
            <h2>Subscribers (<?= count($subscribers) ?>)</h2>
            <table>
                <thead>
                    <tr>
                        <th>Email</th>
                        <th>Name</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($subscribers as $s): ?>
                    <tr>
                        <td><?= htmlspecialchars($s['email']) ?></td>
                        <td><?= htmlspecialchars($s['name']) ?></td>
                        <td><?= ucfirst($s['status']) ?></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
    
    <script>
        document.getElementById('campaignForm').addEventListener('submit', e => {
            e.preventDefault();
            const formData = new FormData(e.target);
            
            fetch('?action=create_campaign', {
                method: 'POST',
                body: formData
            })
            .then(r => r.json())
            .then(data => {
                if (data.success) {
                    alert('Campaign created!');
                    location.reload();
                }
            });
        });
        
        document.getElementById('subscriberForm').addEventListener('submit', e => {
            e.preventDefault();
            const formData = new FormData(e.target);
            
            fetch('?action=add_subscriber', {
                method: 'POST',
                body: formData
            })
            .then(r => r.json())
            .then(data => {
                if (data.success) {
                    alert('Subscriber added!');
                    location.reload();
                }
            });
        });
        
        function sendCampaign(id) {
            if (!confirm('Send this campaign to all subscribers?')) return;
            
            const formData = new FormData();
            formData.append('campaign_id', id);
            
            fetch('?action=send_campaign', {
                method: 'POST',
                body: formData
            })
            .then(r => r.json())
            .then(data => {
                alert(`Campaign queued! ${data.queued} emails.`);
                location.reload();
            });
        }
    </script>
</body>
</html>
