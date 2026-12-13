const { spawnSync } = require('node:child_process');
const fs = require('node:fs');
const os = require('node:os');
const path = require('node:path');

const projectDir = path.resolve(__dirname, '..');
const electronDist = path.join(projectDir, 'node_modules', 'electron', 'dist');
const builder = path.join(projectDir, 'node_modules', 'electron-builder', 'cli.js');
const workspaceCache = path.join(projectDir, '.builder-cache');
const localCache = path.join(os.homedir(), 'AppData', 'Local', 'electron-builder', 'Cache');

if (!fs.existsSync(path.join(electronDist, 'electron.exe'))) {
  throw new Error('Electron runtime missing. Run npm install before building.');
}

const env = { ...process.env };
if (!env.ELECTRON_BUILDER_CACHE) {
  if (fs.existsSync(path.join(workspaceCache, 'nsis'))) env.ELECTRON_BUILDER_CACHE = workspaceCache;
  else if (fs.existsSync(localCache)) env.ELECTRON_BUILDER_CACHE = localCache;
}

const result = spawnSync(process.execPath, [
  builder,
  '--win', 'nsis',
  `--config.electronDist=${electronDist}`,
  '--config.directories.output=dist-installer-final',
  '--config.nsis.differentialPackage=false'
], { cwd: projectDir, env, stdio: 'inherit' });

if (result.error) throw result.error;
process.exitCode = result.status ?? 1;
