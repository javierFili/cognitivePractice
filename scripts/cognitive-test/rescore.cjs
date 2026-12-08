#!/usr/bin/env node
/*
 * Server-side verification of a Cognitive Evaluation (docs/COGNITIVE_TEST_INTEGRATION.md §2.3, decision D18).
 * Loads THE SAME engine files the browser uses, rebuilds every item from its seed reference and scores the
 * stored raw responses again. Reads {"session": {...}} as JSON on stdin; writes the verified result on stdout.
 * No dependencies: only the `node` binary is needed on the server.
 */
'use strict';
const fs = require('fs');
const path = require('path');
const vm = require('vm');

const ENGINE = path.resolve(process.env.CX_ENGINE_DIR || path.join(__dirname, '../../resources/js/modules/cognitive-test/engine'));

function loadEngine() {
    const order = fs.readFileSync(path.join(ENGINE, 'tests/_load.js'), 'utf8').match(/'assets\/js\/[^']+\.js'/g).map((s) => s.slice(1, -1));
    const ctx = { console: { log() {}, warn() {}, error() {} }, Math, Date, JSON, Set, Map, Array, Object, String, Number, Uint32Array, Error, parseFloat, parseInt, isNaN };
    ctx.globalThis = ctx;
    vm.createContext(ctx);
    for (const f of order) vm.runInContext(fs.readFileSync(path.join(ENGINE, f), 'utf8'), ctx, { filename: f });
    return ctx.CX;
}

function rescore(CX, s) {
    const SC = CX.scoring, E = CX.engine;
    const mismatches = [];
    const modules = {};
    const responses = [];
    for (const id of s.moduleIds) {
        const def = CX.modules[id];
        const m = s.modules[id];
        if (!def) { mismatches.push({ module: id, reason: 'unknown_module' }); continue; }
        if (!m || m.status !== 'closed') continue;
        if (def.kind === 'adaptive') {
            let level = E.START_LEVEL, up = 0, down = 0;
            const records = (m.records || []).map((r, i) => {
                const item = def.rebuild(r.ref);
                const resp = { value: r.timedOut ? null : r.value, omitted: !!r.omitted, timedOut: !!r.timedOut, rt: r.rt };
                const res = SC.scoreResponse(item, resp);
                const err = SC.classifyError(item, resp, res);
                if (res.correct !== r.correct) mismatches.push({ module: id, step: i, reason: 'correct', client: r.correct, server: res.correct });
                if (r.level !== level) mismatches.push({ module: id, step: i, reason: 'level', client: r.level, server: level });
                const rec = Object.assign({}, r, { level, correct: res.correct, partial: res.partial, detail: res.detail, omitted: res.omitted, error: err, timeRec: item.timeRec, guess: SC.guessRate(item) });
                if (res.correct) { up++; down = 0; if (up >= E.UP_AFTER && level < 4) { level++; up = 0; } }
                else { down++; up = 0; if (down >= E.DOWN_AFTER && level > 1) { level--; down = 0; } }
                rec.levelAfter = level;
                responses.push({ module_id: id, step: i, item_ref: r.ref, item_id: item.id, level: rec.level, response: { value: rec.value, unconfirmed: r.unconfirmedValue ?? null },
                    correct: rec.correct, partial: rec.partial, rt_ms: rec.rt, omitted: !!rec.omitted, timed_out: !!rec.timedOut, error_type: err ? err.type : null });
                return rec;
            });
            modules[id] = SC.moduleSummary(records);
        } else if (def.kind === 'trials') {
            const blocks = (m.blocks || []).map((b) => Object.assign({}, b, {
                results: (b.results || []).map((t) => {
                    const correct = !t.timedOut && t.given != null && t.given === t.answer;
                    if (correct !== !!t.correct) mismatches.push({ module: id, reason: 'trial', client: t.correct, server: correct });
                    return Object.assign({}, t, { correct });
                }),
            }));
            modules[id] = SC.processingSummary(blocks);
        } else if (def.kind === 'creativity') {
            const tasks = def.tasksFor(s.form);
            const summary = { tasks: (m.tasks || []).map((t, i) => Object.assign({ id: t.id, elapsed: t.elapsed }, def.scoreTask(tasks[i], t.lines || []))) };
            const sum = (k) => summary.tasks.reduce((a, t) => a + (t[k] || 0), 0);
            Object.assign(summary, { fluency: sum('fluency'), flexibility: sum('flexibility'), originality: sum('originality'), score: null });
            modules[id] = summary;
        }
        const client = s.results && s.results.modules && s.results.modules[id];
        if (client && modules[id] && client.score != null && modules[id].score !== client.score) {
            mismatches.push({ module: id, reason: 'score', client: client.score, server: modules[id].score });
        }
    }
    const global = SC.globalIndex(modules);
    const ses = global.ids.map((id) => modules[id].seScore).filter((x) => x != null);
    global.se = ses.length ? Math.round(Math.sqrt(ses.reduce((a, x) => a + x * x, 0)) / ses.length * 10) / 10 : null;
    const verified = JSON.parse(JSON.stringify(s));
    verified.results = { modules, global };
    let analysis = null;
    try { analysis = CX.analytics.analyze(verified); } catch (e) { analysis = null; }
    return { ok: true, engine_version: CX.VERSION, mismatches, modules, global, analysis, responses,
        bands: Object.fromEntries(Object.entries(modules).map(([id, r]) => [id, SC.band(r.score)])) };
}

function main() {
    let input = '';
    process.stdin.setEncoding('utf8');
    process.stdin.on('data', (c) => { input += c; });
    process.stdin.on('end', () => {
        try {
            const { session, validate } = JSON.parse(input);
            const CX = loadEngine();
            if (validate && CX.storage && CX.storage.validateSession) {
                const why = CX.storage.validateSession(session);
                if (why) { process.stdout.write(JSON.stringify({ ok: false, error: why })); return; }
            }
            process.stdout.write(JSON.stringify(rescore(CX, session)));
        } catch (e) {
            process.stdout.write(JSON.stringify({ ok: false, error: String(e && e.message || e) }));
        }
    });
}

if (require.main === module) main();
module.exports = { loadEngine, rescore };
