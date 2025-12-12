<?php include __DIR__ . '/includes/header.php'; ?>
<?php
if (session_status() === PHP_SESSION_NONE) { session_start(); }
require_once __DIR__ . '/includes/db.php';

if (!isset($_SESSION['user_id'])) {
  header('Location: login.php?redirect=' . urlencode('book.php?tour_id=' . ($_GET['tour_id'] ?? '')));
  exit;
}

$tourId = isset($_GET['tour_id']) ? (int)$_GET['tour_id'] : 0;
if ($tourId <= 0) {
  http_response_code(400);
  echo '<p>Invalid tour.</p>';
  include __DIR__ . '/includes/footer.php';
  exit;
}

$stmt = $pdo->prepare("SELECT t.id, t.title, t.destination, t.price_kes, t.duration_days, t.available_spots, c.name AS company
                       FROM tours t JOIN companies c ON c.id = t.company_id WHERE t.id = :id");
$stmt->execute([':id' => $tourId]);
$tour = $stmt->fetch();
if (!$tour) {
  http_response_code(404);
  echo '<p>Tour not found.</p>';
  include __DIR__ . '/includes/footer.php';
  exit;
}
?>

<section class="grid grid-cols-1 md:grid-cols-3 gap-8">
  <div class="md:col-span-2">
    <h1 class="text-2xl font-bold mb-2">Book: <?php echo htmlspecialchars($tour['title']); ?></h1>
    <p class="text-gray-600 mb-4"><?php echo htmlspecialchars($tour['destination']); ?> • <?php echo (int)$tour['duration_days']; ?> days • <?php echo htmlspecialchars($tour['company']); ?></p>

    <form id="bookingForm" class="space-y-4" onsubmit="return false;">
      <div>
        <label class="block text-sm font-medium mb-1">Phone</label>
        <input id="phone" class="w-full border rounded px-3 py-2" placeholder="+2547...">
      </div>
      <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
        <div>
          <label class="block text-sm font-medium mb-1">Number of people</label>
          <input id="numPeople" type="number" min="1" max="99" value="1" class="w-full border rounded px-3 py-2">
        </div>
        <div>
          <label class="block text-sm font-medium mb-1">Total (KSH)</label>
          <input id="totalAmount" class="w-full border rounded px-3 py-2 bg-gray-100" readonly>
        </div>
      </div>

      <div id="formError" class="hidden text-red-600 text-sm"></div>
      <div id="formSuccess" class="hidden text-green-700 text-sm"></div>

      <button id="submitBtn" class="px-5 py-3 bg-blue-600 text-white rounded hover:bg-blue-700">Confirm Booking</button>
    </form>
  </div>

  <aside class="bg-white border rounded p-4 h-fit">
    <h2 class="font-semibold mb-2">Summary</h2>
    <div class="text-sm text-gray-700 space-y-1">
      <div>Price per person: <strong>KSH <?php echo number_format((int)$tour['price_kes']); ?></strong></div>
      <div>Available spots: <strong><?php echo (int)$tour['available_spots']; ?></strong></div>
    </div>
  </aside>
</section>

<script>
  (function(){
    const pricePerPerson = <?php echo (int)$tour['price_kes']; ?>;
    const numPeopleEl = document.getElementById('numPeople');
    const totalEl = document.getElementById('totalAmount');
    const errorEl = document.getElementById('formError');
    const successEl = document.getElementById('formSuccess');
    const submitBtn = document.getElementById('submitBtn');
    const phoneEl = document.getElementById('phone');

    function updateTotal(){
      const n = Math.max(1, parseInt(numPeopleEl.value || '1', 10));
      totalEl.value = new Intl.NumberFormat('en-KE').format(n * pricePerPerson);
    }
    numPeopleEl.addEventListener('input', updateTotal);
    updateTotal();

    submitBtn.addEventListener('click', async function(){
      errorEl.classList.add('hidden');
      successEl.classList.add('hidden');
      const numPeople = Math.max(1, parseInt(numPeopleEl.value || '1', 10));
      const body = {
        tourId: <?php echo (int)$tour['id']; ?>,
        numPeople,
        phone: (phoneEl.value || '').trim(),
      };
      try {
        const res = await fetch('api/bookings.php?action=create', {
          method: 'POST',
          headers: { 'Content-Type': 'application/json' },
          body: JSON.stringify(body)
        });
        const data = await res.json();
        if (!res.ok) {
          throw new Error(data && data.error ? data.error : 'Booking failed');
        }
        successEl.textContent = 'Booking created successfully. Amount: KSH ' + new Intl.NumberFormat('en-KE').format(data.amountKes);
        successEl.classList.remove('hidden');
        // Optionally redirect to payments page
      } catch (e) {
        errorEl.textContent = e.message || 'Something went wrong';
        errorEl.classList.remove('hidden');
      }
    });
  })();
</script>

<?php include __DIR__ . '/includes/footer.php'; ?>



