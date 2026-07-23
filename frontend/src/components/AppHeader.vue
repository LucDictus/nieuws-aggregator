<script setup lang="ts">
const today = new Intl.DateTimeFormat('nl-NL', {
  weekday: 'long',
  day: 'numeric',
  month: 'long',
  year: 'numeric',
}).format(new Date())
</script>

<template>
  <header class="pt-16 pb-10 md:pt-24 md:pb-16">
    <p class="eyebrow mb-6">{{ today }}</p>
    <h1
      class="text-6xl font-normal tracking-[-0.03em] text-ink md:text-8xl"
    >
      Nieuws
    </h1>
    <p class="mt-5 max-w-md text-base leading-relaxed text-stone">
      Een rustige selectie van het nieuws, per categorie — en wat er speelt in
      jouw regio.
    </p>
  </header>
</template>
