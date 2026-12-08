/**
 * TypeScript twin of App\Domain\Exercise\Level4\SimulationEngine (integer arithmetic, truncating division) so the
 * preview in the browser shows exactly what the server will grade. Pinned by tests/Fixtures/level4-cases.json.
 */
export type SimulationModel =
    | 'queue'
    | 'stock_flow'
    | 'inventory'
    | 'population';
export type SimulationResult = {
    series: number[];
    metrics: Record<string, number>;
};
export type SimulationGoal = {
    metric: string;
    op: '<=' | '>=' | '==' | 'between';
    value: number;
    value2?: number;
    description: string;
    optimize?: { control: string; direction: 'min' | 'max' };
};

const idiv = (a: number, b: number) => Math.trunc(a / b);
const int = (o: Record<string, unknown> | undefined, k: string, d = 0) =>
    Math.trunc(Number(o?.[k] ?? d));

export function runSimulation(
    model: SimulationModel,
    params: Record<string, any>,
    controls: Record<string, number>,
    stepsIn: number,
): SimulationResult {
    const steps = Math.max(1, Math.min(200, stepsIn));
    const cycle = (list: number[] | undefined, t: number) =>
        list && list.length ? Math.trunc(list[t % list.length]) : 0;
    const series: number[] = [];
    const last = () => series[series.length - 1];
    const sum = (xs: number[]) => xs.reduce((a, b) => a + b, 0);

    switch (model) {
        case 'queue': {
            let q = int(params, 'initial');
            const capacity =
                int(controls, 'servers') * int(params, 'service_rate', 1);
            for (let t = 0; t < steps; t++) {
                q = Math.max(0, q + cycle(params.arrivals, t) - capacity);
                series.push(q);
            }

            return {
                series,
                metrics: {
                    max_queue: Math.max(...series),
                    final_queue: last(),
                    total_waiting: sum(series),
                },
            };
        }
        case 'stock_flow': {
            let s = int(params, 'initial');
            const inflow = int(controls, 'inflow', int(params, 'inflow'));
            const pct = int(
                controls,
                'outflow_pct',
                int(params, 'outflow_pct'),
            );
            for (let t = 0; t < steps; t++) {
                s = Math.max(0, s + inflow - idiv(s * pct, 100));
                series.push(s);
            }

            return {
                series,
                metrics: {
                    final_stock: last(),
                    max_stock: Math.max(...series),
                    min_stock: Math.min(...series),
                },
            };
        }
        case 'inventory': {
            let stock = int(params, 'initial');
            const lead = int(params, 'lead_time');
            const reorder = int(controls, 'reorder_point');
            const qty = int(controls, 'order_qty');
            let pipeline: [number, number][] = [];
            let stockouts = 0;
            let orders = 0;
            for (let t = 0; t < steps; t++) {
                pipeline = pipeline.filter(([at, amount]) => {
                    if (at === t) {
                        stock += amount;

                        return false;
                    }

                    return true;
                });
                const d = cycle(params.demand, t);
                if (stock >= d) {
                    stock -= d;
                } else {
                    stockouts++;
                    stock = 0;
                }
                const onOrder = sum(pipeline.map((p) => p[1]));
                if (qty > 0 && stock + onOrder <= reorder) {
                    pipeline.push([t + lead + 1, qty]);
                    orders++;
                }
                series.push(stock);
            }

            return {
                series,
                metrics: {
                    stockouts,
                    max_stock: Math.max(...series),
                    final_stock: last(),
                    orders,
                    avg_stock: idiv(sum(series), steps),
                },
            };
        }
        case 'population': {
            let p = int(params, 'initial');
            const growth = int(params, 'growth_pct');
            const capacity = Math.max(1, int(params, 'capacity', 1));
            const harvest = int(controls, 'harvest');
            let total = 0;
            for (let t = 0; t < steps; t++) {
                const taken = Math.min(harvest, p);
                p = Math.max(
                    0,
                    p +
                        idiv(p * growth * (capacity - p), 100 * capacity) -
                        taken,
                );
                total += taken;
                series.push(p);
            }

            return {
                series,
                metrics: {
                    final_population: last(),
                    min_population: Math.min(...series),
                    total_harvest: total,
                },
            };
        }
    }
}

export function meetsGoal(
    goal: SimulationGoal,
    metrics: Record<string, number>,
): boolean {
    const v = metrics[goal.metric];
    if (v === undefined) {
        return false;
    }
    switch (goal.op) {
        case '<=':
            return v <= goal.value;
        case '>=':
            return v >= goal.value;
        case '==':
            return v === goal.value;
        case 'between':
            return v >= goal.value && v <= (goal.value2 ?? goal.value);
    }
}

export const METRIC_LABELS: Record<string, string> = {
    max_queue: 'Cola máxima',
    final_queue: 'Cola final',
    total_waiting: 'Espera acumulada',
    final_stock: 'Stock final',
    max_stock: 'Stock máximo',
    min_stock: 'Stock mínimo',
    stockouts: 'Roturas de stock',
    orders: 'Pedidos',
    avg_stock: 'Stock medio',
    final_population: 'Población final',
    min_population: 'Población mínima',
    total_harvest: 'Captura total',
};
