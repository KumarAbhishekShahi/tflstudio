<?php
require __DIR__ . '/inc/bootstrap.php';
$type = $_GET['type'] ?? ($_POST['type'] ?? 'trial');
if (!isset(ENQUIRY_TYPES[$type])) $type = 'trial';
$errors = []; $old = []; $sent = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $old = $_POST;
    if (!csrf_ok() || honeypot_tripped()) $errors[] = 'Your session expired. Please try again.';
    $name = post('name', 120); $phone = post('phone', 20); $email = post('email', 160); $org = post('org', 160);
    $age = post('child_age', 60); $area = post('area', 120); $msg = post('message', 2000);
    if ($name === '') $errors[] = 'Please add your name.';
    if (strlen(preg_replace('/\D/', '', $phone)) < 10) $errors[] = 'Please enter a 10-digit mobile number.';
    if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = 'Please check the email address.';
    if (empty($_POST['consent'])) $errors[] = 'Please tick the consent box so we can contact you.';
    if (!$errors) {
        db()->prepare('INSERT INTO enquiries (type, name, phone, email, org, child_age, area, message, created_at) VALUES (?,?,?,?,?,?,?,?,?)')
            ->execute([$type, $name, $phone, $email, $org, $age, $area, $msg, now()]);
        $summary = "New enquiry: " . ENQUIRY_TYPES[$type] . "\nName: $name\nMobile: $phone\nEmail: $email\nOrganisation/school: $org\nChild age/class: $age\nArea: $area\n\n$msg";
        if ($to = cfg('notify_to')) @mail($to, 'Leap enquiry: ' . ENQUIRY_TYPES[$type], $summary);
        $sent = $summary; $old = [];
    }
}
$v = fn($k) => h((string)($old[$k] ?? ''));
$isOrg = in_array($type, ['school', 'teacher', 'sponsor', 'govt', 'investor'], true);
page_head('Enquire · Leap Discovery Studio', 'home');
?>
<section class="band bg-sun">
  <div class="wrap grid2" style="align-items:start">
    <div class="head">
      <span class="kicker">Get in touch</span>
      <h1 style="font-size:clamp(34px,5vw,58px)">Book a trial, join the waitlist or partner with us</h1>
      <p class="lede">Pop-up workshops and a Winter Camp (21-31 December) come first. The flagship studio opens in April 2027. We reply within one working day.</p>
      <?php if (cfg('whatsapp')): ?><p><b>WhatsApp:</b> +<?= h(cfg('whatsapp')) ?></p><?php endif; ?>
      <?php if (cfg('email')): ?><p><b>Email:</b> <?= h(cfg('email')) ?></p><?php endif; ?>
      <ul class="checks"><li>Free trial session for every new child</li><li>Free demo period for schools</li><li>Proposals for sponsors within five working days</li></ul>
    </div>
    <div class="form-card">
      <?php if ($sent): ?>
        <p class="flash" role="status">Thank you. We have your enquiry and will reply within one working day.</p>
        <?php if (cfg('whatsapp')): ?><p style="margin-top:12px"><a class="btn hot" target="_blank" rel="noopener" href="https://wa.me/<?= h(cfg('whatsapp')) ?>?text=<?= rawurlencode($sent) ?>">Also send on WhatsApp</a></p><?php endif; ?>
        <p style="margin-top:12px"><a class="btn" href="kids.php">While you wait, try the Arcade</a></p>
      <?php else: ?>
        <?php if ($errors): ?><p class="flash err" role="alert"><?= h(implode(' ', $errors)) ?></p><?php endif; ?>
        <form method="post" class="f" style="margin-top:10px" novalidate>
          <?= csrf_field() . honeypot_field() ?>
          <div class="field full"><label for="e-type">I'm interested in</label><select id="e-type" name="type"><?php foreach (ENQUIRY_TYPES as $k => $l): ?><option value="<?= $k ?>"<?= $k === $type ? ' selected' : '' ?>><?= h($l) ?></option><?php endforeach; ?></select></div>
          <div class="field"><label for="e-name">Your name</label><input id="e-name" name="name" autocomplete="name" value="<?= $v('name') ?>" required></div>
          <div class="field"><label for="e-phone">Mobile number</label><input id="e-phone" name="phone" type="tel" autocomplete="tel" value="<?= $v('phone') ?>" required></div>
          <div class="field"><label for="e-email">Email (optional)</label><input id="e-email" name="email" type="email" autocomplete="email" value="<?= $v('email') ?>"></div>
          <div class="field"><label for="e-org"><?= $isOrg ? 'School or organisation' : 'School (optional)' ?></label><input id="e-org" name="org" value="<?= $v('org') ?>"></div>
          <div class="field"><label for="e-age">Child's age or class<?= $isOrg ? ' / class sizes' : '' ?></label><input id="e-age" name="child_age" value="<?= $v('child_age') ?>" placeholder="e.g. 9 years, Class 4"></div>
          <div class="field"><label for="e-area">Area or city</label><input id="e-area" name="area" value="<?= $v('area') ?>"></div>
          <div class="field full"><label for="e-msg">Anything else?</label><textarea id="e-msg" name="message" rows="4"><?= $v('message') ?></textarea></div>
          <div class="field full"><label class="consent"><input type="checkbox" name="consent" value="1" required> <span>I am the parent or guardian, or I represent a school or organisation, and I agree to be contacted about this enquiry. We never share your details.</span></label></div>
          <div class="field full"><button class="btn hot" type="submit">Send enquiry</button></div>
        </form>
      <?php endif; ?>
    </div>
  </div>
</section>
<?php page_foot();
