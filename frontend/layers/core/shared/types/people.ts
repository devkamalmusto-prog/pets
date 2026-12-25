import type { Address, Media, Named } from './api'

export interface Person extends Named {
  slug: string
  avatar: Media | null
}

export interface PersonProfile extends Person {
  bio: string | null
  governorate: string | null
  followers_count: number
  joined_at: string
}

export type Permission = 'pets.manage' | 'community.write' | 'medical.sign' | 'admin.view' | 'users.manage' | 'roles.manage'
  | 'directory.review' | 'reference.manage' | 'content.manage' | 'community.moderate' | 'emergency.monitor' | 'audit.view' | 'billing.manage'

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
  created_at: string
  deleted_at: string | null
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
