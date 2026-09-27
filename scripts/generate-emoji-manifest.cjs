const fs = require('fs');
const path = require('path');

const emojiDir = path.join(__dirname, '..', 'public', 'emojis');
const outFile = path.join(__dirname, '..', 'resources', 'js', 'data', 'emoji-manifest.json');

if (!fs.existsSync(emojiDir)) {
    console.error('Emoji directory not found:', emojiDir);
    process.exit(1);
}

const unified = fs.readdirSync(emojiDir)
    .filter((name) => name.endsWith('.png') && !name.startsWith('._'))
    .map((name) => name.slice(0, -4))
    .sort((a, b) => a.localeCompare(b, undefined, {numeric: true}));

fs.mkdirSync(path.dirname(outFile), {recursive: true});
fs.writeFileSync(outFile, JSON.stringify({unified, generated_at: new Date().toISOString()}) + '\n');
console.log(`Wrote ${unified.length} emoji entries to ${path.relative(process.cwd(), outFile)}`);
