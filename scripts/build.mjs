import crypto from 'node:crypto';
import fs from 'node:fs';
import path from 'node:path';
import { fileURLToPath } from 'node:url';
import * as sass from 'sass';
import * as esbuild from 'esbuild';

const __dirname = path.dirname(fileURLToPath(import.meta.url));
const rootDir = path.resolve(__dirname, '..');
const srcDir = path.join(rootDir, 'static', 'src');
const distDir = path.join(rootDir, 'static', 'dist');
const isWatch = process.argv.includes('--watch');

const ensureDir = (dir) => fs.mkdirSync(dir, { recursive: true });

const contentHash = (buf) =>
  crypto.createHash('sha256').update(buf).digest('hex').slice(0, 8);

const writeHashedAsset = (subdir, baseName, ext, content) => {
  const dir = path.join(distDir, subdir);
  ensureDir(dir);

  // Remove previous hashed/unhashed outputs for this entrypoint so dist/ stays clean
  const prefix = `${baseName}.`;
  for (const entry of fs.readdirSync(dir)) {
    if (entry === `${baseName}.${ext}` || (entry.startsWith(prefix) && entry.endsWith(`.${ext}`))) {
      fs.rmSync(path.join(dir, entry), { force: true });
    }
  }

  const hash = contentHash(content);
  const filename = `${baseName}.${hash}.${ext}`;
  fs.writeFileSync(path.join(dir, filename), content);
  return `${subdir}/${filename}`;
};

const copyDirRecursive = (src, dest, manifest, baseRel = '') => {
  if (!fs.existsSync(src)) return;
  ensureDir(dest);

  for (const entry of fs.readdirSync(src, { withFileTypes: true })) {
    const srcPath = path.join(src, entry.name);
    const destPath = path.join(dest, entry.name);
    const relPath = baseRel ? `${baseRel}/${entry.name}` : entry.name;

    if (entry.isDirectory()) {
      copyDirRecursive(srcPath, destPath, manifest, relPath);
    } else if (entry.isFile()) {
      fs.copyFileSync(srcPath, destPath);
      manifest[`assets/${relPath}`] = `assets/${relPath}`;
    }
  }
};

const buildStyles = (name) => {
  const input = path.join(srcDir, 'styles', `${name}.scss`);
  const result = sass.compile(input, {
    style: 'compressed',
    loadPaths: [path.join(srcDir, 'styles'), path.join(rootDir, 'node_modules')],
    silenceDeprecations: ['import', 'global-builtin', 'color-functions', 'slash-div', 'if-function'],
  });

  return writeHashedAsset('css', name, 'css', result.css);
};

const buildScript = async (name) => {
  const input = path.join(srcDir, 'scripts', `${name}.js`);
  const result = await esbuild.build({
    entryPoints: [input],
    write: false,
    bundle: true,
    minify: true,
    format: 'iife',
    target: ['es2018'],
    legalComments: 'inline',
  });

  return writeHashedAsset('js', name, 'js', result.outputFiles[0].contents);
};

const writeMetadata = (manifest) => {
  fs.writeFileSync(
    path.join(distDir, 'manifest.json'),
    JSON.stringify(manifest, null, 2) + '\n'
  );

  const entrypoints = {
    theme: {
      css: [manifest['theme.css']],
      js: [manifest['theme.js']],
      dependencies: [],
    },
    admin: {
      css: [manifest['admin.css']],
      dependencies: [],
    },
  };

  fs.writeFileSync(
    path.join(distDir, 'entrypoints.json'),
    JSON.stringify(entrypoints, null, 2) + '\n'
  );
};

const buildAll = async () => {
  const start = Date.now();
  const manifest = {};

  manifest['theme.css'] = buildStyles('theme');
  manifest['theme.js'] = await buildScript('theme');
  manifest['admin.css'] = buildStyles('admin');

  copyDirRecursive(path.join(srcDir, 'assets'), path.join(distDir, 'assets'), manifest);
  writeMetadata(manifest);

  console.log(`Built theme assets to static/dist in ${Date.now() - start}ms`);
};

await buildAll();

if (isWatch) {
  let timer = null;
  console.log('Watching static/src for changes...');

  fs.watch(srcDir, { recursive: true }, (_event, filename) => {
    if (!filename) return;
    clearTimeout(timer);
    timer = setTimeout(async () => {
      try {
        console.log(`Change detected: ${filename}`);
        await buildAll();
      } catch (err) {
        console.error(err.message);
      }
    }, 100);
  });
}
