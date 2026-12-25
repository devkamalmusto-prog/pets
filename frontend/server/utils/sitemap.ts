export const xmlEscape = (text: string) => text.replace(/[<>&'"]/g, character => `&#${character.charCodeAt(0)};`)

export function xml(body: string) {
  return new Response(`<?xml version="1.0" encoding="UTF-8"?>${body}`, {
    headers: { 'Content-Type': 'application/xml; charset=utf-8', 'Cache-Control': 'public, max-age=3600' },
  })
}
