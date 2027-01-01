<?php require 'config.php'; $err = '';
if ($_POST) {
  $u = rows(q("SELECT * FROM users WHERE email=?", 's', $_POST['email']))[0] ?? null;
  if ($u && password_verify($_POST['password'], $u['password'])) {
    $_SESSION['uid'] = $u['id']; $_SESSION['name'] = $u['name']; $_SESSION['role'] = $u['role'];
    $go = ['admin' => 'admin/dashboard.php', 'mechanic' => 'provider/dashboard.php', 'shop' => 'provider/dashboard.php', 'user' => 'index.php'];
    header('Location: ' . BASE . $go[$u['role']]); exit;
  }
  $err = 'Wrong email or password. Check both and try again.';
}
require 'includes/header.php'; ?>
<main class="auth-layout">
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
        <span class="auth-kicker">ONWAY ASSIST</span>
        <h2>Welcome Back</h2>
        <p>Sign in to get back on the road.</p>
      </div>
      <?php if ($err): ?><div class="alert alert-danger" role="alert"><?= h($err) ?></div><?php endif; ?>
      <form method="post">
        <div class="auth-field">
          <label for="login-email">Email</label>
          <div class="auth-input-wrap">
            <i class="fa-regular fa-envelope auth-input-icon" aria-hidden="true"></i>
            <input class="form-control" id="login-email" type="email" name="email" autocomplete="email" required>
          </div>
        </div>
        <div class="auth-field">
          <label for="login-password">Password</label>
          <div class="password-input-wrap">
            <i class="fa-solid fa-lock auth-input-icon" aria-hidden="true"></i>
            <input class="form-control" id="login-password" type="password" name="password" autocomplete="current-password" required>
            <button class="password-toggle" type="button" aria-label="Show password" aria-pressed="false" data-password-toggle="login-password"><i class="fa-regular fa-eye" aria-hidden="true"></i></button>
          </div>
        </div>
        <div class="auth-options">
          <label class="auth-remember"><input type="checkbox" name="remember"> <span>Remember me</span></label>
          <a href="forgot_password.php">Forgot password?</a>
        </div>
        <button class="btn btn-amber auth-submit" type="submit"><span>Login</span><i aria-hidden="true">→</i></button>
      </form>
      <p class="auth-switch">New here? <a href="register.php">Create an account</a></p>
    </div>
  </section>
</main>
<script>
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
