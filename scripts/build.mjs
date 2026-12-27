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
  const output = path.join(distDir, 'css', `${name}.css`);
  ensureDir(path.dirname(output));

  const result = sass.compile(input, {
    style: 'compressed',
    loadPaths: [path.join(srcDir, 'styles'), path.join(rootDir, 'node_modules')],
    silenceDeprecations: ['import', 'global-builtin', 'color-functions', 'slash-div', 'if-function'],
  });

  fs.writeFileSync(output, result.css);
  return `css/${name}.css`;
};

const buildScript = async (name) => {
  const input = path.join(srcDir, 'scripts', `${name}.js`);
  const output = path.join(distDir, 'js', `${name}.js`);
  ensureDir(path.dirname(output));

  await esbuild.build({
    entryPoints: [input],
    outfile: output,
    bundle: true,
    minify: true,
    format: 'iife',
    target: ['es2018'],
    legalComments: 'linked',
  });

  return `js/${name}.js`;
};

const writeMetadata = (manifest) => {
  fs.writeFileSync(
    path.join(distDir, 'manifest.json'),
    JSON.stringify(manifest, null, 2) + '\n'
  );

  const entrypoints = {
    theme: {
      css: ['css/theme.css'],
      js: ['js/theme.js'],
      dependencies: [],
    },
    admin: {
      css: ['css/admin.css'],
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
