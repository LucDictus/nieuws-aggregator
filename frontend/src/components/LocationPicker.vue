<script setup lang="ts">
import type { LocationGroup } from '../data/regions'

defineProps<{
  groups: LocationGroup[]
  modelValue: string | null
}>()

const emit = defineEmits<{ 'update:modelValue': [value: string | null] }>()

function onChange(event: Event) {
  const value = (event.target as HTMLSelectElement).value
  emit('update:modelValue', value === '' ? null : value)
}
</script>

<template>
  <label class="inline-flex items-baseline gap-x-3">
    <span class="eyebrow">Locatie</span>
    <select
      :value="modelValue ?? ''"
      class="border-b border-hairline bg-transparent py-1 pr-6 text-lg font-normal tracking-tight text-ink transition-colors duration-200 hover:border-signal focus:border-signal focus:outline-none"
      @change="onChange"
    >
      <option value="">Kies een locatie…</option>
      <optgroup v-for="group in groups" :key="group.label" :label="group.label">
        <option
          v-for="opt in group.options"
          :key="opt.slug"
          :value="opt.slug"
        >
          {{ opt.name }}
        </option>
      </optgroup>
    </select>
  </label>
</template>
