/**
 * Générateur d'affiche récapitulatif HD (1080x1350) sur Canvas 2D pur.
 * Garantit un rendu cristallin sans les artefacts de html2canvas.
 */

function loadImage(src) {
  return new Promise((resolve) => {
    if (!src) return resolve(null);
    const img = new Image();
    img.crossOrigin = 'anonymous';
    img.onload = () => resolve(img);
    img.onerror = () => resolve(null);
    img.src = src;
  });
}

function drawRoundedRect(ctx, x, y, w, h, r) {
  const radius = Math.min(r, w / 2, h / 2);
  ctx.beginPath();
  ctx.moveTo(x + radius, y);
  ctx.arcTo(x + w, y, x + w, y + h, radius);
  ctx.arcTo(x + w, y + h, x, y + h, radius);
  ctx.arcTo(x, y + h, x, y, radius);
  ctx.arcTo(x, y, x + w, y, radius);
  ctx.closePath();
}

function wrapText(ctx, text, maxWidth, maxLines = 3) {
  const words = String(text || '').split(/\s+/);
  const lines = [];
  let line = '';
  for (const w of words) {
    const test = line ? `${line} ${w}` : w;
    if (ctx.measureText(test).width > maxWidth && line) {
      lines.push(line);
      line = w;
      if (lines.length >= maxLines) break;
    } else {
      line = test;
    }
  }
  if (line && lines.length < maxLines) lines.push(line);
  if (lines.length === maxLines && words.join(' ').length > lines.join(' ').length) {
    lines[maxLines - 1] = lines[maxLines - 1].replace(/.{0,3}$/, '…');
  }
  return lines;
}

export async function exportRecapPoster({
  title,
  subtitle,
  kpis = [],
  books = [],
  favoriteBook = null,
  ratingFormatter = (r) => `${r}/20`,
  filename = 'carnet-lecture-recap.png',
}) {
  const W = 1080;
  const H = 1350;
  const canvas = document.createElement('canvas');
  canvas.width = W;
  canvas.height = H;
  const ctx = canvas.getContext('2d');

  // Récupération de la palette du thème actif
  const styles = getComputedStyle(document.documentElement);
  const bg = styles.getPropertyValue('--color-bg')?.trim() || '#faf6ee';
  const primary = styles.getPropertyValue('--color-primary')?.trim() || '#721c24';
  const text = styles.getPropertyValue('--color-text')?.trim() || '#2c1e16';
  const muted = styles.getPropertyValue('--color-text-muted')?.trim() || '#6e563a';
  const accent = '#b8860b';

  // 1. Fond dégradé doux
  const bgGrad = ctx.createLinearGradient(0, 0, W, H);
  bgGrad.addColorStop(0, bg);
  bgGrad.addColorStop(1, bg);
  ctx.fillStyle = bgGrad;
  ctx.fillRect(0, 0, W, H);

  // Halo lumineux subtil
  const glow = ctx.createRadialGradient(W / 2, 180, 40, W / 2, 180, 620);
  glow.addColorStop(0, 'rgba(184, 134, 11, 0.14)');
  glow.addColorStop(1, 'rgba(184, 134, 11, 0)');
  ctx.fillStyle = glow;
  ctx.fillRect(0, 0, W, H);

  // 2. Double cadre enluminé
  ctx.strokeStyle = accent;
  ctx.lineWidth = 3;
  drawRoundedRect(ctx, 32, 32, W - 64, H - 64, 24);
  ctx.stroke();

  ctx.strokeStyle = 'rgba(184, 134, 11, 0.35)';
  ctx.lineWidth = 1.5;
  drawRoundedRect(ctx, 46, 46, W - 92, H - 92, 18);
  ctx.stroke();

  // 3. En-tête
  ctx.textAlign = 'center';
  ctx.fillStyle = accent;
  ctx.font = '700 20px Georgia, serif';
  ctx.fillText('✦  CARNET DE LECTURE  ✦', W / 2, 102);

  ctx.fillStyle = primary;
  ctx.font = '700 54px Georgia, serif';
  ctx.fillText(title, W / 2, 168);

  if (subtitle) {
    ctx.fillStyle = muted;
    ctx.font = 'italic 26px Georgia, serif';
    ctx.fillText(subtitle, W / 2, 210);
  }

  // 4. Ligne de 4 KPIs
  const displayedKpis = kpis.slice(0, 4);
  const kpiGap = 20;
  const kpiAreaW = W - 140;
  const kpiW = (kpiAreaW - kpiGap * (displayedKpis.length - 1)) / Math.max(1, displayedKpis.length);
  const kpiY = 248;
  const kpiH = 112;

  displayedKpis.forEach((kpi, i) => {
    const x = 70 + i * (kpiW + kpiGap);
    ctx.fillStyle = 'rgba(255, 255, 255, 0.72)';
    drawRoundedRect(ctx, x, kpiY, kpiW, kpiH, 16);
    ctx.fill();
    ctx.strokeStyle = 'rgba(184, 134, 11, 0.35)';
    ctx.lineWidth = 1.5;
    ctx.stroke();

    ctx.fillStyle = primary;
    ctx.font = '700 34px Georgia, serif';
    ctx.fillText(String(kpi.value), x + kpiW / 2, kpiY + 52);

    ctx.fillStyle = muted;
    ctx.font = '600 18px Georgia, serif';
    ctx.fillText(String(kpi.label), x + kpiW / 2, kpiY + 86);
  });

  // 5. Grille des couvertures (jusqu'à 12 couvertures nettes)
  const displayBooks = books.slice(0, 12);
  const loadedImages = await Promise.all(
    displayBooks.map((b) => loadImage(b.book?.cover_url || b.edition?.cover_url || b.work?.cover_url))
  );

  const cols = displayBooks.length <= 4 ? Math.max(1, displayBooks.length) : displayBooks.length <= 6 ? 3 : 4;
  const rows = Math.ceil(displayBooks.length / cols);
  const gridTop = 395;
  const gridMaxH = favoriteBook ? 590 : 810;
  const gapX = 24;
  const gapY = 24;

  const availW = W - 160;
  const maxCardW = Math.min(200, (availW - gapX * (cols - 1)) / cols);
  const maxCardH = Math.min(280, (gridMaxH - gapY * (rows - 1)) / Math.max(1, rows));
  const cardW = Math.min(maxCardW, Math.round(maxCardH * 0.67));
  const cardH = Math.round(cardW * 1.48);

  const totalGridW = cols * cardW + (cols - 1) * gapX;
  const startX = (W - totalGridW) / 2;

  displayBooks.forEach((reading, idx) => {
    const col = idx % cols;
    const row = Math.floor(idx / cols);
    const x = startX + col * (cardW + gapX);
    const y = gridTop + row * (cardH + gapY);
    const img = loadedImages[idx];

    ctx.save();
    ctx.shadowColor = 'rgba(0, 0, 0, 0.28)';
    ctx.shadowBlur = 16;
    ctx.shadowOffsetY = 8;
    drawRoundedRect(ctx, x, y, cardW, cardH, 10);
    ctx.fillStyle = '#2c1e16';
    ctx.fill();
    ctx.restore();

    ctx.save();
    drawRoundedRect(ctx, x, y, cardW, cardH, 10);
    ctx.clip();
    if (img) {
      ctx.drawImage(img, x, y, cardW, cardH);
    } else {
      ctx.fillStyle = reading.edition?.spine_color || primary;
      ctx.fillRect(x, y, cardW, cardH);
      ctx.fillStyle = '#faf6ee';
      ctx.font = '700 16px Georgia, serif';
      ctx.textAlign = 'center';
      const titleLines = wrapText(ctx, reading.book?.title || 'Livre', cardW - 20, 4);
      titleLines.forEach((ln, li) => {
        ctx.fillText(ln, x + cardW / 2, y + cardH / 2 - 20 + li * 22);
      });
    }
    ctx.restore();

    // Pastille de note en bas de couverture
    if (reading.rating !== null && reading.rating !== undefined) {
      const badgeW = 74;
      const badgeH = 26;
      const bx = x + (cardW - badgeW) / 2;
      const by = y + cardH - 16;
      ctx.fillStyle = primary;
      drawRoundedRect(ctx, bx, by, badgeW, badgeH, 13);
      ctx.fill();
      ctx.fillStyle = '#ffffff';
      ctx.font = '700 14px Georgia, serif';
      ctx.textAlign = 'center';
      ctx.fillText(ratingFormatter(reading.rating), bx + badgeW / 2, by + 18);
    }
  });

  // 6. Encart Coup de cœur en bas
  if (favoriteBook) {
    const boxY = 1020;
    const boxH = 225;
    const boxX = 70;
    const boxW = W - 140;

    ctx.fillStyle = 'rgba(255, 255, 255, 0.78)';
    drawRoundedRect(ctx, boxX, boxY, boxW, boxH, 18);
    ctx.fill();
    ctx.strokeStyle = accent;
    ctx.lineWidth = 2;
    ctx.stroke();

    ctx.textAlign = 'left';
    const textX = boxX + 34;
    ctx.fillStyle = accent;
    ctx.font = '700 18px Georgia, serif';
    ctx.fillText('★  COUP DE CŒUR', textX, boxY + 42);

    ctx.fillStyle = primary;
    ctx.font = '700 30px Georgia, serif';
    ctx.fillText(favoriteBook.book?.title || '', textX, boxY + 82);

    ctx.fillStyle = muted;
    ctx.font = 'italic 22px Georgia, serif';
    const ratingStr = favoriteBook.rating != null ? `  ·  ${ratingFormatter(favoriteBook.rating)}` : '';
    ctx.fillText(`${favoriteBook.book?.author || ''}${ratingStr}`, textX, boxY + 114);

    if (favoriteBook.review) {
      ctx.fillStyle = text;
      ctx.font = 'italic 20px Georgia, serif';
      const lines = wrapText(ctx, `« ${favoriteBook.review} »`, boxW - 68, 3);
      lines.forEach((ln, li) => {
        ctx.fillText(ln, textX, boxY + 152 + li * 26);
      });
    }
  }

  // 7. Signature pied de page
  ctx.textAlign = 'center';
  ctx.fillStyle = muted;
  ctx.font = '600 18px Georgia, serif';
  ctx.fillText('Le Grimoire — Carnet de Lecture Personnel', W / 2, H - 58);

  // Téléchargement PNG HD
  const link = document.createElement('a');
  link.download = filename;
  link.href = canvas.toDataURL('image/png');
  link.click();
}
