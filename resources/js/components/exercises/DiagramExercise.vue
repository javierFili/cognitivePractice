<script setup lang="ts">
import { RotateCw, Undo2 } from '@lucide/vue';
import { computed } from 'vue';
import { Button } from '@/components/ui/button';
import type { ExerciseResponse, PublicExercise } from '@/types/exercise';

/**
 * Interactive diagram (Level 4), drawn here from data (content never carries SVG):
 * grid_path (tap adjacent cells), rotate_fit (rotate, then tap the top-left cell where the piece goes),
 * graph_path (tap nodes in order) and graph_cut (toggle nodes). All controls are buttons: keyboard friendly.
 */
type Cell = [number, number];
type GraphNode = { id: string; label: string; x?: number; y?: number };
type Edge = { from: string; to: string; weight?: number };

const props = defineProps<{
    exercise: PublicExercise;
    modelValue: ExerciseResponse;
    disabled?: boolean;
}>();
const emit = defineEmits<{ 'update:modelValue': [value: ExerciseResponse] }>();

const p = computed(() => props.exercise.payload);
const task = computed<string>(() => p.value.task);
const key = (c: Cell) => `${c[0]},${c[1]}`;

/* ---------- grid_path ---------- */
const walls = computed(
    () => new Set<string>((p.value.walls ?? []).map((c: Cell) => key(c))),
);
const waypoints = computed(
    () => new Set<string>((p.value.must_visit ?? []).map((c: Cell) => key(c))),
);
const path = computed<Cell[]>(() =>
    props.modelValue.path?.length ? props.modelValue.path : [p.value.start],
);
function tapCell(r: number, c: number) {
    if (props.disabled || walls.value.has(`${r},${c}`)) {
        return;
    }
    const last = path.value[path.value.length - 1];
    if (Math.abs(last[0] - r) + Math.abs(last[1] - c) !== 1) {
        return;
    }
    emit('update:modelValue', { path: [...path.value, [r, c]] });
}
function undoPath() {
    if (path.value.length > 1) {
        emit('update:modelValue', { path: path.value.slice(0, -1) });
    }
}
const pathIndex = computed(() => {
    const m = new Map<string, number>();
    path.value.forEach((c, i) => m.set(key(c), i));

    return m;
});

/* ---------- rotate_fit ---------- */
const rotation = computed<number>(() => props.modelValue.rotation ?? 0);
function rotated(cells: Cell[], deg: number): Cell[] {
    let out = cells.map((c) => [c[0], c[1]] as Cell);
    for (let k = 0; k < (((deg % 360) + 360) % 360) / 90; k++) {
        out = out.map((c) => [c[1], -c[0]] as Cell);
    }
    const minR = Math.min(...out.map((c) => c[0]));
    const minC = Math.min(...out.map((c) => c[1]));

    return out.map((c) => [c[0] - minR, c[1] - minC] as Cell);
}
const piece = computed(() => rotated(p.value.piece ?? [], rotation.value));
const filled = computed(
    () =>
        new Set<string>((p.value.board?.filled ?? []).map((c: Cell) => key(c))),
);
const placed = computed(() => {
    const { row, col } = props.modelValue;
    if (typeof row !== 'number' || typeof col !== 'number') {
        return new Set<string>();
    }

    return new Set(piece.value.map((c) => `${c[0] + row},${c[1] + col}`));
});
function rotate() {
    emit('update:modelValue', {
        ...props.modelValue,
        rotation: (rotation.value + 90) % 360,
    });
}
function place(r: number, c: number) {
    if (!props.disabled) {
        emit('update:modelValue', { rotation: rotation.value, row: r, col: c });
    }
}

/* ---------- graphs ---------- */
const nodes = computed<Required<GraphNode>[]>(() => {
    const list: GraphNode[] = p.value.nodes ?? [];

    return list.map((n, i) => ({
        ...n,
        x:
            n.x ??
            50 + 38 * Math.cos((2 * Math.PI * i) / list.length - Math.PI / 2),
        y:
            n.y ??
            50 + 38 * Math.sin((2 * Math.PI * i) / list.length - Math.PI / 2),
    }));
});
const nodeById = computed(() => new Map(nodes.value.map((n) => [n.id, n])));
const edges = computed<Edge[]>(() => p.value.edges ?? []);
const graphPath = computed<string[]>(() =>
    props.modelValue.path?.length ? props.modelValue.path : [p.value.from],
);
const cut = computed<string[]>(() => props.modelValue.nodes ?? []);
const adjacent = (a: string, b: string) =>
    edges.value.some(
        (e) => (e.from === a && e.to === b) || (e.from === b && e.to === a),
    );
function tapNode(id: string) {
    if (props.disabled) {
        return;
    }
    if (task.value === 'graph_cut') {
        if (id === p.value.from || id === p.value.to) {
            return;
        }
        emit('update:modelValue', {
            nodes: cut.value.includes(id)
                ? cut.value.filter((n) => n !== id)
                : [...cut.value, id],
        });

        return;
    }
    const last = graphPath.value[graphPath.value.length - 1];
    if (adjacent(last, id) && !graphPath.value.includes(id)) {
        emit('update:modelValue', { path: [...graphPath.value, id] });
    }
}
function undoGraph() {
    if (graphPath.value.length > 1) {
        emit('update:modelValue', { path: graphPath.value.slice(0, -1) });
    }
}
const onPath = (e: Edge) => {
    const gp = graphPath.value;
    for (let i = 1; i < gp.length; i++) {
        if (
            (gp[i - 1] === e.from && gp[i] === e.to) ||
            (gp[i - 1] === e.to && gp[i] === e.from)
        ) {
            return true;
        }
    }

    return false;
};
const pathCost = computed(() =>
    graphPath.value.slice(1).reduce((sum, id, i) => {
        const e = edges.value.find(
            (x) =>
                (x.from === graphPath.value[i] && x.to === id) ||
                (x.to === graphPath.value[i] && x.from === id),
        );

        return sum + (e?.weight ?? 1);
    }, 0),
);
</script>

<template>
    <div class="space-y-3">
        <!-- grid_path -->
        <template v-if="task === 'grid_path'">
            <p class="text-xs text-muted-foreground">
                Toca casillas contiguas para avanzar desde
                <b>S</b> hasta <b>M</b
                ><template v-if="waypoints.size"
                    >, pasando por los puntos ★ en orden</template
                >. Movimientos: {{ path.length - 1 }}.
            </p>
            <div
                class="mx-auto grid w-full max-w-sm gap-0.5"
                :style="{
                    gridTemplateColumns: `repeat(${p.cols}, minmax(0, 1fr))`,
                }"
                role="grid"
                aria-label="Tablero"
            >
                <template v-for="r in p.rows" :key="r">
                    <button
                        v-for="c in p.cols"
                        :key="`${r}-${c}`"
                        type="button"
                        class="flex aspect-square items-center justify-center rounded-sm border text-xs font-semibold"
                        :class="[
                            walls.has(`${r - 1},${c - 1}`)
                                ? 'bg-foreground/80'
                                : pathIndex.has(`${r - 1},${c - 1}`)
                                  ? 'bg-primary/25'
                                  : 'bg-background',
                        ]"
                        :disabled="disabled || walls.has(`${r - 1},${c - 1}`)"
                        :aria-label="`Fila ${r}, columna ${c}${walls.has(`${r - 1},${c - 1}`) ? ', muro' : ''}${pathIndex.has(`${r - 1},${c - 1}`) ? ', en el camino' : ''}`"
                        @click="tapCell(r - 1, c - 1)"
                    >
                        <template
                            v-if="p.start[0] === r - 1 && p.start[1] === c - 1"
                            >S</template
                        >
                        <template
                            v-else-if="
                                p.goal[0] === r - 1 && p.goal[1] === c - 1
                            "
                            >M</template
                        >
                        <template v-else-if="waypoints.has(`${r - 1},${c - 1}`)"
                            >★</template
                        >
                    </button>
                </template>
            </div>
            <Button
                type="button"
                size="sm"
                variant="outline"
                :disabled="disabled || path.length < 2"
                @click="undoPath"
                ><Undo2 class="size-4" /> Deshacer paso</Button
            >
        </template>

        <!-- rotate_fit -->
        <template v-else-if="task === 'rotate_fit'">
            <p class="text-xs text-muted-foreground">
                Gira la pieza y toca la casilla donde irá su esquina superior
                izquierda. Debe tapar exactamente el hueco.
            </p>
            <div class="flex flex-wrap items-start gap-4">
                <div class="space-y-2">
                    <div
                        class="grid gap-0.5"
                        :style="{
                            gridTemplateColumns: `repeat(${Math.max(...piece.map((c) => c[1])) + 1}, 1.5rem)`,
                        }"
                        :aria-label="`Pieza girada ${rotation} grados`"
                        role="img"
                    >
                        <template
                            v-for="r in Math.max(...piece.map((c) => c[0])) + 1"
                            :key="r"
                        >
                            <span
                                v-for="c in Math.max(
                                    ...piece.map((x) => x[1]),
                                ) + 1"
                                :key="`${r}-${c}`"
                                class="size-6 rounded-sm"
                                :class="
                                    piece.some(
                                        (x) => x[0] === r - 1 && x[1] === c - 1,
                                    )
                                        ? 'bg-primary'
                                        : ''
                                "
                            />
                        </template>
                    </div>
                    <Button
                        type="button"
                        size="sm"
                        variant="outline"
                        :disabled="disabled"
                        @click="rotate"
                        ><RotateCw class="size-4" /> Girar ({{
                            rotation
                        }}°)</Button
                    >
                </div>
                <div
                    class="grid flex-1 gap-0.5"
                    style="max-width: 18rem"
                    :style="{
                        gridTemplateColumns: `repeat(${p.board.cols}, minmax(0, 1fr))`,
                    }"
                    role="grid"
                    aria-label="Tablero con hueco"
                >
                    <template v-for="r in p.board.rows" :key="r">
                        <button
                            v-for="c in p.board.cols"
                            :key="`${r}-${c}`"
                            type="button"
                            class="aspect-square rounded-sm border"
                            :class="
                                filled.has(`${r - 1},${c - 1}`)
                                    ? placed.has(`${r - 1},${c - 1}`)
                                        ? 'bg-destructive/60'
                                        : 'bg-foreground/70'
                                    : placed.has(`${r - 1},${c - 1}`)
                                      ? 'bg-primary/70'
                                      : 'bg-background'
                            "
                            :disabled="disabled"
                            :aria-label="`Colocar en fila ${r}, columna ${c}${filled.has(`${r - 1},${c - 1}`) ? ' (ocupada)' : ' (hueco)'}`"
                            @click="place(r - 1, c - 1)"
                        />
                    </template>
                </div>
            </div>
        </template>

        <!-- graph_path / graph_cut -->
        <template v-else>
            <p class="text-xs text-muted-foreground">
                <template v-if="task === 'graph_path'"
                    >Toca los nodos en orden desde <b>{{ p.from }}</b> hasta
                    <b>{{ p.to }}</b>. Coste actual: {{ pathCost }}.</template
                >
                <template v-else
                    >Selecciona los nodos que quitarías para que
                    <b>{{ p.from }}</b> y <b>{{ p.to }}</b> queden
                    desconectados. Seleccionados:
                    {{ cut.join(', ') || 'ninguno' }}.</template
                >
            </p>
            <svg
                viewBox="0 0 100 100"
                class="mx-auto block w-full max-w-sm"
                role="group"
                aria-label="Grafo"
            >
                <g v-for="(e, i) in edges" :key="i">
                    <line
                        :x1="nodeById.get(e.from)?.x"
                        :y1="nodeById.get(e.from)?.y"
                        :x2="nodeById.get(e.to)?.x"
                        :y2="nodeById.get(e.to)?.y"
                        :class="
                            task === 'graph_path' && onPath(e)
                                ? 'stroke-primary'
                                : 'stroke-muted-foreground/50'
                        "
                        :stroke-width="
                            task === 'graph_path' && onPath(e) ? 1.6 : 0.8
                        "
                    />
                    <text
                        v-if="e.weight !== undefined"
                        :x="
                            ((nodeById.get(e.from)?.x ?? 0) +
                                (nodeById.get(e.to)?.x ?? 0)) /
                            2
                        "
                        :y="
                            ((nodeById.get(e.from)?.y ?? 0) +
                                (nodeById.get(e.to)?.y ?? 0)) /
                                2 -
                            1.5
                        "
                        class="fill-foreground text-[4px]"
                        text-anchor="middle"
                    >
                        {{ e.weight }}
                    </text>
                </g>
                <g
                    v-for="n in nodes"
                    :key="n.id"
                    role="button"
                    :tabindex="disabled ? -1 : 0"
                    :aria-pressed="
                        task === 'graph_cut'
                            ? cut.includes(n.id)
                            : graphPath.includes(n.id)
                    "
                    :aria-label="`Nodo ${n.label}`"
                    class="cursor-pointer outline-none focus-visible:[&>circle]:stroke-ring"
                    @click="tapNode(n.id)"
                    @keydown.enter.prevent="tapNode(n.id)"
                    @keydown.space.prevent="tapNode(n.id)"
                >
                    <circle
                        :cx="n.x"
                        :cy="n.y"
                        r="6"
                        stroke-width="0.8"
                        :class="[
                            (task === 'graph_cut' && cut.includes(n.id)) ||
                            (task === 'graph_path' && graphPath.includes(n.id))
                                ? 'fill-primary stroke-primary'
                                : 'fill-background stroke-foreground',
                        ]"
                    />
                    <text
                        :x="n.x"
                        :y="n.y + 1.6"
                        text-anchor="middle"
                        class="pointer-events-none text-[4.5px] font-semibold"
                        :class="
                            (task === 'graph_cut' && cut.includes(n.id)) ||
                            (task === 'graph_path' && graphPath.includes(n.id))
                                ? 'fill-primary-foreground'
                                : 'fill-foreground'
                        "
                    >
                        {{ n.label }}
                    </text>
                </g>
            </svg>
            <Button
                v-if="task === 'graph_path'"
                type="button"
                size="sm"
                variant="outline"
                :disabled="disabled || graphPath.length < 2"
                @click="undoGraph"
                ><Undo2 class="size-4" /> Deshacer</Button
            >
        </template>
    </div>
</template>
