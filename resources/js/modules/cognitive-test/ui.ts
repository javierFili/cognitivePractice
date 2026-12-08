/**
 * Interactive parts of the original test reused as they are: the item view (memorisation phase, answer input,
 * interruption rules, input guard) and the per-item timer. Only the confirm dialog is provided by the platform.
 */
import { CX } from './bridge';
import './engine/assets/js/components/timer.js';
import './engine/assets/js/components/itemview.js';
import type { EngineItem } from './types';

type CXWithUi = typeof CX & {
    ui?: { confirm: (message: string) => boolean };
    itemView: {
        HIDDEN_LIMIT_MS: number;
        render: (
            host: HTMLElement,
            item: EngineItem,
            opts: {
                previewDone?: boolean;
                startElapsed?: number;
                progressHtml?: string;
                onPreviewStart?: () => void;
                onShown?: () => void;
                onSubmit: (resp: Record<string, unknown>) => void;
                onInterrupt?: (reason: string) => void;
            },
        ) => { destroy: () => void };
    };
    Timer: new (opts: {
        el: HTMLElement | null;
        recMs: number;
        limitMs: number;
        startElapsed?: number;
        onExpire?: () => void;
    }) => { stop: () => void; elapsed: () => number };
};

export const CXUI = CX as CXWithUi;
CXUI.ui = {
    ...CXUI.ui,
    confirm: (message: string) => window.confirm(message),
};
