/** TypeScript twin of App\Domain\Exercise\Level4\ListScheduler (list scheduling on N workers). */
export type PlanTask = {
    id: string;
    label?: string;
    duration: number;
    deps?: string[];
};
export type Slot = { task: string; worker: number; start: number; end: number };
export type ScheduleResult = {
    valid: boolean;
    makespan: number | null;
    slots: Slot[];
    error: string | null;
};

export function listSchedule(
    tasks: PlanTask[],
    workers: number,
    order: string[],
): ScheduleResult {
    const byId = new Map(tasks.map((t) => [t.id, t]));
    if (
        order.length !== byId.size ||
        [...byId.keys()].some((id) => !order.includes(id))
    ) {
        return {
            valid: false,
            makespan: null,
            slots: [],
            error: 'Incluye cada tarea exactamente una vez.',
        };
    }
    const free = new Array(Math.max(1, workers)).fill(0) as number[];
    const end = new Map<string, number>();
    const slots: Slot[] = [];
    for (const id of order) {
        let earliest = 0;
        for (const dep of byId.get(id)?.deps ?? []) {
            if (!end.has(dep)) {
                return {
                    valid: false,
                    makespan: null,
                    slots,
                    error: `«${id}» va antes de su dependencia «${dep}».`,
                };
            }
            earliest = Math.max(earliest, end.get(dep) as number);
        }
        const worker = free.indexOf(Math.min(...free));
        const start = Math.max(free[worker], earliest);
        const finish = start + Math.trunc(byId.get(id)?.duration ?? 0);
        end.set(id, finish);
        free[worker] = finish;
        slots.push({ task: id, worker, start, end: finish });
    }

    return {
        valid: true,
        makespan: Math.max(...end.values()),
        slots,
        error: null,
    };
}
