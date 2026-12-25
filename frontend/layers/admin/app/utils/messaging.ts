import type { ChannelKey } from '#layers/admin/shared/types/messaging'

export interface ChannelField {
  name: string
  icon: string
  type?: 'text' | 'number' | 'password' | 'email' | 'url'
  choices?: string[]
  /** Saved on the server and never shown again. */
  secret?: boolean
  /** Needed before the service is turned on, or at any time. */
  needed?: 'on' | 'always'
}

/** What each way of sending needs, in the order it is filled. */
export const CHANNELS: Record<ChannelKey, { icon: string, fields: ChannelField[] }> = {
  mail: {
    icon: 'mail',
    fields: [
      { name: 'host', icon: 'server', needed: 'on' },
      { name: 'port', icon: 'hash', type: 'number', needed: 'on' },
      { name: 'encryption', icon: 'shield-check', choices: ['tls', 'ssl', 'none'], needed: 'always' },
      { name: 'username', icon: 'user' },
      { name: 'password', icon: 'key-round', type: 'password', secret: true },
      { name: 'from_address', icon: 'at-sign', type: 'email', needed: 'on' },
      { name: 'from_name', icon: 'pencil' },
    ],
  },
  sms: {
    icon: 'message-square-more',
    fields: [
      { name: 'url', icon: 'link', type: 'url', needed: 'on' },
      { name: 'method', icon: 'send', choices: ['post', 'get'], needed: 'always' },
      { name: 'format', icon: 'file-text', choices: ['json', 'form'], needed: 'always' },
      { name: 'to_field', icon: 'phone', needed: 'always' },
      { name: 'text_field', icon: 'type', needed: 'always' },
      { name: 'auth_header', icon: 'key-round', type: 'password', secret: true },
      { name: 'extra', icon: 'plus', secret: true },
    ],
  },
  push: {
    icon: 'bell-ring',
    fields: [
      { name: 'sender_id', icon: 'hash' },
      { name: 'vapid_key', icon: 'key-round' },
      { name: 'web_api_key', icon: 'globe' },
      { name: 'web_app_id', icon: 'globe' },
      { name: 'android_api_key', icon: 'smartphone' },
      { name: 'android_app_id', icon: 'smartphone' },
      { name: 'ios_api_key', icon: 'smartphone' },
      { name: 'ios_app_id', icon: 'smartphone' },
      { name: 'ios_bundle_id', icon: 'package' },
    ],
  },
}

/** The parts of the platform that send notifications, with their icons. */
export const NOTICE_SOURCES: Record<string, string> = {
  pets: 'paw-print', health: 'stethoscope', emergency: 'siren', occasions: 'party-popper', community: 'users',
  directory: 'hospital', lineage: 'git-fork', billing: 'credit-card', tags: 'qr-code',
}

/** Reads what Firebase gives to download: the server's key, or the settings of the Android app. */
export function readFirebaseFile(text: string): Record<string, string> | null {
  try {
    const file = JSON.parse(text)
    if (file.private_key && file.client_email) return { service_account: text }
    const app = file.client?.[0]
    return app ? { sender_id: file.project_info.project_number, android_app_id: app.client_info.mobilesdk_app_id, android_api_key: app.api_key[0].current_key } : null
  }
  catch {
    return null
  }
}
