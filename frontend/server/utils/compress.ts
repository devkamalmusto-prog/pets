import { createHash } from 'node:crypto'
import { promisify } from 'node:util'
import { brotliCompress, brotliDecompress, constants, gzip } from 'node:zlib'

const WAYS = { br: promisify(brotliCompress), gzip: promisify(gzip) }
const SMALL = 1024
const TEXTS = /^(?:text\/|application\/(?:json|manifest\+json|xml|javascript))/

/** The way of packing the visitor's browser prefers and this server speaks. */
export const packingFor = (accepted = '') => /\bbr\b/.test(accepted) ? 'br' : /\bgzip\b/.test(accepted) ? 'gzip' : null

export const isWorthPacking = (type: string, size: number) => size >= SMALL && TEXTS.test(type)

/** Fast settings: a page is packed in about a millisecond and leaves five to eight times smaller. */
export const pack = (body: Buffer, way: 'br' | 'gzip'): Promise<Buffer> => way === 'br'
  ? WAYS.br(body, { params: { [constants.BROTLI_PARAM_QUALITY]: 4, [constants.BROTLI_PARAM_SIZE_HINT]: body.length } })
  : WAYS.gzip(body, { level: 5 })

export const unpack = promisify(brotliDecompress)

export const hashOf = (body: Buffer) => createHash('sha1').update(body).digest('base64url').slice(0, 16)
