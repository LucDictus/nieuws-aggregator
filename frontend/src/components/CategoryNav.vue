<script setup lang="ts">
import type { Category } from '../types'

defineProps<{
  categories: Category[]
  active: string | null
}>()

const emit = defineEmits<{ select: [value: string | null] }>()
</script>

<template>
  <nav class="sticky top-0 z-10 border-y border-hairline bg-bone/95 backdrop-blur">
    <ul class="flex flex-wrap items-center gap-x-7 gap-y-2 py-4">
      <li>
        <button
          type="button"
          class="eyebrow transition-colors duration-200"
          :class="active === null ? '!text-signal' : 'hover:!text-ink'"
          @click="emit('select', null)"
        >
          Alles
        </button>
      </li>
      <li>
        <button
          type="button"
          class="eyebrow transition-colors duration-200"
          :class="active === 'local' ? '!text-signal' : 'hover:!text-ink'"
          @click="emit('select', 'local')"
        >
          Lokaal
        </button>
      </li>
      <li aria-hidden="true" class="text-hairline">·</li>
      <li v-for="cat in categories" :key="cat.slug">
        <button
          type="button"
          class="eyebrow transition-colors duration-200"
          :class="active === cat.slug ? '!text-signal' : 'hover:!text-ink'"
          @click="emit('select', cat.slug)"
        >
          {{ cat.name }}
        </button>
      </li>
    </ul>
  </nav>
</template>
