<?php
declare(strict_types=1);
$layoutFile = dirname(__DIR__, 3) . '/lib/core/includes/app-layout.php';
if (!is_file($layoutFile)) $layoutFile = dirname(__DIR__) . '/includes/app-layout.php';
if (is_file($layoutFile)) require_once $layoutFile;
$wallet = beyond_nav_bootstrap('Beyond Library');
?>
<!doctype html>
<html lang="en">
<head>
<script>(function(){try{var t=localStorage.getItem('beyond-theme');document.documentElement.dataset.theme=['dark','light','sunset','ocean','forest'].includes(t)?t:'dark';}catch(e){document.documentElement.dataset.theme='dark';}})();</script>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1,viewport-fit=cover">
<meta name="theme-color" content="#090a11">
<title>Beyond Library | Personal Vault &amp; File Library</title>
<meta name="description" content="Your private, persistent local vault for downloaded and saved audio, video, documents, and images across Beyond Media.">
<link rel="manifest" href="<?=e(beyond_url('manifest.webmanifest'))?>">
<link rel="stylesheet" href="<?=e(beyond_url('assets/css/bos-21.css'))?>">
</head>
<body class="bos-page lib-page">
<main class="bos-main lib-main">
  <section class="bos-hero lib-hero">
    <div class="lib-hero-copy">
      <span class="bos-kicker">Beyond Library · Personal Vault</span>
      <h1>Your Private<br><em>File Library.</em></h1>
      <p>Store, organize, preview, and export all your downloaded and saved files across Beyond Media. Files stay in your browser's private IndexedDB vault—never uploaded.</p>
      <div class="bos-actions">
        <label class="bos-btn lib-primary" for="libFileInput"><span>＋</span> Add files to vault</label>
        <a class="bos-btn secondary" href="/beyond-media/"><span>◀</span> Back to Beyond Media</a>
      </div>
      <div class="lib-stats">
        <span><b id="statCount">0</b> saved files</span>
        <span><b id="statSize">0 B</b> used</span>
        <span><b>100%</b> private local vault</span>
      </div>
    </div>
    <div class="lib-dropzone" id="libDropzone">
      <input id="libFileInput" type="file" multiple hidden>
      <div class="lib-drop-inner">
        <span class="lib-drop-icon">🗄️</span>
        <strong>Drop files here</strong>
        <small>MP3, MP4, WebM, EPUB, PDF, TXT, PNG &amp; more</small>
      </div>
    </div>
  </section>

  <section class="lib-panel">
    <div class="lib-toolbar">
      <input id="libSearch" type="search" placeholder="Search saved files by name or type…">
      <div class="lib-filters" role="group" aria-label="Filter library files">
        <button class="active" type="button" data-lib-filter="all">All</button>
        <button type="button" data-lib-filter="audio">Audio</button>
        <button type="button" data-lib-filter="video">Video</button>
        <button type="button" data-lib-filter="ebook">eBooks 📚</button>
        <button type="button" data-lib-filter="document">Documents</button>
        <button type="button" data-lib-filter="image">Images</button>
        <button type="button" data-lib-filter="favorites">Favorites ★</button>
      </div>
      <div class="lib-actions-bar">
        <select id="libSort" aria-label="Sort files">
          <option value="newest">Newest first</option>
          <option value="name">Name (A–Z)</option>
          <option value="size">Largest first</option>
        </select>
        <button type="button" class="lib-btn-outline" id="libExportAll">Export all</button>
        <button type="button" class="lib-btn-danger" id="libClearAll">Clear vault</button>
      </div>
    </div>

    <div class="lib-grid" id="libGrid"></div>
    <p class="lib-empty" id="libEmpty">Your vault is empty. Drop files above or click <b>Add files to vault</b> to save audio, video, PDFs, or images locally.</p>
  </section>

  <section class="lib-panel" id="collection-tracker">
    <div class="col-head">
      <div>
        <span class="bos-kicker">Physical &amp; Digital Catalog</span>
        <h2>Games, Books, DVDs &amp; Blu-rays</h2>
      </div>
      <span class="col-count"><b id="colCount">0</b> items cataloged</span>
    </div>

    <form class="col-form" id="colForm">
      <input id="colTitle" type="text" required placeholder="Title (e.g. Elden Ring, Dune, The Dark Knight 4K)">
      <select id="colType" aria-label="Media type">
        <option value="Game">🎮 Game</option>
        <option value="Book">📚 Book</option>
        <option value="DVD">💿 DVD</option>
        <option value="Blu-ray">📀 Blu-ray</option>
        <option value="Vinyl / CD">🎵 Vinyl / CD</option>
        <option value="Digital">💾 Digital</option>
      </select>
      <input id="colMeta" type="text" placeholder="Platform / Format / Author (optional)">
      <select id="colStatus" aria-label="Status">
        <option value="Owned">Owned</option>
        <option value="In Progress">In Progress</option>
        <option value="Completed">Completed</option>
        <option value="Wishlist">Wishlist</option>
      </select>
      <button class="bos-btn lib-primary" type="submit">＋ Add item</button>
    </form>

    <div class="lib-filters" id="colFilters" role="group" aria-label="Filter collection">
      <button class="active" type="button" data-col-filter="all">All</button>
      <button type="button" data-col-filter="Game">🎮 Games</button>
      <button type="button" data-col-filter="Book">📚 Books</button>
      <button type="button" data-col-filter="DVD">💿 DVDs</button>
      <button type="button" data-col-filter="Blu-ray">📀 Blu-rays</button>
      <button type="button" data-col-filter="Vinyl / CD">🎵 Vinyl / CD</button>
    </div>

    <div class="lib-grid" id="colGrid" style="margin-top:16px"></div>
    <p class="lib-empty" id="colEmpty">No games, books, DVDs, or Blu-rays cataloged yet. Add your first item above.</p>
  </section>
</main>

<dialog id="libPreviewDialog">
  <div class="lib-dialog-head">
    <strong id="libPreviewTitle">Preview</strong>
    <button class="lib-dialog-close" type="button" aria-label="Close">×</button>
  </div>
  <div id="libPreviewBody"></div>
</dialog>

<script>
const DB_NAME = 'BeyondLibraryVault', DB_VERSION = 2, STORE_NAME = 'files', COL_STORE = 'collection';
let db = null, allFiles = [], allCollection = [], activeFilter = 'all', activeColFilter = 'all', activeObjectUrl = null;
const q = s => document.querySelector(s);
const esc = s => String(s ?? '').replace(/[&<>"']/g, c => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#039;'}[c]));

function openVault() {
  return new Promise((resolve, reject) => {
    const req = indexedDB.open(DB_NAME, DB_VERSION);
    req.onupgradeneeded = e => {
      const d = e.target.result;
      if (!d.objectStoreNames.contains(STORE_NAME)) d.createObjectStore(STORE_NAME, { keyPath: 'id' });
      if (!d.objectStoreNames.contains(COL_STORE)) d.createObjectStore(COL_STORE, { keyPath: 'id' });
    };
    req.onsuccess = e => { db = e.target.result; resolve(db); };
    req.onerror = e => reject(e.target.error);
  });
}

function getAllVaultFiles() {
  return new Promise((resolve, reject) => {
    const tx = db.transaction(STORE_NAME, 'readonly');
    const req = tx.objectStore(STORE_NAME).getAll();
    req.onsuccess = () => resolve(req.result || []);
    req.onerror = () => reject(req.error);
  });
}

function saveVaultFile(record) {
  return new Promise((resolve, reject) => {
    const tx = db.transaction(STORE_NAME, 'readwrite');
    tx.objectStore(STORE_NAME).put(record);
    tx.oncomplete = () => resolve();
    tx.onerror = () => reject(tx.error);
  });
}

function deleteVaultFile(id) {
  return new Promise((resolve, reject) => {
    const tx = db.transaction(STORE_NAME, 'readwrite');
    tx.objectStore(STORE_NAME).delete(id);
    tx.oncomplete = () => resolve();
    tx.onerror = () => reject(tx.error);
  });
}

function clearVaultStore() {
  return new Promise((resolve, reject) => {
    const tx = db.transaction(STORE_NAME, 'readwrite');
    tx.objectStore(STORE_NAME).clear();
    tx.oncomplete = () => resolve();
    tx.onerror = () => reject(tx.error);
  });
}

function classifyType(mime, name) {
  const m = (mime || '').toLowerCase(), n = (name || '').toLowerCase();
  if (m.startsWith('audio/') || /\.(mp3|wav|m4a|ogg|flac|aac)$/.test(n)) return 'audio';
  if (m.startsWith('video/') || /\.(mp4|webm|mov|mkv)$/.test(n)) return 'video';
  if (m.startsWith('image/') || /\.(png|jpe?g|gif|webp|svg)$/.test(n)) return 'image';
  if (m === 'application/epub+zip' || /\.(epub|mobi|azw3)$/.test(n)) return 'ebook';
  if (m === 'application/pdf' || /\.(pdf|txt|md)$/.test(n)) return 'ebook';
  return 'document';
}

function typeIcon(kind) {
  return { audio: '🎵', video: '🎬', image: '🖼️', ebook: '📚', document: '📄' }[kind] || '📁';
}

function formatBytes(n) {
  if (!Number.isFinite(Number(n)) || n <= 0) return '0 B';
  const u = ['B', 'KB', 'MB', 'GB'];
  let i = 0;
  while (n >= 1024 && i < 3) { n /= 1024; i++; }
  return n.toFixed(i ? 1 : 0) + ' ' + u[i];
}

async function addFiles(fileList) {
  for (const file of fileList) {
    const id = `${Date.now()}-${Math.random().toString(36).slice(2, 8)}`;
    await saveVaultFile({
      id,
      name: file.name,
      type: file.type || 'application/octet-stream',
      kind: classifyType(file.type, file.name),
      size: file.size,
      favorite: false,
      addedAt: Date.now(),
      blob: file
    });
  }
  await refreshVault();
}

async function refreshVault() {
  allFiles = await getAllVaultFiles();
  q('#statCount').textContent = allFiles.length;
  const totalBytes = allFiles.reduce((sum, f) => sum + (f.size || 0), 0);
  q('#statSize').textContent = formatBytes(totalBytes);
  renderGrid();
}

function renderGrid() {
  const term = q('#libSearch').value.trim().toLowerCase();
  const sort = q('#libSort').value;
  let list = allFiles.filter(f => {
    const matchFilter = activeFilter === 'all'
      || (activeFilter === 'favorites' ? f.favorite : f.kind === activeFilter);
    const matchSearch = !term || f.name.toLowerCase().includes(term) || f.kind.includes(term);
    return matchFilter && matchSearch;
  });

  if (sort === 'name') list.sort((a, b) => a.name.localeCompare(b.name));
  else if (sort === 'size') list.sort((a, b) => (b.size || 0) - (a.size || 0));
  else list.sort((a, b) => (b.addedAt || 0) - (a.addedAt || 0));

  const grid = q('#libGrid');
  q('#libEmpty').hidden = list.length > 0;
  grid.innerHTML = list.map(f => `
    <article class="lib-card" data-id="${esc(f.id)}">
      <div class="lib-card-top">
        <span class="lib-badge">${typeIcon(f.kind)} ${esc(f.kind)}</span>
        <button type="button" class="lib-fav ${f.favorite ? 'on' : ''}" data-fav="${esc(f.id)}" title="Favorite">★</button>
      </div>
      <h3>${esc(f.name)}</h3>
      <p>${formatBytes(f.size)} · ${new Date(f.addedAt).toLocaleDateString()}</p>
      <div class="lib-card-actions">
        <button type="button" data-preview="${esc(f.id)}">Preview</button>
        <button type="button" data-download="${esc(f.id)}">Save</button>
        <button type="button" class="danger" data-delete="${esc(f.id)}">Delete</button>
      </div>
    </article>
  `).join('');
}

q('#libFileInput').addEventListener('change', e => {
  if (e.target.files?.length) addFiles(e.target.files);
  e.target.value = '';
});

const dz = q('#libDropzone');
['dragenter', 'dragover'].forEach(ev => dz.addEventListener(ev, e => { e.preventDefault(); dz.classList.add('dragover'); }));
['dragleave', 'drop'].forEach(ev => dz.addEventListener(ev, e => { e.preventDefault(); dz.classList.remove('dragover'); }));
dz.addEventListener('drop', e => {
  if (e.dataTransfer?.files?.length) addFiles(e.dataTransfer.files);
});
dz.addEventListener('click', () => q('#libFileInput').click());

document.querySelectorAll('[data-lib-filter]').forEach(btn => {
  btn.addEventListener('click', () => {
    document.querySelectorAll('[data-lib-filter]').forEach(b => b.classList.toggle('active', b === btn));
    activeFilter = btn.dataset.libFilter;
    renderGrid();
  });
});

q('#libSearch').addEventListener('input', renderGrid);
q('#libSort').addEventListener('change', renderGrid);

q('#libGrid').addEventListener('click', async e => {
  const favBtn = e.target.closest('[data-fav]');
  if (favBtn) {
    const item = allFiles.find(f => f.id === favBtn.dataset.fav);
    if (item) { item.favorite = !item.favorite; await saveVaultFile(item); await refreshVault(); }
    return;
  }
  const delBtn = e.target.closest('[data-delete]');
  if (delBtn) {
    await deleteVaultFile(delBtn.dataset.delete);
    await refreshVault();
    return;
  }
  const dlBtn = e.target.closest('[data-download]');
  if (dlBtn) {
    const item = allFiles.find(f => f.id === dlBtn.dataset.download);
    if (item?.blob) {
      const url = URL.createObjectURL(item.blob);
      const a = document.createElement('a');
      a.href = url; a.download = item.name; a.click();
      setTimeout(() => URL.revokeObjectURL(url), 2000);
    }
    return;
  }
  const prevBtn = e.target.closest('[data-preview]');
  if (prevBtn) {
    const item = allFiles.find(f => f.id === prevBtn.dataset.preview);
    if (!item?.blob) return;
    if (activeObjectUrl) URL.revokeObjectURL(activeObjectUrl);
    activeObjectUrl = URL.createObjectURL(item.blob);
    q('#libPreviewTitle').textContent = item.name;
    const body = q('#libPreviewBody');
    if (item.kind === 'audio') body.innerHTML = `<audio controls autoplay src="${activeObjectUrl}" style="width:100%"></audio>`;
    else if (item.kind === 'video') body.innerHTML = `<video controls autoplay playsinline src="${activeObjectUrl}" style="width:100%;max-height:65vh;border-radius:12px"></video>`;
    else if (item.kind === 'image') body.innerHTML = `<img src="${activeObjectUrl}" alt="" style="max-width:100%;max-height:65vh;border-radius:12px;display:block;margin:auto">`;
    else if (item.kind === 'ebook') openEbookReader(item, body, activeObjectUrl);
    else body.innerHTML = `<iframe src="${activeObjectUrl}" style="width:100%;height:65vh;border:0;border-radius:12px;background:#fff"></iframe>`;
    q('#libPreviewDialog').showModal();
  }
});

let readerFontSize = 18, readerTheme = 'dark';
function openEbookReader(item, container, objectUrl) {
  const name = (item.name || '').toLowerCase();
  if (name.endsWith('.pdf')) {
    container.innerHTML = `<iframe src="${objectUrl}" style="width:100%;height:70vh;border:0;border-radius:12px;background:#fff"></iframe>`;
    return;
  }
  if (name.endsWith('.epub')) {
    container.innerHTML = `
      <div class="reader-bar">
        <button type="button" id="epubPrev">‹ Prev</button>
        <button type="button" id="epubNext">Next ›</button>
        <button type="button" id="readerSmaller">A-</button>
        <button type="button" id="readerLarger">A+</button>
        <select id="readerThemeSel"><option value="dark">Dark</option><option value="sepia">Sepia</option><option value="light">Light</option></select>
      </div>
      <div id="epubViewer" style="width:100%;height:64vh;border-radius:12px;overflow:hidden;background:#121528"></div>`;
    const loadEpub = () => {
      const book = ePub(item.blob);
      const rendition = book.renderTo('epubViewer', { width: '100%', height: '100%' });
      rendition.display();
      q('#epubPrev').onclick = () => rendition.prev();
      q('#epubNext').onclick = () => rendition.next();
      q('#readerSmaller').onclick = () => { readerFontSize = Math.max(12, readerFontSize - 2); rendition.themes.fontSize(readerFontSize + 'px'); };
      q('#readerLarger').onclick = () => { readerFontSize = Math.min(30, readerFontSize + 2); rendition.themes.fontSize(readerFontSize + 'px'); };
      q('#readerThemeSel').onchange = e => {
        const bg = { dark: '#121528', sepia: '#f4ecd8', light: '#ffffff' }[e.target.value];
        const fg = { dark: '#e8ecf8', sepia: '#433422', light: '#1a1a1a' }[e.target.value];
        rendition.themes.default({ body: { background: bg, color: fg } });
      };
    };
    if (window.ePub) loadEpub();
    else {
      const s1 = document.createElement('script');
      s1.src = 'https://cdnjs.cloudflare.com/ajax/libs/jszip/3.10.1/jszip.min.js';
      s1.onload = () => {
        const s2 = document.createElement('script');
        s2.src = 'https://cdn.jsdelivr.net/npm/epubjs@0.3.93/dist/epub.min.js';
        s2.onload = loadEpub;
        document.head.appendChild(s2);
      };
      document.head.appendChild(s1);
    }
    return;
  }
  // TXT / MD reader
  item.blob.text().then(text => {
    container.innerHTML = `
      <div class="reader-bar">
        <button type="button" id="readerSmaller">A-</button>
        <button type="button" id="readerLarger">A+</button>
        <select id="readerThemeSel"><option value="dark">Dark</option><option value="sepia">Sepia</option><option value="light">Light</option></select>
      </div>
      <div id="textReader" class="reader-text dark">${esc(text).replace(/\n/g, '<br>')}</div>`;
    const box = q('#textReader');
    box.style.fontSize = readerFontSize + 'px';
    q('#readerSmaller').onclick = () => { readerFontSize = Math.max(12, readerFontSize - 2); box.style.fontSize = readerFontSize + 'px'; };
    q('#readerLarger').onclick = () => { readerFontSize = Math.min(30, readerFontSize + 2); box.style.fontSize = readerFontSize + 'px'; };
    q('#readerThemeSel').onchange = e => { box.className = 'reader-text ' + e.target.value; };
  });
}

q('#libExportAll').addEventListener('click', () => {
  allFiles.forEach((item, idx) => {
    setTimeout(() => {
      const url = URL.createObjectURL(item.blob);
      const a = document.createElement('a');
      a.href = url; a.download = item.name; a.click();
      setTimeout(() => URL.revokeObjectURL(url), 2000);
    }, idx * 250);
  });
});

q('#libClearAll').addEventListener('click', async () => {
  if (!allFiles.length) return;
  if (confirm(`Remove all ${allFiles.length} files from your local vault?`)) {
    await clearVaultStore();
    await refreshVault();
  }
});

q('.lib-dialog-close').addEventListener('click', () => q('#libPreviewDialog').close());
q('#libPreviewDialog').addEventListener('click', e => { if (e.target === q('#libPreviewDialog')) q('#libPreviewDialog').close(); });

openVault().then(async () => { await refreshVault(); await refreshCollection(); });

function colIcon(type) {
  return { 'Game': '🎮', 'Book': '📚', 'DVD': '💿', 'Blu-ray': '📀', 'Vinyl / CD': '🎵', 'Digital': '💾' }[type] || '📦';
}

function getAllCollection() {
  return new Promise((resolve, reject) => {
    const tx = db.transaction(COL_STORE, 'readonly');
    const req = tx.objectStore(COL_STORE).getAll();
    req.onsuccess = () => resolve(req.result || []);
    req.onerror = () => reject(req.error);
  });
}

function saveCollectionItem(item) {
  return new Promise((resolve, reject) => {
    const tx = db.transaction(COL_STORE, 'readwrite');
    tx.objectStore(COL_STORE).put(item);
    tx.oncomplete = () => resolve();
    tx.onerror = () => reject(tx.error);
  });
}

function deleteCollectionItem(id) {
  return new Promise((resolve, reject) => {
    const tx = db.transaction(COL_STORE, 'readwrite');
    tx.objectStore(COL_STORE).delete(id);
    tx.oncomplete = () => resolve();
    tx.onerror = () => reject(tx.error);
  });
}

async function refreshCollection() {
  allCollection = (await getAllCollection()).sort((a, b) => (b.addedAt || 0) - (a.addedAt || 0));
  q('#colCount').textContent = allCollection.length;
  renderCollection();
}

function renderCollection() {
  const list = allCollection.filter(item => activeColFilter === 'all' || item.type === activeColFilter);
  q('#colEmpty').hidden = list.length > 0;
  q('#colGrid').innerHTML = list.map(item => `
    <article class="lib-card">
      <div class="lib-card-top">
        <span class="lib-badge">${colIcon(item.type)} ${esc(item.type)}</span>
        <span class="col-status">${esc(item.status)}</span>
      </div>
      <h3>${esc(item.title)}</h3>
      <p>${item.meta ? esc(item.meta) + ' · ' : ''}${new Date(item.addedAt).toLocaleDateString()}</p>
      <div class="lib-card-actions">
        <button type="button" class="danger" data-col-del="${esc(item.id)}">Remove</button>
      </div>
    </article>
  `).join('');
}

q('#colForm').addEventListener('submit', async e => {
  e.preventDefault();
  const title = q('#colTitle').value.trim();
  if (!title) return;
  await saveCollectionItem({
    id: `${Date.now()}-${Math.random().toString(36).slice(2, 7)}`,
    title,
    type: q('#colType').value,
    meta: q('#colMeta').value.trim(),
    status: q('#colStatus').value,
    addedAt: Date.now()
  });
  q('#colTitle').value = '';
  q('#colMeta').value = '';
  await refreshCollection();
});

document.querySelectorAll('[data-col-filter]').forEach(btn => {
  btn.addEventListener('click', () => {
    document.querySelectorAll('[data-col-filter]').forEach(b => b.classList.toggle('active', b === btn));
    activeColFilter = btn.dataset.colFilter;
    renderCollection();
  });
});

q('#colGrid').addEventListener('click', async e => {
  const del = e.target.closest('[data-col-del]');
  if (del) {
    await deleteCollectionItem(del.dataset.colDel);
    await refreshCollection();
  }
});
</script>

<style>
.lib-main{width:min(1320px,calc(100% - 28px));padding-bottom:60px}
.lib-hero{display:grid;grid-template-columns:1.1fr .9fr;gap:28px;align-items:center;background:radial-gradient(circle at 86% 12%,rgba(0,240,255,.22),transparent 30%),linear-gradient(135deg,#080f2a,#171238 58%,#27103b)}
.lib-hero-copy h1{font-size:clamp(2.8rem,6vw,5rem);line-height:.95;letter-spacing:-.05em}
.lib-hero-copy h1 em{font-style:normal;background:linear-gradient(90deg,#00f0ff,#7c4dff,#ff2e93);-webkit-background-clip:text;background-clip:text;color:transparent}
.lib-stats{display:flex;flex-wrap:wrap;gap:9px;margin-top:20px}
.lib-stats span{padding:8px 12px;border:1px solid rgba(255,255,255,.12);border-radius:999px;background:rgba(255,255,255,.05);color:#aeb6d5;font-size:.8rem}
.lib-stats b{color:#fff}
.lib-dropzone{display:grid;place-items:center;min-height:240px;padding:24px;border:2px dashed rgba(0,240,255,.35);border-radius:24px;background:rgba(10,14,34,.65);text-align:center;cursor:pointer;transition:border-color .2s,background .2s}
.lib-dropzone.dragover,.lib-dropzone:hover{border-color:#00f0ff;background:rgba(0,240,255,.08)}
.lib-drop-inner{display:grid;gap:8px;justify-items:center}
.lib-drop-icon{font-size:2.6rem}
.lib-drop-inner small{color:var(--bos-muted)}
.lib-panel{margin:20px 0;padding:clamp(20px,3vw,32px);border:1px solid var(--bos-line);border-radius:24px;background:rgba(18,18,45,.76)}
.lib-toolbar{display:grid;gap:14px;margin-bottom:20px}
.lib-toolbar input,.lib-toolbar select{padding:12px 14px;border:1px solid var(--bos-line);border-radius:12px;background:#080c25;color:#fff;font:inherit}
.lib-filters{display:flex;flex-wrap:wrap;gap:8px}
.lib-filters button{padding:8px 14px;border:1px solid var(--bos-line);border-radius:999px;background:rgba(255,255,255,.04);color:#aeb5d2;font:inherit;font-size:.82rem;font-weight:800;cursor:pointer}
.lib-filters button.active{border-color:#00f0ff;background:linear-gradient(135deg,#00c4ff,#6d4aff);color:#fff}
.lib-actions-bar{display:flex;flex-wrap:wrap;gap:10px;align-items:center}
.lib-btn-outline,.lib-btn-danger{padding:10px 14px;border-radius:12px;font:inherit;font-size:.84rem;font-weight:800;cursor:pointer;border:1px solid var(--bos-line);background:rgba(255,255,255,.06);color:#fff}
.lib-btn-danger{border-color:rgba(255,77,109,.4);color:#ff6b8b}
.lib-grid{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:14px}
.lib-card{padding:16px;border:1px solid var(--bos-line);border-radius:16px;background:#090d22;display:grid;gap:8px}
.lib-card-top{display:flex;justify-content:space-between;align-items:center}
.lib-badge{font-size:.72rem;font-weight:900;text-transform:uppercase;color:#00f0ff}
.lib-fav{border:0;background:none;color:#5d6484;font-size:1.2rem;cursor:pointer}
.lib-fav.on{color:#ffb84d}
.lib-card h3{margin:0;font-size:1rem;word-break:break-word}
.lib-card p{margin:0;color:var(--bos-muted);font-size:.8rem}
.lib-card-actions{display:flex;gap:10px;margin-top:4px}
.lib-card-actions button{border:0;background:rgba(255,255,255,.08);color:#fff;padding:6px 10px;border-radius:8px;font:inherit;font-size:.78rem;font-weight:800;cursor:pointer}
.lib-card-actions button.danger{color:#ff6b8b}
.lib-empty{text-align:center;color:var(--bos-muted);padding:32px 12px}
#libPreviewDialog{width:min(780px,calc(100% - 28px));padding:22px;border:1px solid rgba(255,255,255,.2);border-radius:20px;background:#0e122b;color:#fff}
#libPreviewDialog::backdrop{background:rgba(2,4,13,.8);backdrop-filter:blur(8px)}
.lib-dialog-head{display:flex;justify-content:space-between;align-items:center;margin-bottom:14px}
.lib-dialog-close{border:0;background:none;color:#fff;font-size:1.8rem;cursor:pointer}
.reader-bar{display:flex;gap:8px;flex-wrap:wrap;margin-bottom:10px}
.reader-bar button,.reader-bar select{padding:6px 12px;border-radius:8px;border:1px solid var(--bos-line);background:rgba(255,255,255,.08);color:#fff;font:inherit;font-size:.82rem;font-weight:800;cursor:pointer}
.reader-text{height:64vh;overflow:auto;padding:24px;border-radius:12px;line-height:1.75;font-family:Georgia,serif}
.reader-text.dark{background:#121528;color:#e8ecf8}
.reader-text.sepia{background:#f4ecd8;color:#433422}
.reader-text.light{background:#ffffff;color:#1a1a1a}
.col-head{display:flex;justify-content:space-between;align-items:end;gap:16px;margin-bottom:16px}
.col-head h2{margin:.2rem 0 0;font-size:clamp(1.5rem,3vw,2.1rem)}
.col-count{font-size:.85rem;color:var(--bos-muted)}
.col-count b{color:#fff}
.col-form{display:grid;grid-template-columns:1.4fr .8fr 1.1fr .8fr auto;gap:10px;margin-bottom:16px}
.col-form input,.col-form select{padding:11px 13px;border:1px solid var(--bos-line);border-radius:12px;background:#080c25;color:#fff;font:inherit}
.col-status{font-size:.72rem;font-weight:800;padding:3px 9px;border-radius:999px;background:rgba(255,255,255,.08);color:#aeb6d5}
@media(max-width:920px){.col-form{grid-template-columns:1fr 1fr}}
@media(max-width:560px){.col-form{grid-template-columns:1fr}}
@media(max-width:880px){.lib-hero{grid-template-columns:1fr}.lib-grid{grid-template-columns:repeat(2,minmax(0,1fr))}}
@media(max-width:600px){.lib-grid{grid-template-columns:1fr}}
</style>
<?php bos_page_end(); ?>
