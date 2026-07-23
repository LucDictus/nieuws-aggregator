// Display languages the app supports (must match the backend).
export interface DisplayLanguage {
  code: string
  name: string
}

export const DISPLAY_LANGUAGES: DisplayLanguage[] = [
  { code: 'nl', name: 'Nederlands' },
  { code: 'en', name: 'English' },
]

// Dutch names for source languages, for the "translated from …" label.
const LANGUAGE_NAMES_NL: Record<string, string> = {
  nl: 'Nederlands',
  en: 'Engels',
  it: 'Italiaans',
  fr: 'Frans',
  de: 'Duits',
  es: 'Spaans',
}

export function languageNameNl(code: string): string {
  return LANGUAGE_NAMES_NL[code] ?? code.toUpperCase()
}
