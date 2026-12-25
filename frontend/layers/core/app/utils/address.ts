import type { Address, GeoPoint } from '#layers/core/shared/types/api'

/** An address from the API as the form fields that edit it. */
export const addressFields = (address?: Address | null) => ({
  governorate_id: address?.governorate?.id ?? null as string | null,
  city_id: address?.city?.id ?? null as string | null,
  district: address?.district ?? '',
  address: address?.address ?? '',
  location: address?.location ?? null as GeoPoint | null,
})
