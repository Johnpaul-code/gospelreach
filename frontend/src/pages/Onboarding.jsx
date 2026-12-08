import { useRef, useState } from 'react'
import { Link, Navigate, useNavigate } from 'react-router-dom'
import { ArrowLeft, ArrowRight, Check, Church, Globe2, LoaderCircle, Sparkles, UploadCloud } from 'lucide-react'
import { Brand } from './Marketing'
import { CountryCombobox } from '../components/CountryCombobox'
import { inputClass, Notice } from '../components/AuthLayout'
import { request } from '../services/api'

const button = 'inline-flex items-center justify-center gap-2 rounded-xl bg-[#4F46E5] px-5 py-3 text-sm font-semibold text-white hover:bg-indigo-700 disabled:opacity-60'
const label = 'block text-sm font-semibold text-slate-700'

export function Onboarding({ session, setSession, preview: requestedPreview = false }) {
  const preview = __GOSPEL_REVIEW_DEV__ && requestedPreview
  const church = session.churches[0]
  const navigate = useNavigate()
  const [step, setStep] = useState(preview ? 1 : 0)
  const [form, setForm] = useState({ name: church?.name || '', country: church?.country || '', description: church?.description || '', location: church?.location || '', website: church?.website || '' })
  const [logo, setLogo] = useState(null)
  const [errors, setErrors] = useState({})
  const [error, setError] = useState('')
  const [busy, setBusy] = useState(false)
  const submitting = useRef(false)
  if (!session.user.email_verified_at || !church || church.onboarding_completed_at) return <Navigate to="/dashboard" replace />
  const canEdit = ['owner', 'admin'].includes(church.pivot?.role)
  function update(key, value) { setForm(current => ({ ...current, [key]: value })); setErrors(current => ({ ...current, [key]: '' })) }
  function next() {
    const nextErrors = {}
    if (!form.name.trim()) nextErrors.name = 'Enter your church or ministry name.'
    if (!form.country.trim()) nextErrors.country = 'Select your country.'
    if (form.website && !/^https?:\/\//i.test(form.website)) nextErrors.website = 'Enter a full URL beginning with http:// or https://.'
    if (logo && (!['image/jpeg', 'image/png', 'image/webp'].includes(logo.type) || logo.size > 2 * 1024 * 1024)) nextErrors.logo = 'Choose a JPG, PNG or WebP image under 2 MB.'
    setErrors(nextErrors)
    if (!Object.keys(nextErrors).length) setStep(2)
  }
  async function complete() {
    if (preview || submitting.current) return
    submitting.current = true; setBusy(true); setError('')
    const body = new FormData()
    Object.entries(form).forEach(([key, value]) => body.append(key, value.trim()))
    if (logo) body.append('logo', logo)
    try {
      const saved = await request(`/churches/${church.id}/onboarding`, { method: 'POST', token: session.token, body })
      setSession(current => ({ ...current, onboardingNotice: 'Church profile saved. Your workspace is ready.', churches: current.churches.map(item => item.id === saved.id ? { ...item, ...saved } : item) }))
      navigate('/dashboard', { replace: true, state: { notice: 'Church profile saved. Your workspace is ready.' } })
    } catch (err) {
      if (err.status === 422) { setErrors(Object.fromEntries(Object.entries(err.errors).map(([key, value]) => [key, value[0]]))); setStep(1); setError('Please review the highlighted fields.') }
      else setError(err.message)
    } finally { submitting.current = false; setBusy(false) }
  }
  return <div className="min-h-screen bg-[#F8FAFC] text-[#101828]">
    <header className="border-b border-slate-200 bg-white"><div className="mx-auto flex max-w-6xl items-center justify-between gap-2 px-5 py-5"><Brand />{preview ? <a href="/preview-dashboard" className="text-right text-xs font-semibold text-indigo-700 sm:text-sm">Back to dashboard preview</a> : <Link to="/dashboard" className="text-sm font-semibold text-slate-500 hover:text-indigo-600">Back to workspace</Link>}</div></header>
    <main className="mx-auto max-w-5xl px-5 py-10 sm:py-16">
      {preview && <p role="status" className="mb-7 rounded-xl border border-indigo-200 bg-indigo-50 p-4 text-sm font-medium text-indigo-800">Read-only onboarding preview · Fictional sample data · Nothing is saved.</p>}
      <div className="mb-9 flex items-center gap-3 text-xs font-semibold text-slate-400" aria-label={`Onboarding step ${step + 1} of 3`}>
        {['Welcome', 'Church information', 'Review'].map((title, index) => <div key={title} className="flex items-center gap-2"><span className={`grid h-7 w-7 place-items-center rounded-full ${index <= step ? 'bg-indigo-600 text-white' : 'bg-slate-200 text-slate-500'}`}>{index < step ? <Check size={14} /> : index + 1}</span><span className={`hidden sm:inline ${index === step ? 'text-indigo-700' : ''}`}>{title}</span>{index < 2 && <span className="mx-1 h-px w-7 bg-slate-200 sm:mx-3 sm:w-12" />}</div>)}
      </div>
      {!canEdit ? <div className="rounded-2xl border border-slate-200 bg-white p-8"><h1 className="text-2xl font-semibold">Your workspace needs setup</h1><p className="mt-3 text-slate-600">Ask a church owner or administrator to complete onboarding.</p></div> : <div className="grid gap-6 lg:grid-cols-[1fr_300px]">
        <section className="min-w-0 rounded-2xl border border-slate-200 bg-white p-6 shadow-sm sm:p-9">
          {step === 0 && <><div className="grid h-12 w-12 place-items-center rounded-2xl bg-indigo-50 text-indigo-600"><Sparkles size={23} /></div><p className="mt-8 text-xs font-bold uppercase tracking-[.15em] text-indigo-600">Let’s get started</p><h1 className="mt-3 text-3xl font-semibold tracking-tight">Welcome to GospelReach, {session.user.name}.</h1><p className="mt-4 max-w-lg text-sm leading-7 text-slate-500">Your church has a story worth sharing. Let’s start by setting up the basics of your workspace.</p><div className="mt-8 rounded-xl bg-[#F8FAFC] p-5"><p className="text-sm font-semibold">Here’s what we’ll do</p><p className="mt-2 text-sm leading-6 text-slate-500">Add your church information, review the details, and make your workspace yours.</p></div><button className={`${button} mt-8`} onClick={() => setStep(1)}>Set up your church <ArrowRight size={16} /></button></>}
          {step === 1 && <><p className="text-xs font-bold uppercase tracking-[.15em] text-indigo-600">Your church profile</p><h1 className="mt-3 text-3xl font-semibold tracking-tight">Tell us about your church</h1><p className="mt-3 text-sm leading-6 text-slate-500">These details help make your workspace feel like home. Only name and country are required.</p>
            {error && <div className="mt-5"><Notice error={error} /></div>}
            <form className="mt-7" onSubmit={e => { e.preventDefault(); if (!preview) { setError(''); next() } }} noValidate>
              <fieldset disabled={preview} className="min-w-0 w-full space-y-5">
              <div><label className={label} htmlFor="church-name">Church name</label><input id="church-name" className={inputClass} value={form.name} maxLength={255} onChange={e => update('name', e.target.value)} aria-invalid={!!errors.name} aria-describedby={errors.name ? 'onboard-name-error' : undefined} />{errors.name && <p id="onboard-name-error" className="mt-1 text-xs text-red-700">{errors.name}</p>}</div>
              <div><label className={label} htmlFor="auth-country">Country</label><CountryCombobox value={form.country} onChange={v => update('country', v)} error={errors.country} />{errors.country && <p id="error-country" className="mt-1 text-xs text-red-700">{errors.country}</p>}</div>
              <div><label className={label} htmlFor="church-location">Location <span className="font-normal text-slate-400">(optional)</span></label><input id="church-location" className={inputClass} placeholder="City or region" value={form.location} maxLength={255} onChange={e => update('location', e.target.value)} aria-invalid={!!errors.location} />{errors.location && <p className="mt-1 text-xs text-red-700">{errors.location}</p>}</div>
              <div><label className={label} htmlFor="church-description">About your church <span className="font-normal text-slate-400">(optional)</span></label><textarea id="church-description" className={`${inputClass} min-h-24 resize-y`} maxLength={2000} placeholder="A short introduction to your ministry" value={form.description} onChange={e => update('description', e.target.value)} aria-invalid={!!errors.description} />{errors.description && <p className="mt-1 text-xs text-red-700">{errors.description}</p>}</div>
              <div><label className={label} htmlFor="church-website">Website <span className="font-normal text-slate-400">(optional)</span></label><input id="church-website" type="url" className={inputClass} placeholder="https://yourchurch.org" value={form.website} maxLength={255} onChange={e => update('website', e.target.value)} aria-invalid={!!errors.website} />{errors.website && <p className="mt-1 text-xs text-red-700">{errors.website}</p>}</div>
              <div><label className={label} htmlFor="church-logo">Church logo <span className="font-normal text-slate-400">(optional)</span></label><div className="mt-2 flex items-center gap-3 rounded-xl border border-dashed border-slate-300 p-4"><UploadCloud size={20} className="shrink-0 text-indigo-500" /><input id="church-logo" type="file" accept="image/png,image/jpeg,image/webp" className="w-full min-w-0 text-xs text-slate-600 file:mr-3 file:rounded-lg file:border-0 file:bg-indigo-50 file:px-3 file:py-2 file:font-semibold file:text-indigo-700" onChange={e => { setLogo(e.target.files[0] || null); setErrors(current => ({ ...current, logo: '' })) }} aria-invalid={!!errors.logo} /></div><p className="mt-1 text-xs text-slate-400">JPG, PNG or WebP, up to 2 MB.</p>{errors.logo && <p className="mt-1 text-xs text-red-700">{errors.logo}</p>}</div>
              <div className="flex items-center justify-between border-t border-slate-100 pt-5"><button type="button" onClick={() => setStep(0)} className="inline-flex items-center gap-2 text-sm font-semibold text-slate-500"><ArrowLeft size={16} /> Back</button><button className={button}>Review details <ArrowRight size={16} /></button></div>
              </fieldset>
            </form></>}
          {step === 2 && <><div className="grid h-12 w-12 place-items-center rounded-2xl bg-indigo-50 text-indigo-600"><Check size={23} /></div><h1 className="mt-7 text-3xl font-semibold tracking-tight">Ready to make it yours?</h1><p className="mt-3 text-sm leading-6 text-slate-500">Review your church details. We’ll save them to your workspace when you finish.</p><dl className="mt-7 space-y-4 rounded-xl bg-[#F8FAFC] p-5 text-sm"><div><dt className="text-slate-500">Church</dt><dd className="mt-1 font-semibold">{form.name}</dd></div><div><dt className="text-slate-500">Country</dt><dd className="mt-1 font-semibold">{form.country}</dd></div><div><dt className="text-slate-500">Location</dt><dd className="mt-1 font-semibold">{form.location || 'Not provided'}</dd></div><div><dt className="text-slate-500">Website</dt><dd className="mt-1 break-all font-semibold">{form.website || 'Not provided'}</dd></div><div><dt className="text-slate-500">Logo</dt><dd className="mt-1 font-semibold">{logo?.name || 'Not provided'}</dd></div></dl>{error && <div className="mt-5"><Notice error={error} /></div>}<div className="mt-7 flex items-center justify-between"><button disabled={busy} onClick={() => setStep(1)} className="inline-flex items-center gap-2 text-sm font-semibold text-slate-500"><ArrowLeft size={16} /> Edit details</button><button className={button} disabled={busy} onClick={complete}>{busy ? <><LoaderCircle size={16} className="animate-spin" /> Saving…</> : <>Finish setup <ArrowRight size={16} /></>}</button></div></>}
        </section>
        <aside className="rounded-2xl border border-indigo-100 bg-[#EEF2FF] p-6"><div className="grid h-10 w-10 place-items-center rounded-xl bg-white text-indigo-600"><Church size={20} /></div><h2 className="mt-5 font-semibold">A space for your ministry</h2><p className="mt-3 text-sm leading-6 text-slate-600">Your profile belongs to {church.name}. Only authorized workspace owners and admins can complete setup.</p><div className="mt-6 border-t border-indigo-200 pt-5 text-xs leading-5 text-slate-500"><Globe2 size={16} className="mb-2 text-indigo-500" />Page connections, team invitations and community preferences are planned for a later stage.</div></aside>
      </div>}
    </main>
  </div>
}
