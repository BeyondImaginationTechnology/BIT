import crypto from 'node:crypto';
import dns from 'node:dns';
import http from 'node:http';
import https from 'node:https';
import net from 'node:net';
import { GoogleAuth } from 'google-auth-library';
import WebSocket, { WebSocketServer } from 'ws';
import { readFile } from 'node:fs/promises';

dns.setDefaultResultOrder('ipv4first');

const profiles = JSON.parse(await readFile(new URL('./machine-profiles.json', import.meta.url), 'utf8')).profiles;
const profileById = new Map(profiles.map((profile) => [profile.id, profile]));
const appOrigin = (process.env.BEYOND_WEBS_APP_ORIGIN || '').replace(/\/$/, '');
const lookupUrl = (process.env.BEYOND_WEBS_LOOKUP_URL || '').replace('https://hosting.beyondimagination.co.technology/', 'https://host.beyondimagination.co.technology/');
const provisionerSecret = process.env.BEYOND_WEBS_PROVISIONER_SECRET || '';
const ticketSecret = process.env.BEYOND_WEBS_GATEWAY_TICKET_SECRET || '';
const cookieSecret = process.env.BEYOND_WEBS_GATEWAY_COOKIE_SECRET || '';
const project = process.env.GCP_PROJECT_ID || '';
const zone = process.env.GCP_ZONE || '';
const sharedProject = process.env.GCP_SHARED_PROJECT_ID || project || 'project-79ff0164-14f2-4be2-ba5';
const sharedZone = process.env.GCP_SHARED_ZONE || zone || 'northamerica-northeast2-a';
const sharedInstance = process.env.GCP_SHARED_INSTANCE || 'bit-os-core-test-a';
const sharedIp = process.env.GCP_SHARED_IP || '10.188.0.3';
const flavourImages = parseJsonEnv('GCP_FLAVOUR_IMAGES_JSON');
const legacyImage = process.env.BIT_OS_IMAGE || '';
const network = process.env.GCP_NETWORK || 'global/networks/default';
const subnetwork = process.env.GCP_SUBNETWORK || '';
const diskType = process.env.GCP_BOOT_DISK_TYPE || 'pd-balanced';
const machineTypes = parseJsonEnv('GCP_PROFILE_MACHINE_TYPES_JSON');
const accelerators = parseJsonEnv('GCP_PROFILE_ACCELERATORS_JSON');
const maxRunSeconds = Math.max(1800, Math.min(43200, Number.parseInt(process.env.SESSION_MAX_RUN_SECONDS || '14400', 10) || 14400));
const port = Number.parseInt(process.env.PORT || '8080', 10);
const serviceMode = process.env.SERVICE_MODE || 'combined';
const computeAuth = new GoogleAuth({ scopes: ['https://www.googleapis.com/auth/cloud-platform'] });
const flavourCatalog = JSON.parse(await readFile(new URL('../flavours.json', import.meta.url), 'utf8')).flavours;
const releasedFlavours = new Set((Array.isArray(flavourCatalog) ? flavourCatalog : [])
  .filter((flavour) => flavour && flavour.released === true && typeof flavour.id === 'string')
  .map((flavour) => flavour.id));
const playerHtml = await readFile(new URL('../player.html', import.meta.url), 'utf8').catch(() => '');
const playerHtmlB64 = Buffer.from(playerHtml, 'utf8').toString('base64');
const hostImage = process.env.GCP_HOST_IMAGE || 'projects/debian-cloud/global/images/family/debian-12';

if (!['gateway', 'provisioner', 'combined'].includes(serviceMode)) throw new Error('SERVICE_MODE must be gateway, provisioner, or combined.');
if (serviceMode !== 'gateway' && provisionerSecret.length < 32) throw new Error('Provisioner signing secret must be at least 32 characters.');
if (serviceMode !== 'provisioner' && (!lookupUrl.startsWith('https://') || !appOrigin.startsWith('https://') || ticketSecret.length < 32 || cookieSecret.length < 32)) {
  throw new Error('Gateway requires HTTPS lookup and app origins and strong ticket/cookie secrets.');
}

function parseJsonEnv(name) {
  try { const value = JSON.parse(process.env[name] || '{}'); return value && typeof value === 'object' && !Array.isArray(value) ? value : {}; }
  catch { return {}; }
}

function imageForFlavour(flavour) {
  if (!releasedFlavours.has(flavour)) throw new Error('This BIT OS flavour is not released for VPS sessions.');
  const image = flavourImages[flavour] || (Object.keys(flavourImages).length === 0 ? legacyImage : '');
  if (!image && flavour === 'Mobile') return hostImage;
  if (!/^projects\/[a-z0-9-]+\/global\/images\/[a-z0-9-]+$/.test(image)) {
    throw new Error(`No verified Compute Engine image is configured for ${flavour}.`);
  }
  return image;
}

function b64url(value) { return Buffer.from(value).toString('base64url'); }
function constantEqual(a, b) {
  const left = Buffer.from(String(a)); const right = Buffer.from(String(b));
  return left.length === right.length && crypto.timingSafeEqual(left, right);
}
function signJwt(claims, secret) {
  const body = `${b64url('{"alg":"HS256","typ":"JWT"}')}.${b64url(JSON.stringify(claims))}`;
  return `${body}.${b64url(crypto.createHmac('sha256', secret).update(body).digest())}`;
}
function verifyJwt(token, secret, expectedAudience) {
  if (typeof token !== 'string' || token.length > 4096) throw new Error('Invalid ticket.');
  const parts = token.split('.');
  if (parts.length !== 3) throw new Error('Invalid ticket.');
  const signed = `${parts[0]}.${parts[1]}`;
  const expected = b64url(crypto.createHmac('sha256', secret).update(signed).digest());
  if (!constantEqual(parts[2], expected)) throw new Error('Invalid ticket signature.');
  const claims = JSON.parse(Buffer.from(parts[1], 'base64url').toString('utf8'));
  const now = Math.floor(Date.now() / 1000);
  if (claims.aud !== expectedAudience || !Number.isInteger(claims.sub) || claims.sub < 1
    || !/^[a-f0-9]{32}$/.test(claims.rid || '') || !Number.isInteger(claims.exp)
    || claims.exp <= now) throw new Error('Ticket is expired or invalid.');
  if (expectedAudience === 'beyond-webs-gateway' && claims.exp > now + 120) throw new Error('Ticket is expired or invalid.');
  return claims;
}
function json(res, status, value) {
  const body = JSON.stringify(value);
  res.writeHead(status, { 'content-type': 'application/json; charset=utf-8', 'cache-control': 'no-store', 'content-length': Buffer.byteLength(body), 'x-content-type-options': 'nosniff' });
  res.end(body);
}
async function readBody(req, max = 8192) {
  const chunks = []; let length = 0;
  for await (const chunk of req) { length += chunk.length; if (length > max) throw new Error('Request too large.'); chunks.push(chunk); }
  return Buffer.concat(chunks).toString('utf8');
}
function privateIpv4(value) {
  if (!net.isIPv4(value)) return false;
  const octets = value.split('.').map(Number);
  return octets[0] === 10 || (octets[0] === 172 && octets[1] >= 16 && octets[1] <= 31)
    || (octets[0] === 192 && octets[1] === 168);
}
function verifyServiceRequest(req, body) {
  if (!provisionerSecret) throw new Error('Internal service is not configured.');
  const timestamp = String(req.headers['x-beyond-timestamp'] || '');
  const signature = String(req.headers['x-beyond-signature'] || '');
  const seconds = Number.parseInt(timestamp, 10);
  if (!Number.isInteger(seconds) || Math.abs(Date.now() / 1000 - seconds) > 60) throw new Error('Expired service request.');
  const expected = crypto.createHmac('sha256', provisionerSecret).update(`${timestamp}\n${body}`).digest('hex');
  if (!constantEqual(signature, expected)) throw new Error('Invalid service signature.');
}
async function googleRequest(path, options = {}) {
  const client = await computeAuth.getClient();
  const access = await client.getAccessToken();
  const token = typeof access === 'string' ? access : access?.token;
  if (!token) throw new Error('Google Cloud credentials are unavailable.');
  const response = await fetch(`https://compute.googleapis.com/compute/v1/projects/${encodeURIComponent(project)}${path}`, {
    ...options, headers: { authorization: `Bearer ${token}`, 'content-type': 'application/json', ...(options.headers || {}) },
    signal: AbortSignal.timeout(30000),
  });
  const data = await response.json().catch(() => ({}));
  if (!response.ok) throw new Error(`Compute Engine API returned ${response.status}: ${data.error?.message || 'request failed'}`);
  return data;
}
async function waitForOperation(operationName, maxMs = 150000) {
  const deadline = Date.now() + maxMs;
  while (Date.now() < deadline) {
    const operation = await googleRequest(`/zones/${encodeURIComponent(zone)}/operations/${encodeURIComponent(operationName)}`);
    if (operation.status === 'DONE') {
      if (operation.error?.errors?.length) throw new Error(operation.error.errors.map((item) => item.message).join('; '));
      return operation;
    }
    await new Promise((resolve) => setTimeout(resolve, 1800));
  }
  throw new Error('Compute Engine operation is still pending.');
}
async function getInstance(name) {
  return googleRequest(`/zones/${encodeURIComponent(zone)}/instances/${encodeURIComponent(name)}`);
}
function privateAddress(instance) {
  const address = instance.networkInterfaces?.[0]?.networkIP || '';
  if (!privateIpv4(address)) throw new Error('The VPS has no private VPC address.');
  return address;
}
async function waitForNoVnc(ip, maxMs = 180000) {
  const deadline = Date.now() + maxMs;
  while (Date.now() < deadline) {
    try {
      const response = await fetch(`http://${ip}:6080/vnc.html`, { signal: AbortSignal.timeout(2500), redirect: 'error' });
      if (response.ok) return;
    } catch { /* Wait for the session image's noVNC service. */ }
    await new Promise((resolve) => setTimeout(resolve, 2000));
  }
  throw new Error('The VM started, but its private noVNC service did not become ready.');
}
let sharedWakePromise = null;
async function googleProjectRequest(targetProject, path, options = {}) {
  const client = await computeAuth.getClient();
  const access = await client.getAccessToken();
  const token = typeof access === 'string' ? access : access?.token;
  if (!token) throw new Error('Google Cloud credentials are unavailable.');
  const response = await fetch(`https://compute.googleapis.com/compute/v1/projects/${encodeURIComponent(targetProject)}${path}`, {
    ...options, headers: { authorization: `Bearer ${token}`, 'content-type': 'application/json', ...(options.headers || {}) },
    signal: AbortSignal.timeout(30000),
  });
  const data = await response.json().catch(() => ({}));
  if (!response.ok) throw new Error(`Compute Engine API returned ${response.status}: ${data.error?.message || 'request failed'}`);
  return data;
}
async function ensureSharedHostRunning() {
  try {
    const probe = await fetch(`http://${sharedIp}:6080/`, { method: 'HEAD', signal: AbortSignal.timeout(1500), redirect: 'manual' });
    if (probe.status > 0 && probe.status < 500) return;
  } catch { /* Host appears asleep; wake via Compute Engine API. */ }
  if (sharedWakePromise) return sharedWakePromise;
  sharedWakePromise = (async () => {
    const instancePath = `/zones/${encodeURIComponent(sharedZone)}/instances/${encodeURIComponent(sharedInstance)}`;
    let inst = await googleProjectRequest(sharedProject, instancePath);
    const stopDeadline = Date.now() + 60000;
    while (['STOPPING', 'SUSPENDING'].includes(inst.status) && Date.now() < stopDeadline) {
      await new Promise((resolve) => setTimeout(resolve, 2000));
      inst = await googleProjectRequest(sharedProject, instancePath);
    }
    if (inst.status === 'TERMINATED' || inst.status === 'SUSPENDED') {
      const action = inst.status === 'SUSPENDED' ? 'resume' : 'start';
      const op = await googleProjectRequest(sharedProject, `${instancePath}/${action}`, { method: 'POST', body: '{}' });
      const opDeadline = Date.now() + 120000;
      while (Date.now() < opDeadline) {
        const cur = await googleProjectRequest(sharedProject, `/zones/${encodeURIComponent(sharedZone)}/operations/${encodeURIComponent(op.name)}`);
        if (cur.status === 'DONE') {
          if (cur.error?.errors?.length) throw new Error(cur.error.errors.map((item) => item.message).join('; '));
          break;
        }
        await new Promise((resolve) => setTimeout(resolve, 1800));
      }
    }
    await waitForNoVnc(sharedIp, 90000);
  })().finally(() => { sharedWakePromise = null; });
  return sharedWakePromise;
}
function ownerLabel(userId) { return crypto.createHash('sha256').update(`${provisionerSecret}:${userId}`).digest('hex').slice(0, 24); }
function instanceName(requestId) { return `bw-${requestId.slice(0, 28)}`; }
function requireRequest(input) {
  if (!Number.isInteger(input.user_id) || input.user_id < 1 || !/^[a-f0-9]{32}$/.test(input.request_id || '')) throw new Error('Invalid session request.');
}
function buildStartupScript(flavour, profile) {
  const safeFlavour = String(flavour || 'Home').replace(/[^A-Za-z0-9]/g, '') || 'Home';
  const ramMb = Math.min(Math.max(2048, ((Number(profile?.ram_gb) || 8) - 2) * 1024), 12288);
  const smp = Math.min(Math.max(2, Number(profile?.vcpus) || 4), 8);
  return `#!/usr/bin/env bash
set -euxo pipefail

FLAVOUR="${safeFlavour}"
export DEBIAN_FRONTEND=noninteractive

mkdir -p /usr/share/novnc
if [ -n "${playerHtmlB64}" ]; then
  echo "${playerHtmlB64}" | base64 -d > /usr/share/novnc/player.html
fi

if [ "\$FLAVOUR" = "Mobile" ]; then
  if ! command -v phoc >/dev/null 2>&1 || ! command -v wayvnc >/dev/null 2>&1 || ! command -v websockify >/dev/null 2>&1; then
    apt-get update -qq
    apt-get install -y -qq --no-install-recommends curl ca-certificates gnupg lsb-release phoc phosh squeekboard wayvnc novnc python3-websockify dbus-x11 sqlite3 iproute2
  fi
  if ! command -v waydroid >/dev/null 2>&1; then
    curl -s https://repo.waydro.id | bash
    apt-get install -y -qq waydroid
    waydroid init -s GAPPS -f || true
    systemctl enable --now waydroid-container || true
  fi
  modprobe binder_linux devices="binder,hwbinder,vndbinder" || true
  modprobe ashmem_linux || true

  id -u bitmobile >/dev/null 2>&1 || useradd -m -s /bin/bash -G video,render bitmobile
  MOBILE_UID="$(id -u bitmobile)"
  MOBILE_RUNTIME_DIR="/run/user/\${MOBILE_UID}"
  mkdir -p "\$MOBILE_RUNTIME_DIR" /etc/phosh
  chown -R bitmobile:bitmobile "\$MOBILE_RUNTIME_DIR"
  chmod 700 "\$MOBILE_RUNTIME_DIR"

  cat >/etc/phosh/phoc.ini <<'EOF'
[core]
xwayland=true

[output:HEADLESS-1]
mode=540x1170@60Hz
scale=1
EOF

  if ! pgrep -f "phoc.*phosh" >/dev/null 2>&1; then
    su - bitmobile -c '
      export XDG_RUNTIME_DIR="/run/user/$(id -u)"
      export LIBSEAT_BACKEND=noop
      export WLR_BACKENDS=headless
      export WLR_LIBINPUT_NO_DEVICES=1
      export WLR_RENDERER=pixman
      export WAYLAND_DISPLAY=wayland-0
      export XDG_SESSION_TYPE=wayland
      export GDK_BACKEND=wayland
      rm -f "\$XDG_RUNTIME_DIR/wayland-0" "\$XDG_RUNTIME_DIR/wayland-0.lock"
      nohup dbus-run-session -- sh -c "
        phoc -C /etc/phosh/phoc.ini -E phosh >/tmp/bitos-phosh.log 2>&1 &
        sleep 2
        wayvnc --output=HEADLESS-1 127.0.0.1 5900 >/tmp/bitos-wayvnc.log 2>&1 &
        waydroid session start >/tmp/bitos-waydroid.log 2>&1 &
        sleep 6
        waydroid show-full-ui >/tmp/bitos-waydroid-ui.log 2>&1 &
        wait
      " >/tmp/bitos-mobile-session.log 2>&1 &
    ' >/var/log/bitos-mobile.log 2>&1 &
  fi
else
  if ! command -v websockify >/dev/null 2>&1 || ! command -v qemu-system-x86_64 >/dev/null 2>&1; then
    apt-get update -qq
    apt-get install -y -qq --no-install-recommends qemu-system-x86 novnc python3-websockify iproute2
  fi

  PART1=""
  PART2=""
  for _ in $(seq 1 25); do
    if [ -b /dev/disk/by-id/google-bitos-flavour-part1 ] && [ -b /dev/disk/by-id/google-bitos-flavour-part2 ]; then
      PART1="/dev/disk/by-id/google-bitos-flavour-part1"
      PART2="/dev/disk/by-id/google-bitos-flavour-part2"
      break
    elif [ -b /dev/sdb1 ] && [ -b /dev/sdb2 ]; then
      PART1="/dev/sdb1"
      PART2="/dev/sdb2"
      break
    fi
    udevadm settle 2>/dev/null || true
    sleep 1
  done

  if [ -z "$PART1" ] || [ -z "$PART2" ]; then
    echo "BIT OS flavour disk partitions not found" >&2
    exit 1
  fi

  mkdir -p /mnt/bitos-efi
  mountpoint -q /mnt/bitos-efi || mount -o ro "$PART1" /mnt/bitos-efi

  ACCEL="tcg,thread=multi"
  if [ -r /dev/kvm ] && [ -w /dev/kvm ]; then
    ACCEL="kvm"
  fi

  if ! pgrep -f "qemu-system-x86_64.*bitos-efi" >/dev/null 2>&1; then
    nohup qemu-system-x86_64 \\
      -name "BIT OS \${FLAVOUR}" \\
      -machine q35 -accel "\$ACCEL" -cpu max -m ${ramMb} -smp ${smp} \\
      -kernel /mnt/bitos-efi/bzImage \\
      -append "root=/dev/vda rw rootwait console=ttyS0 quiet loglevel=3" \\
      -drive "file=\${PART2},if=virtio,format=raw" \\
      -device virtio-vga,xres=1280,yres=800 \\
      -device qemu-xhci -device usb-tablet -device usb-kbd \\
      -display none -vnc 127.0.0.1:0 -k en-us \\
      -netdev user,id=net0 -device virtio-net-pci,netdev=net0 \\
      -serial file:/var/log/bitos-qemu-serial.log -monitor none >/var/log/bitos-qemu.log 2>&1 &
  fi
fi

for _ in $(seq 1 30); do
  ss -ltn | grep -q ':5900 ' && break
  sleep 1
done

if ! ss -ltn | grep -q ':5900 '; then
  echo "The BIT OS desktop VNC service did not start" >&2
  exit 1
fi

if ! pgrep -f "websockify.*:6080" >/dev/null 2>&1; then
  nohup websockify --web /usr/share/novnc 0.0.0.0:6080 127.0.0.1:5900 >/var/log/bitos-novnc.log 2>&1 &
fi
`;
}
async function createInstance(input) {
  requireRequest(input);
  const profile = profileById.get(input.profile);
  const machineType = machineTypes[input.profile];
  const image = imageForFlavour(String(input.flavour || ''));
  if (!profile || !machineType || !project || !zone) {
    throw new Error('This BIT OS profile is not configured for provisioning.');
  }
  const accelerator = accelerators[input.profile];
  if (profile.gpu === 'required' && (!accelerator || !accelerator.type || !Number.isInteger(accelerator.count) || accelerator.count < 1)) {
    throw new Error('The GPU profile is not configured for this region.');
  }
  if (accelerator && (!accelerator.type || !Number.isInteger(accelerator.count) || accelerator.count < 1)) throw new Error('Invalid GPU profile configuration.');
  const name = instanceName(input.request_id);
  const existing = await googleRequest(`/zones/${encodeURIComponent(zone)}/instances/${encodeURIComponent(name)}`).catch((error) => {
    if (String(error.message).includes('returned 404')) return null;
    throw error;
  });
  const expectedOwner = ownerLabel(input.user_id);
  if (existing) {
    if (existing.labels?.['beyond-owner'] !== expectedOwner || existing.labels?.['beyond-request'] !== input.request_id) throw new Error('The matching VM name is owned by another session.');
    const hasFlavourDisk = (existing.disks || []).some((d) => d.deviceName === 'bitos-flavour');
    if (!hasFlavourDisk) {
      const delOp = await googleRequest(`/zones/${encodeURIComponent(zone)}/instances/${encodeURIComponent(name)}`, { method: 'DELETE' });
      await waitForOperation(delOp.name, 90000);
    } else {
      if (existing.status === 'TERMINATED') return changeInstanceState({ ...input, instance_name: name, zone }, 'resume');
      if (existing.status !== 'RUNNING') throw new Error(`The existing VPS is ${existing.status.toLowerCase()} and cannot be reused.`);
      const ip = privateAddress(existing);
      await waitForNoVnc(ip);
      return { instance_name: name, zone, private_ip: ip, runtime_limit_seconds: maxRunSeconds };
    }
  }
  const networkInterface = { network, accessConfigs: [{ type: 'ONE_TO_ONE_NAT', name: 'External NAT' }] };
  if (subnetwork) networkInterface.subnetwork = subnetwork;
  const resource = {
    name,
    machineType: `zones/${zone}/machineTypes/${machineType}`,
    labels: { 'beyond-owner': expectedOwner, 'beyond-request': input.request_id, 'beyond-profile': input.profile.toLowerCase() },
    tags: { items: ['beyond-webs-session'] },
    disks: [
      {
        boot: true,
        autoDelete: true,
        initializeParams: {
          sourceImage: hostImage,
          diskSizeGb: '20',
          diskType: `zones/${zone}/diskTypes/${diskType}`,
        },
      },
      {
        boot: false,
        autoDelete: true,
        deviceName: 'bitos-flavour',
        initializeParams: {
          sourceImage: image,
          diskSizeGb: String(Math.max(10, Number(profile.ssd_gb) || 10)),
          diskType: `zones/${zone}/diskTypes/${diskType}`,
        },
      },
    ],
    networkInterfaces: [networkInterface],
    metadata: { items: [
      { key: 'block-project-ssh-keys', value: 'TRUE' },
      { key: 'enable-oslogin', value: 'TRUE' },
      { key: 'beyond-webs-profile', value: input.profile },
      { key: 'beyond-webs-flavour', value: String(input.flavour || '') },
      { key: 'beyond-webs-work-mode', value: String(input.work_mode || '') },
      { key: 'startup-script', value: buildStartupScript(input.flavour, profile) },
    ]},
    scheduling: {
      automaticRestart: false,
      onHostMaintenance: accelerator ? 'TERMINATE' : 'MIGRATE',
      maxRunDuration: { seconds: String(maxRunSeconds) },
      instanceTerminationAction: 'STOP',
    },
  };
  if (accelerator) resource.guestAccelerators = [{ acceleratorType: `zones/${zone}/acceleratorTypes/${accelerator.type}`, acceleratorCount: accelerator.count }];
  let created = false;
  try {
    const operation = await googleRequest(`/zones/${encodeURIComponent(zone)}/instances`, { method: 'POST', body: JSON.stringify(resource) });
    created = true;
    await waitForOperation(operation.name);
    const instance = await getInstance(name);
    if (instance.status !== 'RUNNING') throw new Error('The VPS did not reach the running state.');
    const ip = privateAddress(instance);
    await waitForNoVnc(ip);
    return { instance_name: name, zone, private_ip: ip, runtime_limit_seconds: maxRunSeconds };
  } catch (error) {
    if (created) {
      try {
        const operation = await googleRequest(`/zones/${encodeURIComponent(zone)}/instances/${encodeURIComponent(name)}`, { method: 'DELETE' });
        await waitForOperation(operation.name, 60000);
      } catch (cleanupError) { console.error('VPS cleanup after failed provision did not finish:', cleanupError.message); }
    }
    throw error;
  }
}
async function changeInstanceState(input, action) {
  requireRequest(input);
  const name = input.instance_name || input.existing_instance_name || instanceName(input.request_id);
  const targetZone = input.zone || input.existing_zone || zone;
  if (typeof name !== 'string' || !/^bw-[a-f0-9]{28}$/.test(name) || targetZone !== zone) throw new Error('Invalid assigned VPS instance.');
  const instance = await getInstance(name).catch((error) => {
    if (String(error.message).includes('returned 404')) return null;
    throw error;
  });
  if (!instance) {
    if (action === 'delete') return { state: 'DELETED' };
    if (action === 'stop') return { state: 'TERMINATED' };
    return createInstance(input);
  }
  if (instance.labels?.['beyond-owner'] !== ownerLabel(input.user_id) || instance.labels?.['beyond-request'] !== input.request_id) throw new Error('VPS ownership check failed.');
  if (action === 'delete') {
    const operation = await googleRequest(`/zones/${encodeURIComponent(zone)}/instances/${encodeURIComponent(name)}`, { method: 'DELETE' });
    await waitForOperation(operation.name, 60000);
    return { state: 'DELETED' };
  }
  if (action === 'stop') {
    if (instance.status !== 'RUNNING') return { state: instance.status };
    const operation = await googleRequest(`/zones/${encodeURIComponent(zone)}/instances/${encodeURIComponent(name)}/stop`, { method: 'POST', body: '{}' });
    await waitForOperation(operation.name);
    return { state: 'TERMINATED' };
  }
  const hasFlavourDisk = (instance.disks || []).some((d) => d.deviceName === 'bitos-flavour');
  if (!hasFlavourDisk) {
    return createInstance(input);
  }
  if (instance.status === 'RUNNING') return { instance_name: name, zone, private_ip: privateAddress(instance), runtime_limit_seconds: maxRunSeconds };
  if (instance.status !== 'TERMINATED') throw new Error('VPS is not ready to resume.');
  const scheduling = await googleRequest(`/zones/${encodeURIComponent(zone)}/instances/${encodeURIComponent(name)}/setScheduling`, {
    method: 'POST', body: JSON.stringify({ automaticRestart: false, maxRunDuration: { seconds: String(maxRunSeconds) }, instanceTerminationAction: 'STOP' }),
  });
  await waitForOperation(scheduling.name);
  const operation = await googleRequest(`/zones/${encodeURIComponent(zone)}/instances/${encodeURIComponent(name)}/start`, { method: 'POST', body: '{}' });
  await waitForOperation(operation.name);
  const running = await getInstance(name);
  const ip = privateAddress(running);
  await waitForNoVnc(ip);
  return { instance_name: name, zone, private_ip: ip, runtime_limit_seconds: maxRunSeconds };
}

function postLookup(requestId, userId) {
  if (!lookupUrl || !cookieSecret) return Promise.reject(new Error('Beyond ID lookup is not configured.'));
  return new Promise((resolve, reject) => {
    const url = new URL(lookupUrl);
    const body = JSON.stringify({ request_id: requestId, user_id: userId });
    const timestamp = String(Math.floor(Date.now() / 1000));
    const signature = crypto.createHmac('sha256', cookieSecret).update(`${timestamp}\n${body}`).digest('hex');
    const transport = url.protocol === 'http:' ? http : https;
    const req = transport.request({
      protocol: url.protocol,
      hostname: url.hostname,
      port: url.port || (url.protocol === 'http:' ? 80 : 443),
      path: url.pathname + url.search,
      method: 'POST',
      family: 4,
      timeout: 8000,
      headers: {
        'content-type': 'application/json',
        'content-length': Buffer.byteLength(body),
        'x-beyond-timestamp': timestamp,
        'x-beyond-signature': signature,
      },
    }, (res) => {
      let data = '';
      res.setEncoding('utf8');
      res.on('data', (chunk) => { data += chunk; });
      res.on('end', () => {
        let json;
        try { json = JSON.parse(data); } catch { return reject(new Error('Invalid lookup response.')); }
        if (res.statusCode < 200 || res.statusCode >= 300 || !json.active || !privateIpv4(json.private_ip)) {
          return reject(new Error(json.error || 'This Beyond ID session is not active.'));
        }
        const expiry = Number(json.session_expires_at);
        if (!Number.isInteger(expiry) || expiry <= Date.now() / 1000) return reject(new Error('This VPS session has expired.'));
        resolve({ privateIp: json.private_ip, expiresAt: expiry });
      });
    });
    req.on('timeout', () => req.destroy(new Error('Beyond ID lookup request timed out.')));
    req.on('error', (err) => reject(err));
    req.write(body);
    req.end();
  });
}
function gatewayClaims(req) {
  const url = new URL(req.url || '/', 'http://gateway.local');
  let value = url.searchParams.get('token') || '';
  if (!value) {
    const cookies = String(req.headers.cookie || '').split(';').map((part) => part.trim());
    value = cookies.find((part) => part.startsWith('BW_GATEWAY='))?.slice('BW_GATEWAY='.length) || '';
  }
  const claims = verifyJwt(value, cookieSecret, 'beyond-webs-session');
  return claims;
}
async function resolveTarget(req) {
  const claims = gatewayClaims(req);
  let targetIp = claims.ip;
  let expiresAt = Number(claims.exp);
  if (!privateIpv4(targetIp)) {
    const session = await postLookup(claims.rid, claims.sub);
    targetIp = session.privateIp;
    expiresAt = session.expiresAt;
  }
  return { claims, privateIp: targetIp, expiresAt };
}
function proxyHttp(req, res, target, path) {
  const upstream = http.request({ hostname: target.privateIp, port: 6080, path, method: req.method, headers: {
    accept: req.headers.accept || '*/*', 'accept-encoding': 'identity',
    'user-agent': 'Beyond-Webs-noVNC-gateway',
  }, timeout: 15000 }, (response) => {
    res.writeHead(response.statusCode || 502, { 'cache-control': 'no-store', 'content-type': response.headers['content-type'] || 'application/octet-stream', 'x-content-type-options': 'nosniff' });
    response.pipe(res);
  });
  upstream.on('timeout', () => upstream.destroy(new Error('Desktop request timed out.')));
  upstream.on('error', () => { if (!res.headersSent) json(res, 502, { error: 'The BIT OS desktop is not responding.' }); else res.destroy(); });
  req.pipe(upstream);
}
function requestPath(req) {
  const pathname = new URL(req.url || '/', 'http://gateway.local').pathname;
  if (pathname.length > 2048 || pathname.includes('..') || pathname.includes('\\') || pathname.includes('\0')) throw new Error('Invalid desktop path.');
  if (pathname === '/') return '/player.html?autoconnect=true&resize=scale&path=websockify';
  return pathname + new URL(req.url || '/', 'http://gateway.local').search;
}
async function exchangeTicket(req, res) {
  if (!ticketSecret || !cookieSecret || !appOrigin) return json(res, 503, { error: 'Browser session gateway is not configured.' });
  const origin = String(req.headers.origin || '');
  const allowedOrigins = new Set([
    appOrigin,
    'https://host.beyondimagination.co.technology',
    'https://hosting.beyondimagination.co.technology',
    'https://beyondimagination.co.technology',
  ]);
  if (origin && origin !== 'null' && !allowedOrigins.has(origin)) return json(res, 403, { error: 'Unexpected Beyond Webs origin.' });
  const raw = await readBody(req, 4096);
  let ticket = '';
  if ((req.headers['content-type'] || '').startsWith('application/x-www-form-urlencoded')) ticket = new URLSearchParams(raw).get('ticket') || '';
  else { try { ticket = JSON.parse(raw).ticket || ''; } catch { /* Invalid ticket body. */ } }
  let claims;
  try { claims = verifyJwt(ticket, ticketSecret, 'beyond-webs-gateway'); }
  catch { return json(res, 401, { error: 'The desktop ticket is invalid or expired.' }); }
  let targetIp = claims.ip;
  let sessionExpiry = Number(claims.session_exp) || (claims.exp + 14400);
  if (!privateIpv4(targetIp)) {
    const session = await postLookup(claims.rid, claims.sub);
    targetIp = session.privateIp;
    sessionExpiry = Math.min(sessionExpiry, session.expiresAt);
  }
  if (sessionExpiry <= Date.now() / 1000) return json(res, 401, { error: 'The VPS session has expired.' });
  const flavour = String(claims.flavour || '');
  if (targetIp === sharedIp) {
    try { await ensureSharedHostRunning(); }
    catch (wakeErr) { console.error('Shared BIT OS host auto-wake failed:', wakeErr.message); }
  }
  if (flavour && targetIp === sharedIp) {
    try {
      await new Promise((resolve) => {
        const switchReq = http.request({
          hostname: targetIp,
          port: 6081,
          path: `/switch?flavour=${encodeURIComponent(flavour)}`,
          method: 'GET',
          timeout: 5000,
        }, (resp) => {
          resp.resume();
          resolve();
        });
        switchReq.on('error', () => resolve());
        switchReq.on('timeout', () => { switchReq.destroy(); resolve(); });
        switchReq.end();
      });
    } catch { /* Continue regardless */ }
  }
  const cookie = signJwt({ aud: 'beyond-webs-session', sub: claims.sub, rid: claims.rid, ip: targetIp, flavour, iat: Math.floor(Date.now() / 1000), exp: sessionExpiry }, cookieSecret);
  const maxAge = Math.max(1, sessionExpiry - Math.floor(Date.now() / 1000));
  const gatewayHost = req.headers.host || 'beyond-webs-gateway-214111770670.northamerica-northeast2.run.app';
  const playerRedirect = `${appOrigin || 'https://host.beyondimagination.co.technology'}/player.html?host=${encodeURIComponent(gatewayHost)}&token=${encodeURIComponent(cookie)}&autoconnect=true&resize=scale&path=websockify&flavour=${encodeURIComponent(flavour || '')}`;
  res.writeHead(303, {
    location: playerRedirect,
    'set-cookie': `BW_GATEWAY=${cookie}; Path=/; Max-Age=${maxAge}; Secure; HttpOnly; SameSite=Lax`,
    'cache-control': 'no-store', 'referrer-policy': 'no-referrer',
  });
  res.end();
}

const server = http.createServer(async (req, res) => {
  const url = new URL(req.url || '/', 'http://gateway.local');
  try {
    if (req.method === 'GET' && url.pathname === '/_health') return json(res, 200, { ok: true });
    if (url.pathname === '/auth/exchange') {
      if (req.method === 'POST') return await exchangeTicket(req, res);
      res.writeHead(302, { location: appOrigin || 'https://host.beyondimagination.co.technology' });
      res.end();
      return;
    }
    if (serviceMode === 'gateway' && url.pathname.startsWith('/internal/')) return json(res, 404, { error: 'Not found.' });
    if (serviceMode !== 'gateway' && ['/internal/provision', '/internal/resume', '/internal/stop', '/internal/delete'].includes(url.pathname) && req.method === 'POST') {
      const body = await readBody(req);
      verifyServiceRequest(req, body);
      const input = JSON.parse(body);
      const result = url.pathname === '/internal/provision' ? await createInstance(input)
        : await changeInstanceState(input, ({ '/internal/stop': 'stop', '/internal/delete': 'delete' })[url.pathname] || 'resume');
      return json(res, 200, result);
    }
    if (serviceMode === 'provisioner') return json(res, 404, { error: 'Not found.' });
    if (!['GET', 'HEAD'].includes(req.method || '')) return json(res, 405, { error: 'Method not allowed.' });
    const target = await resolveTarget(req);
    if (target.claims.exp <= Date.now() / 1000) return json(res, 401, { error: 'Desktop session expired.' });
    if (url.pathname === '/' || url.pathname === '/player.html') {
      const gatewayHost = req.headers.host || 'beyond-webs-gateway-214111770670.northamerica-northeast2.run.app';
      const playerRedirect = `${appOrigin || 'https://host.beyondimagination.co.technology'}/player.html?host=${encodeURIComponent(gatewayHost)}&token=${encodeURIComponent(url.searchParams.get('token') || '')}&autoconnect=true&resize=scale&path=websockify`;
      res.writeHead(302, { location: playerRedirect, 'cache-control': 'no-store' });
      res.end();
      return;
    }
    const path = requestPath(req);
    proxyHttp(req, res, target, path);
  } catch (error) {
    console.error('Beyond Webs request error:', url.pathname, error.message);
    const isInternal = url.pathname.startsWith('/internal/');
    const isTimeout = error.name === 'TimeoutError' || String(error.message).includes('timeout');
    const status = isTimeout ? 504 : error.message.includes('expired') ? 401 : (error.message.includes('configured') || isInternal) ? 503 : 400;
    if (!res.headersSent) json(res, status, { error: status === 400 ? 'The desktop request could not be authorized.' : error.message });
  }
});

const sockets = new WebSocketServer({ noServer: true, maxPayload: 64 * 1024 * 1024 });
server.on('upgrade', async (req, socket, head) => {
  try {
    if (serviceMode === 'provisioner') throw new Error('Gateway is disabled.');
    if (new URL(req.url || '/', 'http://gateway.local').pathname !== '/websockify') throw new Error('Invalid desktop socket.');
    const target = await resolveTarget(req);
    if (target.claims.exp <= Date.now() / 1000) throw new Error('Desktop session expired.');
    if (target.privateIp === sharedIp) {
      await ensureSharedHostRunning();
    }
    const upstream = new WebSocket(`ws://${target.privateIp}:6080/websockify`, { handshakeTimeout: 8000, maxPayload: 64 * 1024 * 1024 });
    sockets.handleUpgrade(req, socket, head, (browser) => {
      let connected = false;
      const closeBoth = (code = 1011) => { if (browser.readyState < WebSocket.CLOSING) browser.close(code); if (upstream.readyState < WebSocket.CLOSING) upstream.close(code); };
      upstream.on('open', () => { connected = true; });
      upstream.on('message', (data, binary) => { if (browser.readyState === WebSocket.OPEN) browser.send(data, { binary }); });
      browser.on('message', (data, binary) => {
        if (upstream.readyState === WebSocket.OPEN && upstream.bufferedAmount < 32 * 1024 * 1024) upstream.send(data, { binary });
        else closeBoth(1009);
      });
      browser.on('close', () => { if (upstream.readyState < WebSocket.CLOSING) upstream.close(); });
      upstream.on('close', () => { if (browser.readyState < WebSocket.CLOSING) browser.close(); });
      upstream.on('error', () => closeBoth());
      browser.on('error', () => closeBoth());
      setTimeout(() => { if (!connected) closeBoth(1013); }, 10000).unref();
    });
  } catch {
    socket.write('HTTP/1.1 401 Unauthorized\r\nConnection: close\r\n\r\n');
    socket.destroy();
  }
});

server.listen(port, '0.0.0.0', () => console.log(`Beyond Webs cloud control listening on ${port}`));
