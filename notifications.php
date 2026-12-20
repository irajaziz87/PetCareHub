<?php
/* =====================================================================
   notifications.php — in-website notifications for every role (M7)
   ===================================================================== */
require_once __DIR__ . '/includes/init.php';
$user = require_login();
$userId = (int) $user['user_id'];

// Open one notification: mark it as read, then follow its link
if (get_param('open') !== '') {
    $n = db_find('notifications', 'notification_id', (int) get_param('open'));
    if ($n && (int) $n['user_id'] === $userId) {   // users can only open their own notifications
        db_update('notifications', 'notification_id', $n['notification_id'], ['is_read' => true]);
        $link = safe_next((string) $n['link']);
        redirect($link !== '' ? $link : 'notifications.php');
    }
    redirect('notifications.php');
}

// Mark all as read
if ($_SERVER['REQUEST_METHOD'] === 'POST' && post('action') === 'read_all') {
    verify_csrf();
    [$handle, $rows] = db_lock('notifications');
    foreach ($rows as $i => $row) {
        if ((int) $row['user_id'] === $userId) {
            $rows[$i]['is_read'] = true;
        }
    }
    db_commit($handle, $rows);
    flash('success', 'All notifications are marked as read.');
    redirect('notifications.php');
}

$list = user_notifications($userId);
$unread = unread_count($userId);

$pageTitle = 'Notifications';
$layout = 'dashboard';
require __DIR__ . '/includes/header.php';

/** Picks an icon from the notification title. */
function notification_icon(string $title): string
{
    $t = strtolower($title);
    if (strpos($t, 'cancel') !== false) return 'x-circle';
    if (strpos($t, 'resched') !== false) return 'refresh';
    if (strpos($t, 'record') !== false) return 'file';
    if (strpos($t, 'remind') !== false) return 'clock';
    if (strpos($t, 'welcome') !== false) return 'paw';
    return 'calendar';
}
?>

<div class="page-head">
    <div>
        <h1>Notifications</h1>
        <p><?= $unread ?> unread of <?= count($list) ?> notification<?= count($list) === 1 ? '' : 's' ?>.</p>
    </div>
    <?php if ($unread > 0): ?>
        <form method="post" class="page-head-actions">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="read_all">
            <button class="btn btn-soft" type="submit"><?= icon('check') ?> Mark all as read</button>
        </form>
    <?php endif; ?>
</div>

<div class="card">
    <?php if ($list): ?>
        <div class="notif-list">
            <?php foreach ($list as $n): ?>
                <a class="notif <?= empty($n['is_read']) ? 'unread' : '' ?>" href="<?= url('notifications.php?open=' . (int) $n['notification_id']) ?>">
                    <span class="notif-icon"><?= icon(notification_icon($n['title'])) ?></span>
                    <div>
                        <strong><?= e($n['title']) ?></strong>
                        <p><?= e($n['message']) ?></p>
                        <small><?= e(time_ago($n['created_at'])) ?></small>
                    </div>
                </a>
            <?php endforeach; ?>
        </div>
    <?php else: ?>
        <div class="empty-state">
            <div class="empty-icon"><?= icon('bell') ?></div>
            <h3>No notifications yet</h3>
            <p>Booking confirmations, changes and reminders will appear here.</p>
        </div>
    <?php endif; ?>
</div>

<p class="hint mt-2"><?= icon('mail') ?> A copy of each notification is also sent by e-mail (saved to <code>data/mail_log.txt</code> while e-mail is disabled on this computer).</p>

<?php require __DIR__ . '/includes/footer.php'; ?>
