<?php
require_once 'config.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

$user_id = $_SESSION['user_id'];
$with_user = isset($_GET['with']) ? intval($_GET['with']) : 0;

// Mark messages as read when viewing conversation
if ($with_user) {
    $pdo->prepare("UPDATE messages SET read_status = 1 WHERE sender_id = ? AND receiver_id = ?")->execute([$with_user, $user_id]);
}

// Get all users the current user has exchanged messages with
$stmt = $pdo->prepare("
    SELECT DISTINCT u.user_id, u.full_name,
        (SELECT message_text FROM messages WHERE (sender_id = ? AND receiver_id = u.user_id) OR (sender_id = u.user_id AND receiver_id = ?) ORDER BY timestamp DESC LIMIT 1) as last_message,
        (SELECT timestamp FROM messages WHERE (sender_id = ? AND receiver_id = u.user_id) OR (sender_id = u.user_id AND receiver_id = ?) ORDER BY timestamp DESC LIMIT 1) as last_time
    FROM messages m
    JOIN users u ON (u.user_id = m.sender_id OR u.user_id = m.receiver_id)
    WHERE (m.sender_id = ? OR m.receiver_id = ?) AND u.user_id != ?
    GROUP BY u.user_id
    ORDER BY last_time DESC
");
$stmt->execute([$user_id, $user_id, $user_id, $user_id, $user_id, $user_id, $user_id]);
$conversations = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Fetch conversation messages if viewing a thread
$messages = [];
if ($with_user) {
    $stmt = $pdo->prepare("SELECT m.*, u.full_name as sender_name FROM messages m JOIN users u ON m.sender_id = u.user_id WHERE (sender_id = ? AND receiver_id = ?) OR (sender_id = ? AND receiver_id = ?) ORDER BY timestamp ASC");
    $stmt->execute([$user_id, $with_user, $with_user, $user_id]);
    $messages = $stmt->fetchAll(PDO::FETCH_ASSOC);
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Messages - The Bridge</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
    <div class="container mt-4">
        <h1>Messages</h1>
        <div class="row">
            <div class="col-md-4">
                <div class="list-group">
                    <?php foreach ($conversations as $conv): ?>
                        <a href="messages.php?with=<?= $conv['user_id'] ?>" class="list-group-item list-group-item-action <?= $with_user == $conv['user_id'] ? 'active' : '' ?>">
                            <strong><?= htmlspecialchars($conv['full_name']) ?></strong><br>
                            <small><?= htmlspecialchars(substr($conv['last_message'], 0, 50)) ?></small>
                        </a>
                    <?php endforeach; ?>
                    <?php if (empty($conversations)): ?>
                        <p class="text-muted">No messages yet.</p>
                    <?php endif; ?>
                </div>
            </div>
            <div class="col-md-8">
                <?php if ($with_user): ?>
                    <?php
                    $stmt = $pdo->prepare("SELECT full_name FROM users WHERE user_id = ?");
                    $stmt->execute([$with_user]);
                    $other = $stmt->fetch(PDO::FETCH_ASSOC);
                    ?>
                    <div class="card">
                        <div class="card-header">Conversation with <?= htmlspecialchars($other['full_name']) ?></div>
                        <div class="card-body" style="max-height: 400px; overflow-y: auto;">
                            <?php foreach ($messages as $msg): ?>
                                <div class="mb-2 <?= $msg['sender_id'] == $user_id ? 'text-end' : 'text-start' ?>">
                                    <div class="d-inline-block p-2 rounded <?= $msg['sender_id'] == $user_id ? 'bg-primary text-white' : 'bg-light' ?>">
                                        <?= nl2br(htmlspecialchars($msg['message_text'])) ?>
                                    </div>
                                    <div><small><?= $msg['timestamp'] ?></small></div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                        <div class="card-footer">
                            <form method="post" action="send_message.php">
                                <input type="hidden" name="receiver_id" value="<?= $with_user ?>">
                                <div class="input-group">
                                    <input type="text" name="message" class="form-control" placeholder="Type your message..." required>
                                    <button type="submit" class="btn btn-primary">Send</button>
                                </div>
                            </form>
                        </div>
                    </div>
                <?php else: ?>
                    <p>Select a conversation to start messaging.</p>
                <?php endif; ?>
            </div>
        </div>
    </div>
</body>
</html>