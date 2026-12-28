<?php
require_once __DIR__ . '/../includes/admin_layout.php';
$admin = require_admin();
$conn = get_db();

$rows = $conn->query('SELECT * FROM feedback ORDER BY id DESC')->fetch_all(MYSQLI_ASSOC);

admin_header('Legacy Feedback', 'Archived submissions from the previous contact form.', 'feedback', $admin);
?>

<div class="alert alert-info"><i class="fa-solid fa-circle-info"></i> New contact form messages appear in <a href="enquiries.php" style="color:var(--gold); text-decoration:underline; margin-left:4px;">Enquiries</a>.</div>

<div class="table-wrap">
  <table class="table">
    <thead><tr><th>ID</th><th>Name</th><th>Email</th><th>Phone</th><th>Subject</th><th>Message</th><th>Date</th></tr></thead>
    <tbody>
      <?php if (empty($rows)): ?>
        <tr class="empty-row"><td colspan="7">No legacy feedback records.</td></tr>
      <?php else: foreach ($rows as $r): ?>
        <tr>
          <td style="color:var(--gold);">#<?php echo (int)$r['id']; ?></td>
          <td><strong><?php echo e($r['name']); ?></strong></td>
          <td style="color:var(--muted);"><?php echo e($r['email']); ?></td>
          <td style="color:var(--muted);"><?php echo e($r['phone']); ?></td>
          <td><?php echo e($r['subject']); ?></td>
          <td style="max-width:300px; color:var(--muted);"><?php echo nl2br(e($r['message'])); ?></td>
          <td style="color:var(--muted); white-space:nowrap; font-size:12.5px;"><?php echo e($r['created_at']); ?></td>
        </tr>
      <?php endforeach; endif; ?>
    </tbody>
  </table>
</div>

<?php admin_footer(); ?>
