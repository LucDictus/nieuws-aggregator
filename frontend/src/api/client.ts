const BASE_URL = (
  import.meta.env.VITE_API_BASE_URL ?? 'http://localhost:8000'
).replace(/\/$/, '')

export class ApiError extends Error {
  status: number

  constructor(message: string, status: number) {
    super(message)
    this.name = 'ApiError'
    this.status = status
  }
}

/**
 * Minimal typed fetch wrapper around the Symfony API.
 * `params` values that are null/undefined are omitted.
 */
export async function apiGet<T>(
  path: string,
  params: Record<string, string | number | boolean | null | undefined> = {},
): Promise<T> {
  const url = new URL(BASE_URL + path)
  for (const [key, value] of Object.entries(params)) {
    if (value !== null && value !== undefined && value !== '') {
      url.searchParams.set(key, String(value))
    }
  }

  let response: Response
  try {
    response = await fetch(url, { headers: { Accept: 'application/json' } })
  } catch (cause) {
    throw new ApiError(
      'Kan de API niet bereiken. Draait de backend op ' + BASE_URL + '?',
      0,
    )
  }

  if (!response.ok) {
    throw new ApiError(
      `API-fout (${response.status}) voor ${path}`,
      response.status,
    )
  }

  return response.json() as Promise<T>
}
