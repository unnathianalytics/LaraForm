/**
 * What: Builds resources/js/laraform.min.js from resources/js/laraform.js, stamping the
 *       source's content hash into the first line of the output.
 *
 * Why:  The bundle ships unbuilt to consumers (`composer require` and nothing else), so
 *       the minified copy has to be a committed artifact rather than something the host
 *       app produces. A committed artifact can drift from its source — the stamped hash
 *       is what AssetsTest checks, so a JS edit without a rebuild fails the suite instead
 *       of silently shipping stale behaviour.
 *
 * When: `npm run build` (or `composer build-assets`) after any edit to laraform.js.
 */
import { createHash } from 'node:crypto';
import { readFileSync, writeFileSync } from 'node:fs';
import { dirname, join } from 'node:path';
import { fileURLToPath } from 'node:url';
import { minify } from 'terser';

const root = join(dirname(fileURLToPath(import.meta.url)), '..');
const sourcePath = join(root, 'resources/js/laraform.js');
const outputPath = join(root, 'resources/js/laraform.min.js');

const source = readFileSync(sourcePath, 'utf8');

// Hash over LF-normalised bytes: git checks this file out CRLF on Windows and LF
// elsewhere, so a raw hash would disagree across platforms and the staleness check
// would fire on a clean clone.
const hash = createHash('md5').update(source.replace(/\r\n/g, '\n')).digest('hex').slice(0, 12);

const result = await minify(source, {
    compress: true,
    mangle: true,
    format: { comments: false },
});

if (typeof result.code !== 'string') {
    throw new Error('terser produced no output');
}

// The banner is the drift guard: AssetsTest re-hashes the source and compares.
writeFileSync(outputPath, `/*! LaraForm | src ${hash} */\n${result.code}\n`, 'utf8');

const before = Buffer.byteLength(source);
const after = Buffer.byteLength(result.code);
console.log(
    `laraform.min.js written — ${before} → ${after} bytes ` +
    `(${Math.round((1 - after / before) * 100)}% smaller), src ${hash}`
);
