/// <reference types="node" />
import { createHash } from 'node:crypto';
import fs from 'node:fs';
import path from 'node:path';
import { describe, expect, it } from 'vitest';
import { CX } from './bridge';
import { CXUI } from './ui';

const ENGINE = path.resolve(__dirname, 'engine');
const fixture = JSON.parse(
    fs.readFileSync(
        path.resolve(
            __dirname,
            '../../../../tests/Fixtures/cognitive-test/session-form-a.json',
        ),
        'utf8',
    ),
);

describe('cognitive test bridge', () => {
    it('loads the vendored engine (12 scored modules + creativity)', () => {
        expect(CX.VERSION).toBe('1.1.0');
        expect(CX.moduleOrder).toHaveLength(13);
        expect(typeof CX.engine.createSession).toBe('function');
        expect(typeof CXUI.itemView.render).toBe('function');
    });

    it('is deterministic: the same seed rebuilds the same items as the server copy', () => {
        // The fixture was produced in Node (scripts/cognitive-test/simulate.cjs) with the same files.
        for (const id of ['logical', 'mathematical', 'spatial2d']) {
            const first = fixture.modules[id].records[0];
            const s = CX.engine.createSession({
                modules: [id],
                seed: fixture.seed,
                form: fixture.form,
            });
            CX.engine.startModule(s, id);
            const item = CX.engine.currentItem(s, id);
            expect(item?.id).toBe(first.itemId);
        }
    });

    it('re-scores the fixture to the same global index', () => {
        const s = JSON.parse(JSON.stringify(fixture));
        s.status = 'active';
        delete s.results;
        CX.engine.finalize(s);
        expect(s.results?.global.value).toBe(fixture.results.global.value);
    });

    it('matches the hashes recorded in VERSION.json (no local edits)', () => {
        const manifest = JSON.parse(
            fs.readFileSync(path.join(ENGINE, 'VERSION.json'), 'utf8'),
        );
        for (const [rel, hash] of Object.entries(manifest.files)) {
            const sha = createHash('sha256')
                .update(fs.readFileSync(path.join(ENGINE, rel)))
                .digest('hex');
            expect(sha, rel).toBe(hash);
        }
    });
});
