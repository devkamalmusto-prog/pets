export interface Contact { name: string, title?: string | null, phone?: string | null, email?: string | null, url: string, area?: string | null }

const clean = (word: string) => word.replace(/[\\;,]/g, sign => `\\${sign}`).replace(/\r?\n/g, ' ')

/** A contact file every phone can add to its address book. */
export function saveContact(one: Contact) {
  const lines = [
    'BEGIN:VCARD', 'VERSION:3.0',
    `N:${clean(one.name)};;;;`, `FN:${clean(one.name)}`,
    one.title && `TITLE:${clean(one.title)}`,
    one.phone && `TEL;TYPE=WORK,VOICE:${one.phone}`,
    one.email && `EMAIL:${one.email}`,
    one.area && `ADR;TYPE=WORK:;;${clean(one.area)};;;;`,
    `URL:${one.url}`, 'END:VCARD',
  ].filter(Boolean).join('\r\n')
  const href = URL.createObjectURL(new Blob([lines], { type: 'text/vcard;charset=utf-8' }))
  Object.assign(document.createElement('a'), { href, download: `${one.name}.vcf` }).click()
  setTimeout(() => URL.revokeObjectURL(href), 1000)
}
