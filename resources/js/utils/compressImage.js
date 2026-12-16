/**
 * Comprime y redimensiona una imagen en el navegador usando Canvas HTML5
 * cuando supera el límite configurado (por defecto 1.5 MB), sin requerir
 * paquetes externos ni procesamiento pesado en el servidor.
 *
 * @param {File} file
 * @param {Object} [options]
 * @param {number} [options.maxSizeBytes=1572864] - Tamaño máximo objetivo (1.5 MB)
 * @param {number} [options.maxDimension=1600] - Ancho/alto máximo en px
 * @returns {Promise<File>}
 */
export async function compressImage(file, options = {}) {
  const maxSizeBytes = options.maxSizeBytes ?? 1.5 * 1024 * 1024
  const maxDimension = options.maxDimension ?? 1600

  if (!file || !file.type?.startsWith('image/')) {
    return file
  }

  // Si ya pesa menos del límite, no hace falta recomprimirla
  if (file.size <= maxSizeBytes) {
    return file
  }

  const img = await loadImage(file)
  let { width, height } = fitDimensions(img.width, img.height, maxDimension)

  const qualities = [0.85, 0.75, 0.65, 0.5]
  let compressed = null

  for (const quality of qualities) {
    const blob = await renderToBlob(img, width, height, 'image/webp', quality)
    if (blob) {
      compressed = blob
      if (blob.size <= maxSizeBytes) {
        break
      }
    }
  }

  // Si aún supera el límite (foto enorme), reducimos un poco más la resolución
  if (compressed && compressed.size > maxSizeBytes) {
    const smaller = fitDimensions(width, height, 1200)
    const fallbackBlob = await renderToBlob(img, smaller.width, smaller.height, 'image/webp', 0.6)
    if (fallbackBlob && fallbackBlob.size < compressed.size) {
      compressed = fallbackBlob
    }
  }

  if (!compressed || compressed.size >= file.size) {
    return file
  }

  const baseName = file.name.replace(/\.[^/.]+$/, '') || 'image'
  const ext = compressed.type === 'image/jpeg' ? 'jpg' : 'webp'
  return new File([compressed], `${baseName}.${ext}`, {
    type: compressed.type,
    lastModified: Date.now(),
  })
}

function fitDimensions(width, height, maxDimension) {
  if (width <= maxDimension && height <= maxDimension) {
    return { width, height }
  }
  const ratio = Math.min(maxDimension / width, maxDimension / height)
  return {
    width: Math.round(width * ratio),
    height: Math.round(height * ratio),
  }
}

function loadImage(file) {
  return new Promise((resolve, reject) => {
    const url = URL.createObjectURL(file)
    const img = new Image()
    img.onload = () => {
      URL.revokeObjectURL(url)
      resolve(img)
    }
    img.onerror = (err) => {
      URL.revokeObjectURL(url)
      reject(err)
    }
    img.src = url
  })
}

function renderToBlob(img, width, height, mimeType, quality) {
  return new Promise((resolve) => {
    const canvas = document.createElement('canvas')
    canvas.width = width
    canvas.height = height
    const ctx = canvas.getContext('2d')
    ctx.drawImage(img, 0, 0, width, height)
    canvas.toBlob(
      (blob) => {
        if (blob) {
          resolve(blob)
        } else {
          // Respaldo a JPEG si el navegador no soporta codificar WebP
          canvas.toBlob(resolve, 'image/jpeg', quality)
        }
      },
      mimeType,
      quality
    )
  })
}
