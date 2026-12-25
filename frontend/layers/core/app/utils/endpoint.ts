import type { Endpoint } from '#layers/core/shared/types/api'

/** Binds an API address to the type it returns, so screens never spell either of them. */
export const endpoint = <T>(path: string): Endpoint<T> => ({ path })

/** Names in addresses may be Arabic. */
export const segment = (value: string) => encodeURIComponent(value)
