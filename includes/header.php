<?php
// Shared header with Tailwind via CDN
?><!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Safari Tours</title>
  <link rel="icon" href="public/favicon.ico">
  <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="min-h-screen bg-gray-50 text-gray-900">
  <?php if (session_status() === PHP_SESSION_NONE) { session_start(); } ?>
  <header class="bg-white border-b">
    <div class="max-w-6xl mx-auto px-4 py-4 flex items-center justify-between">
      <a class="text-xl font-semibold" href="index.php">Safari Tours</a>
      <nav class="space-x-4">
        <a href="index.php" class="hover:underline">Home</a>
        <?php if (isset($_SESSION['user_id'])): ?>
          <a href="account.php" class="hover:underline">Account</a>
        <?php endif; ?>
        <?php if (!isset($_SESSION['user_id'])): ?>
          <a href="login.php" class="hover:underline">Login</a>
          <a href="register.php" class="hover:underline">Register</a>
        <?php else: ?>
          <a href="logout.php" class="hover:underline">Logout</a>
        <?php endif; ?>
      </nav>
    </div>
  </header>
  <main class="max-w-6xl mx-auto px-4 py-6">

