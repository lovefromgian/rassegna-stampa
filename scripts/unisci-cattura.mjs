// Unisce scripts/capture.cjs e playwright-core in scripts/cattura/, che gira senza node_modules.
// Lancialo con `npm run capture:build` dopo ogni modifica a capture.cjs o a playwright-core.
import { build } from 'esbuild';
import { cpSync, mkdirSync, rmSync, writeFileSync, readFileSync } from 'node:fs';

const core = 'node_modules/playwright-core';
const dest = 'scripts/cattura';
rmSync(dest, { recursive: true, force: true });
mkdirSync(`${dest}/lib`, { recursive: true });
await build({
    entryPoints: ['scripts/capture.cjs'],
    outfile: `${dest}/lib/capture.cjs`,
    bundle: true,
    platform: 'node',
    target: 'node20',
    external: ['chromium-bidi', 'fsevents'],
    legalComments: 'eof',
    logLevel: 'warning',
});
// playwright-core li legge a fianco di lib/
cpSync(`${core}/browsers.json`, `${dest}/browsers.json`);
cpSync(`${core}/LICENSE`, `${dest}/LICENSE`);
const { name, version, license } = JSON.parse(readFileSync(`${core}/package.json`, 'utf8'));
writeFileSync(`${dest}/package.json`, JSON.stringify({ name, version, license, private: true }, null, 2) + '\n');
