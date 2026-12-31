/* Shadow Theatre (Sparks, 6-8): light travels in straight lines.
   Drag the torch; real shadow-mapped light makes the puppet's shadow grow, shrink and move. */
import { THREE, C, G, V3, add, group, mat, room, canvasTex, clamp } from "./core.js";

export default function (stage, ui) {
  const { scene } = stage;
  room(scene, { zone: C.teal, sign: "DISCOVER ZONE", top: 0x394b6b });
  stage.sun.intensity = 0.35; stage.sun.castShadow = false; stage.hemi.intensity = 0.55;
  scene.background.set(0x0a1730); scene.fog.color.set(0x0a1730);
  stage.view({ target: [0.4, 1.7, 0], r: 16, th: -0.62, ph: 1.2 }, true);

  const SX = 4.2, PX = 0.6, PB = 0.9, PT = 2.1, SH = 4.4, SW = 5.6;
  // screen
  add(scene, G.box(0.12, SH, SW), mat(0xfffdf5, { rough: 1 }), [SX + 0.06, SH / 2, 0], { cast: false });
  add(scene, G.box(0.2, SH + 0.3, 0.16), C.woodDark, [SX + 0.06, SH / 2, SW / 2 + 0.08]); add(scene, G.box(0.2, SH + 0.3, 0.16), C.woodDark, [SX + 0.06, SH / 2, -SW / 2 - 0.08]);
  add(scene, G.box(0.2, 0.16, SW + 0.32), C.woodDark, [SX + 0.06, SH + 0.08, 0]);
  const ov = canvasTex(512, 512);
  const ovm = add(scene, G.plane(SW, SH), new THREE.MeshBasicMaterial({ map: ov.tex, transparent: true }), [SX - 0.02, SH / 2, 0], { rot: [0, -Math.PI / 2, 0], cast: false, receive: false });
  ovm.renderOrder = 2;
  const Y = (y) => 512 - (y / SH) * 512;
  function target(kind) {
    const c = ov.cx; c.clearRect(0, 0, 512, 512); c.lineWidth = 7; c.setLineDash([18, 12]); c.font = "800 30px system-ui,sans-serif"; c.textAlign = "center";
    if (kind === 0) { c.strokeStyle = "#ff5a36"; c.beginPath(); c.moveTo(20, Y(3.6)); c.lineTo(492, Y(3.6)); c.stroke(); c.fillStyle = "#ff5a36"; c.fillText("★ giant line ★", 256, Y(3.6) - 14); }
    if (kind === 1) { c.strokeStyle = "#0e9f7e"; c.strokeRect(110, Y(2.85), 292, Y(0.25) - Y(2.85)); c.fillStyle = "#0e9f7e"; c.fillText("fit inside the frame", 256, Y(2.85) - 14); }
    if (kind === 2) { c.setLineDash([]); c.fillStyle = "#2f6fe0"; c.beginPath(); c.moveTo(0, 512); c.lineTo(0, Y(0.7)); c.quadraticCurveTo(256, Y(1.75), 512, Y(0.7)); c.lineTo(512, 512); c.fill(); c.fillStyle = "#fff"; c.fillText("jump over the hill", 256, Y(0.35)); }
    ov.tex.needsUpdate = true;
  }

  // puppets: flat cut-outs on a stick
  const flat = (r) => { const g = G.cyl(r, r, 0.05, 40); g.rotateZ(Math.PI / 2); return g; };
  const pm = mat(0x26324a, { rough: 0.9 });
  const pup = group(scene, [PX, 0, 0]);
  add(pup, G.cyl(0.035, 0.035, PB + 0.1), C.woodDark, [0, (PB + 0.1) / 2, 0]);
  add(pup, G.cyl(0.3, 0.36, 0.08), C.woodDark, [0, 0.04, 0]);
  const shapes = {
    Rabbit() { const g = new THREE.Group(); add(g, flat(0.36), pm, [0, PB + 0.36, 0]); add(g, flat(0.25), pm, [0, PB + 0.8, 0.1]); const e = G.box(0.05, 0.5, 0.13); add(g, e, pm, [0, PT - 0.25, 0.02], { rot: [0.12, 0, 0] }); add(g, e, pm, [0, PT - 0.27, 0.22], { rot: [-0.2, 0, 0] }); add(g, flat(0.1), pm, [0, PB + 0.2, -0.38]); return g; },
    Star() { const s = new THREE.Shape(); for (let i = 0; i < 10; i++) { const a = (i / 10) * Math.PI * 2 + Math.PI / 2, r = i % 2 ? 0.27 : 0.62; s[i ? "lineTo" : "moveTo"](Math.cos(a) * r, Math.sin(a) * r); } const geo = new THREE.ExtrudeGeometry(s, { depth: 0.05, bevelEnabled: false }); geo.rotateY(Math.PI / 2); const g = new THREE.Group(); add(g, geo, pm, [0, PB + 0.56, 0]); return g; },
    Rocket() { const g = new THREE.Group(); add(g, G.box(0.05, 0.75, 0.42), pm, [0, PB + 0.42, 0]); add(g, flat(0.21), pm, [0, PB + 0.8, 0]); add(g, G.box(0.05, 0.3, 0.02), pm, [0, PT - 0.14, 0]); add(g, G.box(0.05, 0.3, 0.3), pm, [0, PB + 0.14, -0.3], { rot: [0.6, 0, 0] }); add(g, G.box(0.05, 0.3, 0.3), pm, [0, PB + 0.14, 0.3], { rot: [-0.6, 0, 0] }); return g; },
  };
  let cut = null;
  function setPuppet(n) { if (cut) pup.remove(cut); cut = shapes[n](); pup.add(cut); }

  // torch with a real spotlight
  const torch = group(scene), L = { x: -3.8, y: 1.5 };
  add(torch, G.cyl(0.2, 0.2, 0.9), C.coral, [-0.3, 0, 0], { rot: [0, 0, Math.PI / 2], cast: false });
  add(torch, G.cyl(0.34, 0.22, 0.34), C.yellow, [0.26, 0, 0], { rot: [0, 0, -Math.PI / 2], cast: false });
  add(torch, G.sph(0.2), new THREE.MeshBasicMaterial({ color: 0xfff6c9 }), [0.4, 0, 0], { cast: false, receive: false });
  const grab = add(torch, G.sph(0.75), new THREE.MeshBasicMaterial({ transparent: true, opacity: 0, depthWrite: false }), [0, 0, 0], { cast: false, receive: false });
  const stand = add(scene, G.cyl(0.05, 0.05, 1), 0x8fa0bd, [0, 0, 0], { cast: false });
  const spot = new THREE.SpotLight(0xfff0c2, 260, 30, 0.62, 0.35, 1.6);
  spot.castShadow = true; spot.shadow.mapSize.set(2048, 2048); spot.shadow.bias = -0.0005; spot.shadow.camera.near = 0.2; spot.shadow.camera.far = 14;
  scene.add(spot, spot.target); spot.target.position.set(PX, (PB + PT) / 2, 0);
  const beam = add(scene, G.cone(1, 1, 32), new THREE.MeshBasicMaterial({ color: 0xfff0b0, transparent: true, opacity: 0.07, depthWrite: false, side: THREE.DoubleSide }), [0, 0, 0], { cast: false, receive: false });
  const dir = new V3(), upv = new V3(0, -1, 0);
  let m = { top: 0, bot: 0, s: 1 };
  function update() {
    torch.position.set(L.x, L.y, 0); torch.rotation.z = Math.atan2((PB + PT) / 2 - L.y, PX - L.x);
    stand.position.set(L.x - 0.3, L.y / 2, 0); stand.scale.y = Math.max(0.05, L.y);
    spot.position.set(L.x + 0.3, L.y, 0);
    const s = (SX - L.x) / (PX - L.x); m = { s, top: L.y + (PT - L.y) * s, bot: L.y + (PB - L.y) * s };
    // faint light cone so children can see the straight rays
    const len = SX - L.x; dir.set(len, (m.top + m.bot) / 2 - L.y, 0); const dl = dir.length();
    beam.scale.set(((m.top - m.bot) / 2) * 1.05, dl, ((m.top - m.bot) / 2) * 1.05); beam.position.set(L.x + dir.x / 2, L.y + dir.y / 2, 0);
    beam.quaternion.setFromUnitVectors(upv, dir.normalize());
    ui.hud(`Shadow is <b>${m.s.toFixed(1)}×</b> the puppet · torch ${(PX - L.x).toFixed(1)} steps away`);
    if (sx) { sx.value = L.x; sy.value = L.y; }
  }
  stage.pick(grab, { drag(api) { const p = api.onPlane([0, 0, 1], [0, 0, 0]); if (!p) return; L.x = clamp(p.x, -4.3, -0.4); L.y = clamp(p.y, 0.2, 3.4); update(); } });

  ui.panel.innerHTML = `
    <div class="lab-row"><label>Torch: near ↔ far<input type="range" id="st-x" min="-4.3" max="-0.4" step="0.02"></label></div>
    <div class="lab-row"><label>Torch: down ↕ up<input type="range" id="st-y" min="0.2" max="3.4" step="0.02"></label></div>
    <div class="lab-row"><span class="lab-cap">Puppet</span><div class="lab-seg" id="st-p">${Object.keys(shapes).map((n, i) => `<button type="button" data-p="${n}" aria-pressed="${!i}">${n}</button>`).join("")}</div></div>
    <p class="lab-tip">You can also grab the torch in the 3D scene and drag it.</p>`;
  const sx = ui.panel.querySelector("#st-x"), sy = ui.panel.querySelector("#st-y");
  sx.oninput = () => { L.x = +sx.value; update(); }; sy.oninput = () => { L.y = +sy.value; update(); };
  ui.panel.querySelectorAll("#st-p button").forEach((b) => (b.onclick = () => { ui.panel.querySelectorAll("#st-p button").forEach((x) => x.setAttribute("aria-pressed", x === b)); setPuppet(b.dataset.p); ui.sfx.pop(); }));
  setPuppet("Rabbit");

  const tests = [
    () => m.top >= 3.6 && m.top <= SH + 0.05,
    () => m.top <= 2.85 && m.bot >= 0.25,
    () => m.bot >= 1.3 && m.top <= SH + 0.05,
  ];
  let hold = 0, live = false, cur = 0;
  stage.onTick((dt) => {
    if (!live) return;
    if (tests[cur]()) { hold += dt; if (hold > 0.9) { live = false; ui.win(); } } else hold = 0;
  });
  function begin(i, x, y) { cur = i; L.x = x; L.y = y; hold = 0; live = true; target(i); update(); }
  update();

  return {
    missions: [
      { title: "Giant shadow", par: 30, goal: "Make the rabbit's shadow so tall that its ears touch the orange giant line.", hint: "Slide the torch closer to the puppet. A near torch makes a big shadow.", start: () => begin(0, -3.8, 1.5),
        fact: "Light travels in straight lines. When the torch is close, the puppet blocks more of the light, so the shadow grows." },
      { title: "Tiny shadow", par: 30, goal: "Now shrink the shadow so the whole puppet fits inside the green frame.", hint: "Pull the torch far away from the puppet.", start: () => begin(1, -0.9, 1.5),
        fact: "Far torch, small shadow. The rays that pass the puppet's edges spread out less before they reach the screen." },
      { title: "Jump the hill", par: 45, goal: "Make the shadow jump right over the blue hill. No part may hide behind it.", hint: "Shadows go the opposite way from the light. Put the torch low on the bench, then try near and far.", start: () => begin(2, -3.2, 2.4),
        fact: "A shadow always falls on the side away from the light. Move the light down and the shadow moves up." },
    ],
    dispose() {},
  };
}
