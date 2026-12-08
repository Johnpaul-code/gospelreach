import { useState } from 'react'
import { useLocation, useNavigate } from 'react-router-dom'
import { Header } from './Marketing'
import { VerifyNotice } from './AccountPages'
import { Notice } from '../components/AuthLayout'
import { request } from '../services/api'

export function VerificationGate({ session, setSession }) {
  const navigate = useNavigate()
  const location = useLocation()
  const [busy, setBusy] = useState(false)
  const [message, setMessage] = useState('')
  const [error, setError] = useState('')
  async function refresh() {
    setBusy(true); setError(''); setMessage('')
    try {
      const data = await request('/me', { token: session.token })
      if (!data.user.email_verified_at) setMessage('Your email is not verified yet. Please follow the link in your inbox.')
      else setSession({ ...data, token: session.token })
    } catch (err) { setError(err.message) } finally { setBusy(false) }
  }
  async function logout() {
    try { await request('/logout', { method: 'POST', token: session.token }) } catch { /* Clear the local session even when revocation fails. */ }
    sessionStorage.removeItem('gospelreach_session'); setSession(null); navigate('/login')
  }
  return <><Header /><main className="mx-auto max-w-2xl px-5 py-14">
    <div className="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm sm:p-9">
      <p className="text-xs font-bold uppercase tracking-[.15em] text-indigo-600">One more step</p>
      <h1 className="mt-3 text-3xl font-semibold tracking-tight text-[#101828]">Verify your email</h1>
      <p className="mt-3 text-sm leading-6 text-slate-600">Please verify your email before accessing your church workspace.</p>
      {location.state?.notice && <div className="mt-5"><Notice message={location.state.notice} /></div>}
      <VerifyNotice session={session} />
      <div className="mt-5"><Notice message={message} error={error} /></div>
      <div className="mt-6 flex flex-wrap gap-3"><button type="button" onClick={refresh} disabled={busy} className="rounded-lg bg-indigo-600 px-4 py-3 text-sm font-semibold text-white disabled:opacity-60">{busy ? 'Checking…' : 'I’ve verified my email'}</button><button type="button" onClick={logout} className="rounded-lg border border-slate-200 px-4 py-3 text-sm font-semibold text-slate-600">Log out</button></div>
    </div>
  </main></>
}
