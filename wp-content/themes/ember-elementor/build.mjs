// Bundles + minifies theme JS/CSS into content-hashed files and writes dist/manifest.json
// (read by inc/assets.php) so assets can be cached for a year at Cloudflare and in browsers.
import * as esbuild from 'esbuild';
import { rmSync, writeFileSync } from 'node:fs';
import path from 'node:path';

const watch = process.argv.includes('--watch');
rmSync('dist', { recursive: true, force: true });

const manifest = {
  name: 'manifest',
  setup(build) {
    build.onEnd((result) => {
      if (!result.metafile) return;
      const out = {};
      for (const [file, meta] of Object.entries(result.metafile.outputs)) {
        if (meta.entryPoint) out[meta.entryPoint.replace(/^src\//, '')] = path.relative('dist', file).split(path.sep).join('/');
      }
      writeFileSync('dist/manifest.json', JSON.stringify(out, null, 2));
      console.log('manifest:', out);
    });
  },
};

const options = {
  entryPoints: ['src/js/main.js', 'src/css/main.css'],
  outbase: 'src',
  outdir: 'dist',
  entryNames: watch ? '[dir]/[name]' : '[dir]/[name].[hash]',
  bundle: true,
  minify: !watch,
  sourcemap: watch ? 'inline' : false,
  target: ['es2020', 'safari15'],
  // Fonts and icons are served from assets/ as-is (dist/css/ → ../../assets/).
  external: ['../../assets/*'],
  metafile: true,
  logLevel: 'info',
  plugins: [manifest],
};

if (watch) {
  await (await esbuild.context(options)).watch();
} else {
  await esbuild.build(options);
}
