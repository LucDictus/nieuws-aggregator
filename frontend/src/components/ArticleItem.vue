<script setup lang="ts">
import type { Article } from '../types'
import { formatDate } from '../utils/date'
import { languageNameNl } from '../data/languages'

defineProps<{ article: Article }>()
</script>

<template>
  <article class="border-b border-hairline py-7 md:py-8">
    <!-- meta eyebrow: source · date · (translated) -->
    <div class="eyebrow mb-3 flex flex-wrap items-center gap-x-3 gap-y-1">
      <span>{{ article.sourceName }}</span>
      <span aria-hidden="true" class="text-hairline">/</span>
      <time :datetime="article.publishedAt">{{
        formatDate(article.publishedAt)
      }}</time>
      <template v-if="article.translated">
        <span aria-hidden="true" class="text-hairline">/</span>
        <span class="text-signal">Vertaald uit het {{ languageNameNl(article.originalLanguage ?? '') }}</span>
      </template>
    </div>

    <h3 class="max-w-3xl">
      <a
        :href="article.url"
        target="_blank"
        rel="noopener noreferrer"
        class="text-2xl leading-snug font-normal tracking-tight text-ink transition-colors duration-200 hover:text-signal md:text-3xl"
      >
        {{ article.title }}
      </a>
    </h3>

    <p
      v-if="article.summary"
      class="mt-3 max-w-2xl text-[0.95rem] leading-relaxed text-stone"
    >
      {{ article.summary }}
    </p>
  </article>
</template>
