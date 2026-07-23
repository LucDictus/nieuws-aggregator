import { apiGet } from './client'
import type { ArticleList, Category } from '../types'

export function getArticles(params: {
  category?: string
  source?: number
  page?: number
  limit?: number
}): Promise<ArticleList> {
  return apiGet<ArticleList>('/api/articles', params)
}

/**
 * Local news for a coarse NL region OR a foreign country. Only a region slug or
 * country code is sent, as a query parameter — never persisted anywhere.
 * `lang` selects the display language (nl|en) for translated foreign articles.
 */
export function getLocalArticles(params: {
  region?: string
  country?: string
  lang?: string
  includeNational?: boolean
  limit?: number
}): Promise<ArticleList> {
  return apiGet<ArticleList>('/api/articles/local', params)
}

export function getCategories(): Promise<{ items: Category[] }> {
  return apiGet<{ items: Category[] }>('/api/categories')
}

export function getRegions(): Promise<{ items: string[] }> {
  return apiGet<{ items: string[] }>('/api/regions')
}
