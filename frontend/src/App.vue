<script setup lang="ts">
import { computed, onMounted, ref } from 'vue'
import type { Article, Category } from './types'
import { getArticles, getCategories, getRegions } from './api/articles'
import AppHeader from './components/AppHeader.vue'
import CategoryNav from './components/CategoryNav.vue'
import CategorySection from './components/CategorySection.vue'
import SkeletonSection from './components/SkeletonSection.vue'
import LocalNews from './components/LocalNews.vue'

const categories = ref<Category[]>([])
const regions = ref<string[]>([])
const articlesByCategory = ref<Record<string, Article[]>>({})

// null = Alles, 'local' = Lokaal, otherwise a category slug.
const active = ref<string | null>(null)
// Chosen local location — lifted here so it survives switching tabs.
const localRegion = ref<string | null>(null)

const loading = ref(true)
const error = ref<string | null>(null)

const PREVIEW_LIMIT = 8
const FOCUS_LIMIT = 24

const visibleCategories = computed(() => {
  if (active.value === null) return categories.value
  if (active.value === 'local') return []
  return categories.value.filter((c) => c.slug === active.value)
})

async function loadCategory(slug: string, limit: number) {
  const result = await getArticles({ category: slug, limit })
  articlesByCategory.value = {
    ...articlesByCategory.value,
    [slug]: result.items,
  }
}

async function select(value: string | null) {
  active.value = value
  if (typeof window !== 'undefined') window.scrollTo({ top: 0 })
  if (value && value !== 'local') await loadCategory(value, FOCUS_LIMIT)
}

async function load() {
  loading.value = true
  error.value = null
  try {
    const [cats, regs] = await Promise.all([getCategories(), getRegions()])
    categories.value = cats.items
    regions.value = regs.items

    await Promise.all(
      categories.value.map((c) => loadCategory(c.slug, PREVIEW_LIMIT)),
    )
  } catch (e) {
    error.value = e instanceof Error ? e.message : 'Er ging iets mis.'
  } finally {
    loading.value = false
  }
}

onMounted(load)
</script>

<template>
  <div class="mx-auto min-h-screen w-full max-w-4xl px-6 md:px-10">
    <AppHeader />

    <CategoryNav
      v-if="categories.length"
      :categories="categories"
      :active="active"
      @select="select"
    />

    <!-- Loading: quiet skeleton sections -->
    <template v-if="loading">
      <SkeletonSection v-for="i in 3" :key="i" />
    </template>

    <!-- Error: clear message + retry -->
    <div v-else-if="error" class="py-24">
      <p class="eyebrow mb-4">Er ging iets mis</p>
      <p class="mb-8 max-w-md text-lg leading-relaxed text-ink">{{ error }}</p>
      <button
        type="button"
        class="eyebrow border-b border-hairline pb-1 transition-colors duration-200 hover:!text-signal"
        @click="load"
      >
        Opnieuw proberen
      </button>
    </div>

    <!-- Local news: its own top-level view (reachable without scrolling) -->
    <LocalNews
      v-else-if="active === 'local'"
      v-model="localRegion"
      :available-regions="regions"
    />

    <!-- Category view(s) -->
    <template v-else>
      <CategorySection
        v-for="cat in visibleCategories"
        :key="cat.slug"
        :title="cat.name"
        :articles="articlesByCategory[cat.slug] ?? []"
      />
    </template>

    <footer class="mt-24 border-t border-hairline py-10">
      <p class="eyebrow">Nieuws — een rustige aggregator</p>
    </footer>
  </div>
</template>
