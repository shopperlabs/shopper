import type { HttpClient } from '../client.js'
import type { FetchInit, RequestParams } from '../http.js'
import { flatten, type Flattened } from '../json-api.js'

/** A paginated list result: flattened entities plus JSON:API meta and links. */
export interface Paginated<T> {
  data: T[]
  meta?: Record<string, unknown>
  links?: Record<string, unknown>
}

/**
 * Read-only resource shared by the catalog and geo endpoints: a list and a
 * retrieve by public identifier (slug for catalog, code for geo).
 */
export class CollectionResource<T> {
  public constructor(
    protected readonly client: HttpClient,
    protected readonly path: string,
  ) {}

  public async list(params?: RequestParams, init?: FetchInit): Promise<Paginated<Flattened<T>>> {
    const document = await this.client.request(this.path, params, init)

    return { data: (flatten<T>(document) ?? []) as Flattened<T>[], meta: document.meta, links: document.links }
  }

  /** Retrieve a single entity by its public identifier (slug for catalog, code for geo). */
  public async retrieve(identifier: string, params?: RequestParams, init?: FetchInit): Promise<Flattened<T>> {
    return flatten<T>(await this.client.request(`${this.path}/${identifier}`, params, init)) as Flattened<T>
  }
}
