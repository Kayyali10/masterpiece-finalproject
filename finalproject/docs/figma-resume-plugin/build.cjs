'use strict';
// Offline, dependency-free packer. Reads original assets; never writes application files.
const fs = require('node:fs');
const path = require('node:path');
const zlib = require('node:zlib');
const crypto = require('node:crypto');
const here = __dirname;
const root = path.resolve(here, '../..');
const source = JSON.parse(zlib.gunzipSync(fs.readFileSync(path.join(root, 'docs/figma-source-snapshots.json.gz'))));
const progress = JSON.parse(fs.readFileSync(path.join(root, 'docs/figma-progress.json'), 'utf8'));
if (source.fileKey !== 'd2b3CCAb0lmxm3AUcF4yBL' || progress.fileKey !== source.fileKey) throw Error('Unexpected source file');
const blobs = {}, assets = {};
for (const [url, asset] of Object.entries(source.assets)) {
  let bytes;
  if (asset.sourceFile) {
    const file = fs.realpathSync(path.resolve(root, asset.sourceFile));
    const allowed = ['public', 'storage/app/public/species', 'storage/app/public/products']
      .map(p => fs.realpathSync(path.join(root, p)) + path.sep);
    if (!allowed.some(p => file.startsWith(p)) || !/\.(png|jpe?g|webp|svg|gif)$/i.test(file)) throw Error('Asset outside approved original image folders');
    bytes = fs.readFileSync(file);
  } else if (asset.base64) bytes = Buffer.from(asset.base64, 'base64');
  else throw Error('Missing embedded asset');
  const hash = crypto.createHash('sha256').update(bytes).digest('hex');
  blobs[hash] ||= { mime: asset.mime, base64: bytes.toString('base64') };
  assets[url] = hash;
}
const known = progress.referenceJobs.map(j => ({
  key: `${j.name}/${j.width}/${j.locale}/${j.theme}`, id: j.nodeId, width: j.width,
  name: j.name, state: j.state || ''
}));
// Home's earlier 1418px reference is a preserved reference, never a replacement for a 1440px frame.
const data = {
  version: 1, fileKey: source.fileKey, sourceCommit: source.sourceCommit,
  pages: progress.pageIds, collections: progress.existing.collections.map(c => ({ id: c.id, name: c.name })),
  styles: progress.existing.styles.map(s => ({ id: s.id, name: s.name })),
  semanticMapping: progress.semanticMapping, knownReferences: known,
  protectedReferences: [progress.nativeReference.id],
  screens: source.screens, assets, blobs,
  limitations: [
    'Saved browser sources, not a live website capture. Review against current implementation.',
    'Existing native references are adopted read-only and are not certified as final componentized screens.',
    '320px/1920px review, full module theme coverage, browser motion and final visual QA remain manual.',
    'A prepared plugin is not evidence of completed Phase 08.14 work in Figma.'
  ]
};
const raw = Buffer.from(JSON.stringify(data));
const packed = zlib.gzipSync(raw, { level: 9 });
fs.writeFileSync(path.join(here, 'wildguard-data.json.gz'), packed);
console.log(JSON.stringify({ screens: data.screens.length, assets: Object.keys(assets).length,
  uniqueAssets: Object.keys(blobs).length, bytes: packed.length, sourceCommit: data.sourceCommit }));
