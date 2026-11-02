import { processStencil } from './stencil-processor.mjs';

const tasks = [
  {
    input: 'C:/Users/Greg/.gemini/antigravity/brain/45216cdf-30a5-4639-aaf9-d4b9cefe0ec7/bastet_stencil_1793593533766.jpg',
    target: 'frontend/web/beyond-tattoo/assets/stencils/beyond-ancient/09-bastet',
    title: 'Bastet'
  },
  {
    input: 'C:/Users/Greg/.gemini/antigravity/brain/45216cdf-30a5-4639-aaf9-d4b9cefe0ec7/egyptian_symbols_stencil_1793593572316.jpg',
    target: 'frontend/web/beyond-tattoo/assets/stencils/beyond-ancient/10-egyptian-sacred-symbols',
    title: 'Egyptian Sacred Symbols'
  },
  {
    input: 'C:/Users/Greg/.gemini/antigravity/brain/45216cdf-30a5-4639-aaf9-d4b9cefe0ec7/hieroglyphic_guardian_stencil_1793593545489.jpg',
    target: 'frontend/web/beyond-tattoo/assets/stencils/beyond-ancient/11-hieroglyphic-guardian',
    title: 'Hieroglyphic Guardian'
  }
];

async function run() {
  for (const t of tasks) {
    console.log(`Processing ${t.title}...`);
    await processStencil(t.input, t.target, t.title);
  }
  console.log('All 3 stencils processed successfully!');
}

run();
