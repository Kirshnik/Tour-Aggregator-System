<?php
session_start();

// Initialize the variables
$consumer_key = 'mWBnOJ1VqAvJbmtsoRARVvjYwB3VwZdv';
$consumer_secret = 'vKJWepYy0bLeHEDn';
$Business_Code = '174379';
$Passkey = 'bfb279f9aa9bdbcf158e97dd71a467cd2e0c893059b10f78e6b72ada1ed2c919';
$Type_of_Transaction = 'CustomerPayBillOnline';
$Token_URL = 'https://sandbox.safaricom.co.ke/oauth/v1/generate?grant_type=client_credentials';
$phone_number = $_POST['phone_number'];
$booking_id = isset($_POST['booking_id']) ? (int)$_POST['booking_id'] : 0;
$OnlinePayment = 'https://sandbox.safaricom.co.ke/mpesa/stkpush/v1/processrequest';
$total_amount = $_POST['amount'];
$CallBackURL = 'https://4375-197-136-183-22.ngrok-free.app';
$Time_Stamp = date("Ymdhis");
$password = base64_encode($Business_Code . $Passkey . $Time_Stamp);

// Generate authentication token
$curl_Tranfer = curl_init();
curl_setopt($curl_Tranfer, CURLOPT_URL, $Token_URL);
$credentials = base64_encode($consumer_key . ':' . $consumer_secret);
curl_setopt($curl_Tranfer, CURLOPT_HTTPHEADER, array('Authorization: Basic ' . $credentials));
curl_setopt($curl_Tranfer, CURLOPT_HEADER, false);
curl_setopt($curl_Tranfer, CURLOPT_RETURNTRANSFER, 1);
curl_setopt($curl_Tranfer, CURLOPT_SSL_VERIFYPEER, false);
$curl_Tranfer_response = curl_exec($curl_Tranfer);

// Check for errors in token request
if ($curl_Tranfer_response === false) {
    die('Error getting access token: ' . curl_error($curl_Tranfer));
}

$token_data = json_decode($curl_Tranfer_response);

// Check for API errors
if (isset($token_data->error)) {
    die('Token request error: ' . $token_data->error_description);
}

// Check if the access token is present in the response
if (!isset($token_data->access_token)) {
    die('Error: Access token not found in the response');
}

$token = $token_data->access_token;

$curl_Tranfer2 = curl_init();
curl_setopt($curl_Tranfer2, CURLOPT_URL, $OnlinePayment);
curl_setopt($curl_Tranfer2, CURLOPT_HTTPHEADER, array('Content-Type:application/json', 'Authorization:Bearer ' . $token));

$curl_Tranfer2_post_data = [
    'BusinessShortCode' => $Business_Code,
    'Password' => $password,
    'Timestamp' =>$Time_Stamp,
    'TransactionType' =>$Type_of_Transaction,
    'Amount' => $total_amount,
    'PartyA' => $phone_number,
    'PartyB' => $Business_Code,
    'PhoneNumber' => $phone_number,
    'CallBackURL' => $CallBackURL,
    'AccountReference' => 'payment',
    'TransactionDesc' => 'Test',
];

$data2_string = json_encode($curl_Tranfer2_post_data);

curl_setopt($curl_Tranfer2, CURLOPT_RETURNTRANSFER, true);
curl_setopt($curl_Tranfer2, CURLOPT_POST, true);
curl_setopt($curl_Tranfer2, CURLOPT_POSTFIELDS, $data2_string);
curl_setopt($curl_Tranfer2, CURLOPT_HEADER, false);
curl_setopt($curl_Tranfer2, CURLOPT_SSL_VERIFYPEER, 0);
curl_setopt($curl_Tranfer2, CURLOPT_SSL_VERIFYHOST, 0);
$curl_Tranfer2_response = json_decode(curl_exec($curl_Tranfer2));

// Check if STK push request was accepted (prompt sent)
if (isset($curl_Tranfer2_response->MerchantRequestID) && isset($curl_Tranfer2_response->CheckoutRequestID)) {
    // Payment was successful, store the payment information in the database
    $payment_status = $curl_Tranfer2_response->ResponseDescription;

    // Connect to your database (Replace 'your_host', 'your_username', 'your_password', and 'your_database' with your actual database credentials)
    $conn = mysqli_connect('localhost', 'root', '', 'mpesa');

    // Check connection
    if (!$conn) {
        die("Connection failed: " . mysqli_connect_error());
    }

    // Prepare and bind the SQL statement for payments table (legacy/example DB)
    $stmt = $conn->prepare("INSERT INTO payments (phone_number, total_amount, status) VALUES (?, ?, ?)");
    if (!$stmt) {
        die("Prepare failed: (" . $conn->errno . ") " . $conn->error);
    }
    $stmt->bind_param("sss", $phone_number, $total_amount, $payment_status);

    // Execute the statement
    $stmt->execute();

    // Close statement and connection
    $stmt->close();
    $conn->close();

    // Also mark booking/payment in safari_travel DB if a booking_id is provided
    if ($booking_id > 0) {
        require_once __DIR__ . '/includes/db.php';
        try {
            // Create/update a payment row and mark booking status as paid (optimistic after prompt)
            $stmt = $pdo->prepare('INSERT INTO payments (booking_id, amount_kes, status) VALUES (:b, :a, :st)');
            $stmt->execute([':b' => $booking_id, ':a' => (int)$total_amount, ':st' => 'pending']);
            $pdo->prepare('UPDATE bookings SET status = "paid" WHERE id = :id')->execute([':id' => $booking_id]);
        } catch (Throwable $e) {
            error_log('Failed to mark booking paid: ' . $e->getMessage());
        }
    }

    // Now create the order in the main database (example app flow)
    if (isset($_SESSION['user_id']) && !empty($_SESSION['cart'])) {
        try {
            // Connect to the main database
            require_once 'config/database.php';
            
            // Generate order number
            $order_number = 'ORD-' . date('Ymd') . '-' . strtoupper(substr(md5(uniqid()), 0, 8));
            
            // Calculate order totals
            $subtotal = 0;
            $shipping_cost = 0; // You can set this based on your shipping logic
            $tax_amount = 0; // You can calculate tax based on your requirements
            
            foreach ($_SESSION['cart'] as $item) {
                $subtotal += $item['price'] * $item['quantity'];
            }
            
            $total_amount_order = $subtotal + $shipping_cost + $tax_amount;
            
            // Insert order into orders table
            $stmt = $pdo->prepare("
                INSERT INTO orders (
                    user_id, 
                    order_number, 
                    subtotal, 
                    shipping_cost, 
                    tax_amount, 
                    total_amount, 
                    payment_status, 
                    payment_method, 
                    mpesa_transaction_id, 
                    status, 
                    created_at, 
                    updated_at
                ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW(), NOW())
            ");
            
            $payment_status_order = 'paid';
            $payment_method = 'mpesa';
            $mpesa_transaction_id = $curl_Tranfer2_response->CheckoutRequestID ?? null;
            $order_status = 'confirmed';
            
            $stmt->execute([
                $_SESSION['user_id'],
                $order_number,
                $subtotal,
                $shipping_cost,
                $tax_amount,
                $total_amount_order,
                $payment_status_order,
                $payment_method,
                $mpesa_transaction_id,
                $order_status
            ]);
            
            $order_id = $pdo->lastInsertId();
            
            // Store order number in session for display
            $_SESSION['last_order_number'] = $order_number;
            
            // Insert order items
            $stmt_items = $pdo->prepare("
                INSERT INTO order_items (
                    order_id, 
                    product_id, 
                    product_name, 
                    quantity, 
                    unit_price, 
                    total_price
                ) VALUES (?, ?, ?, ?, ?, ?)
            ");
            
            foreach ($_SESSION['cart'] as $item) {
                $item_total = $item['price'] * $item['quantity'];
                $stmt_items->execute([
                    $order_id,
                    $item['id'],
                    $item['name'],
                    $item['quantity'],
                    $item['price'],
                    $item_total
                ]);
            }
            
            // Clear the cart after successful order creation
            $_SESSION['cart'] = [];
            
            // Output success response with automatic redirect
            echo "Prompt sent successfully";
            echo "<!DOCTYPE html>
            <html>
            <head>
                <title>Payment Successful</title>
                <meta charset='utf-8'>
                <meta name='viewport' content='width=device-width, initial-scale=1'>
                <style>
                    body { font-family: Arial, sans-serif; text-align: center; padding: 50px; background-color: #f5f5f5; }
                    .success-box { background: white; padding: 30px; border-radius: 10px; box-shadow: 0 2px 10px rgba(0,0,0,0.1); max-width: 500px; margin: 0 auto; }
                    .success-icon { color: #28a745; font-size: 48px; margin-bottom: 20px; }
                    .redirect-text { color: #666; margin-top: 20px; }
                </style>
            </head>
            <body>
                <div class='success-box'>
                    <div class='success-icon'>✓</div>
                    <h2>Payment Successful!</h2>
                    <p>Your order has been created successfully.</p>
                    <p class='redirect-text'>Redirecting to admin dashboard...</p>
                </div>
                <script>
                    // Show success message
                    alert('Payment successful! Your order has been created. You will be redirected to your orders page.');
                    
                    // Redirect to admin page after a short delay
                    setTimeout(function() {
                        window.location.href = 'admin.php';
                    }, 3000);
                </script>
            </body>
            </html>";
            
        } catch (PDOException $e) {
            // Log the error but still show success to user
            error_log("Order creation error: " . $e->getMessage());
            echo "Prompt sent successfully";
        }
    } else {
        // No user session or empty cart, just show success
        echo "Prompt sent successfully";
        echo "<!DOCTYPE html>
        <html>
        <head>
            <title>Payment Successful</title>
            <meta charset='utf-8'>
            <meta name='viewport' content='width=device-width, initial-scale=1'>
            <style>
                body { font-family: Arial, sans-serif; text-align: center; padding: 50px; background-color: #f5f5f5; }
                .success-box { background: white; padding: 30px; border-radius: 10px; box-shadow: 0 2px 10px rgba(0,0,0,0.1); max-width: 500px; margin: 0 auto; }
                .success-icon { color: #28a745; font-size: 48px; margin-bottom: 20px; }
                .redirect-text { color: #666; margin-top: 20px; }
            </style>
        </head>
        <body>
            <div class='success-box'>
                <div class='success-icon'>✓</div>
                <h2>Payment Successful!</h2>
                <p>Your payment has been processed successfully.</p>
                <p class='redirect-text'>Redirecting to admin dashboard...</p>
            </div>
            <script>
                setTimeout(function() {
                    window.location.href = 'admin.php';
                }, 3000);
            </script>
        </body>
        </html>";
    }
} else {
    // Payment failed, output response
    echo "Payment failed";
    echo "<!DOCTYPE html>
    <html>
    <head>
        <title>Payment Failed</title>
        <meta charset='utf-8'>
        <meta name='viewport' content='width=device-width, initial-scale=1'>
        <style>
            body { font-family: Arial, sans-serif; text-align: center; padding: 50px; background-color: #f5f5f5; }
            .error-box { background: white; padding: 30px; border-radius: 10px; box-shadow: 0 2px 10px rgba(0,0,0,0.1); max-width: 500px; margin: 0 auto; }
            .error-icon { color: #dc3545; font-size: 48px; margin-bottom: 20px; }
            .redirect-text { color: #666; margin-top: 20px; }
        </style>
    </head>
    <body>
        <div class='error-box'>
            <div class='error-icon'>✗</div>
            <h2>Payment Failed</h2>
            <p>Sorry, your payment could not be processed.</p>
            <p class='redirect-text'>Redirecting back to checkout...</p>
        </div>
        <script>
            setTimeout(function() {
                window.location.href = 'mpesa.html';
            }, 3000);
        </script>
    </body>
    </html>";
}
?>
