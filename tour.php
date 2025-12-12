<?php include __DIR__ . '/includes/header.php'; ?>
<?php
require_once __DIR__ . '/includes/db.php';

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if ($id <= 0) {
  http_response_code(400);
  echo '<p>Invalid tour.</p>';
  include __DIR__ . '/includes/footer.php';
  exit;
}

$stmt = $pdo->prepare("SELECT t.*, c.name AS company FROM tours t JOIN companies c ON c.id = t.company_id WHERE t.id = :id");
$stmt->execute([':id' => $id]);
$tour = $stmt->fetch();

if (!$tour) {
  http_response_code(404);
  echo '<p>Tour not found.</p>';
  include __DIR__ . '/includes/footer.php';
  exit;
}
?>

<article class="grid grid-cols-1 md:grid-cols-5 gap-6">
  <div class="md:col-span-3">
    <?php if (!empty($tour['hero_image_url'])): ?>
      <img src="<?php echo htmlspecialchars($tour['hero_image_url']); ?>" alt="<?php echo htmlspecialchars($tour['title']); ?>" class="w-full h-80 object-cover rounded">
    <?php endif; ?>
  </div>
  <div class="md:col-span-2">
    <h1 class="text-3xl font-bold mb-2"><?php echo htmlspecialchars($tour['title']); ?></h1>
    <div class="text-gray-600 mb-2"><?php echo htmlspecialchars($tour['destination']); ?> • <?php echo (int)$tour['duration_days']; ?> days • <?php echo htmlspecialchars(strtoupper($tour['tour_type'])); ?></div>
    <div class="text-gray-600 mb-1">Company: <?php echo htmlspecialchars($tour['company']); ?></div>
    <div class="text-gray-600 mb-1">Dates: <?php echo htmlspecialchars($tour['date_start'] ?? 'Flexible'); ?><?php if(!empty($tour['date_end'])): ?> - <?php echo htmlspecialchars($tour['date_end']); ?><?php endif; ?></div>
    <div class="text-gray-600 mb-1">Availability: <?php echo (int)$tour['available_spots']; ?></div>
    <div class="text-2xl font-semibold mb-4">KSH <?php echo number_format((int)$tour['price_kes']); ?> <span class="text-sm text-gray-600">per person</span></div>
    <div class="mb-6">
      <a href="book.php?tour_id=<?php echo (int)$tour['id']; ?>" class="inline-block px-5 py-3 bg-blue-600 text-white rounded hover:bg-blue-700">Book Now</a>
    </div>
    <div class="prose max-w-none">
      <?php echo nl2br(htmlspecialchars($tour['description'])); ?>
    </div>
  </div>
</article>

<?php include __DIR__ . '/includes/footer.php'; ?>


