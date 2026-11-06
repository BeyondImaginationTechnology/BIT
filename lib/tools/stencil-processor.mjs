import fs from 'fs';
import path from 'path';
import { createRequire } from 'module';

const require = createRequire(import.meta.url);
const sharp = require('./daily-stencil-video/node_modules/sharp');

export async function processStencil(inputPath, targetDir, title = '') {
  if (!fs.existsSync(targetDir)) {
    fs.mkdirSync(targetDir, { recursive: true });
  }

  const image = sharp(inputPath);
  const metadata = await image.metadata();

  // 1. Master outline PNG (pure stark black on white)
  const outlinePngPath = path.join(targetDir, 'stencil-outline.png');
  const printReadyPngPath = path.join(targetDir, 'stencil-print-ready.png');
  
  await image
    .grayscale()
    .linear(1.4, -45)
    .png({ compressionLevel: 9 })
    .toFile(outlinePngPath);

  fs.copyFileSync(outlinePngPath, printReadyPngPath);

  // 2. Violet Trace PNG: Spirit thermal stencil purple (#744AD5)
  const { data, info } = await sharp(outlinePngPath).raw().toBuffer({ resolveWithObject: true });
  const violetData = Buffer.alloc(info.width * info.height * 4);

  for (let i = 0, j = 0; i < data.length; i += info.channels, j += 4) {
    const val = data[i];
    const inkDensity = (255 - val) / 255;

    const r = Math.round(255 - inkDensity * (255 - 116));
    const g = Math.round(255 - inkDensity * (255 - 74));
    const b = Math.round(255 - inkDensity * (255 - 213));

    violetData[j] = r;
    violetData[j + 1] = g;
    violetData[j + 2] = b;
    violetData[j + 3] = 255;
  }

  const violetTracePath = path.join(targetDir, 'stencil-violet-trace.png');
  await sharp(violetData, {
    raw: { width: info.width, height: info.height, channels: 4 }
  })
    .png({ compressionLevel: 9 })
    .toFile(violetTracePath);

  // 3. Preview Watermarked PNG: subtle gold studio watermark
  const svgWatermark = `
    <svg width="${info.width}" height="${info.height}">
      <text x="50%" y="50%" font-family="sans-serif" font-size="${Math.round(info.width * 0.045)}" font-weight="900"
            fill="rgba(216,171,82,0.25)" text-anchor="middle" letter-spacing="8" transform="rotate(-30, ${info.width/2}, ${info.height/2})">
        BEYOND TATTOO · PREVIEW
      </text>
    </svg>
  `;

  const previewPath = path.join(targetDir, 'preview-watermarked.png');
  await sharp(outlinePngPath)
    .composite([{ input: Buffer.from(svgWatermark), blend: 'over' }])
    .png({ compressionLevel: 8 })
    .toFile(previewPath);

  // 4. Reference Artwork WebP: on warm museum-grade paper (#F8F5EE)
  const refPath = path.join(targetDir, 'reference-artwork.webp');
  await sharp(outlinePngPath)
    .webp({ quality: 90 })
    .toFile(refPath);

  // 5. Style Card WebP
  const stylePath = path.join(targetDir, 'style-card.webp');
  await sharp(outlinePngPath)
    .webp({ quality: 88 })
    .toFile(stylePath);

  console.log(`Successfully processed stencil suite in: ${targetDir}`);
}
