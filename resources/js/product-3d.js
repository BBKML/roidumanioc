// Sachet du Placali du Roi en 3D (bandeau de /placali, [data-product-3d]).
//
// Chargé à la demande par vitrine.js (import dynamique) : three.js n'est jamais téléchargé
// sur les autres pages. Le modèle (public/models/placali-du-roi.glb) est construit par
// script dans Blender (resources/3d/placali/). Le visiteur fait tourner le sachet du doigt
// ou à la souris (avec un peu d'élan), ou avec les flèches gauche/droite quand il a le
// focus ; sinon il tourne lentement tout seul en flottant. Sous prefers-reduced-motion :
// aucune rotation automatique, aucun flottement, aucun élan — seulement le geste du visiteur.
//
// La caméra reprend exactement celle du rendu Blender qui sert d'affiche (objectif 95 mm,
// même position, même angle de départ -22°) : quand le modèle remplace l'affiche, le
// sachet ne « saute » pas.
import {
  WebGLRenderer, Scene, PerspectiveCamera, Group, PMREMGenerator, DirectionalLight,
  SRGBColorSpace, NeutralToneMapping, MathUtils,
} from 'three';
import { GLTFLoader } from 'three/addons/loaders/GLTFLoader.js';
import { RoomEnvironment } from 'three/addons/environments/RoomEnvironment.js';

const START_YAW = MathUtils.degToRad(-22);
const AUTO_SPEED = (Math.PI * 2) / 16;       // un tour en 16 s
const IDLE_BEFORE_AUTO = 2500;               // ms sans geste avant de reprendre la rotation
const FLOAT_HEIGHT = 0.007;                  // m (le sachet mesure 31 cm)
const FLOAT_PERIOD = 3.4;                    // s
const ZOOM = 1.15;                           // même recadrage que l'affiche (placali-du-roi.webp)

export function mount(el) {
  const reduce = !!(window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches);
  const stage = el.closest('.pv-stage');

  const renderer = new WebGLRenderer({ antialias: true, alpha: true, powerPreference: 'low-power' });
  renderer.setPixelRatio(Math.min(window.devicePixelRatio || 1, 2));
  renderer.outputColorSpace = SRGBColorSpace;
  renderer.toneMapping = NeutralToneMapping;
  renderer.toneMappingExposure = 1.0;
  renderer.domElement.className = 'pv-3d-canvas';
  renderer.domElement.setAttribute('aria-hidden', 'true');

  const scene = new Scene();
  const pmrem = new PMREMGenerator(renderer);
  const room = new RoomEnvironment();
  scene.environment = pmrem.fromScene(room, 0.04).texture;
  scene.environmentIntensity = 0.45;
  room.dispose();
  pmrem.dispose();

  const key = new DirectionalLight(0xffffff, 2.3);
  key.position.set(-1.0, 0.9, 0.75);
  const rim = new DirectionalLight(0xffd79e, 1.5);   // liseré doré, comme le rendu Blender
  rim.position.set(0.85, 0.6, -0.7);
  const fill = new DirectionalLight(0xffffff, 0.35);
  fill.position.set(0.9, 0.2, 0.6);
  scene.add(key, rim, fill);

  // Caméra du rendu Blender : 95 mm sur un capteur de 36 mm (le plus grand côté de
  // l'image, ici la hauteur) → champ vertical de 21,45°, resserré de ZOOM (l'affiche est
  // recadrée d'autant autour de son centre).
  const camera = new PerspectiveCamera(2 * MathUtils.radToDeg(Math.atan(18 / 95 / ZOOM)), 0.8, 0.05, 10);
  camera.position.set(0, 0.32, 1.18);
  camera.lookAt(0, 0.152, 0);

  const pivot = new Group();       // tourne autour de l'axe vertical, comme dans Blender
  pivot.rotation.y = START_YAW;
  scene.add(pivot);

  let yaw = START_YAW, velocity = 0, lastInput = -Infinity;
  let visible = true, frame = 0, last = 0, t = 0, dirty = true, disposed = false, ready = false;

  const resize = () => {
    const w = el.clientWidth, h = el.clientHeight;
    if (!w || !h) return;
    renderer.setSize(w, h, false);
    camera.aspect = w / h;
    camera.updateProjectionMatrix();
    dirty = true;
  };
  const ro = 'ResizeObserver' in window ? new ResizeObserver(resize) : null;
  if (ro) ro.observe(el);
  const io = 'IntersectionObserver' in window
    ? new IntersectionObserver((entries) => { visible = entries[0].isIntersecting; wake(); })
    : null;
  if (io) io.observe(el);

  // ---- Gestes : glisser (doigt/souris) et clavier ----
  let dragging = false, lastX = 0, lastMove = 0;
  const onDown = (e) => {
    if (!ready || !el.classList.contains('is-active') || (e.button !== undefined && e.button !== 0)) return;
    dragging = true;
    lastX = e.clientX;
    lastMove = performance.now();
    velocity = 0;
    el.setPointerCapture?.(e.pointerId);
    el.classList.add('is-dragging');
    e.stopPropagation();          // la visionneuse ne change pas de vue pendant qu'on tourne le sachet
  };
  const onMove = (e) => {
    if (!dragging) return;
    const now = performance.now();
    const dx = e.clientX - lastX;
    const delta = (dx / Math.max(el.clientWidth, 1)) * Math.PI * 1.6;
    yaw += delta;
    velocity = reduce ? 0 : delta / Math.max((now - lastMove) / 1000, 1 / 120);
    lastX = e.clientX;
    lastMove = now;
    lastInput = now;
    dirty = true;
    wake();
  };
  const onUp = (e) => {
    if (!dragging) return;
    dragging = false;
    el.classList.remove('is-dragging');
    if (performance.now() - lastMove > 80) velocity = 0;   // relâché sans élan
    lastInput = performance.now();
    e.stopPropagation();
    wake();
  };
  const onKey = (e) => {
    if (!ready || !el.classList.contains('is-active') || (e.key !== 'ArrowLeft' && e.key !== 'ArrowRight')) return;
    e.preventDefault();
    e.stopPropagation();          // ne passe pas à la vue suivante : on tourne le sachet
    yaw += (e.key === 'ArrowLeft' ? -1 : 1) * MathUtils.degToRad(30);
    velocity = 0;
    lastInput = performance.now();
    dirty = true;
    wake();
  };
  el.addEventListener('pointerdown', onDown);
  el.addEventListener('pointermove', onMove);
  el.addEventListener('pointerup', onUp);
  el.addEventListener('pointercancel', onUp);
  el.addEventListener('keydown', onKey);
  const onVisibility = () => wake();
  document.addEventListener('visibilitychange', onVisibility);

  // ---- Boucle d'affichage : ne tourne que si la vue 3D est affichée et visible ----
  const shouldRun = () => !disposed && visible && !document.hidden
    && (el.classList.contains('is-active') || el.classList.contains('is-leaving'));
  const animating = () => !reduce || dragging;

  function wake() {
    if (!frame && shouldRun()) { last = performance.now(); frame = requestAnimationFrame(tick); }
  }
  // Atteignable au clavier seulement une fois le modèle affiché (avant, c'est une image fixe)
  // et seulement quand c'est la vue visible (sinon elle est masquée par la visionneuse).
  const syncFocusable = () => {
    if (ready) el.tabIndex = el.classList.contains('is-active') ? 0 : -1;
  };
  const mo = new MutationObserver(() => { syncFocusable(); wake(); });   // la visionneuse change la vue active
  mo.observe(el, { attributes: true, attributeFilter: ['class'] });

  function tick(now) {
    frame = 0;
    if (!el.isConnected) { dispose(); return; }
    if (!shouldRun()) return;
    const dt = Math.min((now - last) / 1000, 0.05);
    last = now;
    t += dt;

    if (!dragging && !reduce) {
      if (Math.abs(velocity) > 0.01) {
        yaw += velocity * dt;
        velocity *= Math.exp(-dt * 3.2);           // l'élan s'amortit
      } else {
        velocity = 0;
        // reprise douce de la rotation automatique après quelques secondes sans geste
        const idle = (now - lastInput - IDLE_BEFORE_AUTO) / 1500;
        yaw += AUTO_SPEED * dt * MathUtils.clamp(idle, 0, 1);
      }
      dirty = true;
    }
    pivot.rotation.y = yaw;

    if (!reduce) {
      const lift = (Math.sin((t / FLOAT_PERIOD) * Math.PI * 2 - Math.PI / 2) + 1) / 2;
      pivot.position.y = lift * FLOAT_HEIGHT;
      pivot.rotation.z = Math.sin((t / FLOAT_PERIOD) * Math.PI) * 0.012;
      if (stage) stage.style.setProperty('--pv-lift', lift.toFixed(3));
      dirty = true;
    }

    if (dirty) { renderer.render(scene, camera); dirty = false; }
    if (animating() || Math.abs(velocity) > 0) frame = requestAnimationFrame(tick);
  }

  function dispose() {
    if (disposed) return;
    disposed = true;
    if (frame) cancelAnimationFrame(frame);
    ro?.disconnect();
    io?.disconnect();
    mo.disconnect();
    document.removeEventListener('visibilitychange', onVisibility);
    el.removeEventListener('pointerdown', onDown);
    el.removeEventListener('pointermove', onMove);
    el.removeEventListener('pointerup', onUp);
    el.removeEventListener('pointercancel', onUp);
    el.removeEventListener('keydown', onKey);
    el.removeAttribute('tabindex');
    scene.traverse((o) => {
      o.geometry?.dispose?.();
      (Array.isArray(o.material) ? o.material : [o.material]).forEach((m) => {
        if (!m) return;
        Object.values(m).forEach((v) => v && v.isTexture && v.dispose());
        m.dispose();
      });
    });
    scene.environment?.dispose();
    renderer.dispose();
    renderer.forceContextLoss();
  }

  return new GLTFLoader().loadAsync(el.dataset.model).then((gltf) => {
    if (disposed || !el.isConnected) { dispose(); throw new Error('detached'); }
    pivot.add(gltf.scene);
    el.appendChild(renderer.domElement);
    resize();
    renderer.render(scene, camera);
    ready = true;
    syncFocusable();
    wake();
    return { dispose };
  }, (err) => { dispose(); throw err; });
}
