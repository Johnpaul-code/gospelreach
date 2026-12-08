const base = (import.meta.env.VITE_API_BASE_URL || '/api').replace(/\/$/, '')

export async function request(path, { token, body, method = 'GET' } = {}) {
  const response = await fetch(`${base}${path}`, {
    method,
    headers: { Accept: 'application/json', ...(body ? { 'Content-Type': 'application/json' } : {}), ...(token ? { Authorization: `Bearer ${token}` } : {}) },
    ...(body ? { body: JSON.stringify(body) } : {}),
  })
  if (!response.ok) {
    const data = await response.json().catch(() => ({}))
    throw new Error(Object.values(data.errors || {}).flat().join(' ') || data.message || 'Request failed. Please try again.')
  }
  return response.status === 204 ? null : response.json()
}
