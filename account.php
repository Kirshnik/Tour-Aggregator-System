<?php include __DIR__ . '/includes/header.php'; ?>
<?php if (session_status() === PHP_SESSION_NONE) { session_start(); } ?>
<?php if (!isset($_SESSION['user_id'])) { header('Location: login.php?redirect=account.php'); exit; } ?>

<?php
require_once __DIR__ . '/includes/db.php';
$stmt = $pdo->prepare('SELECT full_name, email, phone FROM users WHERE id = :id');
$stmt->execute([':id' => (int)$_SESSION['user_id']]);
$user = $stmt->fetch();
?>

<section class="grid grid-cols-1 md:grid-cols-2 gap-8">
  <div>
    <h1 class="text-2xl font-bold mb-4">Account</h1>
    <form class="space-y-3" onsubmit="return false;">
      <label class="grid gap-1">
        <span class="text-sm text-gray-600">Full name</span>
        <input id="full_name" class="border rounded px-3 py-2" value="<?php echo htmlspecialchars($user['full_name']); ?>">
      </label>
      <label class="grid gap-1">
        <span class="text-sm text-gray-600">Email</span>
        <input class="border rounded px-3 py-2 bg-gray-100" value="<?php echo htmlspecialchars($user['email']); ?>" disabled>
      </label>
      <label class="grid gap-1">
        <span class="text-sm text-gray-600">Phone</span>
        <input id="phone" class="border rounded px-3 py-2" value="<?php echo htmlspecialchars($user['phone'] ?? ''); ?>">
      </label>
      <div id="prof_err" class="hidden text-sm text-red-600"></div>
      <div id="prof_ok" class="hidden text-sm text-green-700"></div>
      <button id="saveProfile" class="bg-blue-600 text-white rounded px-4 py-2">Save changes</button>
    </form>
  </div>

  <div>
    <h2 class="text-xl font-semibold mb-4">Change password</h2>
    <form class="space-y-3" onsubmit="return false;">
      <label class="grid gap-1">
        <span class="text-sm text-gray-600">Current password</span>
        <input id="current_password" type="password" class="border rounded px-3 py-2">
      </label>
      <label class="grid gap-1">
        <span class="text-sm text-gray-600">New password</span>
        <input id="new_password" type="password" class="border rounded px-3 py-2">
      </label>
      <div id="pass_err" class="hidden text-sm text-red-600"></div>
      <div id="pass_ok" class="hidden text-sm text-green-700"></div>
      <button id="changePassword" class="bg-green-600 text-white rounded px-4 py-2">Change password</button>
    </form>
  </div>
</section>

<script>
  (function(){
    const saveBtn = document.getElementById('saveProfile');
    const nameEl = document.getElementById('full_name');
    const phoneEl = document.getElementById('phone');
    const perr = document.getElementById('prof_err');
    const pok = document.getElementById('prof_ok');
    saveBtn.addEventListener('click', async function(){
      perr.classList.add('hidden');
      pok.classList.add('hidden');
      try {
        const res = await fetch('api/auth.php?action=update_profile', { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify({ full_name: nameEl.value.trim(), phone: phoneEl.value.trim() }) });
        const data = await res.json();
        if (!res.ok) throw new Error(data && data.error ? data.error : 'Update failed');
        pok.textContent = 'Profile updated';
        pok.classList.remove('hidden');
      } catch(e){
        perr.textContent = e.message || 'Update failed';
        perr.classList.remove('hidden');
      }
    });

    const changeBtn = document.getElementById('changePassword');
    const curEl = document.getElementById('current_password');
    const newEl = document.getElementById('new_password');
    const cerr = document.getElementById('pass_err');
    const cok = document.getElementById('pass_ok');
    changeBtn.addEventListener('click', async function(){
      cerr.classList.add('hidden');
      cok.classList.add('hidden');
      try {
        const res = await fetch('api/auth.php?action=change_password', { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify({ current_password: curEl.value, new_password: newEl.value }) });
        const data = await res.json();
        if (!res.ok) throw new Error(data && data.error ? data.error : 'Change failed');
        cok.textContent = 'Password changed';
        cok.classList.remove('hidden');
        curEl.value = '';
        newEl.value = '';
      } catch(e){
        cerr.textContent = e.message || 'Change failed';
        cerr.classList.remove('hidden');
      }
    });
  })();
</script>

<?php include __DIR__ . '/includes/footer.php'; ?>



