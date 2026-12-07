import crypto from 'node:crypto';
import http from 'node:http';
import { Readable } from 'node:stream';

const PORT = Number.parseInt(process.env.PORT || '8080', 10);
const SECRET = process.env.EGRESS_SECRET || '';
const REGION = process.env.CLOUD_REGION || 'unknown';

function constantEqual(a, b) {
  const left = Buffer.from(String(a));
  const right = Buffer.from(String(b));
  return left.length === right.length && crypto.timingSafeEqual(left, right);
}

function isPrivateIpOrHost(hostname) {
  const h = hostname.toLowerCase();
  if (h === 'localhost' || h.endsWith('.local') || h.endsWith('.internal')) return true;
  if (/^(127\.|10\.|192\.168\.|169\.254\.|0\.)/.test(h)) return true;
  const m = h.match(/^172\.(\d+)\./);
  if (m && Number(m[1]) >= 16 && Number(m[1]) <= 31) return true;
  return false;
}

const server = http.createServer(async (req, res) => {
  try {
    const reqUrl = new URL(req.url || '/', 'http://localhost');

    if (reqUrl.pathname === '/health') {
      res.writeHead(200, { 'content-type': 'application/json' });
      res.end(JSON.stringify({ ok: true, region: REGION }));
      return;
    }

    if (reqUrl.pathname !== '/proxy') {
      res.writeHead(404, { 'content-type': 'text/plain' });
      res.end('Not found');
      return;
    }

    if (SECRET !== '') {
      const provided = String(req.headers['x-beyond-proxy-secret'] || '');
      if (!constantEqual(provided, SECRET)) {
        res.writeHead(403, { 'content-type': 'text/plain' });
        res.end('Forbidden');
        return;
      }
    }

    const target = reqUrl.searchParams.get('url') || '';
    let parsedTarget;
    try {
      parsedTarget = new URL(target);
    } catch {
      res.writeHead(400, { 'content-type': 'text/plain' });
      res.end('Invalid url');
      return;
    }

    if (!['http:', 'https:'].includes(parsedTarget.protocol) || isPrivateIpOrHost(parsedTarget.hostname)) {
      res.writeHead(403, { 'content-type': 'text/plain' });
      res.end('Blocked target');
      return;
    }

    const fwdHeaders = {};
    for (const key of ['user-agent', 'accept', 'accept-language', 'referer', 'origin', 'range', 'if-range', 'content-type']) {
      if (req.headers[key]) fwdHeaders[key] = String(req.headers[key]);
    }
    if (req.headers['x-forward-cookie']) {
      fwdHeaders['cookie'] = String(req.headers['x-forward-cookie']);
    }

    const method = (req.method || 'GET').toUpperCase();
    const chunks = [];
    if (method !== 'GET' && method !== 'HEAD') {
      for await (const chunk of req) chunks.push(chunk);
    }
    const body = chunks.length > 0 ? Buffer.concat(chunks) : undefined;

    const upstream = await fetch(parsedTarget.toString(), {
      method,
      headers: fwdHeaders,
      body,
      redirect: 'follow',
      signal: AbortSignal.timeout(120000),
    });

    const outHeaders = { 'x-beyond-egress-region': REGION };
    for (const h of ['content-type', 'content-length', 'content-range', 'accept-ranges', 'etag', 'last-modified', 'cache-control']) {
      const v = upstream.headers.get(h);
      if (v) outHeaders[h] = v;
    }
    const setCookies = typeof upstream.headers.getSetCookie === 'function' ? upstream.headers.getSetCookie() : [];
    if (setCookies.length > 0) {
      outHeaders['x-upstream-set-cookie'] = JSON.stringify(setCookies);
    }
    if (upstream.url) {
      outHeaders['x-upstream-final-url'] = upstream.url;
    }

    res.writeHead(upstream.status, outHeaders);
    if (method === 'HEAD' || !upstream.body) {
      res.end();
      return;
    }
    Readable.fromWeb(upstream.body).pipe(res);
  } catch (err) {
    if (!res.headersSent) {
      res.writeHead(502, { 'content-type': 'text/plain' });
    }
    res.end('Upstream error: ' + (err?.message || 'unknown'));
  }
});

server.listen(PORT, '0.0.0.0', () => {
  console.log(`beyond-vpn-egress (${REGION}) listening on :${PORT}`);
});
