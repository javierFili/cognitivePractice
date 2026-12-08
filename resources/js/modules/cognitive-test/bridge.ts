/**
 * Loads the vendored engine of the Cognitive Evaluation (classic scripts that register themselves on
 * globalThis.CX) in the same order as the original index.html. Import this module lazily: it is only needed on
 * the evaluation pages. The same files are executed by scripts/cognitive-test/rescore.cjs on the server.
 */
import './engine/assets/js/core.js';
import './engine/assets/js/render/svg.js';
import './engine/assets/js/assessments/_base.js';
import './engine/assets/js/banks/logical.bank.js';
import './engine/assets/js/banks/mathematical.bank.js';
import './engine/assets/js/banks/verbal.bank.js';
import './engine/assets/js/banks/critical.bank.js';
import './engine/assets/js/banks/computational.bank.js';
import './engine/assets/js/assessments/logical.js';
import './engine/assets/js/assessments/abstract.js';
import './engine/assets/js/assessments/mathematical.js';
import './engine/assets/js/assessments/verbal.js';
import './engine/assets/js/assessments/spatial2d.js';
import './engine/assets/js/assessments/spatial3d.js';
import './engine/assets/js/assessments/memory.js';
import './engine/assets/js/assessments/visualmemory.js';
import './engine/assets/js/assessments/attention.js';
import './engine/assets/js/assessments/processing.js';
import './engine/assets/js/assessments/critical.js';
import './engine/assets/js/assessments/computational.js';
import './engine/assets/js/assessments/creativity.js';
import './engine/assets/js/scoring.js';
import './engine/assets/js/state.js';
import './engine/assets/js/analytics.js';
import type { CXNamespace } from './types';

export const CX = (globalThis as unknown as { CX: CXNamespace }).CX;
