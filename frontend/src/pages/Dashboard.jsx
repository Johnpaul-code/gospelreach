import { useCallback, useEffect, useRef, useState } from 'react'
import { Link, useLocation, useNavigate } from 'react-router-dom'
import { Activity, ArrowRight, BarChart3, Blocks, CalendarDays, ChevronLeft, ChevronRight, Church, CircleHelp, Compass, FileText, LayoutGrid, ListTodo, LogOut, Megaphone, Menu, Settings, UsersRound, X } from 'lucide-react'
import { Brand } from './Marketing'
import { VerifyNotice } from './AccountPages'
import { request } from '../services/api'
import { ContentPage } from './ContentPage'
import { CommunityPage } from './CommunityPage'
import { CampaignPage } from './CampaignPage'
import { AddCommunityToCampaign } from './CampaignDestinations'

const navigation = [
  ['Overview', LayoutGrid], ['Content', FileText], ['Campaigns', Megaphone], ['Community Discovery', Compass],
  ['Distribution Queue', ListTodo], ['Analytics', BarChart3], ['Team', UsersRound], ['Integrations', Blocks], ['Settings', Settings],
]

export function Dashboard({ session, setSession, preview: requestedPreview = false }) {
  const preview = __GOSPEL_REVIEW_DEV__ && requestedPreview
  const [collapsed, setCollapsed] = useState(false)
  const [mobileMenu, setMobileMenu] = useState(false)
  const [isDesktop, setIsDesktop] = useState(() => window.matchMedia('(min-width: 1024px)').matches)
  const openButtonRef = useRef(null)
  const closeButtonRef = useRef(null)
  const sidebarRef = useRef(null)
  const closeDrawer = useCallback(() => {
    setMobileMenu(false)
    requestAnimationFrame(() => openButtonRef.current?.focus())
  }, [])
  useEffect(() => {
    const media = window.matchMedia('(min-width: 1024px)')
    const change = event => { setIsDesktop(event.matches); if (event.matches) setMobileMenu(false) }
    media.addEventListener('change', change)
    return () => media.removeEventListener('change', change)
  }, [])
  useEffect(() => {
    if (!mobileMenu || isDesktop) return
    closeButtonRef.current?.focus()
    const onKeyDown = event => {
      if (event.key === 'Escape') { event.preventDefault(); closeDrawer(); return }
      if (event.key !== 'Tab') return
      const elements = [...(sidebarRef.current?.querySelectorAll('a[href], button:not([disabled]), input:not([disabled]), [tabindex]:not([tabindex="-1"])') || [])]
        .filter(element => element.getClientRects().length > 0)
      if (!elements.length) { event.preventDefault(); return }
      const first = elements[0], last = elements[elements.length - 1]
      if (event.shiftKey && document.activeElement === first) { event.preventDefault(); last.focus() }
      else if (!event.shiftKey && document.activeElement === last) { event.preventDefault(); first.focus() }
    }
    document.addEventListener('keydown', onKeyDown)
    return () => document.removeEventListener('keydown', onKeyDown)
  }, [mobileMenu, isDesktop, closeDrawer])
  const [today] = useState(() => new Date())
  const navigate = useNavigate()
  const location = useLocation()
  const church = session.churches[0]
  async function logout() {
    try { await request('/logout', { method: 'POST', token: session.token }) } catch { /* Always clear the local session. */ }
    sessionStorage.removeItem('gospelreach_session'); setSession(null); navigate('/login')
  }
  const sidebar = <><div className={`flex h-20 items-center border-b border-slate-100 px-5 ${collapsed ? 'justify-center' : 'justify-between'}`}>
      {collapsed ? <span className="grid h-9 w-9 place-items-center rounded-xl bg-indigo-600 text-white"><Church size={19} /></span> : <Brand />}
      <button type="button" className="hidden rounded-lg p-1 text-slate-400 hover:bg-slate-100 lg:block" onClick={() => setCollapsed(!collapsed)} aria-label={collapsed ? 'Expand sidebar' : 'Collapse sidebar'}>{collapsed ? <ChevronRight size={18} /> : <ChevronLeft size={18} />}</button>
      <button type="button" ref={closeButtonRef} className="rounded-lg p-2 text-slate-500 lg:hidden" onClick={closeDrawer} aria-label="Close navigation"><X size={20} /></button>
    </div><div className="flex flex-1 flex-col overflow-y-auto px-3 py-6"><p className={`px-3 text-[10px] font-bold uppercase tracking-[.16em] text-slate-400 ${collapsed ? 'lg:sr-only' : ''}`}>Workspace</p>
      <nav aria-label="Workspace navigation" className="mt-3 space-y-1">{navigation.map(([name, Icon], index) => (index === 0 || ([1, 2, 3].includes(index) && !preview)) ? <Link key={name} to={index === 1 ? "/dashboard/content" : index === 2 ? "/dashboard/campaigns" : index === 3 ? "/dashboard/communities" : preview ? "/preview-dashboard" : "/dashboard"} onClick={() => { if (!isDesktop) closeDrawer() }} aria-current={(index === 1 ? location.pathname.startsWith("/dashboard/content") : index === 2 ? location.pathname.startsWith("/dashboard/campaigns") : index === 3 ? location.pathname.startsWith("/dashboard/communities") : location.pathname === "/dashboard" || preview) ? "page" : undefined} className={`flex items-center gap-3 rounded-lg px-3 py-3 text-sm font-semibold ${(index === 1 ? location.pathname.startsWith("/dashboard/content") : index === 2 ? location.pathname.startsWith("/dashboard/campaigns") : index === 3 ? location.pathname.startsWith("/dashboard/communities") : location.pathname === "/dashboard" || preview) ? "bg-indigo-50 text-indigo-700" : "text-slate-600 hover:bg-slate-50"}`}><Icon size={18} className="shrink-0" /><span className={collapsed ? 'lg:sr-only' : ''}>{name}</span></Link> : [1, 2, 3].includes(index) && preview ? <a key={name} href="/login" aria-label={`${name} — sign in to use`} className="flex items-center gap-3 rounded-lg px-3 py-3 text-sm font-semibold text-slate-600 hover:bg-slate-50"><Icon size={18} className="shrink-0" /><span className={`flex-1 ${collapsed ? 'lg:sr-only' : ''}`}>{name}</span><span className={`text-[10px] text-slate-500 ${collapsed ? 'lg:hidden' : ''}`}>Sign in</span></a> : <div key={name} title={`${name} — coming later`} aria-label={`${name} — coming later`} className="flex items-center gap-3 rounded-lg px-3 py-3 text-sm text-slate-400"><Icon size={18} className="shrink-0" /><span className={`flex-1 ${collapsed ? 'lg:sr-only' : ''}`}>{name}</span><span className={`text-[10px] ${collapsed ? 'lg:hidden' : ''}`}>Later</span></div>)}</nav>
      <div className="mt-auto border-t border-slate-100 pt-5"><div className="flex items-center gap-3 px-3 py-2 text-sm text-slate-400"><CircleHelp size={18} /><span className={collapsed ? 'lg:sr-only' : ''}>Help · Coming later</span></div>{preview ? <span className="flex items-center gap-3 px-3 py-2 text-sm text-slate-400"><Settings size={18} /><span className={collapsed ? 'lg:sr-only' : ''}>User profile · unavailable</span></span> : <Link to="/profile" className="flex items-center gap-3 rounded-lg px-3 py-2 text-sm font-medium text-slate-600 hover:bg-slate-50"><Settings size={18} /><span className={collapsed ? 'lg:sr-only' : ''}>User profile</span></Link>}</div>
    </div></>
  return <div className="min-h-screen bg-[#F8FAFC] text-[#101828]">
    {mobileMenu && <div className="fixed inset-0 z-40 bg-slate-900/40 lg:hidden" onClick={closeDrawer} aria-hidden="true" />}
    <aside id="workspace-sidebar" ref={sidebarRef} inert={!isDesktop && !mobileMenu ? true : undefined} aria-hidden={!isDesktop && !mobileMenu ? true : undefined} role={!isDesktop && mobileMenu ? 'dialog' : undefined} aria-modal={!isDesktop && mobileMenu ? true : undefined} aria-label={!isDesktop && mobileMenu ? 'Workspace menu' : undefined} className={`fixed inset-y-0 left-0 z-50 flex w-72 flex-col border-r border-slate-200 bg-white transition-transform lg:translate-x-0 ${mobileMenu ? 'translate-x-0' : '-translate-x-full'} ${collapsed ? 'lg:w-20' : 'lg:w-64'}`}>{sidebar}</aside>
    <div inert={!isDesktop && mobileMenu ? true : undefined} className={`transition-[padding] ${collapsed ? 'lg:pl-20' : 'lg:pl-64'}`}>
      <header className="flex min-h-20 items-center justify-between gap-3 border-b border-slate-200 bg-white px-5 sm:px-8"><div className="flex items-center gap-3"><button ref={openButtonRef} className="rounded-lg p-2 text-slate-600 hover:bg-slate-100 lg:hidden" onClick={() => setMobileMenu(true)} aria-label="Open navigation" aria-controls="workspace-sidebar" aria-expanded={mobileMenu}><Menu size={21} /></button><div><p className="text-xs text-slate-400">Your workspace</p><p className="max-w-44 truncate text-sm font-semibold sm:max-w-none">{church?.name || 'No church workspace'}</p></div></div><div className="flex items-center gap-3"><div className="hidden text-right sm:block"><p className="text-sm font-semibold">{session.user.name}</p><p className="text-xs text-slate-400">{church?.pivot?.role || 'Member'}</p></div><span aria-hidden="true" className="grid h-10 w-10 place-items-center rounded-full bg-indigo-50 text-sm font-semibold text-indigo-700">{session.user.name?.slice(0, 1).toUpperCase()}</span>{preview ? <a href="/login" className="rounded-lg px-2 py-2 text-xs font-semibold text-indigo-700">Exit preview</a> : <button onClick={logout} className="rounded-lg p-2 text-slate-500 hover:bg-slate-100" aria-label="Log out" title="Log out"><LogOut size={19} /></button>}</div></header>
      <main className="mx-auto max-w-6xl px-5 py-8 sm:px-8 sm:py-10">
        {location.pathname.startsWith("/dashboard/campaigns/add-community/") && !preview ? <AddCommunityToCampaign key={location.pathname} session={session} /> : location.pathname.startsWith("/dashboard/campaigns") && !preview ? <CampaignPage key={location.pathname} session={session} /> : location.pathname.startsWith("/dashboard/content") && !preview ? <ContentPage key={location.pathname} session={session} /> : location.pathname.startsWith("/dashboard/communities") && !preview ? <CommunityPage key={location.pathname} session={session} /> : <>
        <div className="flex flex-wrap items-start justify-between gap-4"><div><p className="text-xs font-semibold uppercase tracking-[.14em] text-indigo-600">Overview</p><h1 className="mt-2 text-3xl font-semibold tracking-tight">Welcome, {session.user.name}.</h1><p className="mt-2 text-sm text-slate-500">{church ? `${church.name} · ${church.country}` : 'Your account is not associated with a church yet.'}</p></div><div className="flex items-center gap-2 rounded-lg border border-slate-200 bg-white px-3 py-2 text-xs text-slate-500"><CalendarDays size={15} />{new Intl.DateTimeFormat(undefined, { dateStyle: 'long' }).format(today)}</div></div>
        {(location.state?.notice || session.onboardingNotice) && <p role="status" className="mt-5 rounded-lg bg-indigo-50 p-4 text-sm text-indigo-800">{location.state?.notice || session.onboardingNotice}</p>}
        {preview && <div role="status" className="mt-5 rounded-lg border border-indigo-200 bg-indigo-50 p-4 text-sm font-medium text-indigo-800">Read-only demo · Fictional sample data · No account or changes are saved. Sign in to use Content and Community Discovery in your workspace. <a href="/preview-onboarding" className="ml-2 inline-block font-semibold underline">Preview church onboarding →</a></div>}
        {!preview && <VerifyNotice session={session} />}
        {!church && <p role="status" className="mt-6 rounded-xl border border-slate-200 bg-white p-5 text-sm text-slate-600">No workspace found. Contact your church administrator for access.</p>}
        {!preview && church && <Link to="/dashboard/content/new" className="mt-6 inline-flex rounded-lg bg-indigo-600 px-4 py-3 text-sm font-semibold text-white">Create Post</Link>}
        <section className="mt-8 overflow-hidden rounded-2xl bg-[#101828] p-7 text-white sm:p-9"><p className="text-xs font-semibold uppercase tracking-[.15em] text-indigo-300">Your ministry, connected</p><h2 className="mt-3 text-2xl font-semibold tracking-tight">A little more reach for every message.</h2><p className="mt-3 max-w-xl text-sm leading-6 text-slate-300">This is your home for bringing your church’s work together. More tools will be added as GospelReach grows.</p>{preview ? <span className="mt-6 inline-flex items-center gap-2 rounded-lg bg-white/10 px-4 py-2.5 text-sm font-semibold text-slate-300">Manage profile · unavailable</span> : <Link to="/profile" className="mt-6 inline-flex items-center gap-2 rounded-lg bg-white px-4 py-2.5 text-sm font-semibold text-slate-900">Manage profile <ArrowRight size={15} /></Link>}</section>
        <div className="mt-6 grid gap-5 lg:grid-cols-[1.4fr_1fr]"><section className="rounded-2xl border border-slate-200 bg-white p-6"><div className="flex items-center justify-between"><div><h2 className="font-semibold">Recent activity</h2><p className="mt-1 text-sm text-slate-400">Updates from your workspace</p></div><span className="rounded-xl bg-slate-50 p-2.5 text-slate-500"><Activity size={18} /></span></div><div className="my-8 flex flex-col items-center text-center"><div className="grid h-12 w-12 place-items-center rounded-full bg-indigo-50 text-indigo-500"><Activity size={20} /></div><p className="mt-4 text-sm font-semibold">Nothing to show yet</p><p className="mt-2 max-w-xs text-sm leading-6 text-slate-400">Activity will appear here when these tools become available.</p></div></section>
          <section className="rounded-2xl border border-slate-200 bg-white p-6"><h2 className="font-semibold">Your workspace</h2><p className="mt-1 text-sm text-slate-400">The foundations are in place</p><div className="mt-6 flex items-start gap-3 rounded-xl bg-[#F8FAFC] p-4"><span className="rounded-lg bg-white p-2 text-indigo-600"><Church size={19} /></span><div><p className="text-sm font-semibold">{church?.name || 'No church selected'}</p><p className="mt-1 text-xs leading-5 text-slate-500">{church?.country || 'Workspace information is unavailable'}</p></div></div><p className="mt-6 text-sm leading-6 text-slate-500">Content is available in your workspace. Community Discovery is available. Campaign drafts are available. Distribution and analytics are coming in future stages.</p></section></div>
      </>}
      </main>
    </div>
  </div>
}
