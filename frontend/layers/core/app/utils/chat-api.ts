import type { Conversation, Message, StickerPack } from '#layers/core/shared/types/chat'
import type { Person } from '#layers/core/shared/types/people'

/** Conversations between people, and between people and organizations. */
export const chatApi = {
  stickers: endpoint<StickerPack[]>('public/stickers'),
  all: endpoint<Conversation[]>('chat'),
  open: endpoint<Conversation>('chat'),
  unread: endpoint<{ unread: number }>('chat/unread'),
  one: (id: string) => endpoint<Conversation>(`chat/${segment(id)}`),
  messages: (id: string) => endpoint<Message[]>(`chat/${segment(id)}/messages`),
  send: (id: string) => endpoint<Message>(`chat/${segment(id)}/messages`),
  takeBack: (message: string) => endpoint<null>(`chat/messages/${message}`),
  read: (id: string) => endpoint<null>(`chat/${segment(id)}/read`),
  typing: (id: string) => endpoint<null>(`chat/${segment(id)}/typing`),
  blocks: endpoint<Person[]>('me/blocks'),
  block: endpoint<null>('me/blocks'),
  unblock: (person: string) => endpoint<null>(`me/blocks/${person}`),
}
