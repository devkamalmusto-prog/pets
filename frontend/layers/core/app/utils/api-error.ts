import type { Envelope, Meta } from '#layers/core/shared/types/api'

/** Every failed request ends here, whatever went wrong. */
export class ApiError extends Error {
  readonly code: string
  readonly errors: Record<string, string[]>
  readonly meta: Meta

  constructor(readonly status: number, body?: Partial<Envelope<unknown>> | null) {
    super(body?.message ?? '')
    this.name = 'ApiError'
    this.errors = body?.errors ?? {}
    this.meta = body?.meta ?? {}
    this.code = this.meta.code ?? (status === 0 ? 'offline' : `http_${status}`)
  }

  /** The first message for a field, or for anything inside it. */
  of(field: string): string | undefined {
    const key = Object.keys(this.errors).find(name => name === field || name.startsWith(`${field}.`))
    return key && this.errors[key]?.[0]
  }
}
