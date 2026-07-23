import { ref } from 'vue'
import { coordsToRegion } from '../data/regions'

export type GeoStatus =
  | 'idle'
  | 'unsupported'
  | 'prompting'
  | 'resolved'
  | 'denied'
  | 'error'

/**
 * Privacy-friendly geolocation: asks the browser for a position, then reduces
 * it to a coarse province slug entirely on the device. The raw coordinates are
 * used only for that local calculation and are never transmitted or stored —
 * only the resulting region slug is exposed to the caller.
 */
export function useGeolocation() {
  const supported =
    typeof navigator !== 'undefined' && 'geolocation' in navigator
  const status = ref<GeoStatus>(supported ? 'idle' : 'unsupported')
  const region = ref<string | null>(null)

  function detect(): Promise<string | null> {
    if (!supported) {
      status.value = 'unsupported'
      return Promise.resolve(null)
    }

    status.value = 'prompting'
    return new Promise((resolve) => {
      navigator.geolocation.getCurrentPosition(
        (position) => {
          // Coarsen immediately; drop the precise coordinates.
          const slug = coordsToRegion(
            position.coords.latitude,
            position.coords.longitude,
          )
          region.value = slug
          status.value = 'resolved'
          resolve(slug)
        },
        (err) => {
          status.value =
            err.code === err.PERMISSION_DENIED ? 'denied' : 'error'
          resolve(null)
        },
        { enableHighAccuracy: false, timeout: 10000, maximumAge: 600000 },
      )
    })
  }

  return { supported, status, region, detect }
}
