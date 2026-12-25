'use strict';
// Optional: use only the ID assigned to your own development plugin by Figma.
const fs = require('node:fs');
const path = require('node:path');
const id = process.argv[2];
if (!/^\d{10,30}$/.test(id || '')) throw Error('Pass the numeric ID from your own Figma-generated manifest.json');
const file = path.join(__dirname, 'manifest.json');
const manifest = JSON.parse(fs.readFileSync(file, 'utf8'));
manifest.id = id;
fs.writeFileSync(file, JSON.stringify(manifest, null, 2) + '\n');
console.log('Development plugin ID updated. No application files were changed.');
