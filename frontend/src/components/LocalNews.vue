<script setup lang="ts">
import { computed, onMounted, ref, watch } from 'vue'
import type { Article } from '../types'
import { getLocalArticles } from '../api/articles'
import {
  buildLocationGroups,
  isCity,
  locationName,
  locationQuery,
} from '../data/regions'
import { DISPLAY_LANGUAGES } from '../data/languages'
import { useGeolocation } from '../composables/useGeolocation'
import ArticleItem from './ArticleItem.vue'
import LocationPicker from './LocationPicker.vue'

const props = defineProps<{
  modelValue: string | null
  availableRegions: string[]
}>()
const emit = defineEmits<{ 'update:modelValue': [value: string | null] }>()

const { supported, status, detect } = useGeolocation()

const articles = ref<Article[]>([])
const loading = ref(false)
const error = ref<string | null>(null)

const STORAGE_KEY = 'displayLang'
const displayLang = ref<string>(
  (typeof localStorage !== 'undefined' && localStorage.getItem(STORAGE_KEY)) ||
    'nl',
)

const region = computed({
  get: () => props.modelValue,
  set: (value) => emit('update:modelValue', value),
})

const groups = computed(() => buildLocationGroups(props.availableRegions))
const activeName = computed(() =>
  props.modelValue ? locationName(props.modelValue) : null,
)
const selectedIsCity = computed(() => !!props.modelValue && isCity(props.modelValue))
const hasLocalSource = computed(
  () =>
    !!props.modelValue && props.availableRegions.includes(props.modelValue),
)

const resultLabel = computed(() => {
  if (!props.modelValue) return ''
  if (selectedIsCity.value) return `${activeName.value} — buitenlands nieuws`
  if (hasLocalSource.value) return `${activeName.value} — regionaal + landelijk`
  return `${activeName.value} — landelijk`
})

async function useMyLocation() {
  const slug = await detect()
  if (slug) region.value = slug
}

async function fetchCurrent() {
  const slug = props.modelValue
  if (!slug) {
    articles.value = []
    return
  }
  loading.value = true
  error.value = null
  try {
    const result = await getLocalArticles({
      ...locationQuery(slug),
      lang: displayLang.value,
      includeNational: true,
    })
    articles.value = result.items
  } catch (e) {
    error.value = e instanceof Error ? e.message : 'Er ging iets mis.'
    articles.value = []
  } finally {
    loading.value = false
  }
}

function setLang(code: string) {
  if (displayLang.value === code) return
  displayLang.value = code
  if (typeof localStorage !== 'undefined') localStorage.setItem(STORAGE_KEY, code)
  fetchCurrent()
}

watch(() => props.modelValue, fetchCurrent)
onMounted(fetchCurrent)
</script>

<template>
  <section class="pt-12 md:pt-16">
    <p class="eyebrow mb-3">Lokaal</p>
    <h2 class="text-4xl font-normal tracking-tight text-ink md:text-5xl">
      Lokaal nieuws
    </h2>
    <p class="mt-4 max-w-xl text-base leading-relaxed text-stone">
      Nieuws op basis van je locatie. We bepalen alleen een grove regio, in je
      browser — je exacte locatie wordt nergens opgeslagen of verstuurd. Kies een
      Nederlandse regio of een stad in het buitenland; buitenlands nieuws wordt
      vertaald.
    </p>

    <!-- Location control -->
    <div class="mt-8 border-y border-hairline py-6">
      <p class="eyebrow mb-4">Gezocht vanaf</p>

      <div class="flex flex-col gap-5 sm:flex-row sm:items-end sm:justify-between">
        <LocationPicker v-model="region" :groups="groups" />

        <button
          type="button"
          class="eyebrow self-start transition-colors duration-200 sm:self-auto"
          :class="supported ? 'hover:!text-signal' : 'cursor-not-allowed opacity-40'"
          :disabled="!supported || status === 'prompting'"
          @click="useMyLocation"
        >
          <template v-if="!supported">Locatie niet beschikbaar</template>
          <template v-else-if="status === 'prompting'">Locatie bepalen…</template>
          <template v-else>Gebruik mijn locatie</template>
        </button>
      </div>

      <!-- Display language: only relevant for translated (foreign) news -->
      <div v-if="selectedIsCity" class="mt-5 flex items-center gap-x-5">
        <span class="eyebrow">Taal</span>
        <button
          v-for="lang in DISPLAY_LANGUAGES"
          :key="lang.code"
          type="button"
          class="eyebrow transition-colors duration-200"
          :class="displayLang === lang.code ? '!text-signal' : 'hover:!text-ink'"
          @click="setLang(lang.code)"
        >
          {{ lang.name }}
        </button>
      </div>

      <p v-if="status === 'denied'" class="mt-4 text-sm text-stone">
        Geen toegang tot je locatie. Kies hierboven zelf een locatie.
      </p>
      <p v-else-if="status === 'unsupported'" class="mt-4 text-sm text-stone">
        Dit apparaat of deze browser heeft geen locatievoorziening. Kies
        hierboven zelf een locatie.
      </p>
      <p v-else-if="status === 'error'" class="mt-4 text-sm text-stone">
        Locatie kon niet worden bepaald. Kies hierboven zelf een locatie.
      </p>
    </div>

    <!-- Results -->
    <div class="mt-10">
      <template v-if="modelValue">
        <p class="eyebrow mb-1">{{ resultLabel }}</p>
        <p
          v-if="!selectedIsCity && !hasLocalSource && !loading && !error"
          class="mb-6 max-w-xl text-sm leading-relaxed text-stone"
        >
          Voor {{ activeName }} is er geen regionale bron; je ziet het landelijke
          nieuws.
        </p>
        <div v-else class="mb-6"></div>
      </template>
      <p v-else class="eyebrow mb-6">Kies een locatie om te beginnen</p>

      <!-- Loading: quiet skeleton rows -->
      <div v-if="loading" aria-hidden="true">
        <div
          v-for="i in 4"
          :key="i"
          class="border-b border-hairline py-7 md:py-8"
        >
          <div class="mb-4 h-2 w-40 animate-pulse bg-hairline"></div>
          <div class="mb-2.5 h-6 w-3/4 animate-pulse bg-hairline md:h-7"></div>
          <div class="h-4 w-2/3 animate-pulse bg-hairline"></div>
        </div>
      </div>

      <div v-else-if="error" class="py-8">
        <p class="mb-4 text-sm text-stone">{{ error }}</p>
        <button
          type="button"
          class="eyebrow border-b border-hairline pb-1 transition-colors duration-200 hover:!text-signal"
          @click="fetchCurrent"
        >
          Opnieuw proberen
        </button>
      </div>

      <template v-else-if="modelValue">
        <div v-if="articles.length">
          <ArticleItem
            v-for="article in articles"
            :key="article.id"
            :article="article"
          />
        </div>
        <p v-else class="border-t border-hairline py-8 text-sm text-stone">
          Geen nieuws gevonden voor deze locatie.
        </p>
      </template>
    </div>
  </section>
</template>
