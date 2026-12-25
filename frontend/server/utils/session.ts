import { deleteCookie, getCookie, getRequestProtocol, setCookie, type H3Event } from 'h3'

const TOKEN = 'pety_token'
/** Tells the page that a session exists. It holds no secret. */
const FLAG = 'pety_in'
const MONTH = 60 * 60 * 24 * 30

export const readToken = (event: H3Event) => getCookie(event, TOKEN)

export function saveToken(event: H3Event, token: string) {
  const shared = { path: '/', maxAge: MONTH, sameSite: 'lax', secure: getRequestProtocol(event, { xForwardedProto: true }) === 'https' } as const
  setCookie(event, TOKEN, token, { ...shared, httpOnly: true })
  setCookie(event, FLAG, '1', shared)
}

export function dropToken(event: H3Event) {
  deleteCookie(event, TOKEN, { path: '/' })
  deleteCookie(event, FLAG, { path: '/' })
}
