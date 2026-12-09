import { useEffect, useState } from 'react'
import { Link, useLocation, useNavigate } from 'react-router-dom'
import { request } from '../services/api'
import countries from 'country-list/data.json'

const button = 'inline-flex items-center rounded-lg bg-indigo-600 px-4 py-2.5 text-sm font-semibold text-white disabled:opacity-50'
const secondary = 'inline-flex items-center rounded-lg border border-slate-300 px-4 py-2.5 text-sm font-semibold text-slate-700 disabled:opacity-50'
const input = 'mt-1 w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm'
const fields = [['name', 'Community name', true], ['platform', 'Platform', true], ['public_url', 'Public community URL', true], ['country', 'Country'], ['location', 'Location'], ['language', 'Language'], ['description', 'Description'], ['sharing_requirements', 'Sharing requirements'], ['content_restrictions', 'Content restrictions']]
const initial = Object.fromEntries(fields.map(([key]) => [key, '']))
const safeURL = value => { try { const url = new URL(value); return url.protocol === 'https:' ? url.href : null } catch { return null } }

function CommunityCard({ entry, onSave, busy }) {
  return <article className="rounded-xl border border-slate-200 bg-white p-5">
    <div className="flex gap-4"><div aria-hidden="true" className="grid h-14 w-14 shrink-0 place-items-center rounded-lg bg-indigo-50 text-xl text-indigo-600">◎</div><div className="min-w-0"><Link className="font-semibold text-indigo-700 hover:underline break-words" to={`/dashboard/communities/${entry.id}`}>{entry.name}</Link><p className="mt-1 text-sm text-slate-500">{entry.category} · {entry.location || entry.country || 'Location not provided'}</p><p className="mt-2 text-xs font-semibold text-slate-600">{entry.verification_status === 'verified' ? 'Verified' : 'Unverified'}</p></div></div>
    <p className="mt-4 whitespace-pre-wrap break-words text-sm text-slate-600">{entry.description || 'Description not provided.'}</p>
    <p className="mt-3 whitespace-pre-wrap break-words text-sm text-slate-600">Sharing requirements: {entry.sharing_requirements || 'Not provided.'}</p>
    {safeURL(entry.public_url) && <a className="mt-3 inline-block break-all text-sm text-indigo-700 underline" href={safeURL(entry.public_url)} target="_blank" rel="noopener noreferrer">Open public community link</a>}
    <div className="mt-4 flex flex-wrap gap-3"><Link className={secondary} to={`/dashboard/communities/${entry.id}`}>View community</Link><Link className={secondary} to={`/dashboard/campaigns/add-community/${entry.id}`}>Add to Campaign</Link><button type="button" className={secondary} disabled={busy} onClick={() => onSave(entry)}>{Number(entry.is_saved) ? 'Remove saved' : 'Save'}</button></div>
  </article>
}

export function CommunityPage({ session }) {
  const church = session.churches[0]
  const location = useLocation(), navigate = useNavigate()
  const path = location.pathname.split('/').filter(Boolean)
  const section = path[2] || ''
  const id = section && !['saved', 'submit'].includes(section) ? section : null
  const params = new URLSearchParams(location.search)
  const [criteria, setCriteria] = useState(() => Object.fromEntries(params))
  const [categories, setCategories] = useState([]), [items, setItems] = useState(null), [detail, setDetail] = useState(null)
  const [categoryError, setCategoryError] = useState(''), [categoryRetry, setCategoryRetry] = useState(0)
  const [form, setForm] = useState({ ...initial, category_id: '' }), [error, setError] = useState(''), [notice, setNotice] = useState(''), [busy, setBusy] = useState(false), [reload, setReload] = useState(0)
  const root = `/churches/${church?.id}`
  useEffect(() => { let live = true; queueMicrotask(() => { if (live) setCriteria(Object.fromEntries(new URLSearchParams(location.search))) }); return () => { live = false } }, [location.search])
  useEffect(() => {
    if (!church?.id) return
    let live = true
    request(`${root}/community-categories`, { token: session.token }).then(data => { if (live) { setCategories(data); setCategoryError('') } }).catch(err => { if (live) setCategoryError(err.message) })
    return () => { live = false }
  }, [root, church?.id, session.token, categoryRetry])
  useEffect(() => {
    if (!church?.id || section === 'submit') return
    let live = true
    queueMicrotask(() => { if (live) { setError(''); setItems(null); setDetail(null) } })
    const query = new URLSearchParams(location.search)
    if (section === 'saved') query.set('saved', '1')
    const url = id ? `${root}/communities/${encodeURIComponent(id)}` : `${root}/communities?${query}`
    request(url, { token: session.token }).then(data => { if (live) { if (id) setDetail(data); else setItems(data) } }).catch(err => { if (live) setError(err.status === 404 ? 'This community is unavailable.' : err.message) })
    return () => { live = false }
  }, [root, church?.id, session.token, section, id, location.search, reload])
  if (!church) return <p>No church workspace found.</p>
  function apply(event) {
    event.preventDefault()
    const query = new URLSearchParams()
    for (const [key, value] of Object.entries(criteria)) if (key !== 'page' && value.trim()) query.set(key, value.trim())
    navigate(`${location.pathname}?${query}`)
  }
  async function toggle(entry) {
    setBusy(true); setError(''); setNotice('')
    try { await request(`${root}/saved-communities/${entry.id}`, { method: Number(entry.is_saved) ? 'DELETE' : 'PUT', token: session.token }); setNotice(Number(entry.is_saved) ? 'Removed from saved communities.' : 'Community saved.'); setReload(x => x + 1) }
    catch (err) { setError(err.status === 404 ? 'This community is unavailable.' : err.message) } finally { setBusy(false) }
  }
  async function submit(event) {
    event.preventDefault(); setBusy(true); setError(''); setNotice('')
    try { const body = Object.fromEntries(Object.entries(form).filter(([, value]) => value !== '')); const result = await request(`${root}/community-submissions`, { method: 'POST', body, token: session.token }); setForm({ ...initial, category_id: '' }); setNotice(result.message) }
    catch (err) { setError(err.message) } finally { setBusy(false) }
  }
  const set = key => event => setCriteria({ ...criteria, [key]: event.target.value })
  const pageLink = page => { const q = new URLSearchParams(location.search); q.set('page', String(page)); return `${location.pathname}?${q}` }
  return <div>
    <datalist id="community-countries">{countries.map(country => <option key={country.code} value={country.name} />)}</datalist>
    <p className="text-xs font-bold uppercase tracking-widest text-indigo-600">Your workspace</p><h1 className="mt-2 text-3xl font-semibold">{section === 'submit' ? 'Submit a community' : id ? 'Community details' : section === 'saved' ? 'Saved communities' : 'Discover Communities'}</h1>
    {!section && <p className="mt-2 text-sm text-slate-600">Find relevant communities where your ministry's message can reach new audiences.</p>}
    <nav aria-label="Community navigation" className="mt-5 flex flex-wrap gap-2"><Link className={secondary} to="/dashboard/communities">Directory</Link><Link className={secondary} to="/dashboard/communities/saved">Saved communities</Link><Link className={secondary} to="/dashboard/communities/submit">Submit community</Link></nav>
    {categoryError && <div role="alert" className="mt-5 rounded-lg bg-red-50 p-4 text-sm text-red-800">Could not load community categories: {categoryError} <button className="underline" onClick={() => { setCategoryError(''); setCategoryRetry(x => x + 1) }} type="button">Retry categories</button></div>}
    {notice && <p role="status" className="mt-5 rounded-lg bg-indigo-50 p-4 text-sm text-indigo-800">{notice}</p>}{error && <div role="alert" className="mt-5 rounded-lg bg-red-50 p-4 text-sm text-red-800">{error} <button className="underline" onClick={() => setReload(x => x + 1)} type="button">Retry</button></div>}
    {section === 'submit' ? <form className="mt-6 max-w-2xl space-y-4 rounded-xl border border-slate-200 bg-white p-5" onSubmit={submit}>
      <p className="text-sm text-slate-600">Submissions are pending review and are not automatically published or verified. Do not submit private member information.</p>
      <label className="block text-sm font-semibold">Category <select required className={input} value={form.category_id} onChange={e => setForm({ ...form, category_id: e.target.value })}><option value="">Select category</option>{categories.map(cat => <option key={cat.id} value={cat.id}>{cat.name}</option>)}</select></label>
      {fields.map(([key, label, required]) => <label key={key} className="block text-sm font-semibold">{label}{['description', 'sharing_requirements', 'content_restrictions'].includes(key) ? <textarea className={input} maxLength={5000} value={form[key]} onChange={e => setForm({ ...form, [key]: e.target.value })} /> : <input className={input} list={key === 'country' ? 'community-countries' : undefined} required={required} type={key === 'public_url' ? 'url' : 'text'} maxLength={key === 'public_url' ? 2048 : ['platform', 'country', 'language'].includes(key) ? 100 : 255} value={form[key]} onChange={e => setForm({ ...form, [key]: e.target.value })} />}</label>)}
      <button disabled={busy} className={button}>Submit for review</button>
    </form> : id ? detail ? <div className="mt-6 space-y-4"><CommunityCard entry={detail} onSave={toggle} busy={busy} /><div className="rounded-xl bg-white p-5 text-sm text-slate-700 space-y-2"><p>Platform: {detail.platform}</p><p>Country: {detail.country || 'Not provided'}</p><p>Language: {detail.language || 'Not provided'}</p><p className="whitespace-pre-wrap break-words">Content restrictions: {detail.content_restrictions || 'Not provided'}</p><p>Last reviewed: {detail.last_reviewed_at || 'Not provided'}</p></div></div> : !error && <p role="status" className="mt-6">Loading community…</p> : <>
      <form onSubmit={apply} className="mt-6 grid gap-3 rounded-xl border border-slate-200 bg-white p-5 sm:grid-cols-2 lg:grid-cols-3">
        <label className="text-sm font-semibold">Search<input className={input} placeholder="Search churches, Christian groups and communities..." value={criteria.q || ''} onChange={set('q')} maxLength={100} /></label>
        <label className="text-sm font-semibold">Category<select className={input} value={criteria.category_id || ''} onChange={set('category_id')}><option value="">All categories</option>{categories.map(cat => <option key={cat.id} value={cat.id}>{cat.name}</option>)}</select></label>
        {['country', 'location', 'language', 'platform'].map(key => <label className="text-sm font-semibold capitalize" key={key}>{key}<input className={input} list={key === 'country' ? 'community-countries' : undefined} value={criteria[key] || ''} onChange={set(key)} maxLength={key === 'location' ? 255 : 100} /></label>)}
        <label className="text-sm font-semibold">Verification status<select className={input} value={criteria.verification_status || ''} onChange={set('verification_status')}><option value="">All</option><option value="unverified">Unverified</option><option value="verified">Verified</option></select></label>
        <div className="flex items-end gap-2"><button className={button}>Search and filter</button><Link className={secondary} to={location.pathname}>Clear</Link></div>
      </form>
      {!items ? !error && <p role="status" className="mt-6">Loading communities…</p> : items.data.length === 0 ? <p className="mt-6 rounded-xl border border-slate-200 bg-white p-5">{location.search ? 'No communities match your search or filters.' : section === 'saved' ? 'No saved communities yet.' : 'No communities are available yet.'}</p> : <div className="mt-6 grid gap-4 md:grid-cols-2">{items.data.map(entry => <CommunityCard key={entry.id} entry={entry} onSave={toggle} busy={busy} />)}</div>}
      {items && <div className="mt-5 flex items-center gap-4 text-sm">{items.current_page > 1 && <Link className={secondary} to={pageLink(items.current_page - 1)}>Previous</Link>}<span>Page {items.current_page} of {items.last_page}</span>{items.current_page < items.last_page && <Link className={secondary} to={pageLink(items.current_page + 1)}>Next</Link>}</div>}
    </>}
  </div>
}
