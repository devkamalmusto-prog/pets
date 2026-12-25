import type { Address, Media, Named } from './api'

export interface Person extends Named {
  slug: string
  avatar: Media | null
}

export interface PersonProfile extends Person {
  bio: string | null
  governorate: string | null
  followers_count: number
  takes_messages: boolean
  joined_at: string
}

/** Someone to follow or to write to. */
export interface Acquaintance extends Person {
  governorate: string | null
  followers_count: number
  takes_messages: boolean
}

export type Permission = 'pets.manage' | 'community.write' | 'medical.sign' | 'admin.view' | 'users.manage' | 'roles.manage'
  | 'directory.review' | 'reference.manage' | 'content.manage' | 'community.moderate' | 'emergency.monitor' | 'audit.view' | 'billing.manage' | 'messaging.manage' | 'platform.manage'

export interface Account extends Person {
  email: string | null
  phone: string | null
  bio: string | null
  emergency_contact_name: string | null
  emergency_contact_phone: string | null
  address: Address
  role: Named & { key: string }
  permissions: Permission[]
  status: 'active' | 'suspended'
  locale: string
  verified: boolean
  preferences: { mail: boolean, messages: boolean }
  created_at: string
  deleted_at: string | null
}

/** What a sent code tells: the way it went, and the trial code while SMS is only simulated. */
export interface CodeReceipt {
  channel: 'email' | 'sms'
  trial_code: string | null
}

export interface Notice {
  id: string
  text: string
  link: string
  icon: string
  read: boolean
  created_at: string
}

export type FollowTarget = 'user' | 'pet' | 'organization' | 'vet'
export type Following = Partial<Record<FollowTarget, string[]>>

/** What a browser or phone needs to receive push messages. Public by design. */
export interface PushClient {
  project_id: string | null
  sender_id: string | null
  vapid_key: string | null
  web_api_key: string | null
  web_app_id: string | null
}
