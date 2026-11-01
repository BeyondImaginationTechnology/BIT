import https from 'https';

function checkDomain(host, path) {
  return new Promise((resolve) => {
    https.get({ host, path }, (res) => {
      let body = '';
      res.on('data', (chunk) => body += chunk);
      res.on('end', () => {
        const matches = body.match(/assets\/stencils\/beyond-ancient\/03-pharaoh-portrait\/[a-zA-Z0-9_\-\.]+/g) || [];
        const isApproved = body.includes('Pharaoh Portrait');
        resolve({ host, path, count: matches.length, samples: matches.slice(0, 4), hasTitle: isApproved });
      });
    });
  });
}

async function run() {
  const r1 = await checkDomain('tattoo.beyondimagination.co.technology', '/stencils.php');
  const r2 = await checkDomain('design.beyondimagination.co.technology', '/stencils.php');
  const r3 = await checkDomain('beyondimagination.co.technology', '/beyond-tattoo/stencils.php');
  console.log(JSON.stringify([r1, r2, r3], null, 2));
}

run();
