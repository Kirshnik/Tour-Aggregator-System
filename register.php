<?php include __DIR__ . '/includes/header.php'; ?>
<?php if (session_status() === PHP_SESSION_NONE) { session_start(); } ?>

<?php $redirect = isset($_GET['redirect']) ? $_GET['redirect'] : 'index.php'; ?>

<section class="max-w-md mx-auto">
  <h1 class="text-2xl font-bold mb-4">Register</h1>
  <form class="space-y-3" onsubmit="return false;">
    <label class="grid gap-1">
      <span class="text-sm text-gray-600">Full name</span>
      <input id="full_name" class="border rounded px-3 py-2" required>
    </label>
    <label class="grid gap-1">
      <span class="text-sm text-gray-600">Email</span>
      <input id="email" type="email" class="border rounded px-3 py-2" required>
    </label>
    <label class="grid gap-1">
      <span class="text-sm text-gray-600">Phone</span>
      <input id="phone" class="border rounded px-3 py-2">
    </label>
    <label class="grid gap-1">
      <span class="text-sm text-gray-600">Password</span>
      <input id="password" type="password" class="border rounded px-3 py-2" required>
    </label>
    <div id="err" class="hidden text-sm text-red-600"></div>
    <button id="registerBtn" class="bg-blue-600 text-white rounded px-4 py-2">Create account</button>
    <p class="text-sm text-gray-600">Have an account? <a class="text-blue-600 hover:underline" href="login.php?redirect=<?php echo urlencode($redirect); ?>">Login</a></p>
  </form>
</section>

<script>
  (function(){
    const fullName = document.getElementById('full_name');
    const email = document.getElementById('email');
    const phone = document.getElementById('phone');
    const password = document.getElementById('password');
    const btn = document.getElementById('registerBtn');
    const err = document.getElementById('err');
    btn.addEventListener('click', async function(){
      err.classList.add('hidden');
      try {
        const res = await fetch('api/auth.php?action=register', { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify({ full_name: fullName.value.trim(), email: email.value.trim(), phone: phone.value.trim(), password: password.value }) });
        const data = await res.json();
        if (!res.ok) throw new Error(data && data.error ? data.error : 'Registration failed');
        location.href = '<?php echo $redirect; ?>';
      } catch(e){
        err.textContent = e.message || 'Registration failed';
        err.classList.remove('hidden');
      }
    });
  })();
</script>

<?php include __DIR__ . '/includes/footer.php'; ?>



