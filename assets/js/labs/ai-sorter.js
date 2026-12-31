/* AI Sorter (Inventors, 12-14): training data, bias and feature choice.
   Label mangoes, watch a real k-nearest-neighbour model learn, then test it on fruit it has never seen. */
import { THREE, C, G, add, group, mat, room, canvasTex, label, lerp, rng } from "./core.js";

export default function (stage, ui) {
  const { scene } = stage;
  room(scene, { zone: C.blue, sign: "THINK ZONE" });
  stage.view({ target: [0, 1.3, 0], r: 16, th: 0.22, ph: 1.0 }, true);

  // conveyor
  const bt = canvasTex(256, 32); bt.cx.fillStyle = "#25324b"; bt.cx.fillRect(0, 0, 256, 32); bt.cx.fillStyle = "#3a4c6e"; for (let i = 0; i < 8; i++) bt.cx.fillRect(i * 32, 0, 6, 32);
  bt.tex.wrapS = THREE.RepeatWrapping; bt.tex.repeat.set(5, 1); bt.tex.needsUpdate = true;
  add(scene, G.box(8.6, 0.24, 1.3), mat(0xffffff, { map: bt.tex, rough: 0.8 }), [-0.9, 0.5, 0]);
  add(scene, G.box(8.8, 0.3, 1.5), 0x8fa0bd, [-0.9, 0.3, 0]);
  for (const x of [-4.6, -0.9, 2.8]) add(scene, G.box(0.3, 0.3, 1.2), 0x5b6f8f, [x, 0.1, 0]);
  // camera arch
  for (const z of [-0.85, 0.85]) add(scene, G.box(0.14, 2.0, 0.14), C.night, [0, 1.3, z]);
  add(scene, G.box(0.5, 0.4, 2.0), C.night, [0, 2.4, 0]); add(scene, G.cyl(0.14, 0.18, 0.2), 0x222a3a, [0, 2.14, 0]);
  const scan = add(scene, G.cone(0.75, 1.5, 24), new THREE.MeshBasicMaterial({ color: 0x5ec8ff, transparent: true, opacity: 0.0, depthWrite: false }), [0, 1.36, 0], { cast: false, receive: false });
  // crates
  const crate = (z, col, text) => { const c = group(scene, [4.3, 0, z]); add(c, G.box(1.5, 0.08, 1.4), col, [0, 0.04, 0]); for (const [dx, dz, w, d] of [[0, -0.7, 1.5, 0.08], [0, 0.7, 1.5, 0.08], [-0.75, 0, 0.08, 1.4], [0.75, 0, 0.08, 1.4]]) add(c, G.box(w, 0.6, d), col, [dx, 0.34, dz]); const s = label(text, { bg: "#" + new THREE.Color(col).getHexString(), size: 0.36 }); s.position.set(0, 1.35, 0); c.add(s); return c; };
  crate(-0.85, 0xf2a100, "RIPE"); crate(0.85, 0x3f9b3a, "NOT YET");
  // the "AI brain" screen
  const sc = canvasTex(640, 400);
  add(scene, G.box(5.2, 3.3, 0.16), C.night, [-0.6, 2.9, -2.95]); add(scene, G.plane(4.9, 3.06), new THREE.MeshBasicMaterial({ map: sc.tex }), [-0.6, 2.9, -2.86], { cast: false, receive: false });
  add(scene, G.box(0.3, 1.4, 0.2), C.night, [-0.6, 0.7, -3.0]);

  const colOf = (c) => new THREE.Color(0x4c9a2a).lerp(new THREE.Color(0xffb11b), c);
  const FE = { c: true, s: true, k: false }, Wt = { c: 1, s: 1.7, k: 1 };
  let train = [], test = [], sel = null, running = false, runs = 0, lastAcc = null, farmed = false, marks = [], setG = group(scene), rnd = rng(1), handles = [];
  const ring = add(scene, G.torus(0.42, 0.05), mat(C.violet, { emissive: C.violet, ei: 1 }), [0, 0.04, 0], { rot: [Math.PI / 2, 0, 0], cast: false }); ring.visible = false;

  function mango(d, parent) {
    const r = 0.21 + 0.17 * d.s, m = add(parent, G.sph(r, 24), mat(colOf(d.c).getHex(), { rough: 0.45 }), [0, 0, 0]); m.scale.set(1.12, 0.9, 0.86); m.userData.r = r * 0.9;
    if (d.k) add(m, G.sph(r * 0.3, 10), C.white, [0, r * 0.8, r * 0.35], { cast: false });
    return m;
  }
  const mk = (c, s) => ({ c, s, k: rnd() < 0.5 ? 1 : 0, ripe: c > 0.5, lab: null });
  const pick = (ripe, big, k) => Object.assign(mk(ripe ? 0.6 + rnd() * 0.4 : rnd() * 0.4, big === undefined ? rnd() : big ? 0.68 + rnd() * 0.32 : rnd() * 0.3), k === undefined ? {} : { k: k ? 1 : 0 });
  function tray(list) {
    list.forEach((d) => {
      const i = train.length, x = -3.85 + (i % 8) * 1.0, z = 2.0 + Math.floor(i / 8) * 0.85;
      d.mesh = mango(d, setG); d.mesh.position.set(x, d.mesh.userData.r, z); train.push(d);
      handles.push(stage.pick(d.mesh, { click: () => { if (running) return; sel = d; ring.visible = true; ring.position.set(x, 0.04, z); ui.sfx.click(); panel(); } }));
    });
  }
  function setLabel(d, v, quiet) {
    d.lab = v; if (d.tag) setG.remove(d.tag);
    d.tag = label(v ? "ripe" : "not yet", { bg: v ? "#f2a100" : "#3f9b3a", size: 0.26 }); d.tag.position.set(d.mesh.position.x, 0.95, d.mesh.position.z); setG.add(d.tag);
    if (!quiet) { ui.sfx.snap(); const next = train.find((t) => t.lab === null); if (next) { sel = next; ring.position.set(next.mesh.position.x, 0.04, next.mesh.position.z); } else { sel = null; ring.visible = false; } panel(); draw(); }
  }
  /* k-nearest-neighbour on the chosen features */
  function predict(d) {
    const L = train.filter((t) => t.lab !== null); if (!L.length) return false;
    const ds = L.map((t) => ({ t, d: (FE.c ? Wt.c * (t.c - d.c) ** 2 : 0) + (FE.s ? Wt.s * (t.s - d.s) ** 2 : 0) + (FE.k ? Wt.k * (t.k - d.k) ** 2 : 0) })).sort((a, b) => a.d - b.d).slice(0, 3);
    const yes = ds.filter((x) => x.t.lab).length; return yes * 2 === ds.length ? ds[0].t.lab : yes * 2 > ds.length;
  }
  const accuracy = () => Math.round((test.filter((d) => predict(d) === d.ripe).length / test.length) * 100);
  function draw() {
    const c = sc.cx, X = (v) => 70 + v * 540, Y = (v) => 330 - v * 262;
    c.fillStyle = "#0f2440"; c.fillRect(0, 0, 640, 400);
    const any = train.some((t) => t.lab !== null);
    if (any) for (let i = 0; i < 36; i++) for (let j = 0; j < 18; j++) { const p = predict({ c: (i + 0.5) / 36, s: (j + 0.5) / 18, k: 0 }); c.fillStyle = p ? "rgba(242,161,0,.34)" : "rgba(63,155,58,.34)"; c.fillRect(X(i / 36), Y((j + 1) / 18), 540 / 36 + 1, 270 / 18 + 1); }
    const gr = c.createLinearGradient(70, 0, 610, 0); gr.addColorStop(0, "#4c9a2a"); gr.addColorStop(1, "#ffb11b"); c.fillStyle = gr; c.fillRect(70, 340, 540, 12);
    c.fillStyle = "#f3f7ff"; c.font = "800 28px system-ui,sans-serif"; c.textAlign = "center"; c.fillText("What the AI has learned", 340, 38);
    c.font = "700 21px system-ui,sans-serif"; c.fillStyle = FE.c ? "#f3f7ff" : "#6c7c99"; c.fillText("colour: green → yellow" + (FE.c ? "" : " (ignored)"), 340, 382);
    c.save(); c.translate(30, 195); c.rotate(-Math.PI / 2); c.fillStyle = FE.s ? "#f3f7ff" : "#6c7c99"; c.fillText("size: small → big" + (FE.s ? "" : " (ignored)"), 0, 0); c.restore();
    train.forEach((t) => { if (t.lab === null) return; c.beginPath(); c.arc(X(t.c), Y(t.s), 9, 0, 7); c.fillStyle = t.lab ? "#f2a100" : "#3f9b3a"; c.fill(); c.lineWidth = 2.5; c.strokeStyle = "#fff"; c.stroke(); });
    marks.forEach((m) => { c.font = "800 22px system-ui,sans-serif"; c.fillStyle = m.ok ? "#7dffb0" : "#ff6b5e"; c.fillText(m.ok ? "✓" : "✗", X(m.d.c), Y(m.d.s) + 8); });
    if (!any) { c.fillStyle = "#b8c7e0"; c.font = "700 24px system-ui,sans-serif"; c.fillText("No training data yet. Label some mangoes.", 340, 200); }
    sc.tex.needsUpdate = true;
  }
  function panel() {
    const L = train.filter((t) => t.lab !== null), r = L.filter((t) => t.lab).length, m = ui.mission;
    q("#ai-count").innerHTML = `Training examples: <b>${L.length}</b> of ${train.length} (${r} ripe, ${L.length - r} not yet)`;
    q("#ai-sel").hidden = !sel || m === 2;
    if (sel) q("#ai-sq").innerHTML = `Squeeze test on this mango: <b>${sel.ripe ? "soft, smells sweet" : "hard, smells sour"}</b>. What label will you give the AI?`;
    go.disabled = running || L.length < 4 || r === 0 || r === L.length;
    go.textContent = L.length < 4 ? `Label ${4 - L.length} more to start` : r === 0 || r === L.length ? "The AI needs both kinds" : "Run the belt";
    q("#ai-farm").hidden = !(m === 1 && runs > 0 && !farmed);
  }
  async function run() {
    if (running) return; running = true; runs++; marks = []; draw(); panel(); let ok = 0;
    const piles = [0, 0];
    for (const d of test) {
      const m = mango(d, setG), y = 0.62 + m.userData.r; m.position.set(-5, y, 0);
      await stage.tween(430, (k) => (m.position.x = lerp(-5, 0, k)), true);
      scan.material.opacity = 0.28; ui.sfx.tone(1400, 0.06, "square", 0.04);
      const p = predict(d), good = p === d.ripe; if (good) ok++;
      const tag = label(p ? "RIPE" : "NOT YET", { bg: p ? "#f2a100" : "#3f9b3a", size: 0.34 }); tag.position.set(0, 3.0, 0); setG.add(tag);
      await stage.wait(260); scan.material.opacity = 0;
      await stage.tween(330, (k) => (m.position.x = lerp(0, 3.1, k)), true);
      const z = p ? -0.85 : 0.85, n = piles[p ? 0 : 1]++, tx = 3.95 + (n % 3) * 0.36, tz = z - 0.3 + (Math.floor(n / 3) % 3) * 0.3, ty = 0.3 + Math.floor(n / 9) * 0.3;
      await stage.tween(330, (k) => m.position.set(lerp(3.1, tx, k), lerp(y, ty, k) + Math.sin(k * Math.PI) * 0.8, lerp(0, tz, k)), true);
      const v = label(good ? "✓" : "✗ was " + (d.ripe ? "ripe" : "not ripe"), { bg: good ? "#0e9f7e" : "#e5484d", size: 0.3 }); v.position.set(4.3, 2.0, z); setG.add(v);
      good ? ui.sfx.star(ok % 4) : ui.sfx.buzz(); marks.push({ d, ok: good }); draw();
      ui.hud(`Sorted ${marks.length} of ${test.length} · correct so far: <b>${ok}</b>`);
      stage.wait(600).then(() => { setG.remove(tag); setG.remove(v); });
    }
    running = false; lastAcc = Math.round((ok / test.length) * 100); verdict(); panel();
  }
  function verdict() {
    const a = lastAcc, m = ui.mission;
    ui.hud(`Accuracy on new mangoes: <b>${a}%</b>`);
    if (m === 0) a >= 80 ? ui.win({ stars: a >= 90 ? 3 : 2, note: `Your AI sorted ${a}% of mangoes it had never seen.` }) : ui.oops(`${a}% correct. The AI needs better examples. Label more mangoes, especially ones like those marked ✗ on the screen.`);
    else if (m === 1) {
      if (a >= 80) ui.win({ stars: runs <= 3 ? 3 : 2, note: `From unfair to ${a}% accurate, just by fixing the data.` });
      else if (!farmed) ui.oops(`Only ${a}%! Look at the tray: every ripe mango you were given is BIG and every unripe one is small. The AI learned "big means ripe". That is bias. Ask the farm for more varied mangoes.`);
      else ui.oops(`${a}%. Better data is on the tray now. Make sure the new small-ripe and big-unripe mangoes are labelled, then run again.`);
    } else a >= 90 ? ui.win({ stars: a === 100 ? 3 : 2, note: `${a}% using ${Object.keys(FE).filter((k) => FE[k]).length} feature(s).` }) : ui.oops(`${a}% with these features. Target is 90%. Which things about a mango really tell you it is ripe? Switch off the ones that are just noise.`);
  }

  ui.panel.innerHTML = `
    <p class="lab-read" id="ai-count"></p>
    <div id="ai-sel" hidden><p class="lab-tip" id="ai-sq"></p><div class="lab-row"><button type="button" class="lab-btn ripe" data-l="1">Ripe</button><button type="button" class="lab-btn unripe" data-l="0">Not ripe yet</button></div></div>
    <div id="ai-fe" hidden><span class="lab-cap">The AI looks at…</span><div class="lab-seg multi">${[["c", "Colour"], ["s", "Size"], ["k", "Sticker"]].map(([k, n]) => `<button type="button" data-f="${k}" aria-pressed="true">${n}</button>`).join("")}</div></div>
    <button type="button" class="lab-btn" id="ai-farm" hidden>Ask the farm for more varied mangoes</button>
    <button type="button" class="lab-btn go" id="ai-go">Run the belt</button>
    <p class="lab-tip">Tap a mango on the tray, then give it a label.</p>`;
  const q = (s) => ui.panel.querySelector(s), go = q("#ai-go");
  ui.panel.querySelectorAll("[data-l]").forEach((b) => (b.onclick = () => sel && setLabel(sel, b.dataset.l === "1")));
  ui.panel.querySelectorAll("[data-f]").forEach((b) => (b.onclick = () => { if (running) return; const k = b.dataset.f; if (FE[k] && Object.values(FE).filter(Boolean).length === 1) return ui.say("The AI must look at something!"); FE[k] = !FE[k]; b.setAttribute("aria-pressed", FE[k]); ui.sfx.click(); draw(); }));
  go.onclick = run;
  q("#ai-farm").onclick = () => { if (running) return; farmed = true; rnd = rng(77); tray([pick(true, false), pick(false, true), pick(true, false), pick(false, true), pick(true, false), pick(false, true), pick(true, false), pick(false, true)]); ui.sfx.whoosh(); ui.say("New delivery! Small ripe mangoes and big unripe ones. Label them so the AI sees the full picture."); panel(); };
  function begin(seed, makeTrain, makeTest, fe, pre) {
    scene.remove(setG); setG = group(scene); handles.forEach((h) => (h.on = false)); handles = []; train = []; marks = []; sel = null; ring.visible = false; running = false; runs = 0; farmed = false; lastAcc = null;
    Object.assign(FE, fe); rnd = rng(seed); tray(makeTrain()); test = makeTest();
    if (pre) train.forEach((t) => setLabel(t, t.ripe, true));
    q("#ai-fe").hidden = !pre; ui.panel.querySelectorAll("[data-f]").forEach((b) => b.setAttribute("aria-pressed", FE[b.dataset.f]));
    draw(); panel(); ui.hud("The screen shows the AI's 'brain': orange areas it will call ripe, green areas not ripe.");
  }
  const many = (n, f) => Array.from({ length: n }, f);
  stage.onTick((dt, t) => { bt.tex.offset.x = running ? -t * 0.9 : bt.tex.offset.x; ring.rotation.z = t * 2; });
  stage.dbg = { labelAll: (n) => train.slice(0, n ?? 99).forEach((t) => setLabel(t, t.ripe, true)), acc: accuracy, fe: (o) => { Object.assign(FE, o); draw(); }, run, farm: () => q("#ai-farm").click(), panel: () => { panel(); draw(); }, reseed(seed) { rnd = rng(seed); test = many(10, (_, i) => pick(i % 2 === 0)); return accuracy(); } };

  return {
    missions: [
      { title: "Teach the AI", goal: "The AI knows nothing yet. Label mangoes on the tray so it can learn, then run the belt. It must sort at least 80% of new mangoes correctly.", hint: "Label a good mix: green ones, yellow ones, big and small. More varied examples make a smarter AI.",
        start: () => begin(11, () => many(12, (_, i) => pick(i % 2 === 0)), () => many(10, (_, i) => pick(i % 3 !== 0)), { c: true, s: true, k: false }),
        fact: "AI is not programmed with rules. It learns patterns from examples that people label. Better examples, better AI." },
      { title: "The unfair AI", goal: "This farm sent a strange batch of training mangoes. Label them, run the belt, and find out why the AI gets it so wrong. Then fix it.", hint: "Compare the ripe and unripe mangoes on the tray. What else is different about them besides colour?",
        start: () => begin(23, () => many(8, (_, i) => pick(i % 2 === 0, i % 2 === 0)), () => [pick(true, false), pick(false, true), pick(true, true), pick(true, false), pick(false, true), pick(false, false), pick(true, false), pick(false, true), pick(true, false), pick(false, true)], { c: true, s: true, k: false }),
        fact: "If training data is lopsided, the AI learns the wrong lesson and treats some cases unfairly. This is called bias, and the fix is fairer, more varied data." },
      { title: "Pick the right clues", goal: "These mangoes are already labelled, but the AI is looking at colour, size and the farm's sticker. Choose which features it should use to reach 90% or more.", hint: "Does a sticker make a mango ripe? Does size? Switch off anything that is not a real clue.",
        start: () => begin(31, () => many(16, (_, i) => { const r = i % 2 === 0, odd = i >= 14; return pick(r, odd ? !r : r, odd ? !r : r); }), () => many(10, (_, i) => { const r = i % 2 === 0; return pick(r, i % 3 === 0 ? r : !r, i % 5 === 0 ? r : !r); }), { c: true, s: true, k: true }, true),
        fact: "Choosing what an AI pays attention to is called feature selection. Irrelevant clues confuse a model just as they would confuse you." },
    ],
    dispose() {},
  };
}
