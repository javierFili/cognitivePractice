<script setup lang="ts">
import type { ExerciseResponse, PublicExercise } from '@/types/exercise';

type Attribute = { key: string; label: string; values: string[] };

const props = defineProps<{
    exercise: PublicExercise;
    modelValue: ExerciseResponse;
    disabled?: boolean;
}>();
const emit = defineEmits<{ 'update:modelValue': [value: ExerciseResponse] }>();

function update(entity: string, key: string, value: string) {
    const solution = JSON.parse(
        JSON.stringify(props.modelValue.solution ?? {}),
    );
    solution[entity] = { ...solution[entity], [key]: value };
    emit('update:modelValue', { solution });
}
</script>

<template>
    <div class="space-y-4">
        <div class="rounded-lg border bg-muted/30 p-3">
            <p class="mb-2 text-sm font-medium">Pistas</p>
            <ol class="list-decimal space-y-1 pl-5 text-sm">
                <li v-for="(clue, i) in exercise.payload.clues" :key="i">
                    {{ clue }}
                </li>
            </ol>
        </div>
        <div
            class="overflow-x-auto"
            tabindex="0"
            role="region"
            aria-label="Tabla de la cuadrícula lógica (desplazable)"
        >
            <table class="w-full text-sm">
                <thead>
                    <tr>
                        <th class="p-2 text-left" scope="col">
                            <span class="sr-only">Elemento</span>
                        </th>
                        <th
                            v-for="attr in exercise.payload
                                .attributes as Attribute[]"
                            :key="attr.key"
                            scope="col"
                            class="p-2 text-left font-medium"
                        >
                            {{ attr.label }}
                        </th>
                    </tr>
                </thead>
                <tbody>
                    <tr
                        v-for="entity in exercise.payload.entities as string[]"
                        :key="entity"
                        class="border-t"
                    >
                        <th scope="row" class="p-2 text-left font-medium">
                            {{ entity }}
                        </th>
                        <td
                            v-for="attr in exercise.payload
                                .attributes as Attribute[]"
                            :key="attr.key"
                            class="p-2"
                        >
                            <select
                                :aria-label="`${attr.label} de ${entity}`"
                                :disabled="disabled"
                                :value="
                                    modelValue.solution?.[entity]?.[attr.key] ??
                                    ''
                                "
                                class="h-9 w-full min-w-28 rounded-md border bg-transparent px-2 text-sm focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none dark:bg-input/30"
                                @change="
                                    update(
                                        entity,
                                        attr.key,
                                        ($event.target as HTMLSelectElement)
                                            .value,
                                    )
                                "
                            >
                                <option value="">—</option>
                                <option
                                    v-for="v in attr.values"
                                    :key="v"
                                    :value="v"
                                >
                                    {{ v }}
                                </option>
                            </select>
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>
</template>
