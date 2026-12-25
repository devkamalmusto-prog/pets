import type { Media } from '#layers/core/shared/types/api'

export type Collection = 'avatar' | 'pet' | 'post' | 'organization' | 'sighting' | 'site' | 'medical' | 'license' | 'receipt' | 'chat' | 'host' | 'design'

const MAX_EDGE = 2200
const SMALL_ENOUGH = 700 * 1024

/** Shrinks a photo in the browser first: less data on a phone line, and camera details never leave the device. */
async function shrink(file: File): Promise<Blob> {
  if (!file.type.startsWith('image/') || file.size < SMALL_ENOUGH) return file
  const picture = await createImageBitmap(file, { imageOrientation: 'from-image' })
  const scale = Math.min(1, MAX_EDGE / Math.max(picture.width, picture.height))
  const canvas = Object.assign(document.createElement('canvas'), { width: Math.round(picture.width * scale), height: Math.round(picture.height * scale) })
  canvas.getContext('2d')!.drawImage(picture, 0, 0, canvas.width, canvas.height)
  picture.close()
  const blob = await new Promise<Blob | null>(resolve => canvas.toBlob(resolve, 'image/jpeg', 0.85))
  return blob && blob.size < file.size ? blob : file
}

export function useUpload(collection: () => Collection) {
  const api = useApi()
  const { me } = useSession()
  const uploading = ref(false)
  const { explain } = useToast()

  async function upload(file: File): Promise<Media | null> {
    uploading.value = true
    try {
      const body = new FormData()
      body.append('collection', collection())
      body.append('file', await shrink(file).catch(() => file), file.name)
      return (await api.send('post', endpoint<Media>(me.value ? 'media' : 'public/media'), body)).data
    }
    catch (error) {
      explain(error)
      return null
    }
    finally {
      uploading.value = false
    }
  }

  return { upload, uploading }
}
