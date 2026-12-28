<?php
require_once __DIR__ . '/../includes/admin_layout.php';
$admin = require_admin();
$conn = get_db();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $id = (int)($_POST['id'] ?? 0);
    $status = strtolower(trim((string)($_POST['status'] ?? 'read')));
    $notes = trim((string)($_POST['admin_notes'] ?? ''));
    if ($id > 0 && in_array($status, ['new', 'read', 'replied', 'closed'], true)) {
        $stmt = $conn->prepare('UPDATE contact_enquiries SET status = ?, admin_notes = ? WHERE id = ?');
        $stmt->bind_param('ssi', $status, $notes, $id);
        $stmt->execute();
        $stmt->close();
        flash('admin', 'Enquiry updated.', 'ok');
    }
    redirect('enquiries.php');
}

$filter = strtolower(trim((string)($_GET['status'] ?? 'all')));
$where = in_array($filter, ['new','read','replied','closed'], true) ? "WHERE status = '{$filter}'" : '';
$rows = $conn->query("SELECT * FROM contact_enquiries {$where} ORDER BY id DESC")->fetch_all(MYSQLI_ASSOC);

admin_header('Contact Enquiries', 'Respond to and track customer messages from the Contact page.', 'enquiries', $admin);
?>

<div class="toolbar">
  <?php foreach (['all', 'new', 'read', 'replied', 'closed'] as $s): ?>
    <a href="enquiries.php?status=<?php echo $s; ?>" class="filter-pill <?php echo $filter === $s ? 'active' : ''; ?>"><?php echo ucfirst($s); ?></a>
  <?php endforeach; ?>
</div>

<div class="table-wrap">
  <table class="table">
    <thead><tr><th>From</th><th>Subject &amp; Message</th><th>Date</th><th>Status &amp; Notes</th></tr></thead>
    <tbody>
      <?php if (empty($rows)): ?>
        <tr class="empty-row"><td colspan="4">No enquiries found.</td></tr>
      <?php else: foreach ($rows as $r):
        $cls = match($r['status']) { 'new' => 'pill-gold', 'replied' => 'pill-ok', 'closed' => 'pill-muted', default => 'pill-info' };
      ?>
        <tr>
          <td>
            <strong><?php echo e($r['name']); ?></strong>
            <div style="font-size:12px; color:var(--muted);"><?php echo e($r['email']); ?></div>
            <?php if ($r['phone']): ?><div style="font-size:12px; color:var(--muted);"><?php echo e($r['phone']); ?></div><?php endif; ?>
          </td>
          <td style="max-width:340px;">
            <?php if ($r['subject']): ?><strong><?php echo e($r['subject']); ?></strong><br><?php endif; ?>
            <span style="color:var(--muted); font-size:13px;"><?php echo nl2br(e($r['message'])); ?></span>
          </td>
          <td style="color:var(--muted); white-space:nowrap; font-size:12.5px;"><?php echo e(date('d M Y, h:i A', strtotime($r['created_at']))); ?></td>
          <td style="min-width:240px;">
            <form method="POST" action="enquiries.php" style="display:flex; flex-direction:column; gap:6px; margin:0;">
              <?php echo csrf_field(); ?>
              <input type="hidden" name="id" value="<?php echo (int)$r['id']; ?>">
              <div style="display:flex; gap:6px; align-items:center;">
                <select class="input" name="status" style="padding:5px 8px; font-size:12px;">
                  <?php foreach (['new','read','replied','closed'] as $s): ?>
                    <option value="<?php echo $s; ?>" <?php echo $r['status'] === $s ? 'selected' : ''; ?>><?php echo ucfirst($s); ?></option>
                  <?php endforeach; ?>
                </select>
                <span class="pill <?php echo $cls; ?>"><?php echo e($r['status']); ?></span>
              </div>
              <input class="input" type="text" name="admin_notes" value="<?php echo e($r['admin_notes'] ?? ''); ?>" placeholder="Internal note..." style="padding:5px 8px; font-size:12px;">
              <button type="submit" class="btn btn-dark btn-sm" style="align-self:flex-start;">Save</button>
            </form>
          </td>
        </tr>
      <?php endforeach; endif; ?>
    </tbody>
  </table>
</div>

<?php admin_footer(); ?>
