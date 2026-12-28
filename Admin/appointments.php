<?php
require_once __DIR__ . '/../includes/admin_layout.php';
$admin = require_admin();
$conn = get_db();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $id = (int)($_POST['id'] ?? 0);
    $status = strtolower(trim((string)($_POST['status'] ?? 'pending')));
    if ($id > 0 && in_array($status, ['pending', 'confirmed', 'completed', 'cancelled'], true)) {
        $stmt = $conn->prepare('UPDATE appointments SET status = ? WHERE id = ?');
        $stmt->bind_param('si', $status, $id);
        $stmt->execute();
        $stmt->close();
        flash('admin', 'Appointment status updated.', 'ok');
    }
    redirect('appointments.php');
}

$rows = $conn->query('SELECT * FROM appointments ORDER BY id DESC')->fetch_all(MYSQLI_ASSOC);

admin_header('Appointments', 'Manage scheduled showroom consultations.', 'appointments', $admin);
?>

<div class="table-wrap">
  <table class="table">
    <thead><tr><th>#</th><th>Customer</th><th>Contact</th><th>Date &amp; Time</th><th>Service</th><th>Status</th></tr></thead>
    <tbody>
      <?php if (empty($rows)): ?>
        <tr class="empty-row"><td colspan="6">No appointments booked yet.</td></tr>
      <?php else: foreach ($rows as $r):
        $st = $r['status'] ?? 'pending';
        $cls = match($st) { 'confirmed' => 'pill-gold', 'completed' => 'pill-ok', 'cancelled' => 'pill-danger', default => 'pill-warn' };
      ?>
        <tr>
          <td style="color:var(--gold); font-weight:600;">#<?php echo (int)$r['id']; ?></td>
          <td><strong><?php echo e($r['name']); ?></strong></td>
          <td style="font-size:12.5px; color:var(--muted);"><?php echo e($r['email']); ?><br><?php echo e($r['phone']); ?></td>
          <td><?php echo e($r['date']); ?><div style="font-size:12px; color:var(--muted);"><?php echo e($r['time']); ?></div></td>
          <td><?php echo e($r['service']); ?></td>
          <td>
            <form method="POST" action="appointments.php" style="display:flex; gap:6px; align-items:center; margin:0;">
              <?php echo csrf_field(); ?>
              <input type="hidden" name="id" value="<?php echo (int)$r['id']; ?>">
              <select class="input" name="status" style="width:120px; padding:5px 8px; font-size:12px;">
                <?php foreach (['pending','confirmed','completed','cancelled'] as $s): ?>
                  <option value="<?php echo $s; ?>" <?php echo $st === $s ? 'selected' : ''; ?>><?php echo ucfirst($s); ?></option>
                <?php endforeach; ?>
              </select>
              <button type="submit" class="btn btn-dark btn-sm"><i class="fa-solid fa-check"></i></button>
              <span class="pill <?php echo $cls; ?>"><?php echo e($st); ?></span>
            </form>
          </td>
        </tr>
      <?php endforeach; endif; ?>
    </tbody>
  </table>
</div>

<?php admin_footer(); ?>
