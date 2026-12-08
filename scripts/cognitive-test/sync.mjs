#!/usr/bin/env node
/*
 * Copies the original Cognitive Evaluation (the standalone COGNITIVE X test) into the platform, verbatim,
 * and records its version and file hashes (docs/COGNITIVE_TEST_INTEGRATION.md §2.4, decision D17).
 * The original folder is only READ, never modified.
 *
 *   npm run cognitive-test:sync                      # source: ../cognitiveX
 *   CX_TEST_SOURCE=/path/to/cognitiveX npm run cognitive-test:sync
 *   npm run cognitive-test:verify                    # only checks the hashes (exit 1 on mismatch)
 *
 * It also regenerates database/content/_meta/cognitive_test_fingerprints.json, used by
 * `php artisan content:contamination-check` to keep test items out of the training bank.
 */
import { createHash } from 'node:crypto';
import fs from 'node:fs';
import path from 'node:path';
import { fileURLToPath } from 'node:url';
import vm from 'node:vm';

const ROOT = path.resolve(path.dirname(fileURLToPath(import.meta.url)), '../..');
const ENGINE = path.join(ROOT, 'resources/js/modules/cognitive-test/engine');
const SOURCE = path.resolve(process.env.CX_TEST_SOURCE ?? path.join(ROOT, '..', 'cognitiveX'));
const FINGERPRINTS = path.join(ROOT, 'database/content/_meta/cognitive_test_fingerprints.json');
const COPY = ['assets/js', 'assets/css', 'tests'];
const SCOPED_CSS = path.join(ROOT, 'resources/css/cognitive-test.engine.css');
const SKIP = /(^|\/)(screenshots|e2e[^/]*\.js|browser-smoke\.html)/;

const sha = (file) => createHash('sha256').update(fs.readFileSync(file)).digest('hex');
const walk = (dir, base = dir) =>
    fs.readdirSync(dir, { withFileTypes: true }).flatMap((d) => {
        const full = path.join(dir, d.name);
        const rel = path.relative(base, full).split(path.sep).join('/');
        if (SKIP.test(rel)) return [];
        return d.isDirectory() ? walk(full, base) : [rel];
    });

function engineFiles() {
    return COPY.flatMap((dir) =>
        walk(path.join(ENGINE, dir)).map((rel) => `${dir}/${rel}`),
    ).sort();
}

function verify() {
    const manifest = JSON.parse(fs.readFileSync(path.join(ENGINE, 'VERSION.json'), 'utf8'));
    const problems = [];
    for (const [rel, hash] of Object.entries(manifest.files)) {
        const file = path.join(ENGINE, rel);
        if (!fs.existsSync(file)) problems.push(`missing: ${rel}`);
        else if (sha(file) !== hash) problems.push(`changed: ${rel}`);
    }
    for (const rel of engineFiles()) {
        if (!(rel in manifest.files)) problems.push(`unlisted: ${rel}`);
    }
    if (problems.length) {
        console.error(`Cognitive test engine ${manifest.version}: ${problems.length} problem(s)\n  ${problems.join('\n  ')}`);
        process.exit(1);
    }
    console.log(`Cognitive test engine ${manifest.version}: ${Object.keys(manifest.files).length} files OK`);
}

/** Text of every bank item and of sample generated items (for the contamination check). */
function fingerprints() {
    const ctx = { console, Math, Date, JSON, Set, Map, Array, Object, String, Number, Uint32Array, Error, parseFloat, parseInt, isNaN };
    ctx.globalThis = ctx;
    vm.createContext(ctx);
    const order = fs
        .readFileSync(path.join(ENGINE, 'tests/_load.js'), 'utf8')
        .match(/'assets\/js\/[^']+\.js'/g)
        .map((s) => s.slice(1, -1));
    for (const f of order) vm.runInContext(fs.readFileSync(path.join(ENGINE, f), 'utf8'), ctx, { filename: f });
    const CX = ctx.CX;
    const strip = (h) => String(h ?? '').replace(/<svg[\s\S]*?<\/svg>/g, ' ').replace(/<[^>]+>/g, ' ').replace(/&[a-z]+;/g, ' ').replace(/\s+/g, ' ').trim();
    const items = [];
    for (const [area, bank] of Object.entries(CX.banks)) {
        for (const it of bank) items.push({ id: it.id, source: `bank:${area}`, text: strip(`${it.prompt} ${(it.options || []).join(' ')}`) });
    }
    for (const id of CX.moduleOrder) {
        const def = CX.modules[id];
        if (def.kind !== 'adaptive' || def.source === 'bank') continue;
        const seen = new Set();
        for (let level = 1; level <= 4; level++) {
            for (let seed = 1; seed <= 12; seed++) {
                let item;
                try {
                    item = def.makeItem({ level, form: 'A', seed: seed * 7919 + level, usedIds: [], usedSigs: [], step: seed, subUsage: {} });
                } catch {
                    continue;
                }
                const text = strip(`${item.prompt} ${(item.options || []).map(strip).join(' ')}`);
                if (text.split(' ').length < 8 || seen.has(text)) continue;
                seen.add(text);
                items.push({ id: `${id}:${item.ref?.sub ?? 'gen'}:${level}:${seed}`, source: `generator:${id}`, text });
            }
        }
    }
    return { version: CX.VERSION, generated_by: 'scripts/cognitive-test/sync.mjs', items };
}

/**
 * The original stylesheets are global (body, .btn, .card…). The platform scopes them under `.cx-stage` (the dark
 * evaluation panel) so they never leak into the rest of the app. Generated, never edited by hand.
 */
function scopeCss(css) {
    const src = css.replace(/\/\*[\s\S]*?\*\//g, '');
    const scopeSelector = (sel) =>
        sel
            .split(',')
            .map((x) => x.trim())
            .filter(Boolean)
            .map((x) => (x === ':root' || x === 'html' || x === 'body' ? '.cx-stage' : x === '*' ? '.cx-stage, .cx-stage *' : `.cx-stage ${x}`))
            .filter((x, k, a) => a.indexOf(x) === k)
            .join(', ');
    const walkRules = (text) => {
        const res = [];
        let k = 0;
        while (k < text.length) {
            const open = text.indexOf('{', k);
            if (open < 0) break;
            const head = text.slice(k, open).trim();
            let depth = 0;
            let close = open;
            for (; close < text.length; close++) {
                if (text[close] === '{') depth++;
                else if (text[close] === '}' && --depth === 0) break;
            }
            const body = text.slice(open + 1, close);
            if (head.startsWith('@keyframes')) res.push(`${head} {${body}}`);
            else if (head.startsWith('@media') || head.startsWith('@supports')) res.push(`${head} {\n${walkRules(body)}\n}`);
            else if (head && !head.startsWith('@')) res.push(`${scopeSelector(head)} {${body.trim() ? ` ${body.trim()} ` : ''}}`);
            k = close + 1;
        }
        return res.join('\n');
    };
    return walkRules(src);
}

function writeScopedCss() {
    const parts = ['styles.css', 'assessment.css', 'dashboard.css'].map((f) => {
        const css = fs.readFileSync(path.join(ENGINE, 'assets/css', f), 'utf8');
        return `/* ${f} */\n${scopeCss(css)}`;
    });
    fs.writeFileSync(
        SCOPED_CSS,
        `/* GENERATED by scripts/cognitive-test/sync.mjs from engine/assets/css (original test, scoped under .cx-stage). Do not edit. */\n${parts.join('\n')}\n`,
    );
}

if (process.argv.includes('--verify')) {
    verify();
    process.exit(0);
}

if (!fs.existsSync(path.join(SOURCE, 'assets/js/core.js'))) {
    console.error(`Original test not found at ${SOURCE} (set CX_TEST_SOURCE).`);
    process.exit(1);
}
const version = JSON.parse(fs.readFileSync(path.join(SOURCE, 'package.json'), 'utf8')).version;
for (const dir of COPY) fs.rmSync(path.join(ENGINE, dir), { recursive: true, force: true });
const files = {};
for (const dir of COPY) {
    for (const rel of walk(path.join(SOURCE, dir))) {
        const from = path.join(SOURCE, dir, rel);
        const to = path.join(ENGINE, dir, rel);
        fs.mkdirSync(path.dirname(to), { recursive: true });
        fs.copyFileSync(from, to);
        files[`${dir}/${rel}`] = sha(to);
    }
}
const sorted = Object.fromEntries(Object.entries(files).sort(([a], [b]) => a.localeCompare(b)));
fs.writeFileSync(
    path.join(ENGINE, 'VERSION.json'),
    JSON.stringify({ name: 'cognitive-x-evaluation', version, synced_at: new Date().toISOString().slice(0, 10), files: sorted }, null, 4) + '\n',
);
fs.writeFileSync(path.join(ENGINE, 'package.json'), JSON.stringify({ private: true, type: 'commonjs' }, null, 4) + '\n');
writeScopedCss();
const fp = fingerprints();
fs.writeFileSync(FINGERPRINTS, JSON.stringify(fp, null, 1) + '\n');
console.log(`Synced cognitive test ${version}: ${Object.keys(sorted).length} files; ${fp.items.length} fingerprints.`);
