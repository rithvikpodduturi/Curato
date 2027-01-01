import fs from 'node:fs';
import path from 'node:path';
import { execFileSync } from 'node:child_process';
import { fileURLToPath } from 'node:url';

const __dirname = path.dirname(fileURLToPath(import.meta.url));
const rootDir = path.resolve(__dirname, '..');
const outDir = path.join(rootDir, 'dist');
const stageRoot = path.join(outDir, '_stage');
const themeDir = path.join(stageRoot, 'curato');

const styleCss = fs.readFileSync(path.join(rootDir, 'style.css'), 'utf8');
const versionMatch = styleCss.match(/^\s*\*?\s*Version:\s*([0-9A-Za-z._-]+)/im);
const version = versionMatch ? versionMatch[1].trim() : '';
const zipFilename = version ? `curato-${version}.zip` : 'curato.zip';
const zipPath = path.join(outDir, zipFilename);

// 1. Rebuild production assets first
console.log('Building production assets...');
execFileSync('npm', ['run', 'build'], { cwd: rootDir, stdio: 'inherit' });

// 2. Prepare clean staging directory with top-level "curato/" folder (WordPress standard)
fs.rmSync(stageRoot, { recursive: true, force: true });
fs.rmSync(zipPath, { force: true });
fs.mkdirSync(themeDir, { recursive: true });

const copyRecursive = (src, dest) => {
  const stat = fs.statSync(src);
  if (stat.isDirectory()) {
    const base = path.basename(src);
    if (base === '.git' || base === 'node_modules') return;
    fs.mkdirSync(dest, { recursive: true });
    for (const entry of fs.readdirSync(src)) {
      copyRecursive(path.join(src, entry), path.join(dest, entry));
    }
  } else if (stat.isFile()) {
    const base = path.basename(src);
    if (base === '.DS_Store') return;
    fs.copyFileSync(src, dest);
  }
};

// Copy root PHP files and essential theme metadata
for (const entry of fs.readdirSync(rootDir)) {
  const full = path.join(rootDir, entry);
  if (fs.statSync(full).isFile() && (entry.endsWith('.php') || ['style.css', 'screenshot.png', 'LICENSE.md'].includes(entry))) {
    fs.copyFileSync(full, path.join(themeDir, entry));
  }
}

// Copy runtime theme directories
for (const dir of ['includes', 'templates', 'languages', 'vendor']) {
  copyRecursive(path.join(rootDir, dir), path.join(themeDir, dir));
}

// Copy only compiled static assets (exclude static/src)
copyRecursive(path.join(rootDir, 'static', 'dist'), path.join(themeDir, 'static', 'dist'));

// 3. Create zip archive
console.log(`Creating dist/${zipFilename}...`);
execFileSync('zip', ['-r', '-q', zipPath, 'curato'], { cwd: stageRoot, stdio: 'inherit' });

// Clean up staging folder
fs.rmSync(stageRoot, { recursive: true, force: true });

const sizeMb = (fs.statSync(zipPath).size / (1024 * 1024)).toFixed(2);
console.log(`Created ${path.relative(rootDir, zipPath)} (${sizeMb} MB)`);
