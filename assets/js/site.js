/* Leap Discovery Studio - shared site behaviour */
(function () {
  "use strict";
  const $ = (s, r = document) => r.querySelector(s);
  const $$ = (s, r = document) => [...r.querySelectorAll(s)];
  const B = document.body, PREVIEW = B.dataset.preview === "1";
  const inr = (n) => Math.round(n).toLocaleString("en-IN");

  const store = {
    get(k, d) { try { const v = localStorage.getItem(k); return v ? JSON.parse(v) : d; } catch (_) { return d; } },
    set(k, v) { try { localStorage.setItem(k, JSON.stringify(v)); } catch (_) {} },
  };

  async function api(action, data, method = "POST") {
    if (PREVIEW) return null;
    try {
      let url = "api.php?action=" + encodeURIComponent(action), opt = { method, headers: { "X-CSRF": B.dataset.csrf || "" }, credentials: "same-origin" };
      if (method === "GET") { if (data) url += "&" + new URLSearchParams(data); }
      else { const fd = new URLSearchParams(Object.assign({ csrf: B.dataset.csrf || "" }, data || {})); opt.body = fd; opt.headers["Content-Type"] = "application/x-www-form-urlencoded"; }
      const r = await fetch(url, opt);
      return await r.json();
    } catch (_) { return null; }
  }

  /* preview-only leaderboard kept on this device */
  function previewBoard(game, name, score) {
    const b = store.get("leap_preview_board", {});
    (b[game] = b[game] || []).push({ nickname: name, band: "", best: score, first_at: new Date().toISOString() });
    store.set("leap_preview_board", b);
  }

  window.Leap = { store, api, inr, previewBoard };

  /* ---------- mobile menu ---------- */
  const mb = $(".menu-btn"), menu = $("#menu");
  if (mb) mb.addEventListener("click", () => { const o = menu.classList.toggle("open"); mb.setAttribute("aria-expanded", o); mb.textContent = o ? "Close" : "Menu"; });

  /* ---------- starfield ---------- */
  $$("canvas.stars").forEach((c) => {
    const ctx = c.getContext("2d"), reduce = matchMedia("(prefers-reduced-motion: reduce)").matches;
    let w, h, pts = [];
    const size = () => { const r = c.getBoundingClientRect(), d = Math.min(devicePixelRatio || 1, 2); w = r.width; h = r.height; c.width = w * d; c.height = h * d; ctx.setTransform(d, 0, 0, d, 0, 0); pts = Array.from({ length: Math.round((w * h) / 9000) }, () => ({ x: Math.random() * w, y: Math.random() * h, vx: (Math.random() - 0.5) * 0.25, vy: (Math.random() - 0.5) * 0.25, r: Math.random() * 1.6 + 0.6 })); };
    const draw = () => {
      ctx.clearRect(0, 0, w, h);
      for (const p of pts) { if (!reduce) { p.x += p.vx; p.y += p.vy; if (p.x < 0 || p.x > w) p.vx *= -1; if (p.y < 0 || p.y > h) p.vy *= -1; } ctx.fillStyle = "rgba(255,197,61,.8)"; ctx.beginPath(); ctx.arc(p.x, p.y, p.r, 0, 6.3); ctx.fill(); }
      ctx.strokeStyle = "rgba(184,199,224,.18)";
      for (let i = 0; i < pts.length; i++) for (let j = i + 1; j < pts.length; j++) { const a = pts[i], b = pts[j], dx = a.x - b.x, dy = a.y - b.y; if (dx * dx + dy * dy < 9000) { ctx.beginPath(); ctx.moveTo(a.x, a.y); ctx.lineTo(b.x, b.y); ctx.stroke(); } }
      if (!reduce) requestAnimationFrame(draw);
    };
    size(); draw(); addEventListener("resize", () => { size(); if (reduce) draw(); });
  });

  /* ---------- daily challenge ---------- */
  const DAILY = {
    sparks: [
      ["Which of these is a living thing?", ["A tree", "A rock", "A chair"]], ["What do plants need to grow?", ["Sunlight and water", "Only sand", "Plastic"]],
      ["Which one is a magnet attracted to?", ["An iron nail", "A wooden spoon", "A paper cup"]], ["How many legs does a spider have?", ["8", "6", "4"]],
      ["What comes next: red, blue, red, blue, …?", ["Red", "Green", "Yellow"]], ["Where does rain come from?", ["Clouds", "Trees", "The ground"]],
      ["Which sense do you use to hear?", ["Hearing", "Taste", "Touch"]],
    ],
    builders: [
      ["What does a switch do in a circuit?", ["Opens or closes the path", "Makes the battery bigger", "Changes the colour"]], ["Which is a renewable energy source?", ["Wind", "Coal", "Petrol"]],
      ["A robot's list of steps is called a…", ["Program", "Painting", "Poem"]], ["Which state of matter has a fixed shape?", ["Solid", "Liquid", "Gas"]],
      ["What does a thermometer measure?", ["Temperature", "Weight", "Speed"]], ["Which planet is closest to the Sun?", ["Mercury", "Earth", "Mars"]],
      ["Fixing mistakes in code is called…", ["Debugging", "Bugging", "Coding over"]],
    ],
    inventors: [
      ["What is 1010 in binary as a decimal?", ["10", "12", "8"]], ["Which gate outputs 1 if either input is 1?", ["OR", "AND", "NOT"]],
      ["AI learns patterns from…", ["Data", "Magic", "Electricity alone"]], ["Ignoring air, the best launch angle for distance is…", ["45°", "15°", "75°"]],
      ["Which is a fair way to test an AI model?", ["On examples it has never seen", "Only on its training data", "By asking it if it is right"]], ["Unit of electrical resistance?", ["Ohm", "Ampere", "Volt"]],
      ["8 bits make one…", ["Byte", "Megabyte", "Pixel"]],
    ],
  };
  function daily(box, band) {
    const all = band === "all" ? [...DAILY.sparks, ...DAILY.builders, ...DAILY.inventors] : DAILY[band] || DAILY.builders;
    const day = Math.floor(Date.now() / 86400000), key = "leap_daily_" + band + "_" + day;
    const [q, opts] = all[day % all.length];
    $("[data-q]", box).textContent = q;
    const ch = $("[data-choices]", box); ch.innerHTML = "";
    const order = opts.map((t, i) => ({ t, ok: i === 0 })).sort((a, b) => ((a.t.length * 7 + day) % 5) - ((b.t.length * 7 + day) % 5));
    const done = store.get(key, null);
    const st = store.get("leap_streak", { last: 0, n: 0 });
    const showStreak = () => { const s = store.get("leap_streak", { last: 0, n: 0 }); $("[data-streak]", box).textContent = s.n ? `Streak: ${s.n} day${s.n > 1 ? "s" : ""} in a row` : "Answer today to start a streak"; };
    order.forEach((o) => {
      const b = document.createElement("button"); b.type = "button"; b.className = "choice"; b.textContent = o.t;
      if (done !== null) { b.disabled = true; if (o.ok) b.classList.add("right"); }
      b.onclick = () => {
        $$(".choice", ch).forEach((x, i) => { x.disabled = true; if (order[i].ok) x.classList.add("right"); });
        if (!o.ok) b.classList.add("wrong");
        $("[data-msg]", box).textContent = o.ok ? "Correct! Come back tomorrow for a new one." : "Good try! The green one is right. New question tomorrow.";
        store.set(key, o.ok ? 1 : 0);
        const s = store.get("leap_streak", { last: 0, n: 0 }); if (s.last !== day) { s.n = s.last === day - 1 ? s.n + 1 : 1; s.last = day; store.set("leap_streak", s); }
        showStreak();
      };
      ch.append(b);
    });
    $("[data-msg]", box).textContent = done !== null ? "You answered today. New question tomorrow!" : "";
    showStreak();
  }
  window.Leap.daily = daily;
  $$(".daily").forEach((d) => daily(d, d.dataset.band || "all"));

  /* ---------- leaderboards ---------- */
  async function loadBoard(table, game, period, band) {
    const tb = $("tbody", table), limit = +(table.dataset.limit || 20);
    tb.innerHTML = `<tr><td colspan="4" class="empty">Loading...</td></tr>`;
    let rows = [];
    if (PREVIEW) rows = (store.get("leap_preview_board", {})[game] || []).sort((a, b) => b.best - a.best);
    else { const r = await api("leaderboard", { game, period }, "GET"); rows = r && r.ok ? r.rows : []; }
    if (band) rows = rows.filter((r) => !r.band || r.band === band);
    rows = rows.slice(0, limit);
    if (!rows.length) { tb.innerHTML = `<tr><td colspan="4" class="empty">No scores yet${period === "week" ? " this week" : ""}. Play and save a score to be first!</td></tr>`; return; }
    const BN = { sparks: "Sparks", builders: "Builders", inventors: "Inventors" };
    tb.innerHTML = rows.map((r, i) => `<tr><td><span class="medal ${i < 3 ? "m" + (i + 1) : ""}">${i + 1}</span></td><td><b>${escapeHtml(r.nickname)}</b></td><td>${BN[r.band] || "-"}</td><td class="r"><b>${r.best}</b></td></tr>`).join("");
  }
  function escapeHtml(s) { return String(s).replace(/[&<>"']/g, (c) => ({ "&": "&amp;", "<": "&lt;", ">": "&gt;", '"': "&quot;", "'": "&#39;" }[c])); }
  const lbt = $("#lb-table");
  if (lbt) {
    const gs = $("#lb-game"), ps = $("#lb-period"), bs = $("#lb-band");
    const go = () => loadBoard(lbt, gs.value, ps ? ps.value : lbt.dataset.period || "all", bs ? bs.value : "");
    [gs, ps, bs].forEach((x) => x && x.addEventListener("change", go)); go();
  }

  /* ---------- age finder (parents) ---------- */
  const age = $("#age");
  if (age) {
    const BANDS = [
      { max: 8, i: 0, band: "Sparks · Classes 1-3", t: "Wonder and play", d: "Simple machines, magnets, light and shadow, and logic games without screens. Parents can join weekend sessions.", p: ["Marble run with ramps", "Shadow puppet theatre", "Human robot game", "Bug hotel"], s: 20, prog: "Discovery Club or weekend workshops" },
      { max: 11, i: 1, band: "Builders · Classes 4-6", t: "Making comes before coding", d: "Circuits, block-coded robots and first AI models that recognise pictures. Children learn to plan, test and fix.", p: ["Line-following robot", "Light-up greeting card", "Rain gauge with data log", "Rock-paper-scissors AI"], s: 35, prog: "Discovery Club and holiday camps" },
      { max: 14, i: 2, band: "Inventors · Classes 7-9", t: "Real problems, real prototypes", d: "Sensors, microcontrollers, data and AI ethics. Strong ideas move into the Young Inventors sprint.", p: ["Smart plant waterer", "Obstacle-avoiding car", "Air-quality monitor", "Sign-language classifier"], s: 50, prog: "Discovery Club and Young Inventors" },
    ];
    const upd = () => {
      const a = +age.value, b = BANDS.find((x) => a <= x.max);
      $("#age-val").textContent = a; $("#age-band").textContent = b.band; $("#age-title").textContent = b.t;
      $("#age-desc").textContent = b.d + " Suggested: " + b.prog + ".";
      $("#age-proj").innerHTML = b.p.map((x) => `<span>${x}</span>`).join("");
      $("#age-screen").textContent = "about " + b.s + "%"; $("#age-meter").style.width = b.s + "%";
      [0, 1, 2].forEach((k) => { const p = $("#p" + k); if (p) p.style.background = k <= b.i ? "var(--teal)" : "#cfe9de"; });
    };
    age.addEventListener("input", upd); upd();
  }

  /* ---------- floor plan (parents) ---------- */
  const zd = $("#zone-detail");
  if (zd) {
    const Z = {
      discover: { n: "Discover", c: "#0e9f7e", h: "Science stations that change every month", d: "Light, sound, magnets, motion, safe chemistry and the human body. Children observe, predict and test.", e: ["12 hands-on stations", "Microscopes and sensors", "Demo bench for live experiments"] },
      build: { n: "Build", c: "#ff5a36", h: "Robotics and making", d: "Circuits, motors, sensors, 3D printing and simple woodwork. Children build first and code second.", e: ["30 robotics kits", "3 enclosed 3D printers", "Soldering with fume extraction", "Eye protection for everyone"] },
      think: { n: "Think", c: "#2f6fe0", h: "Logic, code and AI", d: "Unplugged logic games, block coding and training small AI models to recognise pictures and sounds.", e: ["16 managed laptops", "Fast internet with child-safe filtering", "No personal accounts on public AI tools"] },
      launch: { n: "Launch", c: "#6a52d9", h: "Where ideas become prototypes", d: "Mentor pods and a small stage where Young Inventors pitch, test and present.", e: ["Mentor pods and whiteboards", "Demo stage", "Recording kit for project videos"] },
      lounge: { n: "Parent lounge", c: "#c98a00", h: "Watch the work happen", d: "A comfortable space that looks into the studio, with this term's projects on the wall.", e: ["Glass wall into the studio", "Project displays", "Quiet seating"] },
    };
    const show = (k) => { const z = Z[k]; $$(".zone").forEach((g) => g.classList.toggle("on", g.dataset.z === k)); zd.innerHTML = `<span class="band-chip" style="--c:${z.c};--ci:#fff">${z.n} zone</span><h3>${z.h}</h3><p class="muted">${z.d}</p><ul class="checks">${z.e.map((x) => `<li>${x}</li>`).join("")}</ul>`; };
    $$(".zone").forEach((g) => { g.addEventListener("click", () => show(g.dataset.z)); g.addEventListener("keydown", (e) => { if (e.key === "Enter" || e.key === " ") { e.preventDefault(); show(g.dataset.z); } }); });
    show("discover");
  }

  /* ---------- value calculator (parents) ---------- */
  const vc = $("#value-calc");
  if (vc) {
    const upd = () => {
      const kids = +$("#vc-kids").value, plan = $("#vc-plan").value;
      const P = { club: { price: 3499, hours: 12, label: "per month" }, annual: { price: 3499 * 12 * 0.95, hours: 12 * 11, label: "per year (5% off)" } }[plan];
      const sib = kids > 1 ? 0.9 : 1;
      const total = P.price * (1 + (kids - 1) * sib);
      $("#vc-total").textContent = "Rs " + inr(total);
      $("#vc-label").textContent = P.label + (kids > 1 ? `, ${kids} children with 10% sibling discount` : "");
      $("#vc-hour").textContent = "Rs " + inr(total / (P.hours * kids));
      $("#vc-hours").textContent = inr(P.hours * kids);
    };
    $$("select,input", vc).forEach((x) => x.addEventListener("input", upd)); upd();
  }

  /* ---------- school readiness checker ---------- */
  const rc = $("#readiness");
  if (rc) {
    const qs = $$(".yn", rc);
    qs.forEach((q) => $$("button", q).forEach((b) => b.addEventListener("click", () => { $$("button", q).forEach((x) => x.setAttribute("aria-pressed", x === b)); q.dataset.v = b.dataset.v; calc(); })));
    function calc() {
      const answered = qs.filter((q) => q.dataset.v !== undefined).length;
      const yes = qs.filter((q) => q.dataset.v === "1").length;
      const score = Math.round((yes / qs.length) * 100);
      const arc = $("#gauge-arc"); arc.setAttribute("stroke-dasharray", `${(score / 100) * 283} 283`); arc.style.opacity = score > 0 ? 1 : 0;
      $("#gauge-val").textContent = answered ? score : "--";
      let rec;
      if (!answered) rec = "Answer the questions to see your school's readiness and our suggestion.";
      else if (score >= 75) rec = "Strong start. A teacher training day plus our Inventor-band projects and the School Cup will lift your programme further.";
      else if (score >= 40) rec = "Good base with gaps. Our in-school CT & AI programme with teacher shadowing fills the gaps within a term.";
      else rec = "Lots to gain. Start with a free demo period, then the full in-school programme with kits, trained facilitators and reports.";
      $("#rec").textContent = rec;
      $("#rec-progress").textContent = `${answered} of ${qs.length} answered`;
    }
    calc();
  }

  /* ---------- sponsor impact calculator ---------- */
  const amt = $("#amt");
  if (amt) {
    const upd = () => {
      const a = +amt.value;
      $("#amt-out").textContent = "Rs " + inr(a);
      $("#o-kids").textContent = inr(Math.floor(a / 750));
      $("#o-sch").textContent = inr(Math.floor(a / 15000));
      $("#o-teach").textContent = inr(Math.floor(a / 2000));
      $("#o-class").textContent = inr(Math.floor(a / 60000));
      $("#o-hours").textContent = inr(Math.floor(a / 750) * 3);
      const pf = $("#pledge-amount"); if (pf && !pf.dataset.touched) pf.value = a;
    };
    amt.addEventListener("input", upd); upd();
    const pf = $("#pledge-amount"); if (pf) pf.addEventListener("input", () => (pf.dataset.touched = 1));
  }

  /* ---------- live counters refresh ---------- */
  const sc = $("[data-stats]");
  if (sc && !PREVIEW) api("stats", null, "GET").then((r) => { if (r && r.ok) $$("[data-k]", sc).forEach((b) => { if (r[b.dataset.k] !== undefined) b.textContent = inr(r[b.dataset.k]); }); });

  /* ---------- preview: forms can't post ---------- */
  if (PREVIEW) {
    $$("form").forEach((f) => f.addEventListener("submit", (e) => {
      e.preventDefault();
      let m = f.querySelector(".preview-note");
      if (!m) { m = document.createElement("p"); m.className = "flash preview-note"; f.append(m); }
      m.textContent = "This is a preview, so nothing was sent. On the live site this form saves to your database and appears in the admin panel.";
    }));
  }

  /* ---------- print cards ---------- */
  $$("[data-print]").forEach((b) => b.addEventListener("click", () => window.print()));
})();
