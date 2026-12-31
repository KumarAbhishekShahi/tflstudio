<?php
require __DIR__ . '/inc/bootstrap.php';
if (current_parent()) redirect('account.php');
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $_SESSION['login_tries'] = array_filter($_SESSION['login_tries'] ?? [], fn($t) => $t > time() - 600);
    if (count($_SESSION['login_tries']) >= 6) $error = 'Too many attempts. Please wait ten minutes and try again.';
    elseif (!csrf_ok()) $error = 'Your session expired. Please try again.';
    else {
        $email = strtolower(post('email', 160)); $pw = (string)($_POST['password'] ?? '');
        $st = db()->prepare('SELECT id, password_hash FROM parents WHERE email = ?'); $st->execute([$email]);
        $p = $st->fetch();
        if ($p && password_verify($pw, $p['password_hash'])) {
            session_regenerate_id(true);
            $_SESSION['parent_id'] = (int)$p['id']; unset($_SESSION['child_id'], $_SESSION['login_tries']);
            flash('Welcome back!');
            redirect('kids.php');
        }
        $_SESSION['login_tries'][] = time();
        $error = 'That email and password do not match.';
    }
}
page_head('Log in · Leap Discovery Studio', 'home');
?>
<section class="band bg-lilac">
  <div class="wrap auth">
    <div class="head" style="margin-bottom:20px"><span class="kicker">Family log in</span><h1 style="font-size:clamp(34px,5vw,56px)">Welcome back</h1></div>
    <?php if ($error): ?><p class="flash err" role="alert"><?= h($error) ?></p><?php endif; ?>
    <div class="form-card" style="margin-top:16px">
      <form method="post" class="f" style="grid-template-columns:1fr">
        <?= csrf_field() ?>
        <div class="field"><label for="l-email">Email</label><input id="l-email" name="email" type="email" autocomplete="email" required></div>
        <div class="field"><label for="l-pw">Password</label><input id="l-pw" name="password" type="password" autocomplete="current-password" required></div>
        <button class="btn hot" type="submit">Log in</button>
        <p class="hint">New here? <a href="register.php">Register your family</a>. Forgot your password? <a href="enquire.php?type=other">Ask us to reset it</a>.</p>
      </form>
    </div>
  </div>
</section>
<?php page_foot();
