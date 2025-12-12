<?php include __DIR__ . '/includes/header.php'; ?>
<?php
if (session_status() === PHP_SESSION_NONE) { session_start(); }
require_once __DIR__ . '/includes/db.php';

// Gate admin access
if (!isset($_SESSION['user_id'])) {
  header('Location: admin_login.php?redirect=admin');
  exit;
}
$isAdmin = false;
try {
  $stmt = $pdo->prepare('SELECT is_admin FROM users WHERE id = :id');
  $stmt->execute([':id' => (int)$_SESSION['user_id']]);
  $row = $stmt->fetch();
  $isAdmin = (int)($row['is_admin'] ?? 0) === 1;
} catch (Throwable $e) {}
if (!$isAdmin) {
  http_response_code(403);
  echo '<p>Forbidden: Admins only.</p>';
  include __DIR__ . '/includes/footer.php';
  exit;
}

// Basic admin without auth for demo purposes.

// Handle create/update/delete actions
$action = $_POST['action'] ?? '';

if ($action === 'create' || $action === 'update') {
  $title = trim($_POST['title'] ?? '');
  $destination = trim($_POST['destination'] ?? '');
  $priceKes = (int)($_POST['price_kes'] ?? 0);
  $duration = (int)($_POST['duration_days'] ?? 0);
  // Default to any URL provided (backward compatibility), but file upload will override
  $image = trim($_POST['hero_image_url'] ?? '');
  $desc = trim($_POST['description'] ?? '');
  $companyId = (int)($_POST['company_id'] ?? 0);
  $tourType = $_POST['tour_type'] === 'personal' ? 'personal' : 'group';
  $availableSpots = (int)($_POST['available_spots'] ?? 0);
  $dateStart = $_POST['date_start'] ?? null;
  $dateEnd = $_POST['date_end'] ?? null;

  // Handle image file upload if provided
  $uploadedPath = null;
  if (isset($_FILES['hero_image_file']) && is_array($_FILES['hero_image_file'])) {
    $file = $_FILES['hero_image_file'];
    if (isset($file['tmp_name']) && is_uploaded_file($file['tmp_name']) && ($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_OK) {
      $finfo = @getimagesize($file['tmp_name']);
      $allowedMime = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
      $mime = is_array($finfo) && isset($finfo['mime']) ? $finfo['mime'] : '';
      if (isset($allowedMime[$mime])) {
        $ext = $allowedMime[$mime];
        $uploadsDir = __DIR__ . '/uploads/tours';
        if (!is_dir($uploadsDir)) { @mkdir($uploadsDir, 0775, true); }
        $safeBase = preg_replace('/[^a-zA-Z0-9_-]+/', '-', strtolower($title !== '' ? $title : 'tour'));
        $filename = $safeBase . '-' . time() . '-' . bin2hex(random_bytes(4)) . '.' . $ext;
        $destPath = $uploadsDir . '/' . $filename;
        if (@move_uploaded_file($file['tmp_name'], $destPath)) {
          // Build web path relative to project root
          $uploadedPath = 'uploads/tours/' . $filename;
        }
      }
    }
  }

  // On update, if no new upload or URL provided, keep existing image
  if ($action === 'update') {
    $idForImage = (int)($_POST['id'] ?? 0);
    if ($uploadedPath !== null) {
      $image = $uploadedPath;
    } elseif ($image === '' && $idForImage > 0) {
      $stmtImg = $pdo->prepare('SELECT hero_image_url FROM tours WHERE id = :id');
      $stmtImg->execute([':id' => $idForImage]);
      $rowImg = $stmtImg->fetch();
      if ($rowImg && isset($rowImg['hero_image_url'])) {
        $image = $rowImg['hero_image_url'];
      }
    }
  } else {
    // On create, use uploaded file if present
    if ($uploadedPath !== null) { $image = $uploadedPath; }
  }

  if ($title !== '' && $destination !== '' && $priceKes > 0 && $duration > 0 && $companyId > 0) {
    if ($action === 'create') {
      $stmt = $pdo->prepare("INSERT INTO tours (company_id, title, destination, tour_type, price_kes, duration_days, available_spots, date_start, date_end, hero_image_url, description)
        VALUES (:cid, :title, :destination, :type, :price, :duration, :spots, :d1, :d2, :image, :desc)");
      $stmt->execute([
        ':cid' => $companyId,
        ':title' => $title,
        ':destination' => $destination,
        ':type' => $tourType,
        ':price' => $priceKes,
        ':duration' => $duration,
        ':spots' => $availableSpots,
        ':d1' => $dateStart ?: null,
        ':d2' => $dateEnd ?: null,
        ':image' => $image,
        ':desc' => $desc,
      ]);
    } else {
      $id = (int)($_POST['id'] ?? 0);
      if ($id > 0) {
        $stmt = $pdo->prepare("UPDATE tours SET company_id=:cid, title=:title, destination=:destination, tour_type=:type, price_kes=:price, duration_days=:duration, available_spots=:spots, date_start=:d1, date_end=:d2, hero_image_url=:image, description=:desc WHERE id = :id");
        $stmt->execute([
          ':cid' => $companyId,
          ':title' => $title,
          ':destination' => $destination,
          ':type' => $tourType,
          ':price' => $priceKes,
          ':duration' => $duration,
          ':spots' => $availableSpots,
          ':d1' => $dateStart ?: null,
          ':d2' => $dateEnd ?: null,
          ':image' => $image,
          ':desc' => $desc,
          ':id' => $id,
        ]);
      }
    }
  }
}

if ($action === 'delete') {
  $id = (int)($_POST['id'] ?? 0);
  if ($id > 0) {
    $stmt = $pdo->prepare("DELETE FROM tours WHERE id = :id");
    $stmt->execute([':id' => $id]);
  }
}

// Fetch list
$stmt = $pdo->query("SELECT t.id, t.title, t.destination, t.price_kes, t.duration_days, c.name AS company FROM tours t JOIN companies c ON c.id = t.company_id ORDER BY t.created_at DESC");
$tours = $stmt->fetchAll();

// Companies for select
$companies = $pdo->query('SELECT id, name FROM companies ORDER BY name')->fetchAll();

// If editing
$editId = isset($_GET['edit']) ? (int)$_GET['edit'] : 0;
$editTour = null;
if ($editId > 0) {
  $stmt = $pdo->prepare("SELECT * FROM tours WHERE id = :id");
  $stmt->execute([':id' => $editId]);
  $editTour = $stmt->fetch();
}

// Fetch bookings for display
$bookings = $pdo->query("SELECT b.id, b.num_people, b.total_amount_kes, b.status, b.approval_status, b.created_at, u.full_name, u.email, t.title, c.name AS company
                         FROM bookings b
                         JOIN users u ON u.id = b.user_id
                         JOIN tours t ON t.id = b.tour_id
                         JOIN companies c ON c.id = t.company_id
                         ORDER BY b.created_at DESC")->fetchAll();
?>

<div class="grid grid-cols-1 gap-8">
  <section>
    <h1 class="text-3xl font-bold mb-4">Admin Dashboard</h1>
    <div class="grid grid-cols-1 md:grid-cols-4 gap-4">
      <div class="bg-white border rounded p-4">
        <div class="text-sm text-gray-600">Total Bookings</div>
        <div class="text-2xl font-semibold"><?php echo (int)count($bookings); ?></div>
      </div>
      <div class="bg-white border rounded p-4">
        <div class="text-sm text-gray-600">Total Tours</div>
        <div class="text-2xl font-semibold"><?php echo (int)count($tours); ?></div>
      </div>
      <div class="bg-white border rounded p-4">
        <div class="text-sm text-gray-600">Revenue (KSH)</div>
        <div class="text-2xl font-semibold"><?php echo number_format(array_sum(array_map(function($b){return (int)$b['total_amount_kes'];}, $bookings))); ?></div>
      </div>
      <div class="bg-white border rounded p-4">
        <div class="text-sm text-gray-600">Pending Approvals</div>
        <div class="text-2xl font-semibold"><?php echo (int)array_sum(array_map(function($b){return $b['approval_status']==='pending'?1:0;}, $bookings)); ?></div>
      </div>
    </div>
  </section>

  <section class="mt-2">
    <h2 class="text-2xl font-bold mb-4">Bookings</h2>
    <div class="overflow-x-auto bg-white border rounded">
      <table class="min-w-full text-sm">
        <thead class="bg-gray-100">
          <tr>
            <th class="text-left p-2">Booking #</th>
            <th class="text-left p-2">Customer</th>
            <th class="text-left p-2">Tour</th>
            <th class="text-left p-2">Company</th>
            <th class="text-left p-2">People</th>
            <th class="text-left p-2">Total (KSH)</th>
            <th class="text-left p-2">Status</th>
            <th class="text-left p-2">Approval</th>
            <th class="text-left p-2">Created</th>
            <th class="text-left p-2">Actions</th>
          </tr>
        </thead>
        <tbody>
          <?php if (count($bookings) === 0): ?>
            <tr><td colspan="10" class="p-4 text-center text-gray-600">No bookings yet.</td></tr>
          <?php else: ?>
            <?php foreach ($bookings as $b): ?>
              <tr class="border-t">
                <td class="p-2">BK<?php echo (int)$b['id']; ?></td>
                <td class="p-2"><?php echo htmlspecialchars($b['full_name']); ?><br><span class="text-xs text-gray-600"><?php echo htmlspecialchars($b['email']); ?></span></td>
                <td class="p-2"><?php echo htmlspecialchars($b['title']); ?></td>
                <td class="p-2"><?php echo htmlspecialchars($b['company']); ?></td>
                <td class="p-2"><?php echo (int)$b['num_people']; ?></td>
                <td class="p-2"><?php echo number_format((int)$b['total_amount_kes']); ?></td>
                <td class="p-2"><span class="px-2 py-1 text-xs border rounded"><?php echo htmlspecialchars($b['status']); ?></span></td>
                <td class="p-2"><span class="px-2 py-1 text-xs border rounded"><?php echo htmlspecialchars($b['approval_status']); ?></span></td>
                <td class="p-2"><?php echo htmlspecialchars($b['created_at']); ?></td>
                <td class="p-2">
                  <div class="flex gap-2">
                    <a class="px-3 py-1 bg-blue-600 text-white rounded text-xs hover:bg-blue-700" href="mpesa.html?amount=<?php echo (int)$b['total_amount_kes']; ?>&booking_id=<?php echo (int)$b['id']; ?>" target="_blank">Initiate Payment</a>
                    <button class="px-3 py-1 bg-green-600 text-white rounded text-xs hover:bg-green-700" onclick="approveBooking(<?php echo (int)$b['id']; ?>)" <?php echo $b['approval_status'] === 'approved' ? 'disabled' : ''; ?>>Approve</button>
                    <button class="px-3 py-1 bg-red-600 text-white rounded text-xs hover:bg-red-700" onclick="declineBooking(<?php echo (int)$b['id']; ?>)" <?php echo $b['approval_status'] === 'declined' ? 'disabled' : ''; ?>>Decline</button>
                  </div>
                </td>
              </tr>
            <?php endforeach; ?>
          <?php endif; ?>
        </tbody>
      </table>
    </div>
  </section>

  <div class="grid grid-cols-1 lg:grid-cols-2 gap-8 mt-8">
  <section>
    <h1 class="text-2xl font-bold mb-4">Tours</h1>
    <div class="overflow-x-auto bg-white border rounded">
      <table class="min-w-full text-sm">
        <thead class="bg-gray-100">
          <tr>
            <th class="text-left p-2">Title</th>
            <th class="text-left p-2">Destination</th>
            <th class="text-left p-2">Company</th>
            <th class="text-left p-2">Duration</th>
            <th class="text-left p-2">Price (KSH)</th>
            <th class="text-left p-2">Actions</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($tours as $t): ?>
            <tr class="border-t">
              <td class="p-2"><?php echo htmlspecialchars($t['title']); ?></td>
              <td class="p-2"><?php echo htmlspecialchars($t['destination']); ?></td>
              <td class="p-2"><?php echo htmlspecialchars($t['company']); ?></td>
              <td class="p-2"><?php echo (int)$t['duration_days']; ?> days</td>
              <td class="p-2">KSH <?php echo number_format((int)$t['price_kes']); ?></td>
              <td class="p-2 space-x-2">
                <a class="text-blue-600" href="admin.php?edit=<?php echo (int)$t['id']; ?>">Edit</a>
                <form method="post" action="admin.php" class="inline" onsubmit="return confirm('Delete this tour?')">
                  <input type="hidden" name="action" value="delete">
                  <input type="hidden" name="id" value="<?php echo (int)$t['id']; ?>">
                  <button class="text-red-600">Delete</button>
                </form>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </section>

  <section>
    <h2 class="text-xl font-semibold mb-4"><?php echo $editTour ? 'Edit Tour' : 'Create Tour'; ?></h2>
    <form method="post" enctype="multipart/form-data" class="grid grid-cols-1 gap-3 bg-white border rounded p-4">
      <input type="hidden" name="action" value="<?php echo $editTour ? 'update' : 'create'; ?>">
      <?php if ($editTour): ?>
        <input type="hidden" name="id" value="<?php echo (int)$editTour['id']; ?>">
      <?php endif; ?>
      <label class="grid gap-1">
        <span class="text-sm text-gray-600">Title</span>
        <input name="title" value="<?php echo htmlspecialchars($editTour['title'] ?? ''); ?>" class="border rounded px-3 py-2" required>
      </label>
      <label class="grid gap-1">
        <span class="text-sm text-gray-600">Destination</span>
        <input name="destination" value="<?php echo htmlspecialchars($editTour['destination'] ?? ''); ?>" class="border rounded px-3 py-2" required>
      </label>
      <div class="grid grid-cols-2 gap-3">
        <label class="grid gap-1">
          <span class="text-sm text-gray-600">Company</span>
          <select name="company_id" class="border rounded px-3 py-2" required>
            <option value="">Select company</option>
            <?php foreach ($companies as $c): ?>
              <option value="<?php echo (int)$c['id']; ?>" <?php echo isset($editTour['company_id']) && (int)$editTour['company_id'] === (int)$c['id'] ? 'selected' : ''; ?>><?php echo htmlspecialchars($c['name']); ?></option>
            <?php endforeach; ?>
          </select>
        </label>
        <label class="grid gap-1">
          <span class="text-sm text-gray-600">Tour Type</span>
          <select name="tour_type" class="border rounded px-3 py-2" required>
            <option value="group" <?php echo ($editTour['tour_type'] ?? '') === 'group' ? 'selected' : ''; ?>>Group</option>
            <option value="personal" <?php echo ($editTour['tour_type'] ?? '') === 'personal' ? 'selected' : ''; ?>>Personal</option>
          </select>
        </label>
      </div>
      <div class="grid grid-cols-2 gap-3">
        <label class="grid gap-1">
          <span class="text-sm text-gray-600">Price (KSH)</span>
          <input name="price_kes" type="number" value="<?php echo htmlspecialchars((string)($editTour['price_kes'] ?? '')); ?>" class="border rounded px-3 py-2" required>
        </label>
        <label class="grid gap-1">
          <span class="text-sm text-gray-600">Duration (days)</span>
          <input name="duration_days" type="number" value="<?php echo htmlspecialchars((string)($editTour['duration_days'] ?? '')); ?>" class="border rounded px-3 py-2" required>
        </label>
      </div>
      <div class="grid grid-cols-2 gap-3">
        <label class="grid gap-1">
          <span class="text-sm text-gray-600">Available Spots</span>
          <input name="available_spots" type="number" value="<?php echo htmlspecialchars((string)($editTour['available_spots'] ?? '')); ?>" class="border rounded px-3 py-2" required>
        </label>
        <div class="grid grid-cols-2 gap-3">
          <label class="grid gap-1">
            <span class="text-sm text-gray-600">Start Date</span>
            <input name="date_start" type="date" value="<?php echo htmlspecialchars((string)($editTour['date_start'] ?? '')); ?>" class="border rounded px-3 py-2">
          </label>
          <label class="grid gap-1">
            <span class="text-sm text-gray-600">End Date</span>
            <input name="date_end" type="date" value="<?php echo htmlspecialchars((string)($editTour['date_end'] ?? '')); ?>" class="border rounded px-3 py-2">
          </label>
        </div>
      </div>
      <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
        <label class="grid gap-1">
          <span class="text-sm text-gray-600">Hero Image URL (optional)</span>
          <input name="hero_image_url" value="<?php echo htmlspecialchars($editTour['hero_image_url'] ?? ''); ?>" class="border rounded px-3 py-2">
        </label>
        <label class="grid gap-1">
          <span class="text-sm text-gray-600">Upload Hero Image</span>
          <input type="file" name="hero_image_file" accept="image/jpeg,image/png,image/webp" class="border rounded px-3 py-2">
          <?php if ($editTour && !empty($editTour['hero_image_url'])): ?>
            <span class="text-xs text-gray-600">Current: <?php echo htmlspecialchars($editTour['hero_image_url']); ?></span>
          <?php endif; ?>
        </label>
      </div>
      <label class="grid gap-1">
        <span class="text-sm text-gray-600">Description</span>
        <textarea name="description" rows="6" class="border rounded px-3 py-2"><?php echo htmlspecialchars($editTour['description'] ?? ''); ?></textarea>
      </label>
      <div>
        <button class="bg-green-600 text-white rounded px-4 py-2"><?php echo $editTour ? 'Update' : 'Create'; ?></button>
      </div>
    </form>
  </section>
  </div>

<!-- Bookings table moved above; section removed here to avoid duplication -->

<script>
async function approveBooking(id){
  try {
    const res = await fetch('api/bookings.php?action=approve', { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify({ bookingId: id }) });
    const data = await res.json();
    if (!res.ok) throw new Error(data && data.error ? data.error : 'Failed to approve');
    location.reload();
  } catch(e){
    alert(e.message || 'Error approving booking');
  }
}
async function declineBooking(id){
  try {
    const res = await fetch('api/bookings.php?action=decline', { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify({ bookingId: id }) });
    const data = await res.json();
    if (!res.ok) throw new Error(data && data.error ? data.error : 'Failed to decline');
    location.reload();
  } catch(e){
    alert(e.message || 'Error declining booking');
  }
}
</script>

<?php include __DIR__ . '/includes/footer.php'; ?>


