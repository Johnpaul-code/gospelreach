// Exercises a real Laravel/MySQL instance through Vite's development proxy in CI.
import assert from 'node:assert/strict'
const origin = 'http://127.0.0.1:5173'
async function api(path, options = {}) {
  const response = await fetch(`${origin}/api${path}`, { ...options, headers: { Accept: 'application/json', 'Content-Type': 'application/json', ...options.headers } })
  return { response, data: await response.json() }
}
const registration = await api('/register', { method: 'POST', body: JSON.stringify({name:'Smoke Test', email:'smoke@example.com', password:'password123', password_confirmation:'password123', church_name:'Smoke Church', country:'Nigeria', terms:true}) })
assert.equal(registration.response.status, 201)
assert.deepEqual(registration.data.churches, [])
const me = await api('/me', { headers: { Authorization: `Bearer ${registration.data.token}` } })
assert.equal(me.response.status, 200)
assert.equal(me.data.user.email, 'smoke@example.com')
assert.deepEqual(me.data.churches, [])
const blocked = await api('/churches/1', { headers: { Authorization: `Bearer ${registration.data.token}` } })
assert.equal(blocked.response.status, 403) // unverified users cannot access a private workspace
console.log('Vite proxy → Laravel → MySQL registration and authenticated requests passed')
