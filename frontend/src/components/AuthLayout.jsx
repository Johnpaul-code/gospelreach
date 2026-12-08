import { Link } from "react-router-dom";
import {
  ArrowLeft,
  ArrowUpRight,
  Compass,
  Layers3,
  Radio,
  ShieldCheck,
} from "lucide-react";
import { Brand } from "../pages/Marketing";

export function AuthLayout({
  eyebrow = "YOUR GOSPELREACH ACCOUNT",
  title,
  subtitle,
  children,
}) {
  return (
    <div className="min-h-screen bg-[#f8fafc] text-[#1e293b]">
      <header className="border-b border-slate-200 bg-white">
        <div className="mx-auto flex h-[76px] max-w-[1200px] items-center justify-between px-5 sm:px-8">
          <Brand />
          <Link
            to="/"
            className="inline-flex items-center gap-2 text-[13px] font-semibold text-slate-500 transition hover:text-indigo-600"
          >
            <ArrowLeft size={15} /> Back to website
          </Link>
        </div>
      </header>
      <main className="mx-auto grid max-w-[1200px] items-stretch px-5 py-8 sm:px-8 sm:py-12 lg:grid-cols-[0.92fr_1.08fr] lg:gap-14 lg:py-16">
        <aside className="relative hidden overflow-hidden rounded-2xl bg-[#101828] px-10 py-12 text-white lg:flex lg:min-h-[620px] lg:flex-col lg:justify-between">
          <div className="absolute -right-20 -top-20 h-64 w-64 rounded-full bg-indigo-600/20 blur-3xl" />
          <div className="relative">
            <div className="flex items-center gap-2 text-[11px] font-bold uppercase tracking-[0.17em] text-indigo-300">
              <span className="h-1.5 w-1.5 rounded-full bg-indigo-400" /> Made
              for your ministry
            </div>
            <h2 className="mt-7 max-w-[360px] text-[37px] font-semibold leading-[1.18] tracking-[-0.04em]">
              A little more reach. A lot more purpose.
            </h2>
            <p className="mt-5 max-w-[340px] text-sm leading-7 text-slate-300">
              A thoughtful home for your church’s message, your media team and
              the communities you hope to reach.
            </p>
            <div className="mt-10 space-y-4">
              {[
                [Layers3, "Keep your work organized"],
                [Compass, "Discover relevant communities"],
                [ShieldCheck, "Share thoughtfully, together"],
              ].map(([Icon, text]) => (
                <div
                  key={text}
                  className="flex items-center gap-3 text-[13px] text-slate-200"
                >
                  <span className="grid h-8 w-8 place-items-center rounded-lg bg-white/10 text-indigo-200">
                    <Icon size={15} />
                  </span>
                  {text}
                </div>
              ))}
            </div>
          </div>
          <div className="relative rounded-xl border border-white/10 bg-white/[0.05] p-5">
            <div className="flex items-center gap-3">
              <span className="grid h-9 w-9 place-items-center rounded-lg bg-indigo-500/20 text-indigo-200">
                <Radio size={18} />
              </span>
              <div>
                <p className="text-[13px] font-semibold">
                  One message. Greater reach.
                </p>
                <p className="mt-1 text-[11px] text-slate-400">
                  Built for churches and ministries
                </p>
              </div>
              <ArrowUpRight size={16} className="ml-auto text-slate-500" />
            </div>
            <p className="mt-4 text-[11px] leading-5 text-slate-400">
              Content, community discovery and campaign features are in
              development.
            </p>
          </div>
        </aside>
        <div className="flex items-center justify-center py-4 sm:py-8 lg:py-3">
          <div className="w-full max-w-[430px]">
            <p className="text-[10px] font-bold uppercase tracking-[0.17em] text-indigo-600">
              {eyebrow}
            </p>
            <h1 className="mt-3 text-[30px] font-semibold leading-tight tracking-[-0.04em] text-[#101828] sm:text-[34px]">
              {title}
            </h1>
            {subtitle && (
              <p className="mt-3 text-[14px] leading-6 text-slate-500">
                {subtitle}
              </p>
            )}
            <div className="mt-7">{children}</div>
            <div className="mt-9 border-t border-slate-200 pt-5 text-[11px] leading-5 text-slate-400">
              GospelReach · One message. More communities. Greater reach.
            </div>
          </div>
        </div>
      </main>
    </div>
  );
}

export const inputClass =
  "mt-2 block w-full rounded-lg border border-slate-300 bg-white px-3.5 py-3 text-sm text-slate-900 outline-none transition placeholder:text-slate-400 focus:border-indigo-500 focus:ring-4 focus:ring-indigo-100 disabled:bg-slate-50";
export const primaryClass =
  "inline-flex w-full items-center justify-center gap-2 rounded-lg bg-indigo-600 px-4 py-3.5 text-sm font-semibold text-white shadow-sm transition hover:bg-indigo-700 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-indigo-600 disabled:cursor-not-allowed disabled:opacity-60";
export function Notice({ error, message }) {
  return (
    <>
      {error && (
        <p
          role="alert"
          className="rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm leading-6 text-red-700"
        >
          {error}
        </p>
      )}
      {message && (
        <p
          role="status"
          className="rounded-lg border border-indigo-100 bg-indigo-50 px-4 py-3 text-sm leading-6 text-indigo-800"
        >
          {message}
        </p>
      )}
    </>
  );
}
