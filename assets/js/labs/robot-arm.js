/* Robot Arm (Inventors, 12-14): joint angles, coordinates and teach-and-repeat automation.
   Three joints and a gripper. Work it by hand, then record poses and let the program run. */
import { THREE, C, G, add, group, mat, room, label, lerp } from "./core.js";

export default function (stage, ui) {
  const { scene } = stage;
  room(scene, { zone: C.coral, sign: "BUILD ZONE" });
  stage.view({ target: [0, 1.3, 0.3], r: 15.5, th: 0.5, ph: 1.02 }, true);
  const root = group(scene, [0, 0, -1.3]);
  const L1 = 2.0, L2 = 1.8, BH = 0.6, D2R = Math.PI / 180, HOMEPOSE = { yaw: 0, sh: 20, el: 60, grip: 0 };

  add(root, G.cyl(0.75, 0.85, 0.3), C.night, [0, 0.15, 0]);
  const yaw = group(root, [0, 0.3, 0]); add(yaw, G.cyl(0.55, 0.6, 0.3), C.night2, [0, 0.15, 0]); add(yaw, G.cyl(0.3, 0.3, 0.6), C.yellow, [0, 0.3, 0], { rot: [Math.PI / 2, 0, 0] });
  const sh = group(yaw, [0, 0.3, 0]); add(sh, G.box(0.38, L1, 0.38), C.coral, [0, L1 / 2, 0]);
  const el = group(sh, [0, L1, 0]); add(el, G.cyl(0.27, 0.27, 0.56), C.yellow, [0, 0, 0], { rot: [Math.PI / 2, 0, 0] }); add(el, G.box(0.28, L2 - 0.2, 0.28), C.violet, [0, (L2 - 0.2) / 2, 0]);
  const hand = group(el, [0, L2 - 0.2, 0]); add(hand, G.box(0.2, 0.14, 0.86), C.night, [0, 0, 0]);
  const fingers = [-1, 1].map((d) => add(hand, G.box(0.16, 0.42, 0.1), C.steel, [0, 0.26, d * 0.34]));
  const dotM = new THREE.MeshBasicMaterial({ color: C.coral, transparent: true, opacity: 0.85 });
  const spot = add(root, G.torus(0.26, 0.04), dotM, [0, 0.02, 0], { rot: [Math.PI / 2, 0, 0], cast: false, receive: false });
  const beam = add(root, G.cyl(0.012, 0.012, 1, 6), dotM, [0, 0, 0], { cast: false, receive: false });

  const P = { ...HOMEPOSE }; let held = null, cubes = [], bins = [], set = group(root), playing = false, prog = [], plays = 0;
  function tip(p = P) { const s = p.sh * D2R, e = p.el * D2R, r = L1 * Math.sin(s) + L2 * Math.sin(s + e), t = p.yaw * D2R; return { x: r * Math.cos(t), y: BH + L1 * Math.cos(s) + L2 * Math.cos(s + e), z: -r * Math.sin(t) }; }
  function apply() {
    yaw.rotation.y = P.yaw * D2R; sh.rotation.z = -P.sh * D2R; el.rotation.z = -P.el * D2R;
    const gap = held ? 0.3 : P.grip ? 0.14 : 0.36; fingers[0].position.z = -gap; fingers[1].position.z = gap;
    const t = tip(); spot.position.set(t.x, 0.02, t.z); beam.position.set(t.x, Math.max(0.02, t.y) / 2, t.z); beam.scale.y = Math.max(0.02, t.y);
    if (held) held.mesh.position.set(t.x, Math.max(0.25, t.y - 0.08), t.z);
    let near = 9; cubes.forEach((c) => { if (c !== held) near = Math.min(near, Math.hypot(c.mesh.position.x - t.x, c.mesh.position.y - t.y, c.mesh.position.z - t.z)); });
    ui.hud(`Gripper at x <b>${t.x.toFixed(1)}</b> y <b>${t.y.toFixed(1)}</b> z <b>${t.z.toFixed(1)}</b>` + (held ? " · holding a cube" : near < 9 ? ` · nearest cube <b>${near.toFixed(1)}</b> away${near < 0.5 ? " ✓ close enough to grab" : ""}` : ""));
    for (const k of ["yaw", "sh", "el"]) { const i = ui.panel.querySelector(`[data-j="${k}"]`); if (i) { i.value = P[k]; i.nextElementSibling.textContent = Math.round(P[k]) + "°"; } }
    const gb = ui.panel.querySelector("#ra-grip"); if (gb) gb.textContent = P.grip ? "Open gripper" : "Close gripper";
  }
  function grip(v, quiet) {
    P.grip = v ? 1 : 0; const t = tip();
    if (v && !held) { const c = cubes.find((c) => Math.hypot(c.mesh.position.x - t.x, c.mesh.position.y - t.y, c.mesh.position.z - t.z) < 0.5); if (c) { held = c; c.bin = false; if (!quiet) ui.sfx.snap(); } else if (!quiet) ui.sfx.click(); }
    else if (!v && held) {
      const c = held; held = null; const b = bins.find((b) => Math.abs(b.x - t.x) < 0.5 && Math.abs(b.z - t.z) < 0.5);
      const x = t.x, z = t.z, y0 = c.mesh.position.y, y1 = b ? 0.31 : 0.25; c.bin = b ? b.id : false;
      stage.tween(220, (k) => c.mesh.position.set(x, lerp(y0, y1, k), z), true).then(() => { ui.sfx.pop(); if (!playing) judge(false); });
    }
    apply();
  }
  function layout(cs, bs) {
    root.remove(set); set = group(root); held = null; cubes = []; bins = [];
    bs.forEach(([id, col, x, z]) => { const b = group(set, [x, 0, z]); add(b, G.box(1.3, 0.06, 1.3), col, [0, 0.03, 0]); for (const [dx, dz, w, d] of [[0, -0.62, 1.3, 0.06], [0, 0.62, 1.3, 0.06], [-0.62, 0, 0.06, 1.3], [0.62, 0, 0.06, 1.3]]) add(b, G.box(w, 0.36, d), mat(col, { opacity: 0.75 }), [dx, 0.2, dz]); bins.push({ id, x, z }); });
    cs.forEach(([id, col, x, z]) => { const m = add(set, G.box(0.5, 0.5, 0.5), mat(col, { rough: 0.4 }), [x, 0.25, z]); cubes.push({ id, mesh: m, home: [x, z], bin: false }); });
  }
  function resetCubes() { held = null; cubes.forEach((c) => { c.mesh.position.set(c.home[0], 0.25, c.home[1]); c.bin = false; }); }
  const allIn = () => cubes.every((c) => c.bin === c.id);
  function judge(fromProgram) {
    const m = ui.mission; if (!allIn()) { if (fromProgram) ui.oops(cubes.some((c) => c.bin && c.bin !== c.id) ? "A cube ended up in the wrong bin. Step through your poses and find where it goes wrong." : "The program finished but a cube is not in its bin yet. Add or fix a pose and play again."); return; }
    if (m === 0) { ui.sfx.ding(); ui.win(); }
    else if (fromProgram) { ui.sfx.ding(); ui.win(m === 1 ? { stars: plays <= 2 ? 3 : plays <= 4 ? 2 : 1, note: `Your ${prog.length}-pose program did the job with no hands.` } : { stars: prog.length <= 6 ? 3 : prog.length <= 9 ? 2 : 1, note: `${prog.length} poses. ${prog.length <= 6 ? "A lean, efficient program." : "Six poses or fewer earns three stars."}` }); }
    else ui.say("Nicely done by hand. Now teach Bolt's arm to do it alone: reset, save each pose, then press Play program.");
  }
  async function play() {
    if (playing || !prog.length) return; playing = true; plays++; lock(true); resetCubes(); Object.assign(P, HOMEPOSE); apply(); ui.sfx.whoosh();
    for (let i = 0; i < prog.length && playing; i++) {
      const a = { ...P }, b = prog[i]; chips(i);
      await stage.tween(750, (k) => { for (const j of ["yaw", "sh", "el"]) P[j] = lerp(a[j], b[j], k); apply(); });
      grip(b.grip, false); await stage.wait(320);
    }
    chips(-1); if (playing) { playing = false; lock(false); judge(true); }
  }
  function chips(now) { const el = ui.panel.querySelector("#ra-prog"); el.innerHTML = prog.length ? prog.map((p, i) => `<span class="${i === now ? "now" : ""}">${i + 1}${p.grip ? " ✊" : " ✋"}</span>`).join("") : "<em>No poses saved yet</em>"; }

  ui.panel.innerHTML = `
    ${[["yaw", "Base turn", -150, 150], ["sh", "Shoulder", 0, 115], ["el", "Elbow", 0, 150]].map(([k, n, a, b]) => `<div class="lab-row ra-j"><span class="lab-cap">${n}</span><button type="button" data-n="${k}" data-d="-2" aria-label="${n} minus">−</button><input type="range" min="${a}" max="${b}" step="1" data-j="${k}" aria-label="${n} angle"><output></output><button type="button" data-n="${k}" data-d="2" aria-label="${n} plus">+</button></div>`).join("")}
    <button type="button" class="lab-btn go" id="ra-grip">Close gripper</button>
    <div id="ra-teach" hidden>
      <span class="lab-cap">Program (✊ closed, ✋ open)</span><div class="lr-prog" id="ra-prog"></div>
      <div class="lab-row"><button type="button" class="lab-btn" id="ra-save">Save this pose</button><button type="button" class="lab-btn" id="ra-undo">Undo last</button></div>
      <div class="lab-row"><button type="button" class="lab-btn go" id="ra-play">▶ Play program</button><button type="button" class="lab-btn" id="ra-reset">Reset cubes</button></div>
    </div>`;
  const q = (s) => ui.panel.querySelector(s), ctl = [...ui.panel.querySelectorAll("input,button")];
  const lock = (v) => ctl.forEach((c) => (c.disabled = v));
  ui.panel.querySelectorAll("[data-j]").forEach((i) => (i.oninput = () => { P[i.dataset.j] = +i.value; apply(); }));
  ui.panel.querySelectorAll("[data-n]").forEach((b) => (b.onclick = () => { const i = q(`[data-j="${b.dataset.n}"]`); P[b.dataset.n] = Math.min(+i.max, Math.max(+i.min, P[b.dataset.n] + +b.dataset.d)); apply(); }));
  q("#ra-grip").onclick = () => grip(!P.grip);
  q("#ra-save").onclick = () => { if (prog.length >= 14) return ui.say("That is a long program! Try to do it in fewer poses."); prog.push({ ...P }); chips(-1); ui.sfx.snap(); };
  q("#ra-undo").onclick = () => { prog.pop(); chips(-1); ui.sfx.pop(); };
  q("#ra-reset").onclick = () => { resetCubes(); Object.assign(P, HOMEPOSE); apply(); };
  q("#ra-play").onclick = () => { if (!prog.length) return ui.say("Save at least one pose first. Move the arm, then press Save this pose."); play(); };
  function begin(cs, bs, teach) { playing = false; lock(false); prog = []; plays = 0; layout(cs, bs); Object.assign(P, HOMEPOSE); q("#ra-teach").hidden = !teach; chips(-1); apply(); }
  apply();
  stage.dbg = { set: (p) => { Object.assign(P, p); apply(); }, grip, save: () => q("#ra-save").click(), play, tip, ik(x, y, z) { const r = Math.hypot(x, z), yw = Math.atan2(-z, x) / D2R, dy = y - BH, d = Math.min(L1 + L2 - 0.001, Math.hypot(r, dy)), e = Math.PI - Math.acos((L1 * L1 + L2 * L2 - d * d) / (2 * L1 * L2)), s = Math.atan2(r, dy) - Math.atan2(L2 * Math.sin(e), L1 + L2 * Math.cos(e)); return { yaw: yw, sh: s / D2R, el: e / D2R }; } };

  const RED = 0xe5484d, BLU = C.blue, YEL = C.yellow, GRN = 0x2fb344;
  return {
    missions: [
      { title: "Pick and place", par: 100, goal: "Drive the arm by hand: grab the red cube and drop it in the red bin.", hint: "Turn the base until the orange ring on the table sits under the cube. Then bend shoulder and elbow to lower the gripper, and close it.",
        start: () => begin([["r", RED, -2.0, 1.7]], [["r", RED, 2.3, 1.4]], false),
        fact: "A robot arm reaches any point by combining a few simple rotations. Working out the gripper's position from the joint angles is called forward kinematics." },
      { title: "Teach and repeat", goal: "Factories teach robots by example. Save a pose at each key moment, then press Play: the arm must move the blue cube into the blue bin by itself.", hint: "Pose 1: gripper closed on the cube. Pose 2: gripper open over the bin. Each pose remembers the angles and whether the gripper is open or closed.",
        start: () => begin([["b", BLU, 0.3, 2.6]], [["b", BLU, -2.6, 0.7]], true),
        fact: "This is automation: record a task once, repeat it perfectly forever. Car factories program welding robots in exactly this way." },
      { title: "Sorting line", goal: "Write one program that sorts both cubes into their matching bins. Fewer poses means a faster production line.", hint: "Four poses are enough: grab yellow, release over yellow, grab green, release over green.",
        start: () => begin([["y", YEL, -1.8, 2.0], ["g", GRN, 1.9, 1.9]], [["y", YEL, 2.6, -0.3], ["g", GRN, -2.7, -0.2]], true),
        fact: "Engineers optimise: the same job in fewer steps saves time and energy across millions of repeats." },
    ],
    dispose() {},
  };
}
