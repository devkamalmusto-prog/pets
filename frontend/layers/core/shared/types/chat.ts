import type { Media, Named } from './api'
import type { Person } from './people'

export interface Sticker extends Named { picture: Media | null }
export interface StickerPack extends Named { icon: string, stickers: Sticker[] }

/** A page of the platform sent as a card inside a message. */
export interface MessageLink { to: string, title: string }

export interface Message {
  id: string
  /** Made by the sender's device, so a message sent twice is kept once. */
  key: string
  sender: Person
  for_place: boolean
  body: string | null
  sticker: Sticker | null
  photos: Media[]
  link: MessageLink | null
  reply_to: { id: string, name: string, text: string | null } | null
  removed: boolean
  created_at: string
}

export interface Conversation extends Named {
  picture: Media | null
  icon: string
  to: string
  person_id: string | null
  /** Set when the reader answers in the name of an organization. */
  as_place: Named | null
  last: Message | null
  last_at: string | null
  unread: number
  muted: boolean
  seen_at: string | null
}

/** What the live connection brings, by the name of the event. */
export interface LiveEvents {
  message: { conversation_id: string, message: Message }
  message_removed: { conversation_id: string, id: string }
  read: { conversation_id: string, person_id: string, for_place: boolean, at: string }
  typing: { conversation_id: string, person_id: string, name: string }
  notice: { text: string, link: string, icon: string }
}
