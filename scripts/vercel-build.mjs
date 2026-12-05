import fs from 'node:fs';
import path from 'node:path';

const distDir = path.resolve('dist');
const publicDir = path.resolve('public');

fs.rmSync(distDir, { recursive: true, force: true });
fs.mkdirSync(distDir, { recursive: true });

for (const entry of ['build', 'images', 'favicon.ico', 'robots.txt']) {
    const src = path.join(publicDir, entry);
    if (fs.existsSync(src)) {
        fs.cpSync(src, path.join(distDir, entry), { recursive: true });
    }
}

console.log('Prepared static dist/ directory for Vercel (without index.php).');
