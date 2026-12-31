/* Leap 3D Labs - page logic and the lab shell (missions, stars, XP, notebook, saving). */
import { makeStage, sfx, REDUCE } from "./core.js";
import { makeHub } from "./hub.js";

const $ = (s, r = document) => r.querySelector(s), $$ = (s, r = document) => [...r.querySelectorAll(s)];
const LABS = window.LEAP_LABS || [], ZONES = window.LEAP_ZONES || {}, L = window.Leap, B = document.body;
const LOGGED = B.dataset.logged === "1", CHILD = B.dataset.child || "", PREVIEW = B.dataset.preview === "1";
const PTS = [0, 40, 70, 100], RANKS = [[0, "Lab Rookie"], [250, "Junior Scientist"], [600, "Maker"], [1000, "Senior Inventor"], [1400, "Chief Scientist"], [1800, "Leap Legend"]];
const esc = (s) => String(s).replace(/[&<>"']/g, (c) => ({ "&": "&amp;", "<": "&lt;", ">": "&gt;", '"': "&quot;", "'": "&#39;" }[c]));
const starRow = (n, of = 3) => Array.from({ length: of }, (_, i) => `<i class="st${i < n ? " on" : ""}">★</i>`).join("");

/* ------------------------------------------------------------ progress (kept on this device) */
const KEY = "leap_labs_v1";
const prog = () => L.store.get(KEY, { labs: {}, facts: {}, streak: { last: 0, n: 0 } });
function record(id, mi, stars, fact) {
  const p = prog(), l = (p.labs[id] = p.labs[id] || { stars: [0, 0, 0] });
  const better = stars > (l.stars[mi] || 0); if (better) l.stars[mi] = stars;
  p.facts[id + ":" + mi] = fact;
  const day = Math.floor(Date.now() / 86400000); if (p.streak.last !== day) { p.streak.n = p.streak.last === day - 1 ? p.streak.n + 1 : 1; p.streak.last = day; }
  L.store.set(KEY, p); paint(); return better;
}
const labScore = (id) => ((prog().labs[id] || {}).stars || []).reduce((a, s) => a + PTS[s || 0], 0);
function paint() {
  const p = prog(); let xp = 0, stars = 0;
  LABS.forEach((lab) => {
    const st = (p.labs[lab.id] || {}).stars || [0, 0, 0]; st.forEach((s) => { xp += PTS[s || 0]; stars += s || 0; });
    const el = $(`[data-stars="${lab.id}"]`); if (el) el.innerHTML = st.map((s, i) => `<span title="Mission ${i + 1}">${starRow(s || 0)}</span>`).join("");
  });
  let ri = 0; RANKS.forEach(([min], i) => { if (xp >= min) ri = i; });
  const next = RANKS[ri + 1], base = RANKS[ri][0];
  if ($("#lab-rank")) {
    $("#lab-rank").textContent = RANKS[ri][1]; $("#lab-xp").textContent = xp; $("#lab-starcount").textContent = stars;
    $("#lab-xpfill").style.width = (next ? ((xp - base) / (next[0] - base)) * 100 : 100) + "%";
    const day = Math.floor(Date.now() / 86400000), s = p.streak, alive = s.last === day || s.last === day - 1;
    $("#lab-streak").textContent = alive && s.n ? `${s.n}-day lab streak` + (s.last === day ? "" : " · play today to keep it") : "Finish a mission today to start a streak";
    $("#lab-notes").innerHTML = LABS.map((lab) => [0, 1, 2].map((i) => { const f = p.facts[lab.id + ":" + i]; return f ? `<li class="got"><b>${esc(lab.title)}</b>${esc(f)}</li>` : `<li><b>${esc(lab.title)} · mission ${i + 1}</b>Locked. Finish the mission to find out.</li>`; }).join("")).join("");
  }
}

/* ------------------------------------------------------------ band tabs, cards, today's pick */
function showBand(b) {
  $$(".bandtabs button").forEach((x) => x.setAttribute("aria-selected", x.dataset.band === b ? "true" : "false"));
  $$(".labcard").forEach((c) => (c.hidden = b !== "all" && c.dataset.band !== b));
}
$$(".bandtabs button").forEach((b) => b.addEventListener("click", () => showBand(b.dataset.band)));
$$(".labcard").forEach((c) => c.addEventListener("click", () => openLab(c.dataset.lab)));
if (LABS.length) { const t = LABS[Math.floor(Date.now() / 86400000) % LABS.length], tag = $(`.labcard[data-lab="${t.id}"] .labtoday`); if (tag) tag.hidden = false; }
paint();

/* ------------------------------------------------------------ the 3D studio tour */
let hub = null;
const hubCanvas = $("#hub-canvas");
if (hubCanvas) {
  try {
    hub = makeHub(hubCanvas, LABS, (id) => openLab(id));
    new IntersectionObserver((es) => es.forEach((e) => (e.isIntersecting && $("#labx").hidden ? hub.stage.start() : hub.stage.stop()))).observe(hubCanvas);
    $$(".hub-zones button").forEach((b) => b.addEventListener("click", () => {
      $$(".hub-zones button").forEach((x) => x.setAttribute("aria-pressed", x === b)); hub.focus(b.dataset.zone);
      const z = ZONES[b.dataset.zone]; $("#hub-cap").innerHTML = `<b>${esc(z[1])}</b><span>${esc(z[2])}</span>`; sfx.click();
    }));
  } catch (e) { console.error(e); $("#hub-fallback").hidden = false; $(".hub-view").hidden = true; }
}

/* ------------------------------------------------------------ lab shell */
const X = { box: $("#labx"), view: $("#labx-view"), side: $("#labx-side"), panel: $("#labx-panel"), say: $("#labx-say"), hud: $("#labx-hud"), card: $("#labx-card"), cardbox: $("#labx-cardbox"), steps: $("#labx-steps"), load: $("#labx-load") };
let S = null; // current session: { lab, stage, mod, mi, t0, hinted, won }
let lastFocus = null;

async function openLab(id) {
  const lab = LABS.find((l) => l.id === id); if (!lab || S) return;
  lastFocus = document.activeElement; if (hub) hub.stage.stop();
  X.box.hidden = false; document.documentElement.style.overflow = "hidden"; X.card.hidden = true; X.load.hidden = false;
  $("#labx-title").textContent = lab.title;
  $("#labx-band").innerHTML = `<span class="band-chip" style="--c:${lab.color};--ci:${lab.ink}">${esc(lab.bandName)} · ${esc(lab.ages)}</span>`;
  $("#labx-real").innerHTML = `<b>In the real studio:</b> ${esc(lab.real)}`;
  X.panel.innerHTML = ""; X.say.textContent = ""; X.hud.textContent = ""; X.steps.innerHTML = ""; $("#labx-goal").textContent = ""; $("#labx-mt").textContent = "Getting ready";
  const cv = document.createElement("canvas"); cv.id = "labx-canvas"; cv.setAttribute("aria-label", lab.title + " 3D scene"); X.view.prepend(cv);
  S = { lab, mi: 0, canvas: cv };
  try {
    const stage = makeStage(cv, {}); S.stage = stage;
    const ui = {
      panel: X.panel, sfx, get mission() { return S ? S.mi : 0; },
      say(t, k = "") { X.say.textContent = t; X.say.className = "labx-say " + k; },
      hud(h) { X.hud.innerHTML = h; },
      oops(t) { sfx.buzz(); this.say(t, "bad"); if (!REDUCE) { X.side.classList.remove("shake"); void X.side.offsetWidth; X.side.classList.add("shake"); } },
      win(o = {}) { win(o); },
    };
    const mod = await import(`./${id}.js`); if (!S || S.lab !== lab) return;
    S.mod = mod.default(stage, ui); X.load.hidden = true; stage.start();
    const done = ((prog().labs[id] || {}).stars || []).filter(Boolean).length;
    mission(done >= S.mod.missions.length ? 0 : done);
    L.api("play", { game: id });
    $("#labx-close").focus();
    if (/[?&]labdebug=1/.test(location.search)) window.__lab = { S, ui, stage, mission, win };
  } catch (e) { console.error(e); X.load.textContent = "Sorry, this lab could not start on this device. Try a newer browser or another device."; }
}
function closeLab() {
  if (!S) return; if (document.fullscreenElement) document.exitFullscreen().catch(() => {});
  try { if (S.mod) S.mod.dispose(); if (S.stage) S.stage.dispose(); } catch (_) {}
  S.canvas.remove(); S = null; X.box.hidden = true; X.box.classList.remove("immersive"); document.documentElement.style.overflow = "";
  $("#labx-full").setAttribute("aria-pressed", "false");
  if (hub) { hub.focus("all"); $$(".hub-zones button").forEach((x) => x.setAttribute("aria-pressed", x.dataset.zone === "all")); const r = hubCanvas.getBoundingClientRect(); if (r.bottom > 0 && r.top < innerHeight) hub.stage.start(); }
  if (lastFocus && lastFocus.focus) lastFocus.focus();
}
function steps() {
  const st = (prog().labs[S.lab.id] || {}).stars || [0, 0, 0], open = st.filter(Boolean).length;
  X.steps.innerHTML = S.mod.missions.map((m, i) => `<button type="button" data-m="${i}" ${i > open ? "disabled" : ""} aria-current="${i === S.mi ? "step" : "false"}" title="${esc(m.title)}"><b>${i + 1}</b><span>${starRow(st[i] || 0)}</span></button>`).join("");
  $$("button", X.steps).forEach((b) => (b.onclick = () => mission(+b.dataset.m)));
}
function mission(i) {
  const m = S.mod.missions[i]; S.mi = i; S.t0 = performance.now(); S.hinted = false; S.won = false;
  X.card.hidden = true; X.say.textContent = ""; X.say.className = "labx-say";
  $("#labx-mt").textContent = `Mission ${i + 1} of ${S.mod.missions.length}: ${m.title}`; $("#labx-goal").textContent = m.goal;
  steps(); m.start(); X.side.scrollTop = 0;
}
function win(o) {
  if (!S || S.won) return; S.won = true;
  const m = S.mod.missions[S.mi], secs = (performance.now() - S.t0) / 1000, par = m.par || 60;
  let stars = o.stars || (secs <= par ? 3 : secs <= par * 2.5 ? 2 : 1); if (S.hinted) stars = Math.min(stars, 2);
  const better = record(S.lab.id, S.mi, stars, m.fact), last = S.mi === S.mod.missions.length - 1;
  steps(); sfx.win(); for (let k = 0; k < stars; k++) setTimeout(() => sfx.star(k), 500 + k * 220);
  const why = stars === 3 ? "" : S.hinted ? "Three stars need a run without the hint." : o.stars ? "Fewer tries earn more stars." : `Finish in under ${par} seconds for three stars.`;
  card(`
    <div class="labx-confetti" aria-hidden="true">${REDUCE ? "" : Array.from({ length: 28 }, (_, k) => `<i style="--x:${(k * 37) % 100}%;--d:${(k % 7) * 0.09}s;--c:${["#ffc53d", "#ff5a36", "#6a52d9", "#0e9f7e", "#2f6fe0"][k % 5]}"></i>`).join("")}</div>
    <span class="kicker">Mission ${S.mi + 1} complete</span>
    <h3>${["", "You did it!", "Great work!", "Perfect!"][stars]}</h3>
    <div class="labx-stars big">${starRow(stars)}</div>
    <p class="labx-pts">+${PTS[stars]} XP${better ? "" : " (your best is already higher)"}</p>
    ${o.note ? `<p>${esc(o.note)}</p>` : ""}
    <div class="labx-fact"><b>Discovery unlocked</b>${esc(m.fact)}</div>
    ${why ? `<p class="fine">${why}</p>` : ""}
    <div class="cta"><button type="button" class="btn hot" data-a="next">${last ? "Finish the lab" : "Next mission →"}</button><button type="button" class="btn" data-a="again">Try for more stars</button></div>`,
    { next: () => (last ? finale() : mission(S.mi + 1)), again: () => mission(S.mi) });
}
function finale() {
  const lab = S.lab, score = labScore(lab.id), st = (prog().labs[lab.id] || {}).stars || [];
  card(`
    <span class="kicker">Lab complete</span>
    <h3>${esc(lab.title)}: ${score} / ${lab.max}</h3>
    <div class="labx-stars big">${starRow(st.reduce((a, b) => a + (b || 0), 0), 9)}</div>
    <div class="labx-fact real"><b>Now imagine it for real</b>${esc(lab.real)} That is what happens in the ${esc((ZONES[lab.zone] || ["studio"])[0])} zone of the Leap Discovery Studio.</div>
    <p class="gmsg" data-save aria-live="polite"></p>
    <div class="cta"><button type="button" class="btn hot" data-a="save" hidden></button><button type="button" class="btn" data-a="again">Play again</button><button type="button" class="btn" data-a="close">Choose another lab</button></div>
    <p class="fine">Grown-ups: <a href="enquire.php?type=trial">book a free trial session</a> to try the real bench.</p>`,
    { again: () => mission(0), close: closeLab, save });
  const sb = $('[data-a="save"]', X.cardbox), sm = $("[data-save]", X.cardbox);
  if (LOGGED && CHILD) { sb.hidden = false; sb.textContent = `Save score for ${CHILD}`; }
  else if (PREVIEW) { sb.hidden = false; sb.textContent = "Try saving (preview)"; }
  else sm.innerHTML = LOGGED ? 'Add an explorer profile on the <a href="account.php">account page</a> to save scores.' : 'Want this score on the leaderboard? <a href="register.php">Ask a grown-up to register</a>.';
  async function save() {
    sb.disabled = true; sm.textContent = "Saving...";
    if (PREVIEW) { L.previewBoard(lab.id, CHILD || "Guest explorer", score); sm.textContent = "Saved in this preview."; sm.className = "gmsg ok"; return; }
    const r = await L.api("save_score", { game: lab.id, score });
    if (r && r.ok) { sm.textContent = `Saved! Your best is ${r.best}.` + (r.on_board ? " Check the leaderboard." : ""); sm.className = "gmsg ok"; }
    else { sm.textContent = (r && r.message) || "Could not save just now. Try again in a moment."; sm.className = "gmsg bad"; sb.disabled = false; }
  }
}
function card(html, acts) {
  X.cardbox.innerHTML = html; X.card.hidden = false;
  $$("[data-a]", X.cardbox).forEach((b) => (b.onclick = () => acts[b.dataset.a] && acts[b.dataset.a]()));
  const f = $("[data-a]", X.cardbox); if (f) f.focus();
}

$("#labx-close").addEventListener("click", closeLab);
document.addEventListener("keydown", (e) => { if (e.key === "Escape" && S && !document.fullscreenElement) closeLab(); });
$("#labx-hint").addEventListener("click", () => { if (!S || !S.mod) return; S.hinted = true; X.say.textContent = "Hint: " + S.mod.missions[S.mi].hint; X.say.className = "labx-say hint"; sfx.pop(); });
$("#labx-restart").addEventListener("click", () => { if (S && S.mod) mission(S.mi); });
const snd = $("#labx-snd"), paintSnd = () => { snd.textContent = sfx.muted ? "Sound off" : "Sound on"; snd.setAttribute("aria-pressed", !sfx.muted); };
snd.addEventListener("click", () => { sfx.toggle(); paintSnd(); sfx.click(); }); paintSnd();
/* immersive view: full screen, panel tucked away, tilt the device to look around */
const full = $("#labx-full");
full.addEventListener("click", async () => {
  if (!S) return; const on = !X.box.classList.contains("immersive");
  X.box.classList.toggle("immersive", on); full.setAttribute("aria-pressed", on); full.textContent = on ? "Exit immersive" : "Immersive view";
  try { if (on && X.box.requestFullscreen) await X.box.requestFullscreen(); else if (!on && document.fullscreenElement) await document.exitFullscreen(); } catch (_) {}
  const tilt = await S.stage.tilt(on);
  if (on) X.hud.innerHTML = tilt && matchMedia("(pointer:coarse)").matches ? "Tilt your device to look around the bench" : "Drag to look around · tap Exit immersive for the controls";
  S.stage.size();
});
document.addEventListener("fullscreenchange", () => { if (!document.fullscreenElement && X.box.classList.contains("immersive")) full.click(); });
X.view.addEventListener("pointerdown", () => { const d = $("#labx-drag"); if (d) d.classList.add("gone"); }, { once: true });

const qp = new URLSearchParams(location.search).get("lab"); if (qp) openLab(qp);
