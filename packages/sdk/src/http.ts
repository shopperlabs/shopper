import type { JsonApiErrorDocument } from './json-api.js'

/**
 * Structured JSON:API query parameters understood by every list/retrieve call,
 * mapped to the query family the Shopper API expects (filter[], sort, include,
 * page[number], page[size], page[cursor], fields[type]).
 */
export interface RequestParams {
  include?: string[]
  filter?: Record<string, string | number | boolean>
  sort?: string[]
  page?: { number?: number; size?: number; cursor?: string }
  fields?: Record<string, string[]>
}

/** Options for the low-level `store.fetch()` escape hatch: structured params plus arbitrary query values. */
export interface FetchOptions extends RequestParams {
  query?: Record<string, string | number | boolean>
}

/** Full request options for `store.fetch()`: query params plus method and body for write calls. */
export interface FetchRequestOptions extends FetchOptions {
  /** HTTP method. Defaults to GET. */
  method?: 'GET' | 'POST' | 'PATCH' | 'DELETE'
  /** JSON payload, or a FormData for file uploads. */
  body?: Record<string, unknown> | FormData
}

/**
 * Per-request options forwarded to the underlying fetch call: standard
 * RequestInit fields (cache, signal, ...) plus the Next.js extensions so a
 * server component can tag or revalidate a single call:
 *
 * ```ts
 * await sdk.store.product.list({ page: { size: 12 } }, { next: { tags: ['products'] } })
 * ```
 *
 * Method, body and the JSON:API headers stay managed by the client; `headers`
 * given here are merged last and win over the client-level ones.
 */
export type FetchInit = Omit<RequestInit, 'method' | 'body' | 'headers'> & {
  headers?: Record<string, string>
  next?: { revalidate?: number | false; tags?: string[] }
}

export function buildQuery(options?: FetchOptions): string {
  if (! options) {
    return ''
  }

  const search = new URLSearchParams()

  if (options.include?.length) {
    search.set('include', options.include.join(','))
  }

  if (options.sort?.length) {
    search.set('sort', options.sort.join(','))
  }

  for (const [field, value] of Object.entries(options.filter ?? {})) {
    search.set(`filter[${field}]`, String(value))
  }

  if (options.page?.number) {
    search.set('page[number]', String(options.page.number))
  }

  if (options.page?.size) {
    search.set('page[size]', String(options.page.size))
  }

  if (options.page?.cursor !== undefined) {
    search.set('page[cursor]', options.page.cursor)
  }

  for (const [type, list] of Object.entries(options.fields ?? {})) {
    search.set(`fields[${type}]`, list.join(','))
  }

  for (const [key, value] of Object.entries(options.query ?? {})) {
    search.set(key, String(value))
  }

  const query = search.toString()

  return query ? `?${query}` : ''
}

/**
 * Error thrown when the API returns a non-2xx response. Carries the HTTP status
 * and the parsed JSON:API error objects when available.
 */
export class ShopperApiError extends Error {
  public readonly status: number

  public readonly errors: JsonApiErrorDocument['errors']

  public constructor(status: number, errors: JsonApiErrorDocument['errors']) {
    super(errors[0]?.detail ?? errors[0]?.title ?? `Request failed with status ${status}`)
    this.name = 'ShopperApiError'
    this.status = status
    this.errors = errors
  }

  /** The code of the first error, when the API provides one. */
  public get code(): string | undefined {
    return this.errors[0]?.code
  }

  /** The code reported for a field, when the API provides one. */
  public codeFor(field: string): string | undefined {
    return this.errors.find((error) => ShopperApiError.fieldOf(error.source?.pointer) === field)?.code
  }

  /**
   * Messages grouped by field name, read from `source.pointer`
   * (`/data/attributes/email` becomes `email`). Errors without a pointer are
   * left out; they stay readable through `errors`.
   */
  public fields(): Record<string, string[]> {
    const fields: Record<string, string[]> = {}

    for (const error of this.errors) {
      const field = ShopperApiError.fieldOf(error.source?.pointer)

      if (field === undefined || error.detail === undefined) {
        continue
      }

      fields[field] = [...(fields[field] ?? []), error.detail]
    }

    return fields
  }

  private static fieldOf(pointer: string | undefined): string | undefined {
    if (pointer === undefined) {
      return undefined
    }

    const field = pointer.replace(/^\/data\/attributes\//, '').replace(/\//g, '.')

    return field === '__proto__' || field === 'constructor' || field === 'prototype' ? undefined : field
  }
}

export async function toApiError(response: Response): Promise<ShopperApiError> {
  let errors: JsonApiErrorDocument['errors'] = []

  try {
    const body = (await response.json()) as Partial<JsonApiErrorDocument>
    errors = body.errors ?? []
  } catch {
    errors = []
  }

  return new ShopperApiError(response.status, errors)
}
