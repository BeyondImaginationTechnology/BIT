import https from 'node:https';

function getBody(url) {
  return new Promise((resolve) => {
    https.get(url, { headers: { 'User-Agent': 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) Chrome/130.0.0.0' } }, (res) => {
      let b = '';
      res.on('data', (c) => (b += c));
      res.on('end', () => resolve(b));
    });
  });
}

async function run() {
  const t = await getBody('https://tattoo.beyondimagination.co.technology/stencils.php');
  const d = await getBody('https://design.beyondimagination.co.technology/stencils.php');

  const linesT = t.split('\n');
  const linesD = d.split('\n');
  console.log(`Tattoo lines: ${linesT.length}, Design lines: ${linesD.length}`);

  // Find lines that are in T but not D
  const diffLines = [];
  for (let i = 0; i < Math.min(linesT.length, linesD.length); i++) {
    if (linesT[i] !== linesD[i]) {
      diffLines.push({ line: i + 1, t: linesT[i].trim().slice(0, 80), d: linesD[i].trim().slice(0, 80) });
      if (diffLines.length >= 10) break;
    }
  }
  console.log('First diffs:', diffLines);
}

run();
