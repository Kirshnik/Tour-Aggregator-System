<?php
// Minimal M-Pesa Daraja 2.0 placeholders: STK push init and callback
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') { http_response_code(204); exit; }

require_once __DIR__ . '/../includes/db.php';

function json_input() {
  $data = file_get_contents('php://input');
  return $data ? json_decode($data, true) : [];
}

$action = $_GET['action'] ?? '';

try {
  if ($action === 'stk_push') {
    // Normally: get OAuth token, call STKPush, store CheckoutRequestID
    $body = json_input();
    $paymentId = (int)($body['paymentId'] ?? 0);
    $phone = trim($body['phone'] ?? '');
    if ($paymentId <= 0 || $phone === '') { http_response_code(400); echo json_encode(['error' => 'Invalid request']); exit; }

    $fakeCheckoutId = 'CHK_' . bin2hex(random_bytes(6));
    $fakeMerchantId = 'MRCH_' . bin2hex(random_bytes(4));
    $stmt = $pdo->prepare('UPDATE payments SET mpesa_checkout_request_id = :cr, mpesa_merchant_request_id = :mr, status = "pending" WHERE id = :id');
    $stmt->execute([':cr' => $fakeCheckoutId, ':mr' => $fakeMerchantId, ':id' => $paymentId]);
    echo json_encode(['initiated' => true, 'checkoutRequestId' => $fakeCheckoutId]);
    exit;
  }

  if ($action === 'callback') {
    // Daraja posts callback here; update payment and booking
    $payload = json_input();
    $checkoutId = $payload['CheckoutRequestID'] ?? null;
    $resultCode = (int)($payload['ResultCode'] ?? 1);
    $resultDesc = $payload['ResultDesc'] ?? '';
    $receipt = $payload['MpesaReceiptNumber'] ?? null;

    if (!$checkoutId) { http_response_code(400); echo json_encode(['error' => 'Missing CheckoutRequestID']); exit; }

    $stmt = $pdo->prepare('SELECT id, booking_id FROM payments WHERE mpesa_checkout_request_id = :cr LIMIT 1');
    $stmt->execute([':cr' => $checkoutId]);
    $payment = $stmt->fetch();
    if (!$payment) { http_response_code(404); echo json_encode(['error' => 'Payment not found']); exit; }

    $status = $resultCode === 0 ? 'success' : 'failed';
    $pdo->beginTransaction();
    try {
      $stmt = $pdo->prepare('UPDATE payments SET result_code = :rc, result_desc = :rd, mpesa_receipt = :rr, status = :st WHERE id = :id');
      $stmt->execute([':rc' => $resultCode, ':rd' => $resultDesc, ':rr' => $receipt, ':st' => $status, ':id' => $payment['id']]);

      $stmt = $pdo->prepare('UPDATE bookings SET status = :bs WHERE id = :bid');
      $stmt->execute([':bs' => $status === 'success' ? 'paid' : 'failed', ':bid' => $payment['booking_id']]);

      $pdo->commit();
    } catch (Throwable $e) {
      $pdo->rollBack();
      throw $e;
    }

    echo json_encode(['ok' => true]);
    exit;
  }

  http_response_code(404);
  echo json_encode(['error' => 'Not found']);
} catch (Throwable $e) {
  http_response_code(500);
  echo json_encode(['error' => 'Server error', 'message' => $e->getMessage()]);
}


