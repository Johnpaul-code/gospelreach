import { useEffect, useState } from 'react'
import { Link, useLocation, useNavigate } from 'react-router-dom'
import { request } from '../services/api'
import { CampaignDestinations } from './CampaignDestinations'

const input = 'mt-2 w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm'
const primary = 'inline-flex rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white disabled:opacity-50'
const secondary = 'inline-flex rounded-lg border border-slate-300 px-4 py-2 text-sm font-semibold text-slate-700 disabled:opacity-50'

export function CampaignPage({ session }) {
  const church = session.churches[0], location = useLocation(), navigate = useNavigate()
  const path = location.pathname.split('/').filter(Boolean).slice(2)
  const id = path[0] && path[0] !== 'new' ? path[0] : null
  const editing = path[0] === 'new' || path[1] === 'edit'
  const root = `/churches/${church?.id}/campaigns`
  const [items, setItems] = useState(null), [campaign, setCampaign] = useState(null), [content, setContent] = useState(null)
  const [page, setPage] = useState(1), [contentPage, setContentPage] = useState(1), [reload, setReload] = useState(0), [contentReload, setContentReload] = useState(0)
  const [error, setError] = useState(''), [contentError, setContentError] = useState(''), [saveError, setSaveError] = useState(''), [busy, setBusy] = useState(false), [chosen, setChosen] = useState(null)
  const [form, setForm] = useState({ name: '', description: '', content_post_id: '' })
  const canEdit = campaign && (['owner', 'admin'].includes(church?.pivot?.role) || (church?.pivot?.role === 'member' && campaign.created_by === session.user.id)) && campaign.status === 'draft'
  useEffect(() => {
    if (!church?.id) return
    let live = true
    if (id) request(`${root}/${id}`, { token: session.token }).then(data => {
      if (!live) return
      setCampaign(data)
      setChosen(data.content)
      setForm({ name: data.name, description: data.description || '', content_post_id: data.content_post_id ? String(data.content_post_id) : '' })
    }).catch(err => { if (live) setError(err.message) })
    else if (!editing) request(`${root}?page=${page}`, { token: session.token }).then(data => { if (live) setItems(data) }).catch(err => { if (live) setError(err.message) })
    return () => { live = false }
  }, [church?.id, editing, id, page, reload, root, session.token])
  useEffect(() => {
    if (!editing || !church?.id) return
    let live = true
    request(`/churches/${church.id}/content?status=draft&page=${contentPage}`, { token: session.token }).then(data => { if (live) setContent(data) }).catch(err => { if (live) setContentError(err.message) })
    return () => { live = false }
  }, [church?.id, contentPage, editing, contentReload, session.token])
  async function save(event) {
    event.preventDefault(); setSaveError(''); setBusy(true)
    try {
      const data = await request(id ? `${root}/${id}` : root, { token: session.token, method: id ? 'PUT' : 'POST', body: { ...form, content_post_id: Number(form.content_post_id), ...(id ? { version: campaign.version } : {}) } })
      navigate(`/dashboard/campaigns/${data.id}`, { state: { notice: id ? 'Campaign draft saved.' : 'Campaign draft created.' } })
    } catch (err) { setSaveError(err.status === 409 ? 'This campaign changed while you were editing. Reload the page before trying again; unsaved changes will be lost.' : err.message) }
    finally { setBusy(false) }
  }
  if (!church) return <p>No church workspace is available.</p>
  const selected = content?.data.find(item => String(item.id) === form.content_post_id) || (String(chosen?.id) === form.content_post_id ? chosen : null)
  return <div className="space-y-6">
    <div className="flex flex-wrap items-center justify-between gap-4"><div><p className="text-xs font-semibold uppercase tracking-widest text-indigo-600">Your workspace</p><h1 className="mt-2 text-3xl font-semibold">{editing ? (id ? 'Edit campaign draft' : 'Create campaign draft') : id ? 'Campaign details' : 'Campaigns'}</h1><p className="mt-2 text-sm text-slate-500">Drafts are for planning only. No content is published or distributed.</p></div>{!id && !editing && <Link className={primary} to="/dashboard/campaigns/new">Create campaign</Link>}{(id || editing) && <Link className={secondary} to="/dashboard/campaigns">Back to campaigns</Link>}</div>
    {location.state?.notice && <p role="status" className="rounded-lg bg-indigo-50 p-4 text-sm text-indigo-800">{location.state.notice}</p>}
    {error && <div role="alert" className="rounded-lg bg-red-50 p-4 text-sm text-red-700">{error} <button className="ml-2 underline" onClick={() => { setError(''); setReload(n => n + 1) }}>Retry loading</button></div>}
    {saveError && <div role="alert" className="rounded-lg bg-red-50 p-4 text-sm text-red-700">{saveError}</div>}
    {editing ? (id && !campaign ? (!error && <p role="status">Loading campaign…</p>) : id && !canEdit ? <p>You do not have permission to edit this campaign draft.</p> : <form onSubmit={save} className="space-y-5 rounded-2xl border border-slate-200 bg-white p-6">
      <label className="block text-sm font-semibold">Campaign name<input className={input} required maxLength={255} value={form.name} onChange={e => setForm({ ...form, name: e.target.value })} /></label>
      <label className="block text-sm font-semibold">Description<textarea className={input} maxLength={5000} rows={3} value={form.description} onChange={e => setForm({ ...form, description: e.target.value })} /></label>
      <fieldset><legend className="text-sm font-semibold">Select existing content</legend><p className="mt-1 text-sm text-slate-500">Choose an available content draft. Selecting it does not publish it.</p>
      {contentError && <div role="alert" className="mt-3 rounded-lg bg-red-50 p-3 text-sm text-red-700">Could not load content: {contentError} <button type="button" className="ml-2 underline" onClick={() => { setContentError(''); setContentReload(n => n + 1) }}>Retry content</button></div>}
      {!content ? (!contentError && <p role="status" className="mt-3 text-sm">Loading content…</p>) : content.data.length === 0 ? <p className="mt-3 text-sm">No content drafts on this page. <Link className="text-indigo-700 underline" to="/dashboard/content/new">Create content</Link></p> : <div className="mt-3 space-y-2">{content.data.map(item => <label key={item.id} className="flex gap-3 rounded-lg border border-slate-200 p-3"><input type="radio" name="content" value={item.id} checked={form.content_post_id === String(item.id)} onChange={e => { setForm({ ...form, content_post_id: e.target.value }); setChosen(item) }} /><span><strong>{item.title}</strong><span className="block text-sm text-slate-500">{item.category?.name} · Draft</span><span className="block whitespace-pre-wrap text-sm text-slate-600">{item.caption || 'No caption'}</span></span></label>)}</div>}
      {content && <div className="mt-3 flex items-center gap-3 text-sm"><button type="button" className={secondary} disabled={contentPage <= 1} onClick={() => { setContent(null); setContentError(''); setContentPage(n => n - 1) }}>Previous content</button><span>Page {content.current_page} of {content.last_page}</span><button type="button" className={secondary} disabled={contentPage >= content.last_page} onClick={() => { setContent(null); setContentError(''); setContentPage(n => n + 1) }}>Next content</button></div>}
      {form.content_post_id && <div className="mt-3 rounded-lg bg-slate-50 p-3 text-sm"><strong>Selected: {selected?.title || 'Content unavailable'}</strong>{selected && <><p>{selected.category?.name} · {selected.status === 'archived' ? 'Archived' : 'Draft'}</p><p className="whitespace-pre-wrap">{selected.caption || 'No caption'}</p></>}</div>}</fieldset>
      <button className={primary} disabled={busy || !form.content_post_id}>{busy ? 'Saving…' : 'Save draft'}</button>
    </form>) : id ? (!campaign ? (!error && <p role="status">Loading campaign…</p>) : <section className="space-y-4 rounded-2xl border border-slate-200 bg-white p-6"><span className="rounded-full bg-slate-100 px-3 py-1 text-xs font-semibold">Draft</span><h2 className="text-xl font-semibold">{campaign.name}</h2><p className="whitespace-pre-wrap text-sm text-slate-600">{campaign.description || 'No description'}</p><p className="text-sm text-slate-500">Created by {campaign.creator?.name} · {new Date(campaign.created_at).toLocaleDateString()}</p><div className="rounded-lg bg-slate-50 p-4"><h3 className="font-semibold">Source content</h3>{campaign.content ? <><p className="mt-2 font-medium">{campaign.content.title}</p><p className="text-sm text-slate-500">{campaign.content.category?.name} · {campaign.content.status === 'archived' ? 'Archived' : 'Draft'}</p><p className="mt-2 whitespace-pre-wrap text-sm">{campaign.content.caption || 'No caption'}</p>{campaign.content.status === 'archived' && <p className="mt-2 text-sm text-amber-700">This content is archived. Choose an available draft to edit this campaign.</p>}</> : <p className="mt-2 text-sm">Selected content is unavailable. Choose another draft to edit this campaign.</p>}</div>{canEdit && <Link className={secondary} to={`/dashboard/campaigns/${campaign.id}/edit`}>Edit draft</Link>}<CampaignDestinations session={session} campaign={campaign} canEdit={canEdit} /></section>) : !items ? (!error && <p role="status">Loading campaigns…</p>) : <><div className="space-y-3">{items.data.length === 0 ? <p className="rounded-2xl border border-slate-200 bg-white p-6 text-sm text-slate-600">No campaign drafts yet. Create one to start planning.</p> : items.data.map(item => <article key={item.id} className="rounded-2xl border border-slate-200 bg-white p-5"><Link className="font-semibold text-indigo-700" to={`/dashboard/campaigns/${item.id}`}>{item.name}</Link><p className="mt-1 text-sm text-slate-500">Draft · {item.content?.title || 'Content unavailable'} · {item.creator?.name}</p></article>)}</div><div className="flex items-center gap-3 text-sm"><button className={secondary} disabled={page <= 1} onClick={() => { setItems(null); setError(''); setPage(n => n - 1) }}>Previous</button><span>Page {items.current_page} of {items.last_page}</span><button className={secondary} disabled={page >= items.last_page} onClick={() => { setItems(null); setError(''); setPage(n => n + 1) }}>Next</button></div></>}
  </div>
}
