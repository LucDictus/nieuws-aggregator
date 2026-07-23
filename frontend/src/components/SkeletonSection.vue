<script setup lang="ts">
// Quiet placeholder that mirrors a category section (eyebrow + heading + a few
// article rows) while data loads. Uses hairline tones so it stays as calm as
// the rest of the design.
withDefaults(defineProps<{ rows?: number }>(), { rows: 4 })
</script>

<template>
  <section class="pt-16 md:pt-24" aria-hidden="true">
    <div class="mb-3 h-2.5 w-24 animate-pulse bg-hairline"></div>
    <div class="mb-2 h-10 w-56 animate-pulse bg-hairline md:h-12"></div>

    <div
      v-for="i in rows"
      :key="i"
      class="border-b border-hairline py-7 md:py-8"
    >
      <div class="mb-4 h-2 w-40 animate-pulse bg-hairline"></div>
      <div class="mb-2.5 h-6 w-3/4 animate-pulse bg-hairline md:h-7"></div>
      <div class="h-4 w-2/3 animate-pulse bg-hairline"></div>
    </div>
  </section>
</template>
