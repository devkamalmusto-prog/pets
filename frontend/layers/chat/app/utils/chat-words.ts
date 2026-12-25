import type { Message } from '#layers/core/shared/types/chat'

/** What a message says in one line: its text, or the name of what it carries. */
export function inOneLine(message: Message, t: (key: string) => string): string {
  if (message.removed) return t('chat.removed')
  if (message.sticker) return t('chat.a_sticker')
  return message.body ?? message.link?.title ?? t('chat.a_photo')
}
