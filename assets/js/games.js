/* Leap Discovery Arcade - ten games in three age bands.
   Each game calls ctx.finish(score) once; the shell handles saving, stamps and leaderboards. */
(function () {
  "use strict";
  const $ = (s, r = document) => r.querySelector(s);
  const $$ = (s, r = document) => [...r.querySelectorAll(s)];
  const B = document.body;
  const LOGGED = B.dataset.logged === "1", CHILD = B.dataset.child || "", PREVIEW = B.dataset.preview === "1";
  const L = window.Leap;
  const shuffle = (a) => { a = a.slice(); for (let i = a.length - 1; i > 0; i--) { const j = Math.floor(Math.random() * (i + 1)); [a[i], a[j]] = [a[j], a[i]]; } return a; };
  const el = (tag, attrs = {}, html = "") => { const e = document.createElement(tag); for (const [k, v] of Object.entries(attrs)) { if (k === "class") e.className = v; else if (k === "style") e.style.cssText = v; else e.setAttribute(k, v); } if (html) e.innerHTML = html; return e; };

  /* ------------------------------------------------------------ shell */
  const modal = $("#gmodal"), stage = $("#gstage"), gtitle = $("#gtitle");
  if (!modal) return;
  let current = null, lastFocus = null, cleanup = [];

  function bestLocal() { return L.store.get("leap_best", {}); }
  function setBestLocal(id, s) { const b = bestLocal(); if (!(id in b) || s > b[id]) { b[id] = s; L.store.set("leap_best", b); } }

  function refreshBadges(dbBest) {
    const loc = bestLocal(), best = Object.assign({}, loc, dbBest || {});
    for (const id of Object.keys(best)) if (dbBest && id in dbBest && loc[id] !== undefined) best[id] = Math.max(dbBest[id], loc[id]);
    $$("[data-best]").forEach((s) => { const v = best[s.dataset.best]; s.textContent = v !== undefined ? "Your best: " + v : ""; });
    $$("[data-stamp]").forEach((s) => { const v = best[s.dataset.stamp]; s.classList.toggle("got", v !== undefined); $("[data-stamp-score]", s).textContent = v !== undefined ? "Best " + v : "Not yet"; });
  }
  async function loadDbBest() {
    if (!LOGGED || PREVIEW) return refreshBadges(null);
    const r = await L.api("my_best", null, "GET");
    refreshBadges(r && r.ok ? r.best : null);
  }

  function open(id) {
    const card = $(`.gcard[data-game="${id}"]`);
    const G = GAMES[id]; if (!G) return;
    lastFocus = document.activeElement;
    gtitle.textContent = card.dataset.title;
    modal.hidden = false; document.documentElement.style.overflow = "hidden";
    run(id, +card.dataset.max);
    $("#gclose").focus();
    L.api("play", { game: id });
  }
  function run(id, max) {
    cleanup.forEach((f) => f()); cleanup = [];
    stage.innerHTML = "";
    const info = el("div", { class: "ginfo" }, `<span>${$(`.gcard[data-game="${id}"] .gmeta`).querySelector(".band-chip").outerHTML}</span><span class="gscore">Score: <b data-s>0</b> / ${max}</span>`);
    const area = el("div", { style: "display:grid;gap:14px" });
    const msg = el("p", { class: "gmsg", "aria-live": "polite" });
    stage.append(info, area, msg);
    current = { id, max };
    const ctx = {
      area, max,
      score(n) { $("[data-s]", info).textContent = Math.max(0, Math.round(n)); },
      msg(t, k = "") { msg.textContent = t; msg.className = "gmsg " + k; },
      later(fn, ms) { const t = setTimeout(fn, ms); cleanup.push(() => clearTimeout(t)); return t; },
      every(fn, ms) { const t = setInterval(fn, ms); cleanup.push(() => clearInterval(t)); return t; },
      onEnd(fn) { cleanup.push(fn); },
      finish(score, note) { finish(id, Math.max(0, Math.min(max, Math.round(score))), max, note); },
    };
    GAMES[id](ctx);
  }
  function close() {
    cleanup.forEach((f) => f()); cleanup = [];
    modal.hidden = true; document.documentElement.style.overflow = ""; stage.innerHTML = "";
    if (lastFocus) lastFocus.focus();
  }
  $("#gclose").addEventListener("click", close);
  modal.addEventListener("click", (e) => { if (e.target === modal) close(); });
  document.addEventListener("keydown", (e) => { if (e.key === "Escape" && !modal.hidden) close(); });

  function finish(id, score, max, note) {
    cleanup.forEach((f) => f()); cleanup = [];
    setBestLocal(id, score);
    const pct = score / max;
    const cheer = pct >= 0.9 ? "Superstar!" : pct >= 0.6 ? "Great work!" : pct >= 0.3 ? "Nice try!" : "Keep exploring!";
    stage.innerHTML = "";
    const box = el("div", { class: "gdone" }, `
      <svg class="stamp" viewBox="0 0 60 60" aria-hidden="true"><circle cx="30" cy="30" r="26" fill="none" stroke="#6a52d9" stroke-width="4" stroke-dasharray="4 3"/><path d="M30 14 l4.7 10 10.8 1.2 -8 7.3 2.3 10.7 -9.8 -5.6 -9.8 5.6 2.3 -10.7 -8 -7.3 10.8 -1.2z" fill="#6a52d9"/></svg>
      <h3>${cheer} Stamp earned.</h3>
      <div class="big num">${score}<small style="font-size:20px;color:var(--ink-soft)"> / ${max}</small></div>
      ${note ? `<p class="muted">${note}</p>` : ""}
      <p class="gmsg" data-save-msg aria-live="polite"></p>
      <div class="cta" style="justify-content:center"></div>`);
    stage.append(box);
    const cta = $(".cta", box), sm = $("[data-save-msg]", box);
    const again = el("button", { class: "btn acc", type: "button", style: "background:var(--violet);border-color:var(--violet)" }, "Play again");
    again.onclick = () => run(id, max);
    cta.append(again);
    if (LOGGED && CHILD) {
      const save = el("button", { class: "btn hot", type: "button" }, `Save score for ${CHILD}`);
      save.onclick = async () => {
        save.disabled = true; sm.textContent = "Saving...";
        if (PREVIEW) { L.previewBoard(id, CHILD, score); sm.textContent = "Saved in this preview."; sm.className = "gmsg ok"; return; }
        const r = await L.api("save_score", { game: id, score });
        if (r && r.ok) { sm.textContent = `Saved! Your best is ${r.best}.` + (r.on_board ? " Check the leaderboard." : " A parent can switch on the leaderboard in the account page."); sm.className = "gmsg ok"; }
        else { sm.textContent = (r && r.message) || "Could not save just now. Try again in a moment."; sm.className = "gmsg bad"; save.disabled = false; }
        loadDbBest();
      };
      cta.append(save);
    } else if (LOGGED) {
      sm.innerHTML = 'Add an explorer profile on the <a href="account.php">account page</a> to save scores.';
    } else if (PREVIEW) {
      const save = el("button", { class: "btn hot", type: "button" }, "Try saving (preview)");
      save.onclick = () => { L.previewBoard(id, "Guest explorer", score); sm.textContent = "Added to the preview leaderboard on this device."; sm.className = "gmsg ok"; save.disabled = true; };
      cta.append(save);
    } else {
      sm.innerHTML = 'Want your score on the leaderboard? <a href="register.php">Ask a grown-up to register</a>.';
    }
    const back = el("button", { class: "btn", type: "button" }, "Back to the Arcade");
    back.onclick = close; cta.append(back);
    refreshBadges(null); loadDbBest();
    again.focus();
  }

  /* band tabs */
  function showBand(b) {
    $$(".bandtabs button").forEach((x) => x.setAttribute("aria-selected", x.dataset.band === b ? "true" : "false"));
    $$(".gcard").forEach((c) => (c.hidden = c.dataset.band !== b));
    const d = $("#daily"); if (d && window.Leap.daily) window.Leap.daily(d, b);
  }
  $$(".bandtabs button").forEach((b) => b.addEventListener("click", () => showBand(b.dataset.band)));
  $$(".gcard").forEach((c) => c.addEventListener("click", () => open(c.dataset.game)));
  const qp = new URLSearchParams(location.search).get("play");
  loadDbBest();

  /* ------------------------------------------------------------ helpers for sort games */
  function sortGame(ctx, cfg) {
    const { area } = ctx;
    const items = shuffle(cfg.items);
    let placed = 0, startT = Date.now();
    area.innerHTML = `<p class="muted">${cfg.intro}</p>`;
    const row = el("div", { class: "dz-row" });
    const zones = cfg.zones.map((z) => { const d = el("div", { class: "dz" + (z.water ? " water" : ""), "data-zone": z.key, tabindex: "0", role: "button", "aria-label": "Put selected item in " + z.label }, `<h4>${z.label}</h4>`); row.append(d); return d; });
    const tray = el("div", { class: "tray", "aria-label": "Items to sort" });
    items.forEach((it, i) => {
      const t = el("button", { class: "token", type: "button", "data-i": i, "aria-label": it.name }, `<span style="font-size:38px;line-height:1">${it.icon}</span>${it.name}`);
      tray.append(t);
    });
    const check = el("button", { class: "btn hot", type: "button", disabled: "" }, "Check my answers");
    area.append(tray, row, check);
    let sel = null;
    const place = (tok, zone) => { zone.append(tok); tok.classList.remove("sel"); tok.dataset.zone = zone.dataset.zone; sel = null; placed = $$(".token", row).length; check.disabled = placed < items.length; if (cfg.timed && placed === items.length) check.click(); };
    tray.addEventListener("click", (e) => { const t = e.target.closest(".token"); if (!t || dragMoved) return; $$(".token").forEach((x) => x.classList.remove("sel")); sel = t; t.classList.add("sel"); ctx.msg("Now tap the box where it belongs."); });
    row.addEventListener("click", (e) => {
      if (check.dataset.done) return;
      const z = e.target.closest(".dz");
      if (z && sel) { place(sel, z); return; }
      const t = e.target.closest(".token"); if (t && !dragMoved) { tray.append(t); delete t.dataset.zone; placed = $$(".token", row).length; check.disabled = true; ctx.msg("Moved back to the tray."); }
    });
    zones.forEach((z) => z.addEventListener("keydown", (e) => { if ((e.key === "Enter" || e.key === " ") && sel) { e.preventDefault(); place(sel, z); } }));
    /* pointer drag */
    let drag = null, dragMoved = false;
    const down = (e) => {
      const t = e.target.closest(".token"); if (!t || check.dataset.done) return;
      dragMoved = false;
      const r = t.getBoundingClientRect();
      drag = { t, ox: e.clientX - r.left, oy: e.clientY - r.top, sx: e.clientX, sy: e.clientY, ghost: null };
      t.setPointerCapture?.(e.pointerId);
    };
    const move = (e) => {
      if (!drag) return;
      if (!drag.ghost && Math.hypot(e.clientX - drag.sx, e.clientY - drag.sy) > 6) {
        dragMoved = true; drag.ghost = drag.t.cloneNode(true); drag.ghost.classList.add("drag"); document.body.append(drag.ghost); drag.t.style.opacity = ".3";
      }
      if (drag.ghost) {
        drag.ghost.style.left = e.clientX - drag.ox + "px"; drag.ghost.style.top = e.clientY - drag.oy + "px";
        const under = document.elementFromPoint(e.clientX, e.clientY);
        zones.forEach((z) => z.classList.toggle("over", !!under && z.contains(under)));
      }
    };
    const up = (e) => {
      if (!drag) return;
      if (drag.ghost) {
        drag.ghost.remove(); drag.t.style.opacity = "";
        const under = document.elementFromPoint(e.clientX, e.clientY);
        const z = under && under.closest(".dz");
        zones.forEach((zz) => zz.classList.remove("over"));
        if (z) place(drag.t, z);
        setTimeout(() => (dragMoved = false), 0);
      }
      drag = null;
    };
    area.addEventListener("pointerdown", down); window.addEventListener("pointermove", move); window.addEventListener("pointerup", up);
    ctx.onEnd(() => { window.removeEventListener("pointermove", move); window.removeEventListener("pointerup", up); });
    if (cfg.timed) {
      const bar = el("div", { class: "timer" }, "<i style='width:100%'></i>"); area.prepend(bar);
      ctx.every(() => { const left = Math.max(0, 1 - (Date.now() - startT) / (cfg.timed * 1000)); $("i", bar).style.width = left * 100 + "%"; if (left <= 0 && !check.dataset.done) { check.disabled = false; check.click(); } }, 100);
    }
    check.onclick = () => {
      check.dataset.done = "1";
      let right = 0;
      $$(".token", area).forEach((t) => { const it = items[+t.dataset.i]; const ok = t.dataset.zone === it.zone; if (ok) right++; t.classList.add(ok ? "right" : "wrong"); t.disabled = true; });
      const secs = (Date.now() - startT) / 1000;
      let score = right * cfg.per;
      if (cfg.timed) score = Math.round(right * cfg.per * (right === items.length ? 1 : 1));
      ctx.score(score);
      ctx.msg(`${right} of ${items.length} correct. ${cfg.explain}`, right === items.length ? "ok" : "");
      check.textContent = "See my stamp";
      check.dataset.done = "2";
      check.onclick = () => ctx.finish(score, `${right} of ${items.length} correct in ${Math.round(secs)} seconds.`);
    };
  }

  /* ------------------------------------------------------------ quiz engine */
  function quizGame(ctx, bank, opts = {}) {
    const qs = shuffle(bank).slice(0, 10);
    let i = 0, score = 0, right = 0;
    const per = opts.seconds || 15;
    function ask() {
      if (i >= qs.length) return ctx.finish(score, `${right} of ${qs.length} correct.`);
      const q = qs[i], opts2 = shuffle(q.o.map((t, k) => ({ t, ok: k === 0 })));
      ctx.area.innerHTML = `<div class="ginfo"><span>Question ${i + 1} of ${qs.length}</span></div><div class="timer"><i style="width:100%"></i></div><p class="qtext">${q.q}</p>`;
      const ch = el("div", { class: "choices" });
      let answered = false; const t0 = Date.now();
      opts2.forEach((o) => {
        const b = el("button", { class: "choice", type: "button" }, o.t);
        b.onclick = () => {
          if (answered) return; answered = true;
          const left = Math.max(0, per - (Date.now() - t0) / 1000);
          if (o.ok) { right++; score += 10 + Math.round(5 * left / per); b.classList.add("right"); ctx.msg(q.why ? "Correct! " + q.why : "Correct!", "ok"); }
          else { b.classList.add("wrong"); $$(".choice", ch).forEach((x, k) => { if (opts2[k].ok) x.classList.add("right"); }); ctx.msg(q.why ? "Not quite. " + q.why : "Not quite.", "bad"); }
          ctx.score(score); i++; ctx.later(ask, 1700);
        };
        ch.append(b);
      });
      ctx.area.append(ch);
      const bar = $(".timer i", ctx.area);
      const iv = setInterval(() => {
        const left = Math.max(0, per - (Date.now() - t0) / 1000); bar.style.width = (left / per) * 100 + "%";
        if (left <= 0 && !answered) { answered = true; $$(".choice", ch).forEach((x, k) => { if (opts2[k].ok) x.classList.add("right"); }); ctx.msg("Time's up! " + (q.why || ""), "bad"); i++; ctx.later(ask, 1700); }
        if (answered) clearInterval(iv);
      }, 100);
      ctx.onEnd(() => clearInterval(iv));
    }
    ctx.msg(""); ask();
  }

  /* ------------------------------------------------------------ shapes for patterns */
  const SH = {
    rc: '<svg viewBox="0 0 60 60"><rect x="8" y="8" width="44" height="44" rx="8" fill="#ff5a36"/></svg>',
    bc: '<svg viewBox="0 0 60 60"><circle cx="30" cy="30" r="22" fill="#2f6fe0"/></svg>',
    yt: '<svg viewBox="0 0 60 60"><path d="M30 8 L54 52 H6z" fill="#ffc53d"/></svg>',
    gs: '<svg viewBox="0 0 60 60"><path d="M30 6 l7 15 16 2 -12 11 3 16 -14 -8 -14 8 3 -16 -12 -11 16 -2z" fill="#0e9f7e"/></svg>',
    pc: '<svg viewBox="0 0 60 60"><circle cx="30" cy="30" r="22" fill="#6a52d9"/></svg>',
    bs: '<svg viewBox="0 0 60 60"><rect x="8" y="8" width="44" height="44" rx="8" fill="#2f6fe0"/></svg>',
    s1: '<svg viewBox="0 0 60 60"><circle cx="30" cy="30" r="9" fill="#ff5a36"/></svg>',
    s2: '<svg viewBox="0 0 60 60"><circle cx="30" cy="30" r="16" fill="#ff5a36"/></svg>',
    s3: '<svg viewBox="0 0 60 60"><circle cx="30" cy="30" r="24" fill="#ff5a36"/></svg>',
  };

  /* ================================================================ GAMES */
  const GAMES = {
    /* ---------- Sparks ---------- */
    "sink-float"(ctx) {
      sortGame(ctx, {
        intro: "Drag each object into the tank where you think it ends up. You can also tap an object, then tap a box.",
        zones: [{ key: "float", label: "Floats on top", water: true }, { key: "sink", label: "Sinks to the bottom", water: true }],
        per: 10, explain: "Things float when they are lighter than the same amount of water.",
        items: [
          { name: "Leaf", icon: "🍃", zone: "float" }, { name: "Stone", icon: "🪨", zone: "sink" }, { name: "Wood", icon: "🪵", zone: "float" },
          { name: "Coin", icon: "🪙", zone: "sink" }, { name: "Apple", icon: "🍎", zone: "float" }, { name: "Key", icon: "🔑", zone: "sink" },
          { name: "Duck toy", icon: "🦆", zone: "float" }, { name: "Bolt", icon: "🔩", zone: "sink" },
        ],
      });
    },
    "living-sort"(ctx) {
      sortGame(ctx, {
        intro: "Quick! Sort all ten things into Living and Non-living before the bar runs out.",
        zones: [{ key: "living", label: "Living" }, { key: "non", label: "Non-living" }],
        per: 10, timed: 60, explain: "Living things grow, need food and water, and make more of their kind.",
        items: [
          { name: "Tree", icon: "🌳", zone: "living" }, { name: "Dog", icon: "🐕", zone: "living" }, { name: "Mushroom", icon: "🍄", zone: "living" },
          { name: "Fish", icon: "🐟", zone: "living" }, { name: "Butterfly", icon: "🦋", zone: "living" }, { name: "Rock", icon: "🪨", zone: "non" },
          { name: "Car", icon: "🚗", zone: "non" }, { name: "Cloud", icon: "☁️", zone: "non" }, { name: "Teddy", icon: "🧸", zone: "non" }, { name: "Pencil", icon: "✏️", zone: "non" },
        ],
      });
    },
    "pattern-train"(ctx) {
      const R = [
        { seq: ["rc", "bc", "rc", "bc", "rc"], ans: "bc", opts: ["bc", "yt", "rc"] },
        { seq: ["yt", "yt", "gs", "yt", "yt"], ans: "gs", opts: ["yt", "gs", "bc"] },
        { seq: ["rc", "bc", "yt", "rc", "bc"], ans: "yt", opts: ["rc", "yt", "gs"] },
        { seq: ["s1", "s2", "s3", "s1", "s2"], ans: "s3", opts: ["s1", "s3", "s2"] },
        { seq: ["pc", "pc", "bs", "bs", "pc"], ans: "pc", opts: ["bs", "pc", "gs"] },
        { seq: ["gs", "bc", "bc", "gs", "bc"], ans: "bc", opts: ["gs", "yt", "bc"] },
      ];
      let i = 0, score = 0;
      const show = () => {
        if (i >= R.length) return ctx.finish(score, "You finished the whole train!");
        const r = R[i];
        ctx.area.innerHTML = `<p class="muted">Carriage ${i + 1} of ${R.length}: what comes next?</p><div class="train">${r.seq.map((s) => SH[s]).join("")}<span style="font:800 40px var(--display);color:var(--violet)">?</span></div>`;
        const ch = el("div", { class: "choices" });
        shuffle(r.opts).forEach((o) => {
          const b = el("button", { class: "choice", type: "button", "aria-label": "Option" }, SH[o]);
          b.onclick = () => {
            if (ch.dataset.done) return; ch.dataset.done = 1;
            if (o === r.ans) { score += 10; b.classList.add("right"); ctx.msg("Yes! You spotted the pattern.", "ok"); }
            else { b.classList.add("wrong"); ctx.msg("Not this one. Look at how the pattern repeats.", "bad"); }
            ctx.score(score); i++; ctx.later(show, 1300);
          };
          ch.append(b);
        });
        ctx.area.append(ch);
      };
      show();
    },

    /* ---------- Builders ---------- */
    "robot-path"(ctx) {
      const LV = [
        { s: [0, 5], g: [4, 2], rocks: [[1, 4], [2, 4], [3, 3]], max: 10 },
        { s: [0, 5], g: [5, 0], rocks: [[1, 5], [1, 4], [3, 0], [3, 1], [3, 2], [4, 4]], max: 12 },
        { s: [0, 0], g: [5, 5], rocks: [[1, 0], [1, 1], [1, 2], [3, 3], [3, 4], [3, 5], [4, 1], [5, 1]], max: 14 },
      ];
      const ROBOT = '<svg viewBox="0 0 40 40"><rect x="7" y="12" width="26" height="20" rx="6" fill="#f3f7ff"/><circle cx="15" cy="21" r="3.2" fill="#0f2440"/><circle cx="25" cy="21" r="3.2" fill="#0f2440"/><path d="M15 27 q5 3 10 0" stroke="#0f2440" stroke-width="2" fill="none"/><path d="M20 12 v-5" stroke="#f3f7ff" stroke-width="2.5"/><circle cx="20" cy="6" r="3" fill="#ff5a36"/></svg>';
      const STAR = '<svg viewBox="0 0 40 40"><path d="M20 4 l4.7 10 10.8 1.2 -8 7.3 2.3 10.7 -9.8 -5.6 -9.8 5.6 2.3 -10.7 -8 -7.3 10.8 -1.2z" fill="#ffc53d"/></svg>';
      const ROCK = '<svg viewBox="0 0 40 40"><path d="M6 30 L11 15 L20 9 L30 13 L35 28 Z" fill="#7d8aa3"/></svg>';
      const D = { U: [0, -1], D: [0, 1], L: [-1, 0], R: [1, 0] }, SYM = { U: "↑", D: "↓", L: "←", R: "→" };
      let lv = 0, prog = [], pos, busy = false, fails = 0, total = 0;
      ctx.area.innerHTML = `<p class="muted">Tap arrows to write a program, then press Run. If the robot bumps a rock, find the wrong step and fix it. That's debugging!</p>
        <div class="robot-wrap"><div class="rgrid"></div><div style="display:grid;gap:12px;align-content:start">
        <b class="lvl"></b><div class="pad"><button data-c="U" aria-label="Up">↑</button><button data-c="D" aria-label="Down">↓</button><button data-c="L" aria-label="Left">←</button><button data-c="R" aria-label="Right">→</button><button data-x="undo">Undo</button><button data-x="clear">Clear</button><button class="go" data-x="run">Run ▶</button></div>
        <div class="prog"></div></div></div>`;
      const grid = $(".rgrid", ctx.area), pr = $(".prog", ctx.area);
      const cells = Array.from({ length: 36 }, () => { const d = el("div", { class: "rcell" }); grid.append(d); return d; });
      const at = (x, y) => cells[y * 6 + x];
      const rock = (x, y) => LV[lv].rocks.some(([a, b]) => a === x && b === y);
      const render = (trail = []) => { cells.forEach((c) => { c.className = "rcell"; c.innerHTML = ""; }); trail.forEach(([x, y]) => at(x, y).classList.add("trail")); LV[lv].rocks.forEach(([x, y]) => (at(x, y).innerHTML = ROCK)); at(...LV[lv].g).innerHTML = STAR; at(pos[0], pos[1]).innerHTML = ROBOT; };
      const drawProg = (cur = -1) => (pr.innerHTML = prog.length ? prog.map((c, i) => `<span class="${i === cur ? "now" : ""}">${SYM[c]}</span>`).join("") : "<em>Your program appears here</em>");
      const reset = () => { pos = [...LV[lv].s]; render(); $(".lvl", ctx.area).textContent = `Level ${lv + 1} of 3 · up to ${LV[lv].max} moves`; };
      $(".pad", ctx.area).addEventListener("click", (e) => {
        const b = e.target.closest("button"); if (!b || busy) return;
        if (b.dataset.c) { if (prog.length >= LV[lv].max) return ctx.msg(`This level allows ${LV[lv].max} moves.`, "bad"); prog.push(b.dataset.c); drawProg(); ctx.msg(""); return; }
        if (b.dataset.x === "undo") { prog.pop(); drawProg(); reset(); }
        if (b.dataset.x === "clear") { prog = []; drawProg(); reset(); }
        if (b.dataset.x === "run") runProg();
      });
      function runProg() {
        if (!prog.length) return ctx.msg("Add some arrows first.", "bad");
        reset(); busy = true; const trail = [[...pos]]; let i = 0;
        const tick = () => {
          if (i >= prog.length) {
            busy = false;
            if (pos[0] === LV[lv].g[0] && pos[1] === LV[lv].g[1]) {
              const pts = Math.max(40, 100 - fails * 10); total += pts; ctx.score(total);
              if (lv < 2) { ctx.msg(`Level ${lv + 1} solved! +${pts} points.`, "ok"); ctx.later(() => { lv++; prog = []; fails = 0; drawProg(); reset(); ctx.msg("New level: more rocks. Plan your path first."); }, 1400); }
              else ctx.later(() => ctx.finish(total, "You used sequencing and debugging to solve all three levels."), 900);
            } else { fails++; ctx.msg("The robot stopped before the star. Add more moves.", "bad"); }
            return;
          }
          const [dx, dy] = D[prog[i]], nx = pos[0] + dx, ny = pos[1] + dy; drawProg(i);
          if (nx < 0 || ny < 0 || nx > 5 || ny > 5 || rock(nx, ny)) { busy = false; fails++; render(trail); if (nx >= 0 && ny >= 0 && nx <= 5 && ny <= 5) at(nx, ny).classList.add("bump"); return ctx.msg(`Bump! Move ${i + 1} (${SYM[prog[i]]}) hits ${rock(nx, ny) ? "a rock" : "the wall"}. Fix it and run again.`, "bad"); }
          pos = [nx, ny]; trail.push([...pos]); render(trail); i++; ctx.later(tick, 320);
        };
        tick();
      }
      reset(); drawProg();
    },

    "teach-ai"(ctx) {
      const mango = (h) => `<svg viewBox="0 0 64 64"><ellipse cx="32" cy="36" rx="20" ry="24" fill="hsl(${h} 82% 48%)" transform="rotate(-18 32 36)"/><path d="M34 12 q8 -8 16 -4 q-6 8 -16 4z" fill="#0e9f7e"/></svg>`;
      const train = shuffle([38, 42, 48, 30, 96, 104, 88, 110]).map((h) => ({ h, label: null }));
      const test = shuffle([34, 46, 58, 72, 92, 100]).map((h) => ({ h, truth: h < 66 }));
      ctx.area.innerHTML = `<p class="muted"><b>Step 1.</b> You are the teacher. Label each mango as ripe or not ripe. Your AI will learn from your labels.</p><div class="mangos" data-train></div><button class="btn hot" type="button" data-go disabled>Train my AI</button>`;
      const wrap = $("[data-train]", ctx.area), go = $("[data-go]", ctx.area);
      train.forEach((m, i) => {
        const c = el("div", { class: "mango" }, `${mango(m.h)}<div class="lbl"><button type="button" data-v="1">Ripe</button><button type="button" data-v="0" class="no-btn">Not ripe</button></div>`);
        c.addEventListener("click", (e) => { const b = e.target.closest("button"); if (!b) return; m.label = b.dataset.v === "1"; $$("button", c).forEach((x) => x.classList.toggle("on", x === b)); $$("button", c)[1].classList.toggle("no", !m.label); go.disabled = train.some((t) => t.label === null); });
        wrap.append(c);
      });
      go.onclick = () => {
        /* 3-nearest-neighbour on colour */
        const predict = (h) => { const n = train.slice().sort((a, b) => Math.abs(a.h - h) - Math.abs(b.h - h)).slice(0, 3); return n.filter((x) => x.label).length >= 2; };
        ctx.area.innerHTML = `<p class="muted"><b>Step 2.</b> Your AI has never seen these mangoes. It guesses by comparing their colour with the examples you labelled.</p><div class="mangos" data-test></div>`;
        const tw = $("[data-test]", ctx.area); let right = 0;
        test.forEach((m, i) => {
          const p = predict(m.h), ok = p === m.truth; if (ok) right++;
          const c = el("div", { class: "mango", style: "opacity:0" }, `${mango(m.h)}<b style="font-size:14px">AI says: ${p ? "Ripe" : "Not ripe"}</b><span style="font-size:13px">${ok ? "✓ correct" : "✗ actually " + (m.truth ? "ripe" : "not ripe")}</span>`);
          tw.append(c); ctx.later(() => { c.style.opacity = 1; c.classList.add(ok ? "right" : "wrong"); }, 350 * (i + 1));
        });
        const score = Math.round((right / test.length) * 100);
        ctx.later(() => {
          ctx.score(score);
          ctx.msg(right === test.length ? "Perfect! Good labels made a smart AI." : `Your AI got ${right} of ${test.length}. AI is only as good as the examples it learns from. Try labelling again!`, right >= 5 ? "ok" : "");
          const b = el("button", { class: "btn hot", type: "button" }, "See my stamp"); b.onclick = () => ctx.finish(score, `Your AI got ${right} of ${test.length} mangoes right.`); ctx.area.append(b);
        }, 350 * (test.length + 1));
      };
    },

    "quiz-builders"(ctx) {
      quizGame(ctx, [
        { q: "Which part of a plant makes its food?", o: ["Leaf", "Root", "Stem", "Flower"], why: "Leaves use sunlight to make food." },
        { q: "A path that electricity flows around is called a…", o: ["Circuit", "Magnet", "Lever", "Pulley"] },
        { q: "Which of these conducts electricity best?", o: ["Copper wire", "Rubber band", "Plastic ruler", "Wooden stick"], why: "Metals like copper let electricity flow." },
        { q: "What makes a shadow?", o: ["Something blocking light", "Wind", "Water", "Sound"] },
        { q: "At sea level, water boils at…", o: ["100 °C", "50 °C", "0 °C", "200 °C"] },
        { q: "Which planet is called the Red Planet?", o: ["Mars", "Venus", "Jupiter", "Saturn"] },
        { q: "A robot follows a list of instructions called a…", o: ["Program", "Poem", "Puzzle", "Picture"] },
        { q: "Which force pulls things down towards Earth?", o: ["Gravity", "Magnetism", "Friction", "Wind"] },
        { q: "Which gas do plants take in from the air?", o: ["Carbon dioxide", "Oxygen", "Nitrogen", "Helium"] },
        { q: "Finding and fixing mistakes in code is called…", o: ["Debugging", "Drawing", "Dancing", "Dividing"] },
        { q: "Sound travels fastest through…", o: ["Solids", "Air", "Empty space", "All the same"], why: "Particles in solids are packed close together." },
        { q: "Animals that eat only plants are…", o: ["Herbivores", "Carnivores", "Omnivores", "Decomposers"] },
        { q: "A see-saw is which simple machine?", o: ["Lever", "Pulley", "Screw", "Wheel and axle"] },
        { q: "How many legs does an insect have?", o: ["6", "8", "4", "10"] },
        { q: "What does AI stand for?", o: ["Artificial Intelligence", "Automatic Internet", "Active Information", "Animated Image"] },
        { q: "Ice turning into water is called…", o: ["Melting", "Freezing", "Boiling", "Condensing"] },
      ]);
    },

    /* ---------- Inventors ---------- */
    "logic-gates"(ctx) {
      const LV = [
        { inp: ["A", "B"], lamps: [["X", "A AND B", (v) => v.A && v.B, true]] },
        { inp: ["A", "B"], lamps: [["X", "A OR B", (v) => v.A || v.B, true], ["Y", "A AND B", (v) => v.A && v.B, false]] },
        { inp: ["A", "B"], lamps: [["X", "NOT A", (v) => !v.A, true], ["Y", "B AND NOT A", (v) => v.B && !v.A, true]] },
        { inp: ["A", "B", "C"], lamps: [["X", "(A AND B) OR C", (v) => (v.A && v.B) || v.C, true], ["Y", "A AND C", (v) => v.A && v.C, false], ["Z", "NOT B", (v) => !v.B, true]] },
        { inp: ["A", "B", "C"], lamps: [["X", "A XOR B", (v) => v.A !== v.B, true], ["Y", "B AND C", (v) => v.B && v.C, true], ["Z", "A AND C", (v) => v.A && v.C, false]] },
      ];
      let lv = 0, total = 0, flips = 0;
      const show = () => {
        if (lv >= LV.length) return ctx.finish(total, "You solved every circuit using Boolean logic.");
        const L2 = LV[lv], v = Object.fromEntries(L2.inp.map((k) => [k, false])); flips = 0;
        ctx.area.innerHTML = `<p class="muted">Level ${lv + 1} of ${LV.length}. Flip the switches so every lamp matches its goal: some must be ON, some must stay OFF.</p><div class="switches"></div><div class="lamps"></div>`;
        const sw = $(".switches", ctx.area), lp = $(".lamps", ctx.area);
        L2.inp.forEach((k) => { const b = el("button", { class: "sw", type: "button", "aria-pressed": "false" }, `${k}<span class="knob"></span>`); b.onclick = () => { if (lp.dataset.done) return; v[k] = !v[k]; flips++; b.setAttribute("aria-pressed", v[k]); update(); }; sw.append(b); });
        const lamps = L2.lamps.map(([n, ex, f, goal]) => { const d = el("div", { class: "lamp" }, `<i></i><b>${n}</b><code>${ex}</code><small>Goal: ${goal ? "ON" : "OFF"}</small>`); lp.append(d); return { d, f, goal }; });
        function update() {
          let all = true;
          lamps.forEach((l) => { const on = !!l.f(v); l.d.classList.toggle("on", on); if (on !== l.goal) all = false; });
          if (all && flips > 0 && !lp.dataset.done) {
            lp.dataset.done = 1; const pts = Math.max(15, 30 - Math.max(0, flips - 4) * 3); total += pts; ctx.score(total);
            ctx.msg(`Solved with ${flips} flips! +${pts}`, "ok"); lv++; ctx.later(show, 1300);
          }
        }
        update(); ctx.msg("");
      };
      show();
    },

    "binary-lock"(ctx) {
      const caps = [16, 32, 64, 128, 256]; let r = 0, total = 0;
      const round = () => {
        if (r >= caps.length) return ctx.finish(total, "You cracked the locks by thinking in binary.");
        const target = 1 + Math.floor(Math.random() * (caps[r] - 1)); const bits = [128, 64, 32, 16, 8, 4, 2, 1]; const on = new Set();
        ctx.area.innerHTML = `<div class="lockbox"><span>Lock ${r + 1} of 5 · secret number</span><b class="num">${target}</b><span>Your bits make: <b data-v class="num" style="font-size:28px;color:#fff">0</b></span></div><div class="timer"><i style="width:100%"></i></div><div class="bits"></div><p class="hint">Each switch is worth a different amount. Turn on the ones that add up to the secret number.</p>`;
        const bw = $(".bits", ctx.area); const t0 = Date.now(); let done = false;
        bits.forEach((b) => { const d = el("div", { class: "bit" }); const btn = el("button", { type: "button", "aria-pressed": "false", "aria-label": "Bit worth " + b }, "0"); btn.onclick = () => { if (done) return; on.has(b) ? on.delete(b) : on.add(b); btn.setAttribute("aria-pressed", on.has(b)); btn.textContent = on.has(b) ? "1" : "0"; check(); }; d.append(btn, el("small", {}, String(b))); bw.append(d); });
        function check() {
          const v = [...on].reduce((a, b) => a + b, 0); $("[data-v]", ctx.area).textContent = v;
          if (v === target && !done) { done = true; const left = Math.max(0, 30 - (Date.now() - t0) / 1000); const pts = 20 + Math.round(10 * left / 30); total += pts; ctx.score(total); ctx.msg(`Unlocked! ${target} = ${target.toString(2)} in binary. +${pts}`, "ok"); r++; ctx.later(round, 1500); }
        }
        const iv = ctx.every(() => { const left = Math.max(0, 30 - (Date.now() - t0) / 1000); const bar = $(".timer i", ctx.area); if (bar) bar.style.width = (left / 30) * 100 + "%"; if (left <= 0 && !done) { done = true; clearInterval(iv); ctx.msg(`Time's up. ${target} is ${target.toString(2)} in binary.`, "bad"); r++; ctx.later(round, 1800); } if (done) clearInterval(iv); }, 100);
        ctx.msg("");
      };
      round();
    },

    "rocket-launch"(ctx) {
      ctx.area.innerHTML = `<p class="muted">Set the launch angle and power, then launch. Land the rocket on the green pad. Three pads to hit.</p><div class="rocket-stage"><canvas width="720" height="380" aria-label="Rocket range"></canvas></div>
        <div class="sliders"><label><span>Angle: <b data-a>45</b>°</span><input type="range" min="10" max="80" value="45" data-ra></label><label><span>Power: <b data-p>60</b></span><input type="range" min="10" max="100" value="60" data-rp></label></div>
        <div class="cta"><button class="btn hot" type="button" data-launch>Launch ▶</button><span class="hint" data-tries></span></div>`;
      const cv = $("canvas", ctx.area), c = cv.getContext("2d"), G = 0.35, GROUND = 340, X0 = 40;
      const ra = $("[data-ra]", ctx.area), rp = $("[data-rp]", ctx.area);
      ra.oninput = () => { $("[data-a]", ctx.area).textContent = ra.value; draw(); };
      rp.oninput = () => { $("[data-p]", ctx.area).textContent = rp.value; draw(); };
      let target = 0, n = 0, tries = 0, total = 0, flying = false, trail = [], marks = [];
      const newPad = () => { target = 260 + Math.round(Math.random() * 380); tries = 0; marks = []; trail = []; $("[data-tries]", ctx.area).textContent = `Pad ${n + 1} of 3`; draw(); };
      function draw(rx, ry) {
        c.clearRect(0, 0, 720, 380);
        c.fillStyle = "#183559"; for (let i = 0; i < 40; i++) { c.fillRect((i * 97) % 720, (i * 53) % 300, 2, 2); }
        c.fillStyle = "#2c4c78"; c.fillRect(0, GROUND, 720, 40);
        c.fillStyle = "#0e9f7e"; c.fillRect(target - 22, GROUND - 6, 44, 8);
        c.fillStyle = "#fff"; c.font = "bold 13px JetBrains Mono, monospace"; c.fillText(Math.round((target - X0) / 4) + " m", target - 18, GROUND + 22);
        marks.forEach((m) => { c.fillStyle = "#ff5a36"; c.beginPath(); c.arc(m, GROUND, 4, 0, 7); c.fill(); });
        c.strokeStyle = "rgba(255,197,61,.7)"; c.setLineDash([4, 5]); c.beginPath(); trail.forEach(([x, y], i) => (i ? c.lineTo(x, y) : c.moveTo(x, y))); c.stroke(); c.setLineDash([]);
        const a = (+ra.value * Math.PI) / 180;
        c.strokeStyle = "#b8c7e0"; c.lineWidth = 3; c.beginPath(); c.moveTo(X0, GROUND); c.lineTo(X0 + Math.cos(a) * 40, GROUND - Math.sin(a) * 40); c.stroke(); c.lineWidth = 1;
        if (rx !== undefined) { c.fillStyle = "#ff5a36"; c.beginPath(); c.arc(rx, ry, 7, 0, 7); c.fill(); }
      }
      $("[data-launch]", ctx.area).onclick = () => {
        if (flying) return; flying = true; tries++; trail = [];
        const a = (+ra.value * Math.PI) / 180, v = +rp.value * 0.14; let x = X0, y = GROUND, vx = Math.cos(a) * v, vy = -Math.sin(a) * v;
        const step = () => {
          x += vx; y += vy; vy += G; trail.push([x, y]);
          if (y >= GROUND || x > 760) {
            flying = false; const land = Math.min(x, 720); marks.push(land);
            const off = Math.round((land - target) / 4);
            if (Math.abs(land - target) <= 22) {
              const pts = Math.max(40, 100 - (tries - 1) * 15); total += pts; ctx.score(total); n++;
              ctx.msg(`Touchdown in ${tries} ${tries === 1 ? "try" : "tries"}! +${pts}`, "ok");
              if (n >= 3) ctx.later(() => ctx.finish(total, "You controlled angle and power like a rocket scientist."), 1200); else ctx.later(newPad, 1300);
            } else if (tries >= 6) {
              n++; ctx.msg("Out of fuel for this pad. Next one!", "bad");
              if (n >= 3) ctx.later(() => ctx.finish(total, "Tip: 45° goes farthest. Adjust power for distance."), 1200); else ctx.later(newPad, 1400);
            } else ctx.msg(off < 0 ? `Too short by ${-off} m. Try more power or an angle closer to 45°.` : `Too far by ${off} m. Try less power.`, "bad");
            draw(); return;
          }
          draw(x, y); requestAnimationFrame(step);
        };
        requestAnimationFrame(step);
      };
      newPad();
    },

    "quiz-inventors"(ctx) {
      quizGame(ctx, [
        { q: "What is the binary number 1011 in decimal?", o: ["11", "9", "13", "10"], why: "8 + 2 + 1 = 11." },
        { q: "An AI trained only on daytime photos of cats may struggle with…", o: ["Cats at night", "Cats in daylight", "Nothing at all", "Daytime photos"], why: "AI struggles with situations missing from its training data." },
        { q: "Ohm's law: voltage equals…", o: ["Current × Resistance", "Current ÷ Resistance", "Resistance ÷ Current", "Current + Resistance"] },
        { q: "Which logic gate outputs 1 only when both inputs are 1?", o: ["AND", "OR", "NOT", "XOR"] },
        { q: "If training data mostly comes from one group, an AI may become…", o: ["Biased", "Faster", "Smaller", "Waterproof"] },
        { q: "The SI unit of force is the…", o: ["Newton", "Joule", "Watt", "Volt"] },
        { q: "Which sensor helps a robot avoid walls?", o: ["Ultrasonic distance sensor", "Thermometer", "Speaker", "Light bulb"] },
        { q: "In a program, a loop…", o: ["Repeats instructions", "Stops the program", "Deletes data", "Draws a circle"] },
        { q: "Photosynthesis makes glucose and releases…", o: ["Oxygen", "Carbon dioxide", "Nitrogen", "Salt"] },
        { q: "Ignoring air, which launch angle sends an object farthest?", o: ["45°", "30°", "60°", "90°"] },
        { q: "Speed equals distance divided by…", o: ["Time", "Mass", "Force", "Area"] },
        { q: "A good way to check an AI chatbot's answer is to…", o: ["Compare it with a trusted source", "Trust it if it sounds confident", "Ask it to repeat itself", "Ignore your doubts"] },
        { q: "Which part of a computer carries out program instructions?", o: ["CPU", "Monitor", "Keyboard", "Speaker"] },
        { q: "8 bits make one…", o: ["Byte", "Kilobyte", "Pixel", "Hertz"] },
        { q: "Which of these is a renewable energy source?", o: ["Solar", "Coal", "Diesel", "Natural gas"] },
        { q: "An algorithm is…", o: ["A step-by-step set of instructions", "A type of robot", "A computer virus", "A maths mistake"] },
      ]);
    },
  };

  if (qp && GAMES[qp] && $(`.gcard[data-game="${qp}"]`)) { showBand($(`.gcard[data-game="${qp}"]`).dataset.band); open(qp); }
})();
