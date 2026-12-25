/** Width of the saved picture, sharp enough for a print shop. */
const WIDTH = 1600

const asData = (blob: Blob) => new Promise<string>((resolve, reject) => {
  const reader = Object.assign(new FileReader(), { onload: () => resolve(String(reader.result)), onerror: reject })
  reader.readAsDataURL(blob)
})

/** Uploaded pictures may live on another address, which a page may show but not read. The API hands them over. */
const readable = (address: string) => {
  const file = /[a-z]+\/\d{4}\/\d{2}\/[a-z\d]{32}(?:-s)?\.webp$/.exec(address)?.[0]
  return file ? `/api/${openApi.picture(file)}` : address
}

/** Saves a drawn tag as a picture. Photos are written into the drawing first, so it stands alone. */
export async function saveTag(svg: SVGSVGElement, name: string) {
  const copy = svg.cloneNode(true) as SVGSVGElement
  const [, , width = 1, height = 1] = (copy.getAttribute('viewBox') ?? '').split(' ').map(Number)
  copy.setAttribute('width', String(WIDTH))
  copy.setAttribute('height', String(WIDTH * height / width))
  copy.setAttribute('font-family', 'sans-serif')
  for (const image of copy.querySelectorAll('image')) {
    image.setAttribute('href', await asData(await (await fetch(readable(image.getAttribute('href')!))).blob()))
  }

  const picture = new Image()
  picture.src = `data:image/svg+xml;charset=utf-8,${encodeURIComponent(new XMLSerializer().serializeToString(copy))}`
  await picture.decode()
  const canvas = Object.assign(document.createElement('canvas'), { width: WIDTH, height: Math.round(WIDTH * height / width) })
  canvas.getContext('2d')!.drawImage(picture, 0, 0, canvas.width, canvas.height)
  const link = Object.assign(document.createElement('a'), { href: canvas.toDataURL('image/png'), download: `${name}.png` })
  link.click()
}
