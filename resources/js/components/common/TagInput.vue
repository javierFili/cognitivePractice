<script setup lang="ts">
import { ref } from 'vue';
import { Input } from '@/components/ui/input';

const model = defineModel<string[]>({ default: () => [] });
defineProps<{ id: string; placeholder?: string }>();
const draft = ref('');

function add() {
    const value = draft.value.trim();
    if (value && !model.value.includes(value))
        model.value = [...model.value, value];
    draft.value = '';
}

function remove(tag: string) {
    model.value = model.value.filter((t) => t !== tag);
}
</script>

<template>
    <div class="space-y-2">
        <div v-if="model.length" class="flex flex-wrap gap-1.5">
            <span
                v-for="tag in model"
                :key="tag"
                class="inline-flex items-center gap-1 rounded-full bg-muted px-2.5 py-1 text-xs"
            >
                {{ tag }}
                <button
                    type="button"
                    class="text-muted-foreground hover:text-foreground"
                    :aria-label="`Quitar ${tag}`"
                    @click="remove(tag)"
                >
                    ×
                </button>
            </span>
        </div>
        <Input
            :id="id"
            v-model="draft"
            :placeholder="placeholder ?? 'Escribe y pulsa Enter'"
            @keydown.enter.prevent="add"
            @blur="add"
        />
    </div>
</template>
