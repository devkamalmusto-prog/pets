import type { GeoPoint } from '#layers/core/shared/types/api'

/** The visitor's own position, asked for only when a button needs it. */
export function useHere() {
  const { say } = useToast()
  const { t } = useI18n()
  const finding = ref(false)

  /** A page that looks for the place by itself stays quiet when it cannot find it. */
  function find(quiet = false): Promise<GeoPoint | null> {
    finding.value = true
    return new Promise((resolve) => {
      const finish = (point: GeoPoint | null) => {
        finding.value = false
        if (!point && !quiet) say(t('errors.no_location'), { bad: true })
        resolve(point)
      }
      if (!navigator.geolocation) return finish(null)
      navigator.geolocation.getCurrentPosition(
        ({ coords }) => finish({ lat: Number(coords.latitude.toFixed(6)), lng: Number(coords.longitude.toFixed(6)) }),
        () => finish(null),
        { enableHighAccuracy: true, timeout: 12_000, maximumAge: 60_000 },
      )
    })
  }

  return { find, finding }
}
