// Dutch provinces. The centroids exist ONLY so the browser can reduce a
// precise GPS reading to a coarse region slug locally — the raw coordinates
// never leave the device and are never sent to the API or stored. Only the
// resulting slug (e.g. "noord-holland") is used as a query parameter.

export interface Province {
  slug: string
  name: string
  lat: number
  lon: number
}

export const PROVINCES: Province[] = [
  { slug: 'groningen', name: 'Groningen', lat: 53.22, lon: 6.57 },
  { slug: 'friesland', name: 'Friesland', lat: 53.16, lon: 5.78 },
  { slug: 'drenthe', name: 'Drenthe', lat: 52.86, lon: 6.62 },
  { slug: 'overijssel', name: 'Overijssel', lat: 52.44, lon: 6.44 },
  { slug: 'flevoland', name: 'Flevoland', lat: 52.53, lon: 5.6 },
  { slug: 'gelderland', name: 'Gelderland', lat: 52.05, lon: 5.87 },
  { slug: 'utrecht', name: 'Utrecht', lat: 52.08, lon: 5.16 },
  { slug: 'noord-holland', name: 'Noord-Holland', lat: 52.6, lon: 4.86 },
  { slug: 'zuid-holland', name: 'Zuid-Holland', lat: 51.98, lon: 4.47 },
  { slug: 'zeeland', name: 'Zeeland', lat: 51.49, lon: 3.85 },
  { slug: 'noord-brabant', name: 'Noord-Brabant', lat: 51.56, lon: 5.1 },
  { slug: 'limburg', name: 'Limburg', lat: 51.21, lon: 5.94 },
]

export interface LocationOption {
  slug: string
  name: string
}

export interface LocationGroup {
  label: string
  options: LocationOption[]
}

export interface City extends LocationOption {
  country: string // ISO 3166-1 alpha-2, matches Source.country in the backend
}

// Foreign cities map to a country; selecting one shows that country's news,
// translated to the chosen display language.
export const WORLD_CITIES: City[] = [
  { slug: 'rome', name: 'Rome', country: 'IT' },
  { slug: 'parijs', name: 'Parijs', country: 'FR' },
  { slug: 'londen', name: 'Londen', country: 'GB' },
  { slug: 'berlijn', name: 'Berlijn', country: 'DE' },
  { slug: 'madrid', name: 'Madrid', country: 'ES' },
  { slug: 'new-york', name: 'New York', country: 'US' },
]

const CITY_COUNTRY: Record<string, string> = Object.fromEntries(
  WORLD_CITIES.map((c) => [c.slug, c.country]),
)

export function isCity(slug: string): boolean {
  return slug in CITY_COUNTRY
}

/** Resolve a location slug to the API query it needs (country vs NL region). */
export function locationQuery(slug: string): { region?: string; country?: string } {
  const country = CITY_COUNTRY[slug]
  return country ? { country } : { region: slug }
}

/**
 * Grouped picker options that make the fallback behaviour honest:
 * provinces that actually have a local source come first, the rest are
 * labelled as national fallback, and world cities are grouped separately.
 */
export function buildLocationGroups(availableRegions: string[]): LocationGroup[] {
  const available = new Set(availableRegions)
  const withLocal = PROVINCES.filter((p) => available.has(p.slug))
  const withoutLocal = PROVINCES.filter((p) => !available.has(p.slug))

  const groups: LocationGroup[] = []
  if (withLocal.length) {
    groups.push({
      label: 'Regio’s met lokaal nieuws',
      options: withLocal.map((p) => ({ slug: p.slug, name: p.name })),
    })
  }
  if (withoutLocal.length) {
    groups.push({
      label: 'Overige regio’s — landelijk nieuws',
      options: withoutLocal.map((p) => ({ slug: p.slug, name: p.name })),
    })
  }
  groups.push({ label: 'Internationaal — landelijk nieuws', options: WORLD_CITIES })
  return groups
}

const NAMES: Record<string, string> = Object.fromEntries([
  ...PROVINCES.map((p) => [p.slug, p.name]),
  ...WORLD_CITIES.map((c) => [c.slug, c.name]),
])

/** Human-readable name for any location slug, with a titleized fallback. */
export function locationName(slug: string): string {
  return (
    NAMES[slug] ??
    slug
      .split('-')
      .map((w) => w.charAt(0).toUpperCase() + w.slice(1))
      .join('-')
  )
}

/**
 * Map coordinates to the nearest province slug — done entirely client-side.
 * Squared euclidean distance is plenty at the scale of the Netherlands.
 */
export function coordsToRegion(lat: number, lon: number): string {
  let best = PROVINCES[0]
  let bestDist = Infinity
  for (const p of PROVINCES) {
    const d = (p.lat - lat) ** 2 + (p.lon - lon) ** 2
    if (d < bestDist) {
      bestDist = d
      best = p
    }
  }
  return best.slug
}
