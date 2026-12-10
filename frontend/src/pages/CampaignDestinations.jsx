import { useEffect, useState } from 'react'
import { Link, useLocation } from 'react-router-dom'
import { request } from '../services/api'

const button = 'inline-flex rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white disabled:opacity-50'
const secondary = 'inline-flex rounded-lg border border-slate-300 px-4 py-2 text-sm font-semibold text-slate-700 disabled:opacity-50'
const input = 'mt-2 w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm'

export function CampaignDestinations({ session, campaign, canEdit }) {
  const church = session.churches[0], root = `/churches/${church.id}`, campaignRoot = `${root}/campaigns/${campaign.id}`
  const [data, setData] = useState(null), [directory, setDirectory] = useState(null)
  const [loadError, setLoadError] = useState(''), [directoryError, setDirectoryError] = useState(''), [actionError, setActionError] = useState(''), [notice, setNotice] = useState('')
  const [reload, setReload] = useState(0), [dirReload, setDirReload] = useState(0), [page, setPage] = useState(1), [q, setQ] = useState(''), [search, setSearch] = useState(''), [saved, setSaved] = useState(false), [busy, setBusy] = useState(false)
  const [editing, setEditing] = useState(null), [caption, setCaption] = useState(''), [captionError, setCaptionError] = useState('')
  useEffect(() => {
    let live = true
    request(`${campaignRoot}/destinations`, { token: session.token }).then(result => { if (live) setData(result) }).catch(err => { if (live) setLoadError(err.message) })
    return () => { live = false }
  }, [campaignRoot, session.token, reload])
  useEffect(() => {
    if (!canEdit) return
    let live = true; const params = new URLSearchParams({ page: String(page) }); if (search) params.set('q', search); if (saved) params.set('saved', '1')
    request(`${root}/communities?${params}`, { token: session.token }).then(result => { if (live) setDirectory(result) }).catch(err => { if (live) setDirectoryError(err.message) })
    return () => { live = false }
  }, [root, session.token, canEdit, page, search, saved, dirReload])
  async function mutate(path, method, body, message) {
    setBusy(true); setActionError(''); setNotice('')
    try {
      await request(path, { token: session.token, method, body: { ...body, version: data.campaign_version } })
      setEditing(null); setNotice(message); setData(null); setReload(n => n + 1)
    } catch (err) { setActionError(err.status === 409 ? 'The campaign changed or this community is already selected. Reload destinations before trying again.' : err.message) }
    finally { setBusy(false) }
  }
  function retryDirectory() { setDirectoryError(''); setDirectory(null); setDirReload(n => n + 1) }
  function changePage(n) { setDirectory(null); setDirectoryError(''); setPage(n) }
  return <section className="space-y-4 rounded-2xl border border-slate-200 bg-white p-6">
    <div><h2 className="text-xl font-semibold">Destinations and captions</h2><p className="mt-1 text-sm text-slate-500">Planning only. No content is published or distributed.</p></div>
    {notice && <p role="status" className="rounded-lg bg-indigo-50 p-3 text-sm text-indigo-800">{notice}</p>}
    {loadError && <p role="alert" className="rounded-lg bg-red-50 p-3 text-sm text-red-700">Could not load destinations: {loadError} <button className="underline" onClick={() => { setLoadError(''); setData(null); setReload(n => n + 1) }}>Retry destinations</button></p>}
    {actionError && <p role="alert" className="rounded-lg bg-red-50 p-3 text-sm text-red-700">{actionError} <button className="underline" onClick={() => { setActionError(''); setData(null); setReload(n => n + 1) }}>Reload destinations</button></p>}
    {!data ? !loadError && <p role="status">Loading destinations…</p> : <>
      {!data.destinations.length && <p className="text-sm text-slate-500">No destinations selected yet.</p>}
      {data.destinations.map(row => <article key={row.id} className="space-y-3 rounded-xl border border-slate-200 p-4">
        <h3 className="break-words font-semibold">{row.name}</h3><p className="text-sm text-slate-600">Platform: {row.platform} · Availability: {row.listing_status === 'available' ? 'Available' : 'Unavailable / suspended'} · Verification: {row.verification_status === 'verified' ? 'Verified' : 'Unverified'}</p>
        {row.listing_status !== 'available' && <p role="status" className="text-sm font-semibold text-amber-700">This community is suspended or unavailable. You can keep or remove it.</p>}
        {Boolean(row.caption_needs_review) && <p role="status" className="text-sm font-semibold text-amber-700">Source content changed. Review this manual caption.</p>}
        <p className="text-xs font-semibold uppercase text-slate-500">Destination caption · {row.caption_mode === 'manual' ? 'Manual' : 'Inherits source'}</p>
        {editing === row.id ? <form onSubmit={event => { event.preventDefault(); if (!caption.trim()) { setCaptionError('Enter a manual caption with text, or use the source caption.'); return }; setCaptionError(''); mutate(`${campaignRoot}/destinations/${row.id}`, 'PATCH', { caption_mode: 'manual', caption }, 'Destination caption saved.') }}><label className="block text-sm font-semibold">Manual caption for {row.name}<textarea className={input} maxLength={5000} rows={4} value={caption} aria-invalid={captionError ? 'true' : undefined} aria-describedby={captionError ? `caption-error-${row.id}` : undefined} onChange={e => { setCaption(e.target.value); setCaptionError('') }} /></label>{captionError && <p id={`caption-error-${row.id}`} role="alert" className="mt-2 text-sm text-red-700">{captionError}</p>}<div className="mt-3 flex flex-wrap gap-2"><button className={button} disabled={busy}>Save caption</button><button type="button" className={secondary} onClick={() => { setCaptionError(''); setEditing(null) }}>Cancel</button></div></form> : <p className="whitespace-pre-wrap break-words text-sm">{row.caption_mode === 'manual' ? (row.caption || 'Empty manual caption') : campaign.content ? (campaign.content.caption || 'Source has no caption') : 'Source content unavailable; inherited caption is unavailable.'}</p>}
        {canEdit && editing !== row.id && <div className="flex flex-wrap gap-2"><button className={secondary} disabled={busy} onClick={() => { setCaptionError(''); setEditing(row.id); setCaption(row.caption_mode === 'manual' ? (row.caption || '') : (campaign.content?.caption || '')) }}>Edit caption</button>{row.caption_mode === 'manual' && <button className={secondary} disabled={busy} onClick={() => { if (window.confirm('Replace this manual caption with the current source caption?')) mutate(`${campaignRoot}/destinations/${row.id}`, 'PATCH', { caption_mode: 'inherited' }, 'Using source caption.') }}>Use source caption</button>}<button className={secondary} disabled={busy} onClick={() => { if (window.confirm('Remove this destination and its manual caption?')) mutate(`${campaignRoot}/destinations/${row.id}`, 'DELETE', {}, 'Destination removed.') }}>Remove destination</button></div>}
      </article>)}
    </>}
    {canEdit && <div className="border-t border-slate-100 pt-5"><h3 className="font-semibold">Add a community</h3><p className="mt-1 text-sm text-slate-500">Choose any available directory entry. Verification and availability are separate.</p>
      <form className="mt-3 flex flex-wrap items-end gap-2" onSubmit={e => { e.preventDefault(); setDirectory(null); setDirectoryError(''); setPage(1); if (search === q.trim()) setDirReload(n => n + 1); else setSearch(q.trim()) }}><label className="text-sm font-semibold">Search communities<input className={input} value={q} maxLength={100} onChange={e => setQ(e.target.value)} /></label><label className="flex items-center gap-2 text-sm"><input type="checkbox" checked={saved} onChange={e => { setDirectory(null); setDirectoryError(''); setPage(1); setSaved(e.target.checked) }} />Saved only</label><button className={secondary}>Search</button></form>
      {directoryError && <p role="alert" className="mt-3 text-sm text-red-700">Could not load communities: {directoryError} <button className="underline" onClick={retryDirectory}>Retry communities</button></p>}
      {!directory ? !directoryError && <p role="status" className="mt-3 text-sm">Loading communities…</p> : <><div className="mt-3 space-y-2">{directory.data.length === 0 ? <p className="text-sm text-slate-500">No communities match your selection.</p> : directory.data.map(entry => <div key={entry.id} className="flex flex-wrap items-center justify-between gap-3 rounded-lg bg-slate-50 p-3"><div><p className="font-semibold">{entry.name}</p><p className="text-xs text-slate-500">Available · {entry.verification_status === 'verified' ? 'Verified' : 'Unverified'} · {entry.platform}</p></div><button className={secondary} disabled={busy || !data || data.destinations.some(row => row.community_id === entry.id)} onClick={() => mutate(`${campaignRoot}/destinations`, 'POST', { community_id: entry.id }, 'Destination added.')}>{data?.destinations.some(row => row.community_id === entry.id) ? 'Added' : 'Add destination'}</button></div>)}</div><div className="mt-3 flex flex-wrap items-center gap-3 text-sm"><button type="button" className={secondary} disabled={page <= 1} onClick={() => changePage(page - 1)}>Previous communities</button><span>Page {directory.current_page} of {directory.last_page}</span><button type="button" className={secondary} disabled={page >= directory.last_page} onClick={() => changePage(page + 1)}>Next communities</button></div></>}
    </div>}
  </section>
}

export function AddCommunityToCampaign({ session }) {
  const church = session.churches[0], location = useLocation(), communityId = location.pathname.split('/').filter(Boolean).pop()
  const root = `/churches/${church?.id}`, [campaigns, setCampaigns] = useState(null), [entry, setEntry] = useState(null), [page, setPage] = useState(1), [reload, setReload] = useState(0), [error, setError] = useState(''), [notice, setNotice] = useState(''), [busy, setBusy] = useState(false)
  useEffect(() => {
    if (!church?.id) return
    let live = true
    Promise.all([request(`${root}/communities/${communityId}`, { token: session.token }), request(`${root}/campaigns?editable=1&page=${page}`, { token: session.token })]).then(([community, result]) => { if (live) { setEntry(community); setCampaigns(result) } }).catch(err => { if (live) setError(err.status === 404 ? 'This community is unavailable.' : err.message) })
    return () => { live = false }
  }, [root, church?.id, communityId, page, reload, session.token])
  async function add(item) {
    setBusy(true); setError(''); setNotice('')
    try { await request(`${root}/campaigns/${item.id}/destinations`, { token: session.token, method: 'POST', body: { community_id: Number(communityId), version: item.version } }); setNotice(`Added to ${item.name}.`); setCampaigns(null); setReload(n => n + 1) }
    catch (err) { setError(err.status === 409 ? 'The campaign changed or already contains this community. Reload and try again.' : err.message) } finally { setBusy(false) }
  }
  if (!church) return <p>No church workspace is available.</p>
  return <div className="space-y-5"><h1 className="text-3xl font-semibold">Add to Campaign</h1><Link className={secondary} to="/dashboard/communities">Back to directory</Link>{notice && <p role="status" className="rounded-lg bg-indigo-50 p-3 text-sm">{notice}</p>}{error && <p role="alert" className="rounded-lg bg-red-50 p-3 text-sm text-red-700">{error} <button className="underline" onClick={() => { setError(''); setCampaigns(null); setReload(n => n + 1) }}>Retry loading</button></p>}{entry && <p>Community: <strong>{entry.name}</strong> · Available · {entry.verification_status === 'verified' ? 'Verified' : 'Unverified'}</p>}{!campaigns ? !error && <p role="status">Loading editable campaigns…</p> : <><p className="text-sm text-slate-600">Only drafts you can edit are shown.</p>{campaigns.data.length === 0 ? <p>No editable campaign drafts found.</p> : campaigns.data.map(item => <div key={item.id} className="flex flex-wrap items-center justify-between gap-3 rounded-xl border border-slate-200 bg-white p-4"><Link className="font-semibold text-indigo-700" to={`/dashboard/campaigns/${item.id}`}>{item.name}</Link><button className={button} disabled={busy} onClick={() => add(item)}>Add to {item.name}</button></div>)}<div className="flex items-center gap-3 text-sm"><button className={secondary} disabled={page <= 1} onClick={() => { setCampaigns(null); setPage(page - 1) }}>Previous</button><span>Page {campaigns.current_page} of {campaigns.last_page}</span><button className={secondary} disabled={page >= campaigns.last_page} onClick={() => { setCampaigns(null); setPage(page + 1) }}>Next</button></div></>}</div>
}
