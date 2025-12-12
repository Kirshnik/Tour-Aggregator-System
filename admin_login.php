<?php include __DIR__ . '/includes/header.php'; ?>
<?php if (session_status() === PHP_SESSION_NONE) { session_start(); } ?>

<?php $redirect = isset($_GET['redirect']) ? $_GET['redirect'] : 'admin.php'; ?>

<section class="max-w-md mx-auto">
  <h1 class="text-2xl font-bold mb-4">Admin Login</h1>
  <form class="space-y-3" onsubmit="return false;">
    <label class="grid gap-1">
      <span class="text-sm text-gray-600">Username</span>
      <input id="username" class="border rounded px-3 py-2" required>
    </label>
    <label class="grid gap-1">
      <span class="text-sm text-gray-600">Password</span>
      <input id="password" type="password" class="border rounded px-3 py-2" required>
    </label>
    <div id="err" class="hidden text-sm text-red-600"></div>
    <button id="loginBtn" class="bg-blue-600 text-white rounded px-4 py-2">Login</button>
  </form>
</section>

<script>
  (function(){
    const u = document.getElementById('username');
    const p = document.getElementById('password');
    const btn = document.getElementById('loginBtn');
    const err = document.getElementById('err');
    btn.addEventListener('click', async function(){
      err.classList.add('hidden');
      try {
        const res = await fetch('api/auth.php?action=admin_login', { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify({ username: u.value.trim(), password: p.value }) });
        const data = await res.json();
        if (!res.ok) throw new Error(data && data.error ? data.error : 'Login failed');
        location.href = '<?php echo $redirect; ?>';
      } catch(e){
        err.textContent = e.message || 'Login failed';
        err.classList.remove('hidden');
      }
    });
  })();
</script>

<?php include __DIR__ . '/includes/footer.php'; ?>


