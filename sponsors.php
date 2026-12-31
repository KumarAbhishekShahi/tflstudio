<?php
require __DIR__ . '/inc/bootstrap.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['form'] ?? '') === 'pledge') {
    if (!csrf_ok() || honeypot_tripped()) { flash('Something went wrong. Please try again.', 'err'); redirect('sponsors.php#pledge'); }
    $org = post('org', 160); $name = post('name', 120); $email = post('email', 160); $phone = post('phone', 30);
    $amount = (int)preg_replace('/\D/', '', post('amount', 12)); $focus = post('focus', 80); $msg = post('message', 1500);
    $errs = [];
    if ($org === '' || $name === '') $errs[] = 'Please add your organisation and name.';
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) $errs[] = 'Please enter a valid email.';
    if ($amount < 10000) $errs[] = 'Pledges start at Rs 10,000.';
    if (empty($_POST['consent'])) $errs[] = 'Please tick the consent box.';
    if ($errs) { flash(implode(' ', $errs), 'warn'); redirect('sponsors.php#pledge'); }
    db()->prepare('INSERT INTO pledges (org, name, email, phone, amount, focus, message, created_at) VALUES (?,?,?,?,?,?,?,?)')
        ->execute([$org, $name, $email, $phone, $amount, $focus, $msg, now()]);
    if ($to = cfg('notify_to')) @mail($to, 'New sponsor pledge: ' . $org, "Organisation: $org\nName: $name\nEmail: $email\nPhone: $phone\nAmount: Rs " . inr($amount) . "\nFocus: $focus\n\n$msg");
    flash('Thank you, ' . $name . '. We will send a proposal with outcomes, budget and reporting within five working days.');
    redirect('sponsors.php#pledge');
}

page_head('For sponsors · Leap Discovery Studio', 'sponsors', 'Sponsor studio days, Young Inventors scholarships and teacher training. See the impact calculator, partnership tiers and the plan.');
?>
<section class="hero">
  <canvas class="stars" aria-hidden="true"></canvas>
  <div class="wrap hero-row">
    <div style="display:grid;gap:22px">
      <span class="kicker" style="color:var(--yellow)">For sponsors, CSR teams, investors and government</span>
      <p class="pitch">Rs 750 puts a child in a <em>real lab</em> for a day. Rs 15,000 turns a child's idea into a <em>prototype</em>.</p>
      <p class="lede">India has asked schools to teach Computational Thinking and AI from Class 3 and is building 50,000 new tinkering labs. Children need hands-on places to learn, and teachers need help. Your support makes that happen, with outcomes you can see and report.</p>
      <div class="cta"><a class="btn hot" href="#pledge">Pledge support</a><a class="btn" href="#calc">See your impact</a></div>
    </div>
    <svg viewBox="0 0 440 340" class="scene" aria-hidden="true">
      <circle cx="220" cy="170" r="140" fill="#183559"/>
      <g class="gear g1"><circle cx="150" cy="140" r="40" fill="#ffc53d"/><g fill="#ffc53d"><rect x="144" y="90" width="12" height="14" rx="2"/><rect x="144" y="176" width="12" height="14" rx="2"/><rect x="100" y="134" width="14" height="12" rx="2"/><rect x="186" y="134" width="14" height="12" rx="2"/></g><circle cx="150" cy="140" r="14" fill="#183559"/></g>
      <path d="M220 290 v-130" stroke="#0e9f7e" stroke-width="8"/>
      <path d="M220 200 q-50 -10 -64 -50 q50 0 64 50z" fill="#0e9f7e"/><path d="M220 230 q50 -10 64 -50 q-50 0 -64 50z" fill="#0e9f7e"/>
      <path d="M220 160 q-30 -30 0 -70 q30 40 0 70z" fill="#3fdc9b" class="pulse"/>
      <rect x="150" y="286" width="140" height="28" rx="10" fill="#ffc53d"/>
      <g class="float"><circle cx="330" cy="110" r="26" fill="#fff"/><text x="330" y="120" text-anchor="middle" font-family="Bricolage Grotesque, sans-serif" font-weight="800" font-size="28" fill="#0f2440">₹</text></g>
      <g class="float f2"><path d="M320 220 l6 13 14 1.5 -10 9.5 3 14 -13 -7 -13 7 3 -14 -10 -9.5 14 -1.5z" fill="#ff5a36"/></g>
    </svg>
  </div>
</section>

<section class="band bg-sun">
  <div class="wrap">
    <div class="head"><span class="kicker">Why this matters now</span><h2>A new subject, few labs and too much screen time</h2></div>
    <div class="grid3">
      <div class="card"><b style="font:800 40px/1 var(--display)">Classes 3-8</b><p>CBSE's Computational Thinking &amp; AI curriculum started in 2026-27. CBSE's own teacher support is a handbook and regional workshops; most teachers have never taught it.</p></div>
      <div class="card"><b style="font:800 40px/1 var(--display)">50,000</b><p>New Atal Tinkering Labs planned in government schools over five years, with Rs 3,200 crore budgeted for 2026-27. Each lab needs trained teachers and mentors.</p></div>
      <div class="card"><b style="font:800 40px/1 var(--display)">2 in 3</b><p>Urban parents told a December 2025 LocalCircles survey that their child is hooked on screens. Hands-on learning is the healthy alternative.</p></div>
    </div>
    <p class="fine">Sources: Ministry of Education / CBSE release on the CT &amp; AI curriculum (1 April 2026); Union Budget 2026-27 as reported by Careers360; LocalCircles survey reported by PTI (22 Dec 2025).</p>
  </div>
</section>

<section class="band bg-cloud">
  <div class="wrap">
    <div class="head"><span class="kicker">How your money becomes impact</span><h2>From your support to a child's confidence</h2></div>
    <div class="panel" style="overflow-x:auto">
      <svg class="toc" viewBox="0 0 1100 300" role="img" aria-label="Theory of change: inputs lead to activities, outputs and outcomes" style="min-width:760px">
        <defs><marker id="tc" viewBox="0 0 10 10" refX="8" refY="5" markerWidth="8" markerHeight="8" orient="auto"><path d="M0 0 L10 5 L0 10 z" fill="#0f2440"/></marker></defs>
        <?php
        $cols = [
          ['Your support', '#ffc53d', '#0f2440', ['Funding', 'Employee mentors', 'Kits and devices']],
          ['What we do', '#ff5a36', '#fff', ['Studio days for', 'government schools', 'Teacher training', 'Young Inventors']],
          ['What we count', '#2f6fe0', '#fff', ['Children reached', 'Hands-on hours', 'Teachers trained', 'Prototypes built']],
          ['What changes', '#0e9f7e', '#fff', ['Curiosity and', 'confidence in STEM', 'Teachers able to', 'teach CT & AI']],
        ];
        foreach ($cols as $i => [$t, $bg, $fg, $lines]) {
            $x = 20 + $i * 270;
            echo "<rect x=\"$x\" y=\"30\" width=\"230\" height=\"240\" rx=\"20\" fill=\"$bg\"/>";
            echo '<text x="' . ($x + 20) . '" y="70" font-family="Bricolage Grotesque, sans-serif" font-weight="800" font-size="24" fill="' . $fg . '">' . h($t) . '</text>';
            foreach ($lines as $k => $l) echo '<text x="' . ($x + 20) . '" y="' . (112 + $k * 30) . '" font-family="Atkinson Hyperlegible, sans-serif" font-size="18" fill="' . $fg . '">' . h($l) . '</text>';
            if ($i < 3) echo '<path d="M' . ($x + 234) . ' 150 H' . ($x + 264) . '" stroke="#0f2440" stroke-width="4" marker-end="url(#tc)"/>';
        }
        ?>
      </svg>
    </div>
  </div>
</section>

<section class="band bg-sun" id="calc">
  <div class="wrap">
    <div class="head"><span class="kicker">Impact calculator</span><h2>See what your support pays for</h2><p class="lede">Move the slider. Each figure shows what the full amount could fund on its own.</p></div>
    <div class="grid2">
      <div class="calc">
        <label for="amt">Sponsorship amount</label>
        <div class="amt num" id="amt-out">Rs 1,00,000</div>
        <input type="range" id="amt" min="25000" max="2500000" step="25000" value="100000">
        <div class="outs">
          <div class="out"><b class="num" id="o-kids"></b><span>government-school children get a studio day, with transport</span></div>
          <div class="out"><b class="num" id="o-hours"></b><span>hands-on learning hours</span></div>
          <div class="out"><b class="num" id="o-sch"></b><span>Young Inventors scholarships</span></div>
          <div class="out"><b class="num" id="o-teach"></b><span>teachers trained for CT &amp; AI and tinkering labs</span></div>
          <div class="out" style="grid-column:1/-1"><b class="num" id="o-class"></b><span>classes of 40 on a year-long CT &amp; AI programme</span></div>
        </div>
        <p class="hint">Unit costs: studio day Rs 750 (3 hours, with transport and a take-home kit), scholarship Rs 15,000, teacher Rs 2,000, class-year Rs 60,000. Indicative; agreed per partnership.</p>
      </div>
      <div class="panel">
        <svg viewBox="0 0 520 470" role="img" aria-label="Diagram: the studio at the centre connected to children and families, schools, teachers, Young Inventors and sponsors" style="width:100%;height:auto;display:block">
          <g stroke="#14233d" stroke-width="2.5" fill="none" stroke-dasharray="6 6" opacity=".55"><path d="M260 235 L260 70"/><path d="M260 235 L440 170"/><path d="M260 235 L400 400"/><path d="M260 235 L120 400"/><path d="M260 235 L80 170"/></g>
          <circle cx="260" cy="235" r="78" fill="#0f2440"/><text x="260" y="228" text-anchor="middle" font-family="Bricolage Grotesque, sans-serif" font-weight="800" font-size="22" fill="#ffc53d">Leap</text><text x="260" y="254" text-anchor="middle" font-family="Bricolage Grotesque, sans-serif" font-weight="800" font-size="22" fill="#fff">Studio</text>
          <g font-family="Atkinson Hyperlegible, sans-serif" font-weight="700" font-size="15" text-anchor="middle">
            <circle cx="260" cy="64" r="54" fill="#ff5a36"/><text x="260" y="60" fill="#fff">Children &amp;</text><text x="260" y="78" fill="#fff">families</text>
            <circle cx="446" cy="168" r="54" fill="#2f6fe0"/><text x="446" y="164" fill="#fff">Schools</text><text x="446" y="182" fill="#fff" font-size="13">trips &amp; CT/AI</text>
            <circle cx="404" cy="398" r="54" fill="#0e9f7e"/><text x="404" y="394" fill="#fff">Teachers</text><text x="404" y="412" fill="#fff" font-size="13">&amp; tinkering labs</text>
            <circle cx="116" cy="398" r="54" fill="#6a52d9"/><text x="116" y="394" fill="#fff">Young</text><text x="116" y="412" fill="#fff">Inventors</text>
            <circle cx="74" cy="168" r="54" fill="#c98a00"/><text x="74" y="164" fill="#fff">CSR &amp;</text><text x="74" y="182" fill="#fff">sponsors</text>
          </g>
        </svg>
      </div>
    </div>
  </div>
</section>

<section class="band bg-cloud">
  <div class="wrap">
    <div class="head"><span class="kicker">Partnership tiers</span><h2>Choose your level of impact</h2></div>
    <div class="grid4">
      <div class="tier"><span class="kicker" style="color:var(--teal)">Spark partner</span><div class="price">Rs 50,000</div><p>A studio day for about 65 government-school children.</p><ul><li>Photo story and impact note</li><li>Name on the sponsor wall</li></ul></div>
      <div class="tier"><span class="kicker" style="color:var(--blue)">Builder partner</span><div class="price">Rs 2,00,000</div><p>A year-long CT &amp; AI programme for three classes in a government or low-fee school.</p><ul><li>Term impact reports</li><li>Employee volunteering day</li></ul></div>
      <div class="tier"><span class="kicker" style="color:var(--violet)">Inventor partner</span><div class="price">Rs 5,00,000</div><p>A full Young Inventors cohort: 15 scholarships, mentors, materials and demo day.</p><ul><li>Named cohort</li><li>Your engineers as mentors</li><li>Seat on the demo-day jury</li></ul></div>
      <div class="tier top"><span class="kicker" style="color:var(--yellow)">Founding partner</span><div class="price">Rs 10,00,000+</div><p>Name a studio zone and co-design a programme, for example Girls in STEM.</p><ul><li>Zone naming for 3 years</li><li>Quarterly impact dashboard</li><li>Founding partner at launch</li></ul></div>
    </div>
  </div>
</section>

<section class="band bg-sun">
  <div class="wrap">
    <div class="head"><span class="kicker">Ideas to sponsor</span><h2>Ten ways to make a difference</h2></div>
    <div class="grid2">
      <ol class="checks" style="counter-reset:none">
        <li><b>Adopt a government school</b> for a year of CT &amp; AI lessons.</li>
        <li><b>Fund a Girls in STEM cohort</b> of Young Inventors.</li>
        <li><b>Sponsor Winter Camp seats</b> for children who could not otherwise attend.</li>
        <li><b>Send your engineers as mentors</b>; employee volunteering counts as real impact.</li>
        <li><b>Donate kits or laptops</b> refreshed from your offices.</li>
      </ol>
      <ol class="checks">
        <li><b>Back the School Cup</b> prizes and certificates for winning schools.</li>
        <li><b>Train tinkering-lab teachers</b> in your district.</li>
        <li><b>Name a studio zone</b> such as the Discover or Build zone.</li>
        <li><b>Fund Build-at-Home kits</b> for families without devices.</li>
        <li><b>Match parent fees</b> with scholarships for low-income families.</li>
      </ol>
    </div>
    <div class="panel" style="margin-top:24px">
      <h3>Why companies choose us</h3>
      <div class="grid3" style="margin-top:12px">
        <p class="muted"><b style="color:var(--ink)">Fits CSR rules.</b> Promoting education is a listed CSR activity under Schedule VII of the Companies Act. CSR funds are received through a registered implementing partner.</p>
        <p class="muted"><b style="color:var(--ink)">Counts what matters.</b> Children reached, hours, teachers trained and prototypes built, reported every term with consented photos.</p>
        <p class="muted"><b style="color:var(--ink)">Aligned with policy.</b> Supports CBSE's CT &amp; AI curriculum, NEP 2020 and the Atal Tinkering Labs mission.</p>
      </div>
    </div>
  </div>
</section>

<section class="band bg-night">
  <div class="wrap">
    <div class="head"><span class="kicker">For investors</span><h2>The plan behind the studio</h2><p class="lede">One flagship studio funds itself through club memberships, school programmes, camps and training, then grows through school and tinkering-lab partnerships.</p></div>
    <div class="grid2">
      <div class="chart">
        <b style="font-size:16px;color:var(--ink)">Revenue plan, base case (Rs lakh, excluding GST)</b>
        <svg viewBox="0 0 520 280" role="img" aria-label="Revenue 104 lakh in FY 2027-28, 214 lakh in FY 2028-29, 295 lakh in FY 2029-30">
          <g stroke="#c9d6ea"><path d="M60 240 H500"/><path d="M60 180 H500"/><path d="M60 120 H500"/><path d="M60 60 H500"/></g>
          <g class="ax" text-anchor="end"><text x="52" y="244">0</text><text x="52" y="184">100</text><text x="52" y="124">200</text><text x="52" y="64">300</text></g>
          <rect x="100" y="177.4" width="90" height="62.6" rx="6" fill="#ffc53d"/><rect x="235" y="111.7" width="90" height="128.3" rx="6" fill="#ff5a36"/><rect x="370" y="63.2" width="90" height="176.8" rx="6" fill="#0f2440"/>
          <g class="vl" text-anchor="middle"><text x="145" y="168">104</text><text x="280" y="102">214</text><text x="415" y="54">295</text></g>
          <g class="ax" text-anchor="middle"><text x="145" y="262">FY 2027-28</text><text x="280" y="262">FY 2028-29</text><text x="415" y="262">FY 2029-30</text></g>
        </svg>
      </div>
      <div class="kpis">
        <div class="kpi" style="color:var(--ink)"><b class="num">Rs 82 L</b><span>setup cost incl. refundable deposit</span></div>
        <div class="kpi" style="color:var(--ink)"><b>Dec 2027</b><span>first month with positive EBITDA</span></div>
        <div class="kpi" style="color:var(--ink)"><b class="num">32%</b><span>EBITDA margin in year 3</span></div>
        <div class="kpi" style="color:var(--ink)"><b class="num">28,000+</b><span>children reached in 3 years at the studio and in partner schools</span></div>
      </div>
    </div>
    <p class="fine">Projections from the Leap Discovery Studio business plan (base case), not results. Leap Discovery Studio is independent and not affiliated with CBSE or any government body.</p>
    <div class="cta" style="margin-top:20px"><?= enquiry_cta('investor', 'Request the investor pack') ?><?= str_replace('btn hot', 'btn', enquiry_cta('govt', 'Government or tinkering-lab partnership')) ?></div>
  </div>
</section>

<section class="band bg-sun" id="pledge">
  <div class="wrap grid2" style="align-items:start">
    <div class="head">
      <span class="kicker">Pledge support</span>
      <h2>Become a founding partner</h2>
      <p class="lede">Tell us what you'd like to support. We reply within five working days with a proposal: outcomes, budget, timeline and how we report.</p>
      <ul class="checks"><li>No payment is taken on this site</li><li>Proposals tailored to your CSR focus</li><li>Founding partners recognised at the April 2027 launch</li></ul>
    </div>
    <div class="form-card">
      <form method="post" class="f">
        <?= csrf_field() . honeypot_field() ?><input type="hidden" name="form" value="pledge">
        <div class="field"><label for="p-org">Organisation</label><input id="p-org" name="org" required></div>
        <div class="field"><label for="p-name">Your name</label><input id="p-name" name="name" autocomplete="name" required></div>
        <div class="field"><label for="p-email">Work email</label><input id="p-email" name="email" type="email" autocomplete="email" required></div>
        <div class="field"><label for="p-phone">Phone (optional)</label><input id="p-phone" name="phone" type="tel" autocomplete="tel"></div>
        <div class="field"><label for="pledge-amount">Amount you're considering (Rs)</label><input id="pledge-amount" name="amount" inputmode="numeric" value="100000" required></div>
        <div class="field"><label for="p-focus">Focus</label><select id="p-focus" name="focus"><option>Government-school studio days</option><option>Young Inventors scholarships</option><option>Girls in STEM</option><option>Teacher training</option><option>School Cup</option><option>Founding partner</option><option>Open to suggestions</option></select></div>
        <div class="field full"><label for="p-msg">Anything else?</label><textarea id="p-msg" name="message" rows="3"></textarea></div>
        <div class="field full"><label class="consent"><input type="checkbox" name="consent" value="1" required> <span>I agree to be contacted about this pledge.</span></label></div>
        <div class="field full"><button class="btn hot" type="submit">Send my pledge</button></div>
      </form>
    </div>
  </div>
</section>
<?php page_foot();
