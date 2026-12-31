<?php
function logo_svg(int $s = 36): string {
    return '<svg width="' . $s . '" height="' . $s . '" viewBox="0 0 34 34" aria-hidden="true"><rect x="1" y="1" width="32" height="32" rx="9" fill="#ffc53d"/><path d="M8 23 L14 12 L19 18 L25 9" fill="none" stroke="#0f2440" stroke-width="3.2" stroke-linecap="round" stroke-linejoin="round"/><circle cx="25" cy="9" r="2.8" fill="#ff5a36"/></svg>';
}

function page_head(string $title, string $flavour = 'home', string $desc = ''): void {
    $p = current_parent();
    $child = $p ? active_child() : null;
    $desc = $desc ?: 'Leap Discovery Studio: a weekly science, AI and robotics studio and online Discovery Arcade for kids aged 6-14.';
    $nav = [
        'kids' => ['kids.php', 'Kids'],
        'labs' => ['labs.php', '3D Labs'],
        'parents' => ['parents.php', 'Parents'],
        'schools' => ['schools.php', 'Schools'],
        'sponsors' => ['sponsors.php', 'Sponsors'],
        'leaderboard' => ['leaderboard.php', 'Leaderboard'],
    ];
    $base = rtrim((string)cfg('base_url'), '/');
    $self = basename($_SERVER['SCRIPT_NAME'] ?? 'index.php');
    ?><!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1,viewport-fit=cover">
<title><?= h($title) ?></title>
<meta name="description" content="<?= h($desc) ?>">
<meta property="og:title" content="<?= h($title) ?>">
<meta property="og:description" content="<?= h($desc) ?>">
<meta property="og:type" content="website">
<meta property="og:url" content="<?= h($base . '/' . ($self === 'index.php' ? '' : $self)) ?>">
<meta name="theme-color" content="#0f2440">
<link rel="icon" href="data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 34 34'%3E%3Crect x='1' y='1' width='32' height='32' rx='9' fill='%23ffc53d'/%3E%3Cpath d='M8 23 L14 12 L19 18 L25 9' fill='none' stroke='%230f2440' stroke-width='3.2' stroke-linecap='round' stroke-linejoin='round'/%3E%3Ccircle cx='25' cy='9' r='2.8' fill='%23ff5a36'/%3E%3C/svg%3E">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Atkinson+Hyperlegible:ital,wght@0,400;0,700;1,400&family=Bricolage+Grotesque:opsz,wght@12..96,500;12..96,700;12..96,800&family=JetBrains+Mono:wght@500;700&display=swap">
<link rel="stylesheet" href="assets/css/site.css?v=3">
<script src="https://thefinalleap.top/shared/v1/bar.js" defer data-cta="off" data-legal="off"></script>
<?php if ($flavour === 'labs'): ?><link rel="stylesheet" href="assets/css/labs.css?v=1">
<?php endif; ?></head>
<body data-flavour="<?= h($flavour) ?>"<?= PREVIEW ? ' data-preview="1"' : '' ?> data-csrf="<?= h(csrf_token()) ?>" data-logged="<?= $p ? '1' : '0' ?>" data-child="<?= $child ? h($child['nickname']) : '' ?>" data-child-band="<?= $child ? h($child['band']) : '' ?>">
<?php if (PREVIEW): ?><div class="preview-bar">Preview of the PHP site. Registration, saving scores and forms work on the live server at studio.thefinalleap.top.</div><?php endif; ?>
<a class="skip" href="#main">Skip to content</a>
<header class="nav">
  <div class="wrap nav-row">
    <a class="brand" href="index.php" aria-label="Leap Discovery Studio home"><?= logo_svg() ?><span>Leap Discovery Studio<small>by The Final Leap</small></span></a>
    <button class="menu-btn" type="button" aria-expanded="false" aria-controls="menu">Menu</button>
    <nav id="menu" class="menu" aria-label="Main">
      <ul>
        <?php foreach ($nav as $k => [$href, $label]): ?>
          <li><a href="<?= $href ?>" class="nav-<?= $k ?><?= $flavour === $k ? ' on' : '' ?>"<?= $flavour === $k ? ' aria-current="page"' : '' ?>><?= $label ?></a></li>
        <?php endforeach; ?>
      </ul>
      <div class="nav-actions">
        <?php if ($p): ?>
          <a class="acct" href="account.php"><span class="dot"></span><?= $child ? 'Playing as ' . h($child['nickname']) : h(explode(' ', $p['name'])[0]) ?></a>
        <?php else: ?>
          <a class="acct" href="login.php">Log in</a>
          <a class="btn ghost sm" href="register.php">Register</a>
        <?php endif; ?>
        <a class="btn hot sm" href="enquire.php">Enquire</a>
      </div>
    </nav>
  </div>
</header>
<main id="main">
<?php
    if ($f = flash()) echo '<div class="wrap"><p class="flash ' . h($f['k']) . '" role="status">' . h($f['m']) . '</p></div>';
}

function page_foot(): void {
    $wa = (string)cfg('whatsapp'); $em = (string)cfg('email');
    ?>
</main>
<footer class="foot">
  <div class="wrap foot-grid">
    <div>
      <a class="brand" href="index.php"><?= logo_svg(32) ?><span>Leap Discovery Studio<small>by The Final Leap</small></span></a>
      <p class="muted">Hands on. Screens off. Ideas up. A weekly science, AI and robotics studio for children aged 6-14, opening April 2027.</p>
    </div>
    <div><b>Explore</b><a href="kids.php">Discovery Arcade</a><a href="labs.php">3D Discovery Labs</a><a href="parents.php">For parents</a><a href="schools.php">For schools</a><a href="sponsors.php">For sponsors</a><a href="leaderboard.php">Leaderboards</a></div>
    <div><b>Join in</b><a href="register.php">Register a family</a><a href="enquire.php">Enquire or book a trial</a><a href="index.php#roadmap">Roadmap</a><a href="privacy.php">Privacy and children's data</a></div>
    <div><b>Contact</b>
      <?php if ($wa): ?><span>WhatsApp: +<?= h($wa) ?></span><?php endif; ?>
      <?php if ($em): ?><span><?= h($em) ?></span><?php endif; ?>
      <span>studio.thefinalleap.top</span>
    </div>
  </div>
  <div class="wrap foot-legal">© <?= date('Y') ?> Leap Discovery Studio, part of The Final Leap. An independent private organisation, not affiliated with CBSE or any government body.</div>
</footer>
<script src="assets/js/site.js?v=3"></script>
</body>
</html>
<?php
}

/* Small reusable blocks */
function band_chip(string $band): string {
    $b = BANDS[$band] ?? null; if (!$b) return '';
    return '<span class="band-chip" style="--c:' . $b['color'] . ';--ci:' . $b['ink'] . '">' . h($b['name']) . ' · ' . h($b['ages']) . '</span>';
}

function roadmap_block(): void { ?>
  <div class="roadmap">
    <?php foreach (ROADMAP as $k => $r): ?>
      <section class="rm rm-<?= $k ?>">
        <header><span class="rm-pill"><?= h($r['label']) ?></span><h3><?= h($r['when']) ?></h3></header>
        <ul>
          <?php foreach ($r['items'] as [$t, $d]): ?><li><b><?= h($t) ?></b><span><?= h($d) ?></span></li><?php endforeach; ?>
        </ul>
      </section>
    <?php endforeach; ?>
  </div>
<?php }

function enquiry_cta(string $type, string $label): string {
    return '<a class="btn hot" href="enquire.php?type=' . h($type) . '">' . h($label) . '</a>';
}
