import type { Address, Media } from './api'
import type { Payment, Price } from './billing'
import type { PetSummary } from './pets'

export type QrShape = 'card' | 'round' | 'bone' | 'bracelet' | 'heart' | 'house' | 'cat' | 'paw' | 'fish' | 'shield' | 'capsule'
export type QrLine = 'thin' | 'thick' | 'dashed' | 'none'
export type QrOrnament = 'paw' | 'bone' | 'heart' | 'star' | 'fish' | 'none'
export type QrDots = 'square' | 'round' | 'soft' | 'bars' | 'diamond' | 'leaf' | 'heart' | 'star'
export type QrCorners = 'square' | 'soft' | 'round' | 'leaf'
export type QrPupils = 'square' | 'soft' | 'round' | 'diamond' | 'heart' | 'star'
export type QrCenter = 'none' | 'paw' | 'species' | 'photo' | 'picture' | 'brand'
export type QrBlend = 'down' | 'across' | 'slant' | 'ring' | 'confetti'

/** How one code looks. The code itself never changes with it. */
export interface QrLook {
  shape: QrShape
  line: QrLine
  ornament: QrOrnament
  dots: QrDots
  /** The three large corners: their frames and what is inside. */
  corners: QrCorners
  pupils: QrPupils
  /** Colours of the dots. More than one are spread over the code. */
  ink: string
  ink_2: string | null
  ink_3: string | null
  ink_4: string | null
  blend: QrBlend
  /** Colours of the corners. Without them the corners follow the dots. */
  eye: string | null
  pupil: string | null
  paper: string
  paper_2: string | null
  accent: string
  accent_2: string | null
  lettering: string | null
  center: QrCenter
  center_size: 'small' | 'medium' | 'large'
  center_edge: 'round' | 'soft'
  /** How much of the ground stays behind the code over a picture, of a hundred. */
  veil: number
  caption: string | null
  note: string | null
  /** The picture in the middle, and the one behind everything. */
  picture: Media | null
  backdrop: Media | null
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
