<?php require 'config.php'; $msg = '';
if ($_POST) {
  $role = in_array($_POST['role'], ['user', 'mechanic', 'shop']) ? $_POST['role'] : 'user';
  try {
    q("INSERT INTO users(name,email,password,phone,role,vehicle_type,lat,lng,approved) VALUES(?,?,?,?,?,?,?,?,?)", 'ssssssddi',
      $_POST['name'], $_POST['email'], password_hash($_POST['password'], PASSWORD_DEFAULT), $_POST['phone'], $role,
      $_POST['vehicle_type'], (float)$_POST['lat'], (float)$_POST['lng'], $role == 'user' ? 1 : 0);   // providers need admin approval
    $msg = $role == 'user' ? 'Account created. You can log in now.' : 'Registered. You can log in once the admin approves your listing.';
  } catch (Exception $x) { $msg = 'This email is already registered. Log in or use another email.'; }
}
require 'includes/header.php'; ?>
<main class="auth-layout auth-register">
  <section class="auth-visual" aria-label="OnWay Assist roadside support">
    <div class="auth-visual-content">
      <img class="auth-illustration" src="<?= BASE ?>assets/roadside-assistance-clean.jpg" alt="Roadside assistance with a mechanic, tow truck, and car">
      <div class="auth-glass-card">
        <h1>Fast Roadside Assistance &amp; Genuine Spare Parts</h1>
        <p>Instant mechanic support, towing, and reliable auto parts whenever you're on the road.</p>
        <div class="auth-features">
          <span><i class="fa-solid fa-bolt" aria-hidden="true"></i> 24/7 Instant Help</span>
          <span><i class="fa-solid fa-user-shield" aria-hidden="true"></i> Verified Mechanics</span>
          <span><i class="fa-solid fa-gear" aria-hidden="true"></i> Genuine Parts</span>
        </div>
      </div>
    </div>
  </section>
  <section class="auth-form-panel">
    <div class="auth-card">
      <div class="auth-role-switcher" role="group" aria-label="Role selection preview">
        <span class="auth-role-indicator" aria-hidden="true"></span>
        <button class="is-active" type="button" aria-pressed="true" data-role-switch><i class="fa-solid fa-car-side" aria-hidden="true"></i> Customer / Driver</button>
        <button type="button" aria-pressed="false" data-role-switch><i class="fa-solid fa-wrench" aria-hidden="true"></i> Mechanic / Partner</button>
      </div>
      <div class="auth-card-heading">
        <span class="auth-kicker">GET STARTED</span>
        <h2>Create Your Account</h2>
        <p>Join OnWay Assist and travel with confidence.</p>
      </div>
      <?php if ($msg): ?><div class="alert alert-info" role="status"><?= h($msg) ?></div><?php endif; ?>
      <form method="post" id="f">
        <div class="auth-register-grid">
          <div class="auth-field">
            <label for="register-name">Full Name</label>
            <div class="auth-input-wrap">
              <i class="fa-regular fa-user auth-input-icon" aria-hidden="true"></i>
              <input class="form-control" id="register-name" name="name" autocomplete="name" required>
            </div>
          </div>
          <div class="auth-field">
            <label for="register-phone">Phone Number</label>
            <div class="auth-input-wrap">
              <i class="fa-solid fa-phone auth-input-icon" aria-hidden="true"></i>
              <input class="form-control" id="register-phone" type="tel" name="phone" pattern="[0-9]{10}" autocomplete="tel" required>
            </div>
          </div>
          <div class="auth-field">
            <label for="register-email">Email</label>
            <div class="auth-input-wrap">
              <i class="fa-regular fa-envelope auth-input-icon" aria-hidden="true"></i>
              <input class="form-control" id="register-email" type="email" name="email" autocomplete="email" required>
            </div>
          </div>
          <div class="auth-field">
            <label for="register-password">Password</label>
            <div class="password-input-wrap">
              <i class="fa-solid fa-lock auth-input-icon" aria-hidden="true"></i>
              <input class="form-control" id="register-password" type="password" name="password" minlength="6" autocomplete="new-password" required>
              <button class="password-toggle" type="button" aria-label="Show password" aria-pressed="false" data-password-toggle="register-password"><i class="fa-regular fa-eye" aria-hidden="true"></i></button>
            </div>
          </div>
          <div class="auth-field">
            <label for="role">Account Type</label>
            <select class="form-select" name="role" id="role"><option value="user">Vehicle owner</option><option value="mechanic">Mechanic</option><option value="shop">Spare parts shop</option></select>
          </div>
          <div class="auth-field">
            <label for="vehicle-type">Vehicle Type</label>
            <select class="form-select" name="vehicle_type" id="vehicle-type"><option>Both</option><option>Bike</option><option>Car</option></select>
          </div>
        </div>
        <div id="pick" class="auth-location d-none">
          <p class="small mb-2">Click the map to set your shop / garage location.</p>
          <div id="map" aria-label="Select your shop or garage location"></div>
          <input type="hidden" name="lat" id="lat"><input type="hidden" name="lng" id="lng">
        </div>
        <button class="btn btn-amber auth-submit" type="submit"><span>Create Account</span><i aria-hidden="true">→</i></button>
      </form>
      <p class="auth-switch">Already have an account? <a href="login.php">Login</a></p>
    </div>
  </section>
</main>
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
<script>
const map = L.map('map').setView([22.3676011, 70.7970918], 12); let m;
L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png').addTo(map);
map.on('click', ev => { m ? m.setLatLng(ev.latlng) : m = L.marker(ev.latlng).addTo(map); lat.value = ev.latlng.lat; lng.value = ev.latlng.lng; });
role.onchange = () => { pick.classList.toggle('d-none', role.value == 'user'); map.invalidateSize(); };
f.onsubmit = ev => { if (role.value != 'user' && !lat.value) { ev.preventDefault(); alert('Please pick your location on the map.'); } };
document.querySelectorAll('[data-role-switch]').forEach(button => {
  button.addEventListener('click', () => {
    const switcher = button.closest('.auth-role-switcher');
    switcher.querySelectorAll('[data-role-switch]').forEach(option => {
      const active = option === button;
      option.classList.toggle('is-active', active);
      option.setAttribute('aria-pressed', String(active));
    });
    switcher.classList.toggle('is-partner', button === switcher.querySelectorAll('[data-role-switch]')[1]);
  });
});
document.querySelectorAll('[data-password-toggle]').forEach(button => {
  button.addEventListener('click', () => {
    const input = document.getElementById(button.dataset.passwordToggle);
    const visible = input.type === 'password';
    input.type = visible ? 'text' : 'password';
    button.setAttribute('aria-pressed', String(visible));
    button.setAttribute('aria-label', visible ? 'Hide password' : 'Show password');
    button.innerHTML = `<i class="fa-regular fa-eye${visible ? '-slash' : ''}" aria-hidden="true"></i>`;
  });
});
</script>
<?php require 'includes/footer.php'; ?>
