<template>
  <div
    v-show="enabled && !prefersReducedMotion"
    ref="containerRef"
    class="pixi-particles-host"
    aria-hidden="true"
  ></div>
</template>

<script setup>
import { ref, watch, onMounted, onUnmounted } from 'vue';

const props = defineProps({
  theme: { type: String, default: 'grimoire' },
  season: { type: String, default: 'printemps' },
  enabled: { type: Boolean, default: true },
});

const containerRef = ref(null);
const prefersReducedMotion = ref(false);

let pixiModule = null;
let app = null;
let stageLayer = null;
let sprites = [];
let textures = {};
let isDestroyed = false;

function buildTextures(PIXI, renderer) {
  const created = {};

  // 1. Flocon cristallin à 6 branches
  const snowG = new PIXI.Graphics();
  for (let i = 0; i < 6; i++) {
    const a = (i * Math.PI) / 3;
    const x2 = Math.cos(a) * 14;
    const y2 = Math.sin(a) * 14;
    snowG.moveTo(0, 0).lineTo(x2, y2).stroke({ width: 1.8, color: 0xffffff, alpha: 0.95 });
    const bx = Math.cos(a) * 8;
    const by = Math.sin(a) * 8;
    snowG
      .moveTo(bx, by)
      .lineTo(bx + Math.cos(a + 0.6) * 4.5, by + Math.sin(a + 0.6) * 4.5)
      .moveTo(bx, by)
      .lineTo(bx + Math.cos(a - 0.6) * 4.5, by + Math.sin(a - 0.6) * 4.5)
      .stroke({ width: 1.3, color: 0xffffff, alpha: 0.85 });
  }
  snowG.circle(0, 0, 2.2).fill({ color: 0xffffff, alpha: 1 });
  created.snowflake = renderer.generateTexture(snowG);
  snowG.destroy();

  // 2. Pétale de fleur échancré
  const petalG = new PIXI.Graphics();
  petalG
    .moveTo(0, -11)
    .bezierCurveTo(9, -8, 10, 4, 0, 11)
    .bezierCurveTo(-10, 4, -9, -8, 0, -11)
    .fill({ color: 0xffffff, alpha: 0.95 });
  created.petal = renderer.generateTexture(petalG);
  petalG.destroy();

  // 3. Feuille d'automne lobée
  const leafG = new PIXI.Graphics();
  leafG
    .moveTo(0, -13)
    .lineTo(4, -5)
    .lineTo(11, -7)
    .lineTo(7, 1)
    .lineTo(10, 7)
    .lineTo(2, 6)
    .lineTo(0, 13)
    .lineTo(-2, 6)
    .lineTo(-10, 7)
    .lineTo(-7, 1)
    .lineTo(-11, -7)
    .lineTo(-4, -5)
    .closePath()
    .fill({ color: 0xffffff, alpha: 0.95 });
  created.leaf = renderer.generateTexture(leafG);
  leafG.destroy();

  // 4. Étoile/étincelle magique à 4 branches (Grimoire / Dark Academia)
  const starG = new PIXI.Graphics();
  starG.circle(0, 0, 11).fill({ color: 0xffffff, alpha: 0.18 });
  starG
    .moveTo(0, -11)
    .quadraticCurveTo(2, -2, 11, 0)
    .quadraticCurveTo(2, 2, 0, 11)
    .quadraticCurveTo(-2, 2, -11, 0)
    .quadraticCurveTo(-2, -2, 0, -11)
    .closePath()
    .fill({ color: 0xffffff, alpha: 0.98 });
  created.sparkle = renderer.generateTexture(starG);
  starG.destroy();

  // 5. Luciole lumineuse douce (Été / Nature)
  const fireflyG = new PIXI.Graphics();
  fireflyG.circle(0, 0, 12).fill({ color: 0xffffff, alpha: 0.14 });
  fireflyG.circle(0, 0, 7).fill({ color: 0xffffff, alpha: 0.35 });
  fireflyG.circle(0, 0, 3.2).fill({ color: 0xffffff, alpha: 1 });
  created.firefly = renderer.generateTexture(fireflyG);
  fireflyG.destroy();

  // 6. Cœur délicat (Romantique)
  const heartG = new PIXI.Graphics();
  heartG
    .moveTo(0, 9)
    .bezierCurveTo(-12, 1, -11, -9, -4, -9)
    .bezierCurveTo(-1, -9, 0, -6, 0, -4)
    .bezierCurveTo(0, -6, 1, -9, 4, -9)
    .bezierCurveTo(11, -9, 12, 1, 0, 9)
    .fill({ color: 0xffffff, alpha: 0.92 });
  created.heart = renderer.generateTexture(heartG);
  heartG.destroy();

  // 7. Fleur à 5 pétales (Florale / Cottagecore)
  const flowerG = new PIXI.Graphics();
  for (let i = 0; i < 5; i++) {
    const a = (i * Math.PI * 2) / 5;
    flowerG.circle(Math.cos(a) * 5.5, Math.sin(a) * 5.5, 4.2).fill({ color: 0xffffff, alpha: 0.9 });
  }
  flowerG.circle(0, 0, 2.8).fill({ color: 0xfef08a, alpha: 1 });
  created.flower = renderer.generateTexture(flowerG);
  flowerG.destroy();

  // 8. Losange géométrique (Moderne)
  const geoG = new PIXI.Graphics();
  geoG
    .moveTo(0, -9)
    .lineTo(9, 0)
    .lineTo(0, 9)
    .lineTo(-9, 0)
    .closePath()
    .stroke({ width: 1.8, color: 0xffffff, alpha: 0.9 });
  created.diamond = renderer.generateTexture(geoG);
  geoG.destroy();

  // 9. Petite empreinte (Animaux)
  const pawG = new PIXI.Graphics();
  pawG.circle(0, 3, 5).fill({ color: 0xffffff, alpha: 0.88 });
  pawG.circle(-5.5, -3.5, 2.3).fill({ color: 0xffffff, alpha: 0.88 });
  pawG.circle(-2, -6.5, 2.3).fill({ color: 0xffffff, alpha: 0.88 });
  pawG.circle(2, -6.5, 2.3).fill({ color: 0xffffff, alpha: 0.88 });
  pawG.circle(5.5, -3.5, 2.3).fill({ color: 0xffffff, alpha: 0.88 });
  created.paw = renderer.generateTexture(pawG);
  pawG.destroy();

  return created;
}

function getScenePreset(theme, season) {
  // Base saisonnière (physique + formes + palette)
  const seasonPresets = {
    hiver: {
      count: 46,
      shapes: ['snowflake', 'snowflake', 'snowflake'],
      colors: [0xffffff, 0xe0f2fe, 0xbae6fd, 0x7dd3fc],
      motion: 'snow',
    },
    printemps: {
      count: 38,
      shapes: ['petal', 'petal', 'flower'],
      colors: [0xfda4af, 0xfbcfe8, 0xf9a8d4, 0xbef264],
      motion: 'breeze_fall',
    },
    ete: {
      count: 42,
      shapes: ['firefly', 'firefly', 'sparkle'],
      colors: [0xfde047, 0xfbbf24, 0xfef08a, 0xf59e0b],
      motion: 'rise_glow',
    },
    automne: {
      count: 38,
      shapes: ['leaf', 'leaf', 'leaf'],
      colors: [0xea580c, 0xd97706, 0xb45309, 0xdc2626, 0xf59e0b],
      motion: 'wind_leaf',
    },
  };

  const base = seasonPresets[season] || seasonPresets.printemps;
  const shapes = [...base.shapes];
  const colors = [...base.colors];

  // Signature visuelle distincte par thème
  if (theme === 'grimoire') {
    shapes.push('sparkle', 'sparkle');
    colors.push(0xd4af37, 0xb8860b, 0x991b1b);
  } else if (theme === 'dark-academia') {
    shapes.push('sparkle', 'firefly');
    colors.push(0xc9a96e, 0xe8dcc8, 0x92400e);
  } else if (theme === 'romantique') {
    shapes.push('heart', 'heart', 'petal');
    colors.push(0xf43f5e, 0xfb7185, 0xfda4af);
  } else if (theme === 'florale') {
    shapes.push('flower', 'flower', 'petal');
    colors.push(0xf472b6, 0xc084fc, 0x86efac);
  } else if (theme === 'nature' || theme === 'cottagecore') {
    shapes.push('leaf', 'firefly');
    colors.push(0x65a30d, 0x84cc16, 0xfacc15);
  } else if (theme === 'animaux') {
    shapes.push('paw', 'paw');
    colors.push(0xd97706, 0x78350f, 0xfbbf24);
  } else if (theme === 'moderne') {
    shapes.push('diamond', 'diamond');
    colors.push(0x6366f1, 0x06b6d4, 0x818cf8);
  }

  return {
    count: base.count,
    shapes,
    colors,
    motion: base.motion,
  };
}

function spawnParticle(PIXI, preset, randomY = true) {
  const shapeKey = preset.shapes[Math.floor(Math.random() * preset.shapes.length)];
  const tex = textures[shapeKey] || textures.sparkle;
  const sprite = new PIXI.Sprite(tex);
  sprite.anchor.set(0.5);

  const color = preset.colors[Math.floor(Math.random() * preset.colors.length)];
  sprite.tint = color;

  const w = app.screen.width;
  const h = app.screen.height;
  const isRising = preset.motion === 'rise_glow' || shapeKey === 'firefly';

  const baseScale =
    shapeKey === 'firefly'
      ? 0.45 + Math.random() * 0.75
      : shapeKey === 'snowflake'
        ? 0.35 + Math.random() * 0.6
        : 0.45 + Math.random() * 0.7;

  sprite.x = Math.random() * w;
  sprite.y = randomY ? Math.random() * h : isRising ? h + 24 : -24;
  sprite.scale.set(baseScale);

  const baseAlpha =
    shapeKey === 'firefly' || shapeKey === 'sparkle'
      ? 0.35 + Math.random() * 0.45
      : 0.32 + Math.random() * 0.42;
  sprite.alpha = baseAlpha;

  const vx =
    preset.motion === 'wind_leaf'
      ? 0.65 + Math.random() * 1.15
      : preset.motion === 'breeze_fall'
        ? 0.25 + Math.random() * 0.65
        : (Math.random() - 0.5) * 0.45;

  const vy = isRising
    ? -(0.28 + Math.random() * 0.65)
    : preset.motion === 'snow'
      ? 0.45 + Math.random() * 0.85
      : 0.55 + Math.random() * 0.95;

  return {
    sprite,
    shapeKey,
    baseScale,
    baseAlpha,
    vx,
    vy,
    isRising,
    phase: Math.random() * Math.PI * 2,
    swayAmp: 0.3 + Math.random() * 0.9,
    spin: (Math.random() - 0.5) * 0.035,
    flutterSpeed: 0.02 + Math.random() * 0.03,
  };
}

function populateScene() {
  if (!app || !stageLayer || !pixiModule) return;
  stageLayer.removeChildren();
  sprites = [];

  const preset = getScenePreset(props.theme, props.season);
  for (let i = 0; i < preset.count; i++) {
    const p = spawnParticle(pixiModule, preset, true);
    stageLayer.addChild(p.sprite);
    sprites.push(p);
  }
}

async function initPixi() {
  if (isDestroyed || !containerRef.value || prefersReducedMotion.value) return;
  try {
    pixiModule = await import('pixi.js');
    if (isDestroyed || !containerRef.value) return;

    app = new pixiModule.Application();
    await app.init({
      backgroundAlpha: 0,
      antialias: true,
      resolution: Math.min(window.devicePixelRatio || 1, 2),
      autoDensity: true,
      resizeTo: window,
      powerPreference: 'low-power',
    });

    if (isDestroyed || !containerRef.value) {
      app.destroy(true);
      app = null;
      return;
    }

    containerRef.value.innerHTML = '';
    containerRef.value.appendChild(app.canvas);

    textures = buildTextures(pixiModule, app.renderer);
    stageLayer = new pixiModule.Container();
    app.stage.addChild(stageLayer);

    populateScene();

    let elapsed = 0;
    app.ticker.add((ticker) => {
      if (!props.enabled || document.hidden || !app) return;
      const dt = Math.min(ticker.deltaTime, 2.5);
      elapsed += 0.02 * dt;

      const w = app.screen.width;
      const h = app.screen.height;

      for (const p of sprites) {
        const s = p.sprite;
        s.x += (p.vx + Math.sin(elapsed + p.phase) * p.swayAmp) * dt;
        s.y += p.vy * dt;
        s.rotation += p.spin * dt;

        // Effet de tournoiement 3D pour pétales et feuilles
        if (p.shapeKey === 'petal' || p.shapeKey === 'leaf') {
          s.scale.x = p.baseScale * (0.45 + 0.55 * Math.abs(Math.cos(elapsed * 1.4 + p.phase)));
        }

        // Scintillement doux pour lucioles et étincelles
        if (p.shapeKey === 'firefly' || p.shapeKey === 'sparkle') {
          s.alpha = p.baseAlpha * (0.4 + 0.6 * (0.5 + 0.5 * Math.sin(elapsed * 2.2 + p.phase)));
        }

        // Recyclage fluide hors écran
        if (!p.isRising && s.y > h + 28) {
          s.y = -24;
          s.x = Math.random() * w;
        } else if (p.isRising && s.y < -28) {
          s.y = h + 24;
          s.x = Math.random() * w;
        }
        if (s.x > w + 30) s.x = -26;
        if (s.x < -30) s.x = w + 26;
      }
    });

    if (!props.enabled) {
      app.ticker.stop();
    }
  } catch (e) {
    console.error('Erreur initialisation PixiJS', e);
  }
}

const handleVisibility = () => {
  if (!app) return;
  if (document.hidden || !props.enabled) app.ticker.stop();
  else app.ticker.start();
};

watch([() => props.theme, () => props.season], () => {
  populateScene();
});

watch(
  () => props.enabled,
  (val) => {
    if (!app) return;
    if (val && !document.hidden) app.ticker.start();
    else app.ticker.stop();
  }
);

onMounted(() => {
  const mq = window.matchMedia?.('(prefers-reduced-motion: reduce)');
  prefersReducedMotion.value = Boolean(mq?.matches);
  document.addEventListener('visibilitychange', handleVisibility);
  initPixi();
});

onUnmounted(() => {
  isDestroyed = true;
  document.removeEventListener('visibilitychange', handleVisibility);
  if (app) {
    Object.values(textures).forEach((t) => t?.destroy?.(true));
    textures = {};
    app.destroy(true, { children: true });
    app = null;
  }
});
</script>

<style scoped>
.pixi-particles-host {
  position: fixed;
  inset: 0;
  width: 100vw;
  height: 100vh;
  pointer-events: none;
  z-index: 0;
}

.pixi-particles-host :deep(canvas) {
  display: block;
  width: 100% !important;
  height: 100% !important;
}
</style>
