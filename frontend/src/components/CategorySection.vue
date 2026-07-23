<script setup lang="ts">
import type { Article } from '../types'
import ArticleItem from './ArticleItem.vue'

defineProps<{
  title: string
  articles: Article[]
}>()
</script>

<template>
  <section class="pt-16 md:pt-24">
    <p class="eyebrow mb-3">{{ title }}</p>
    <h2
      class="mb-2 text-4xl font-normal tracking-tight text-ink md:text-5xl"
    >
      {{ title }}
    </h2>

    <div v-if="articles.length">
      <ArticleItem
        v-for="article in articles"
        :key="article.id"
        :article="article"
      />
    </div>
    <p v-else class="border-t border-hairline py-8 text-sm text-stone">
      Nog geen artikelen in deze categorie.
    </p>
  </section>
</template>
