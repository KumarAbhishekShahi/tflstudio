<?php
require __DIR__ . '/inc/bootstrap.php';
if (current_parent()) redirect('account.php');
$errors = []; $old = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $old = $_POST;
    if (!csrf_ok() || honeypot_tripped()) $errors[] = 'Your session expired. Please try again.';
    $name = post('name', 120); $email = strtolower(post('email', 160)); $phone = preg_replace('/[^\d+]/', '', post('phone', 20)); $city = post('city', 80);
    $pw = (string)($_POST['password'] ?? ''); $pw2 = (string)($_POST['password2'] ?? '');
    $nick = post('nickname', 24); $band = post('band', 20); $school = post('school', 120); $board = !empty($_POST['show_on_board']) ? 1 : 0;
    if ($name === '') $errors[] = 'Please add your name.';
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = 'Please enter a valid email.';
    if (strlen(preg_replace('/\D/', '', $phone)) < 10) $errors[] = 'Please enter a 10-digit mobile number.';
    if (strlen($pw) < 8) $errors[] = 'Use a password of at least 8 characters.';
    if ($pw !== $pw2) $errors[] = 'The two passwords do not match.';
    if (empty($_POST['consent_parent']) || empty($_POST['consent_privacy'])) $errors[] = 'Please confirm you are the parent or guardian and agree to the privacy notice.';
    if ($nick !== '' && !isset(BANDS[$band])) $errors[] = 'Please choose an age band for your explorer.';
    if ($nick !== '' && !preg_match('/^[\p{L}\p{N} _-]{2,24}$/u', $nick)) $errors[] = 'Nicknames use 2-24 letters or numbers.';
    if (!$errors) {
        $st = db()->prepare('SELECT id FROM parents WHERE email = ?'); $st->execute([$email]);
        if ($st->fetch()) $errors[] = 'That email is already registered. Please log in.';
    }
    if (!$errors) {
        $d = db();
        $d->prepare('INSERT INTO parents (name, email, phone, city, password_hash, consent_at, created_at) VALUES (?,?,?,?,?,?,?)')
          ->execute([$name, $email, $phone, $city, password_hash($pw, PASSWORD_DEFAULT), now(), now()]);
        $pid = (int)$d->lastInsertId();
        if ($nick !== '') {
            $d->prepare('INSERT INTO children (parent_id, nickname, band, school, show_on_board, created_at) VALUES (?,?,?,?,?,?)')
              ->execute([$pid, $nick, $band, $school, $board, now()]);
            $_SESSION['child_id'] = (int)$d->lastInsertId();
        }
        session_regenerate_id(true);
        $_SESSION['parent_id'] = $pid;
        flash('Welcome to Leap Discovery Studio! ' . ($nick ? "$nick can now save scores and collect passport stamps." : 'Add an explorer profile to start saving scores.'));
        redirect($nick ? 'kids.php' : 'account.php');
    }
}
$v = fn($k) => h((string)($old[$k] ?? ''));
page_head('Register your family · Leap Discovery Studio', 'home');
?>
<section class="band bg-mint">
  <div class="wrap auth" style="max-width:760px">
    <div class="head" style="margin-bottom:24px">
      <span class="kicker" style="color:var(--teal)">Register your family</span>
      <h1 style="font-size:clamp(34px,5vw,56px)">Free, and takes two minutes</h1>
      <p class="lede">Save game scores, collect Curiosity Passport stamps, post on the Why? Wall and hear first about pop-ups, camps and the studio opening.</p>
    </div>
    <?php if ($errors): ?><p class="flash err" role="alert"><?= h(implode(' ', $errors)) ?></p><?php endif; ?>
    <div class="form-card" style="margin-top:16px">
      <form method="post" class="f" novalidate>
        <?= csrf_field() . honeypot_field() ?>
        <div class="field full"><b>About you (parent or guardian)</b></div>
        <div class="field"><label for="r-name">Your name</label><input id="r-name" name="name" autocomplete="name" value="<?= $v('name') ?>" required></div>
        <div class="field"><label for="r-phone">Mobile number</label><input id="r-phone" name="phone" type="tel" autocomplete="tel" value="<?= $v('phone') ?>" required></div>
        <div class="field"><label for="r-email">Email</label><input id="r-email" name="email" type="email" autocomplete="email" value="<?= $v('email') ?>" required></div>
        <div class="field"><label for="r-city">City or area</label><input id="r-city" name="city" value="<?= $v('city') ?>"></div>
        <div class="field"><label for="r-pw">Password</label><input id="r-pw" name="password" type="password" autocomplete="new-password" minlength="8" required></div>
        <div class="field"><label for="r-pw2">Repeat password</label><input id="r-pw2" name="password2" type="password" autocomplete="new-password" required></div>
        <div class="field full" style="margin-top:8px"><b>Your first explorer (optional, you can add more later)</b><span class="hint">Use a nickname, not your child's real name. It is what appears on leaderboards.</span></div>
        <div class="field"><label for="r-nick">Nickname</label><input id="r-nick" name="nickname" maxlength="24" placeholder="e.g. RocketRiya" value="<?= $v('nickname') ?>"></div>
        <div class="field"><label for="r-band">Age band</label><select id="r-band" name="band"><option value="">Choose</option><?php foreach (BANDS as $k => $b): ?><option value="<?= $k ?>"<?= ($old['band'] ?? '') === $k ? ' selected' : '' ?>><?= h($b['name'] . ' · ages ' . $b['ages']) ?></option><?php endforeach; ?></select></div>
        <div class="field full"><label for="r-school">School (optional, for the School Cup)</label><input id="r-school" name="school" value="<?= $v('school') ?>"></div>
        <div class="field full"><label class="consent"><input type="checkbox" name="show_on_board" value="1"<?= !empty($old['show_on_board']) ? ' checked' : '' ?>> <span>Show my explorer's nickname and scores on public leaderboards and the School Cup. You can change this any time.</span></label></div>
        <div class="field full"><label class="consent"><input type="checkbox" name="consent_parent" value="1" required> <span>I am the parent or legal guardian, aged 18 or over, and I consent to Leap Discovery Studio processing my child's nickname, age band, school and game scores to run the Arcade.</span></label></div>
        <div class="field full"><label class="consent"><input type="checkbox" name="consent_privacy" value="1" required> <span>I have read the <a href="privacy.php">privacy notice</a>.</span></label></div>
        <div class="field full"><button class="btn hot" type="submit">Create our family account</button></div>
        <p class="hint full" style="grid-column:1/-1">Already registered? <a href="login.php">Log in</a>.</p>
      </form>
    </div>
  </div>
</section>
<?php page_foot();
