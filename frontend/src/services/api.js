const base = (import.meta.env.VITE_API_BASE_URL || '/api').replace(/\/$/, '')

export async function request(path, { token, body, method = 'GET' } = {}) {
  let response
  const multipart = body instanceof FormData
  try {
    response = await fetch(`${base}${path}`, {
      method,
      headers: { Accept: 'application/json', ...(body && !multipart ? { 'Content-Type': 'application/json' } : {}), ...(token ? { Authorization: `Bearer ${token}` } : {}) },
      ...(body ? { body: multipart ? body : JSON.stringify(body) } : {}),
    })
  } catch {
    throw new Error('Cannot reach the service. Please check your connection and try again.')
  }
  if (!response.ok) {
    const data = response.status === 422 ? await response.json().catch(() => ({})) : {}
    const message = response.status === 422
      ? (Object.values(data.errors || {}).flat().join(' ') || data.message || 'Please check your information and try again.')
      : response.status === 429 ? 'Too many attempts. Please wait and try again.' : 'The service is temporarily unavailable. Please try again later.'
    const error = new Error(message)
    error.status = response.status
    error.errors = data.errors || {}
    throw error
  }
  return response.status === 204 ? null : response.json()
}
