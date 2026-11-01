import https from 'node:https';

const testPaths = [
  '/',
  '/stencils.php',
  '/collections.php',
  '/stylesheets.php',
  '/studios.php'
];

const domains = [
  { name: 'beyond-tattoo (subpath)', base: 'https://beyondimagination.co.technology/beyond-tattoo' },
  { name: 'tattoo.beyond...', base: 'https://tattoo.beyondimagination.co.technology' },
  { name: 'design.beyond...', base: 'https://design.beyondimagination.co.technology' }
];

async function fetchUrl(url) {
  return new Promise((resolve) => {
    https.get(url, {
      headers: {
        'User-Agent': 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/130.0.0.0 Safari/537.36',
        'Accept': 'text/html,application/xhtml+xml,application/xml;q=0.9,image/avif,image/webp,*/*;q=0.8'
      }
    }, (res) => {
      let data = '';
      res.on('data', (c) => (data += c));
      res.on('end', () => {
        const titleMatch = data.match(/<title>([^<]+)<\/title>/i);
        const homeHref = (data.match(/<a class="bt-brand" href="([^"]+)"/i) || [])[1];
        const footerHome = (data.match(/<div class="bt-footer-links"><a href="([^"]+)"/i) || [])[1];
        const navLinks = [...data.matchAll(/<a href="([^"]+)"[^>]*>([^<]+)<\/a>/g)].slice(0, 8).map(m => `${m[2]}:${m[1]}`);
        resolve({
          statusCode: res.statusCode,
          location: res.headers.location || null,
          contentLength: data.length,
          title: titleMatch ? titleMatch[1].trim() : null,
          homeHref,
          footerHome,
          navLinks
        });
      });
    }).on('error', (err) => resolve({ error: err.message }));
  });
}

async function run() {
  for (const p of testPaths) {
    console.log(`\n=== Testing path: ${p} ===`);
    for (const d of domains) {
      const fullUrl = `${d.base}${p}`;
      const res = await fetchUrl(fullUrl);
      console.log(`[${d.name}] -> ${res.statusCode} | Title: "${res.title}" | brand href: "${res.homeHref}" | footer href: "${res.footerHome}" | len: ${res.contentLength}`);
      if (res.location) console.log(`   Redirect -> ${res.location}`);
      if (res.navLinks) console.log(`   Nav: ${res.navLinks.join(' | ')}`);
    }
  }
}

run();
