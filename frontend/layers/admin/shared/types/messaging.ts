export type ChannelKey = 'mail' | 'sms' | 'push'

/** Settings of one channel. A secret never comes back: `has_password` only tells that one is saved. */
export type ChannelValues = Record<string, string | number | boolean | null>

export interface Messaging extends Record<ChannelKey, ChannelValues> {
  trial_code: string | null
  devices: Partial<Record<'android' | 'ios' | 'web', number>>
}

export interface NotificationKind {
  key: string
  module: string
  text: string
  push: boolean
  mail: boolean
}

export interface Broadcast {
  id: string
  text: Partial<Record<string, string>>
  link: string
  push: boolean
  mail: boolean
  role: string | null
  governorate: string | null
  author: string
  people_count: number
  pushed_count: number
  finished: boolean
  created_at: string
}
