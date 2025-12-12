<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') { http_response_code(204); exit; }

require_once __DIR__ . '/../includes/db.php';

$destination = isset($_GET['destination']) ? trim($_GET['destination']) : '';
$start = isset($_GET['start']) ? trim($_GET['start']) : '';
$end = isset($_GET['end']) ? trim($_GET['end']) : '';
$type = isset($_GET['type']) ? trim($_GET['type']) : '';

$sql = "SELECT t.id, t.title, t.destination, t.tour_type, t.price_kes, t.duration_days, t.available_spots, t.date_start, t.date_end, t.hero_image_url, t.description, t.rating, c.name AS company
        FROM tours t
        JOIN companies c ON c.id = t.company_id
        WHERE 1=1";
$params = [];

if ($destination !== '') {
  $sql .= " AND (t.destination LIKE :dest OR c.name LIKE :dest)";
  $params[':dest'] = "%$destination%";
}
if ($type === 'group' || $type === 'personal') {
  $sql .= " AND t.tour_type = :type";
  $params[':type'] = $type;
}
if ($start !== '' && $end !== '') {
  $sql .= " AND (t.date_start IS NULL OR t.date_start <= :end) AND (t.date_end IS NULL OR t.date_end >= :start)";
  $params[':start'] = $start;
  $params[':end'] = $end;
}

$sql .= " ORDER BY t.rating DESC, t.price_kes ASC LIMIT 200";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$rows = $stmt->fetchAll();

// Ensure at least 3 distinct companies per destination search
if ($destination !== '') {
  $companySet = [];
  foreach ($rows as $r) { $companySet[$r['company']] = true; }
  if (count($companySet) < 3) {
    $stmt2 = $pdo->prepare("SELECT t.id, t.title, t.destination, t.tour_type, t.price_kes, t.duration_days, t.available_spots, t.date_start, t.date_end, t.hero_image_url, t.description, t.rating, c.name AS company
                             FROM tours t JOIN companies c ON c.id = t.company_id
                             WHERE t.destination LIKE :dest ORDER BY t.rating DESC LIMIT 30");
    $stmt2->execute([':dest' => "%$destination%"]);
    $extras = $stmt2->fetchAll();
    foreach ($extras as $ex) {
      if (!isset($companySet[$ex['company']])) {
        $rows[] = $ex;
        $companySet[$ex['company']] = true;
        if (count($companySet) >= 3) break;
      }
    }
  }
}

$tours = array_map(function($r) {
  return [
    'id' => (int)$r['id'],
    'company' => $r['company'],
    'title' => $r['title'],
    'destination' => $r['destination'],
    'tourType' => $r['tour_type'],
    'priceKes' => (int)$r['price_kes'],
    'durationDays' => (int)$r['duration_days'],
    'availableSpots' => (int)$r['available_spots'],
    'dateStart' => $r['date_start'],
    'dateEnd' => $r['date_end'],
    'image' => $r['hero_image_url'] ?: null,
    'description' => $r['description'],
    'rating' => (float)$r['rating']
  ];
}, $rows);

echo json_encode(['tours' => $tours]);


