<?php include __DIR__ . '/includes/header.php'; ?>

<?php
require_once __DIR__ . '/includes/db.php';

$destination = isset($_GET['destination']) ? trim($_GET['destination']) : '';
$tourType = '';
$start = '';
$end = '';

$query = "SELECT t.id, t.title, t.destination, t.price_kes, t.duration_days, t.hero_image_url, t.tour_type, t.available_spots, t.date_start, t.date_end, c.name AS company
          FROM tours t JOIN companies c ON c.id = t.company_id WHERE 1=1";
$params = [];

if ($destination !== '') {
  $query .= " AND t.destination LIKE :destination";
  $params[':destination'] = "%{$destination}%";
}
// Tour type and date filters removed for simple homepage search

$query .= " ORDER BY t.rating DESC, t.price_kes ASC LIMIT 24";

$stmt = $pdo->prepare($query);
$stmt->execute($params);
$tours = $stmt->fetchAll();
?>

<section class="mb-8">
  <h1 class="text-3xl font-bold mb-2">Find your next safari</h1>
  <p class="text-gray-600 mb-4">Search curated tours across Africa.</p>
  <form class="grid grid-cols-1 md:grid-cols-6 gap-3" method="get">
    <input name="destination" value="<?php echo htmlspecialchars($destination); ?>" placeholder="Search by destination or company" class="md:col-span-4 border rounded px-3 py-2">
    <button class="md:col-span-1 bg-blue-600 text-white rounded px-4 py-2">Search</button>
    <a href="index.php" class="border rounded px-4 py-2 text-center">Reset</a>
  </form>
</section>

<section>
  <h2 class="text-xl font-semibold mb-4">Tours</h2>
  <?php if (count($tours) === 0): ?>
    <div class="text-gray-600">No tours found.</div>
  <?php else: ?>
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-6">
      <?php foreach ($tours as $tour): ?>
        <div class="border rounded overflow-hidden bg-white hover:shadow">
          <?php if (!empty($tour['hero_image_url'])): ?>
            <a href="tour.php?id=<?php echo (int)$tour['id']; ?>">
              <img src="<?php echo htmlspecialchars($tour['hero_image_url']); ?>" alt="<?php echo htmlspecialchars($tour['title']); ?>" class="w-full h-48 object-cover">
            </a>
          <?php endif; ?>
          <div class="p-4 space-y-2">
            <a href="tour.php?id=<?php echo (int)$tour['id']; ?>" class="font-semibold text-lg block hover:underline"><?php echo htmlspecialchars($tour['title']); ?></a>
            <div class="text-sm text-gray-600"><?php echo htmlspecialchars($tour['destination']); ?> • <?php echo (int)$tour['duration_days']; ?> days • <?php echo htmlspecialchars(strtoupper($tour['tour_type'])); ?></div>
            <div class="text-sm text-gray-600"><?php echo htmlspecialchars($tour['company']); ?><?php if(!empty($tour['date_start'])): ?> • <?php echo htmlspecialchars($tour['date_start']); ?> - <?php echo htmlspecialchars($tour['date_end']); ?><?php endif; ?></div>
            <div class="font-bold">KSH <?php echo number_format((int)$tour['price_kes']); ?> <span class="text-xs text-gray-600">per person</span></div>
            <div class="text-xs text-gray-600">Availability: <?php echo (int)$tour['available_spots']; ?></div>
            <div class="pt-3 flex gap-2">
              <a href="tour.php?id=<?php echo (int)$tour['id']; ?>" class="px-4 py-2 border rounded hover:bg-gray-50">View details</a>
              <a href="book.php?tour_id=<?php echo (int)$tour['id']; ?>" class="px-4 py-2 bg-blue-600 text-white rounded hover:bg-blue-700">Book Now</a>
            </div>
          </div>
        </div>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>
</section>

<?php include __DIR__ . '/includes/footer.php'; ?>


