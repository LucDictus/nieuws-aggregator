// Shapes returned by the Symfony API (see backend serialization group
// `article:read`). Kept intentionally close to the JSON on the wire.

export interface CategoryRef {
  name: string
  slug: string
}

export interface Article {
  id: number
  title: string
  url: string
  summary: string | null
  sourceName: string
  category: CategoryRef | null
  publishedAt: string // RFC 3339
  imageUrl: string | null
  // Present on the local endpoint; foreign articles may be translated.
  originalLanguage?: string
  translated?: boolean
}

export interface Category {
  name: string
  slug: string
  articleCount: number
}

export interface Pagination {
  total: number
  limit: number
  offset: number
  page: number
  pages: number
}

export interface ArticleList {
  items: Article[]
  pagination: Pagination
  // Present only on /api/articles/local — echoed back, never stored.
  region?: string
  includeNational?: boolean
}
