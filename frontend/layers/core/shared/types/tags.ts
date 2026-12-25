import type { Address } from './api'
import type { Payment, Price } from './billing'
import type { PetSummary } from './pets'

export type QrShape = 'card' | 'round' | 'bone' | 'bracelet' | 'heart' | 'house'
export type QrDots = 'square' | 'round' | 'soft' | 'diamond'
export type QrCorners = 'square' | 'soft' | 'round'
export type QrCenter = 'none' | 'paw' | 'species' | 'photo' | 'brand'

/** How one code looks. The code itself never changes with it. */
export interface QrLook {
  shape: QrShape
  dots: QrDots
  corners: QrCorners
  center: QrCenter
  ink: string
  paper: string
  accent: string
  caption: string | null
}

export interface QrDesign { id: string, name: string, look: QrLook, is_main: boolean }

export interface PrintProduct {
  id: string
  name: string
  summary: string | null
  icon: string
  shape: QrShape
  price: Price
}

export type OrderStatus = 'waiting' | 'paid' | 'printing' | 'shipped' | 'delivered' | 'cancelled'

export interface PrintOrder {
  id: string
  status: OrderStatus
  next_status: OrderStatus | null
  pet: PetSummary
  code_url: string
  product: { id: string, name: string, icon: string }
  look: QrLook
  quantity: number
  receiver: string
  phone: string
  address: Address
  notes: string | null
  tracking: string | null
  payment: Payment | null
  created_at: string
}
