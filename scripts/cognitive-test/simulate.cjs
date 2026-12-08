#!/usr/bin/env node
/*
 * Builds a complete, finished Cognitive Evaluation session with the real engine (deterministic answers),
 * for fixtures and smoke tests:  node scripts/cognitive-test/simulate.cjs [seed] [form] [modules,comma,separated]
 */
'use strict';
const { loadEngine } = require('./rescore.cjs');

function simulate(seed, form, modules) {
    const CX = loadEngine();
    const E = CX.engine, U = CX.util;
    let t = 1733300000000;
    E.now = () => (t += 1500);
    const s = E.createSession({ profile: {}, modules, history: [], seed, form });
    s.id = 'sim-' + seed + '-' + form;
    const rng = CX.rng(seed);
    for (const id of s.moduleIds) {
        const def = CX.modules[id];
        E.startModule(s, id);
        if (def.kind === 'adaptive') {
            let item;
            while ((item = E.currentItem(s, id))) {
                E.markShown(s, id);
                // Answer correctly ~60 % of the time using the item's own answer.
                const ok = rng.chance(0.6);
                let value;
                if (item.type === 'choice') value = ok ? item.answer : (item.answer + 1) % item.options.length;
                else if (item.type === 'grid') value = ok ? (Array.isArray(item.answer) ? item.answer.slice() : [item.answer]) : [0];
                else if (item.type === 'numeric') value = ok ? String(item.answer) : String(Number(item.answer) + 1);
                else value = ok ? (Array.isArray(item.answer) ? String(item.answer[0]) : String(item.answer)) : 'zzz';
                E.submit(s, id, { value, rt: 4000 + rng.int(0, 8000), itemId: item.id });
            }
        } else if (def.kind === 'trials') {
            const blocks = E.trialBlocks(s, id);
            blocks.forEach((b, bi) => {
                E.startTrialBlock(s, id, bi);
                const results = b.trials.map((tr) => { const ok = rng.chance(0.85); const given = ok ? tr.answer : (tr.answer === 'L' ? 'R' : 'L');
                    return { correct: given === tr.answer, rt: 600 + rng.int(0, 900), timedOut: false, answer: tr.answer, given }; });
                E.submitTrialBlock(s, id, bi, results);
            });
        } else if (def.kind === 'creativity') {
            def.tasksFor(s.form).forEach((task, i) => E.submitCreativityTask(s, id, i, ['usar como maceta', 'pisapapeles', 'instrumento musical'], 120000));
        }
    }
    E.finalize(s);
    return s;
}

if (require.main === module) {
    const [seed = '12345', form = 'A', mods] = process.argv.slice(2);
    const s = simulate(Number(seed), form, mods ? mods.split(',') : undefined);
    process.stdout.write(JSON.stringify(s));
}
module.exports = { simulate };
