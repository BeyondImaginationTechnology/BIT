import fs from 'fs';
import path from 'path';

const SRC_ROOT = 'C:/Users/Greg/Documents/Beyond_OS';
const DEST_ROOT = 'C:/Users/Greg/Documents/BIT';

function copyFolderRecursive(src, dest) {
  if (!fs.existsSync(src)) return;
  if (!fs.existsSync(dest)) fs.mkdirSync(dest, { recursive: true });
  const entries = fs.readdirSync(src, { withFileTypes: true });
  for (const entry of entries) {
    if (entry.name === '.git' || entry.name === 'node_modules' || entry.name === '.idea') continue;
    const srcPath = path.join(src, entry.name);
    const destPath = path.join(dest, entry.name);
    if (entry.isDirectory()) {
      copyFolderRecursive(srcPath, destPath);
    } else {
      fs.copyFileSync(srcPath, destPath);
    }
  }
}

// 1. Copy Android Projects
const androids = [
  'DailyBreathAndroid', 'BeyondFrenchAndroid', 'JaguarAndroid', 'BeyondTVAndroid',
  'BeyondTattooAndroid', 'BeyondGamesAndroid', 'BeyondSpaceAndroid', 'BeyondBabyNamesAndroid',
  'BeyondKitchenAndroid', 'BeyondOSAndroid', 'beyond-os-android', 'beyond-os-mobile'
];
for (const app of androids) {
  const src = path.join(SRC_ROOT, app);
  const dest = path.join(DEST_ROOT, 'frontend', 'android', app);
  if (fs.existsSync(src)) {
    console.log(`Copying Android: ${app}`);
    copyFolderRecursive(src, dest);
  }
}

// 2. Copy Apple / iOS Projects
const apples = [
  'DailyBreathApple', 'BeyondFrenchApple', 'JaguarApple', 'BeyondTVApple',
  'BeyondTattooApple', 'BeyondHealthApple', 'BeyondMathApple', 'BeyondSpaceApple',
  'BeyondWalletApple', 'BeyondBabyNamesApple', 'BeyondKitchenApple', 'FrenchQuestApple',
  'BeyondOSApple', 'BeyondMusicApple'
];
for (const app of apples) {
  const src = path.join(SRC_ROOT, app);
  const dest = path.join(DEST_ROOT, 'frontend', 'ios', app);
  if (fs.existsSync(src)) {
    console.log(`Copying Apple/iOS: ${app}`);
    copyFolderRecursive(src, dest);
  }
}

// 3. Copy Desktop Projects
const desktops = ['JaguarWorkspace', 'beyond-os-desktop'];
for (const app of desktops) {
  const src = path.join(SRC_ROOT, app);
  const dest = path.join(DEST_ROOT, 'frontend', 'desktop', app);
  if (fs.existsSync(src)) {
    console.log(`Copying Desktop: ${app}`);
    copyFolderRecursive(src, dest);
  }
}

// 4. Copy Backend Services
copyFolderRecursive(path.join(SRC_ROOT, 'server'), path.join(DEST_ROOT, 'backend', 'server'));
copyFolderRecursive(path.join(SRC_ROOT, 'api'), path.join(DEST_ROOT, 'backend', 'api'));
copyFolderRecursive(path.join(SRC_ROOT, 'sql'), path.join(DEST_ROOT, 'backend', 'sql'));

// 5. Copy Shared Core Libraries & Tools
copyFolderRecursive(path.join(SRC_ROOT, 'includes'), path.join(DEST_ROOT, 'lib', 'core', 'includes'));
copyFolderRecursive(path.join(SRC_ROOT, 'config'), path.join(DEST_ROOT, 'lib', 'core', 'config'));
copyFolderRecursive(path.join(SRC_ROOT, 'docs'), path.join(DEST_ROOT, 'lib', 'docs'));
copyFolderRecursive(path.join(SRC_ROOT, 'tools'), path.join(DEST_ROOT, 'lib', 'tools'));

// 6. Copy Web Applications to frontend/web/
const webApps = [
  'beyond-tv', 'beyond-tattoo', 'dailybreath', 'ai', 'beyond-apps', 'app-store', 'beyond-id',
  'beyond-french', 'beyond-kitchen', 'beyond-health', 'beyond-math', 'beyond-market',
  'beyond-space', 'beyond-games', 'beyond-webs', 'beyond-jobs', 'beyond-sell',
  'beyond-skate', 'beyond-radio', 'beyond-media', 'beyond-casino', 'beyond-preschool',
  'beyond-ancient', 'beyond-baby-names', 'academy', 'recipe', 'os', 'assets', 'AppStoreAssets'
];
for (const app of webApps) {
  const src = path.join(SRC_ROOT, app);
  const dest = path.join(DEST_ROOT, 'frontend', 'web', app);
  if (fs.existsSync(src)) {
    console.log(`Copying Web App: ${app}`);
    copyFolderRecursive(src, dest);
  }
}

// Root Web Pages
const rootFiles = [
  'index.php', 'about.php', 'blog.php', 'contact.php', 'forum.php',
  'investors.php', 'release-notes.php', 'help-center.php', 'sitemap.xml',
  'robots.txt', 'ads.txt', '.htaccess', 'manifest.webmanifest', 'service-worker.js',
  'offline.html', 'SECURITY.md', 'CONTRIBUTING.md', 'CONTENT_RIGHTS.md', 'LICENSE', 'README.md'
];
for (const file of rootFiles) {
  const src = path.join(SRC_ROOT, file);
  const dest = path.join(DEST_ROOT, 'frontend', 'web', file);
  if (fs.existsSync(src)) {
    fs.copyFileSync(src, dest);
  }
}

console.log('✅ All application modules copied to C:/Users/Greg/Documents/BIT!');
