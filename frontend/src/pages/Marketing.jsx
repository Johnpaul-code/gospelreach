import { useState } from "react";
import { Link } from "react-router-dom";
import {
  ArrowRight,
  BarChart3,
  Check,
  Compass,
  FileText,
  Globe2,
  LayoutGrid,
  Menu,
  Radio,
  Share2,
  ShieldCheck,
  Sparkles,
  UsersRound,
  X,
} from "lucide-react";

const features = [
  {
    icon: FileText,
    title: "Manage your content",
    text: "Bring your messages, captions and media together in one organized workspace.",
  },
  {
    icon: Compass,
    title: "Discover communities",
    text: "Find relevant Christian communities that align with your ministry and its message.",
  },
  {
    icon: Share2,
    title: "Organize distribution",
    text: "Plan campaigns, prepare sharing tasks and keep your media team in sync.",
  },
  {
    icon: BarChart3,
    title: "Measure your progress",
    text: "See what your team has accomplished with clear, meaningful activity insights.",
  },
];
const steps = [
  [
    "Connect your church’s Page",
    "Bring your eligible Facebook Page into your workspace.",
  ],
  [
    "Create your message",
    "Prepare content and captions that reflect your ministry.",
  ],
  [
    "Discover relevant communities",
    "Find communities where your message is a thoughtful fit.",
  ],
  [
    "Organize and track distribution",
    "Coordinate your team and keep track of sharing tasks.",
  ],
];
const plans = [
  {
    name: "Free",
    description: "A starting point for churches finding their rhythm.",
    points: [
      "Limited content and campaigns",
      "Basic analytics",
      "One church workspace",
    ],
  },
  {
    name: "Growth",
    description: "More room for an active media team to grow.",
    points: [
      "Increased campaign capacity",
      "More team members",
      "Advanced analytics",
    ],
  },
  {
    name: "Ministry",
    description: "More tools for ministries with a broader reach.",
    points: [
      "Expanded workspace",
      "Advanced reporting",
      "Multiple eligible Pages",
    ],
  },
  {
    name: "Enterprise",
    description: "Flexible support for larger organizations.",
    points: [
      "Custom limits",
      "Multiple ministry workspaces",
      "Advanced administration",
    ],
  },
];

export function Brand() {
  return (
    <Link
      to="/"
      className="inline-flex items-center gap-2.5 font-bold tracking-[-0.04em] text-[#101828]"
      aria-label="GospelReach home"
    >
      <span className="grid h-9 w-9 place-items-center rounded-[11px] bg-indigo-600 text-white">
        <Radio size={19} strokeWidth={2.3} />
      </span>
      <span className="text-[19px]">
        GospelReach<span className="text-indigo-600">.</span>
      </span>
    </Link>
  );
}

export function Header() {
  const [open, setOpen] = useState(false);
  const nav = [
    ["Features", "/features"],
    ["How it works", "/how-it-works"],
    ["Pricing", "/pricing"],
    ["About", "/about"],
  ];
  return (
    <header className="relative z-20 border-b border-slate-200/80 bg-white">
      <div className="mx-auto flex h-[76px] max-w-[1200px] items-center justify-between px-5 sm:px-8">
        <Brand />
        <nav
          aria-label="Main navigation"
          className="hidden items-center gap-8 lg:flex"
        >
          {nav.map(([label, to]) => (
            <Link
              key={to}
              to={to}
              className="text-[13px] font-medium text-slate-600 transition hover:text-indigo-600"
            >
              {label}
            </Link>
          ))}
        </nav>
        <div className="hidden items-center gap-6 lg:flex">
          <Link
            to="/login"
            className="text-[13px] font-semibold text-slate-700 hover:text-indigo-600"
          >
            Log in
          </Link>
          <Link
            to="/register"
            className="rounded-lg bg-indigo-600 px-5 py-3 text-[13px] font-semibold text-white shadow-sm transition hover:bg-indigo-700"
          >
            Get started <ArrowRight size={14} className="ml-1 inline" />
          </Link>
        </div>
        <button
          type="button"
          className="rounded-lg border border-slate-200 p-2 text-slate-700 lg:hidden"
          aria-label={open ? "Close menu" : "Open menu"}
          aria-expanded={open}
          aria-controls="mobile-menu"
          onClick={() => setOpen(!open)}
        >
          {open ? <X size={20} /> : <Menu size={20} />}
        </button>
      </div>
      {open && (
        <nav
          id="mobile-menu"
          aria-label="Mobile navigation"
          className="border-t border-slate-100 bg-white px-5 pb-5 pt-2 lg:hidden"
        >
          {nav.map(([label, to]) => (
            <Link
              key={to}
              to={to}
              onClick={() => setOpen(false)}
              className="block rounded-lg px-3 py-3 text-sm font-medium text-slate-700 hover:bg-slate-50"
            >
              {label}
            </Link>
          ))}
          <div className="mt-2 flex gap-3 border-t border-slate-100 pt-4">
            <Link
              to="/login"
              onClick={() => setOpen(false)}
              className="flex-1 rounded-lg border border-slate-200 px-4 py-3 text-center text-sm font-semibold"
            >
              Log in
            </Link>
            <Link
              to="/register"
              onClick={() => setOpen(false)}
              className="flex-1 rounded-lg bg-indigo-600 px-4 py-3 text-center text-sm font-semibold text-white"
            >
              Get started
            </Link>
          </div>
        </nav>
      )}
    </header>
  );
}

function Eyebrow({ children }) {
  return (
    <p className="text-[11px] font-bold uppercase tracking-[0.16em] text-indigo-600">
      {children}
    </p>
  );
}
function PrimaryLink({
  to = "/register",
  children = "Get started free",
  light = false,
}) {
  return (
    <Link
      to={to}
      className={`inline-flex items-center justify-center gap-2 rounded-lg px-5 py-3.5 text-[13px] font-semibold transition ${light ? "bg-white text-indigo-700 hover:bg-indigo-50" : "bg-indigo-600 text-white shadow-sm hover:bg-indigo-700"}`}
    >
      {children}
      <ArrowRight size={15} />
    </Link>
  );
}

function DashboardPreview() {
  return (
    <div
      className="relative mx-auto w-full max-w-[590px]"
      aria-label="Illustrative dashboard preview, not live application data"
    >
      <div className="absolute -inset-7 rounded-full bg-indigo-100/70 blur-3xl" />
      <div className="relative overflow-hidden rounded-xl border border-slate-200 bg-white shadow-[0_24px_65px_-25px_rgba(16,24,40,0.28)]">
        <div className="flex h-10 items-center gap-1.5 border-b border-slate-100 px-4">
          <span className="h-2 w-2 rounded-full bg-slate-300" />
          <span className="h-2 w-2 rounded-full bg-slate-200" />
          <span className="h-2 w-2 rounded-full bg-slate-200" />
          <span className="mx-auto rounded bg-slate-50 px-8 py-1 text-[8px] text-slate-400">
            app.gospelreach · illustrative preview
          </span>
        </div>
        <div className="flex min-h-[310px] sm:min-h-[350px]">
          <aside className="hidden w-[116px] shrink-0 border-r border-slate-100 bg-slate-50/60 px-3 py-4 sm:block">
            <div className="mb-7 flex items-center gap-1.5 text-[9px] font-bold text-slate-800">
              <span className="grid h-5 w-5 place-items-center rounded-md bg-indigo-600 text-white">
                <Radio size={11} />
              </span>{" "}
              GospelReach
            </div>
            {[
              [LayoutGrid, "Overview"],
              [FileText, "Content"],
              [Share2, "Campaigns"],
              [Compass, "Communities"],
              [BarChart3, "Analytics"],
            ].map(([Icon, label], i) => (
              <div
                key={label}
                className={`mb-1 flex items-center gap-2 rounded-md px-2 py-2 text-[8px] ${i === 0 ? "bg-indigo-50 font-semibold text-indigo-700" : "text-slate-400"}`}
              >
                <Icon size={11} />
                {label}
              </div>
            ))}
          </aside>
          <div className="min-w-0 flex-1 p-4 sm:p-5">
            <div className="flex items-center justify-between">
              <div>
                <p className="text-[8px] text-slate-400">YOUR WORKSPACE</p>
                <p className="mt-1 text-[13px] font-semibold text-slate-800">
                  Welcome to your overview
                </p>
              </div>
              <span className="rounded-md bg-indigo-600 px-2.5 py-2 text-[8px] font-semibold text-white">
                + Create post
              </span>
            </div>
            <div className="mt-5 grid grid-cols-3 gap-2">
              {[
                ["Content", "Organized"],
                ["Campaigns", "In one place"],
                ["Tasks", "Ready to review"],
              ].map(([a, b]) => (
                <div
                  key={a}
                  className="rounded-lg border border-slate-100 p-2.5"
                >
                  <p className="text-[8px] text-slate-400">{a}</p>
                  <p className="mt-2 text-[10px] font-semibold text-slate-700">
                    {b}
                  </p>
                </div>
              ))}
            </div>
            <div className="mt-3 grid gap-3 sm:grid-cols-[1.1fr_1fr]">
              <div className="rounded-lg border border-slate-100 p-3">
                <div className="flex justify-between">
                  <p className="text-[9px] font-semibold text-slate-700">
                    Recent content
                  </p>
                  <span className="text-[8px] text-indigo-600">View all</span>
                </div>
                <div className="mt-4 space-y-3">
                  {[
                    ["A message of hope", "Draft"],
                    ["Sunday gathering", "Draft"],
                    ["A moment of encouragement", "Draft"],
                  ].map(([a, b], i) => (
                    <div key={a} className="flex items-center gap-2">
                      <span
                        className={`grid h-7 w-7 shrink-0 place-items-center rounded ${i === 1 ? "bg-amber-50 text-amber-500" : "bg-indigo-50 text-indigo-500"}`}
                      >
                        <FileText size={12} />
                      </span>
                      <span className="min-w-0 flex-1">
                        <span className="block truncate text-[8px] font-semibold text-slate-700">
                          {a}
                        </span>
                        <span className="text-[7px] text-slate-400">
                          Content library
                        </span>
                      </span>
                      <span className="rounded bg-slate-100 px-1.5 py-1 text-[7px] text-slate-500">
                        {b}
                      </span>
                    </div>
                  ))}
                </div>
              </div>
              <div className="rounded-lg border border-slate-100 p-3">
                <p className="text-[9px] font-semibold text-slate-700">
                  Community discovery
                </p>
                <p className="mt-1 text-[7px] text-slate-400">
                  Find meaningful connections
                </p>
                <div className="mt-4 space-y-3">
                  {[
                    ["Prayer communities", "Community"],
                    ["Bible study groups", "Community"],
                    ["Christian fellowship", "Community"],
                  ].map(([a, b], i) => (
                    <div key={a} className="flex items-center gap-2">
                      <span
                        className={`grid h-7 w-7 place-items-center rounded-full ${i === 1 ? "bg-emerald-50 text-emerald-600" : "bg-indigo-50 text-indigo-500"}`}
                      >
                        <UsersRound size={12} />
                      </span>
                      <span className="min-w-0">
                        <span className="block truncate text-[8px] font-semibold text-slate-700">
                          {a}
                        </span>
                        <span className="text-[7px] text-slate-400">{b}</span>
                      </span>
                    </div>
                  ))}
                </div>
              </div>
            </div>
            <div className="mt-3 flex items-center gap-2 rounded-lg bg-indigo-50/70 px-3 py-2.5">
              <Sparkles size={12} className="text-indigo-500" />
              <p className="text-[8px] text-indigo-700">
                A clearer way to bring your team and message together.
              </p>
            </div>
          </div>
        </div>
      </div>
      <p className="relative mt-3 text-right text-[10px] text-slate-400">
        Illustrative preview · Features in development
      </p>
    </div>
  );
}

function Hero() {
  return (
    <section className="relative overflow-hidden bg-[#f8fafc]">
      <div className="mx-auto grid max-w-[1200px] items-center gap-14 px-5 pb-20 pt-16 sm:px-8 sm:pb-24 sm:pt-24 lg:grid-cols-[0.94fr_1.06fr] lg:gap-16 lg:pb-28 lg:pt-28">
        <div>
          <div className="inline-flex items-center gap-2 rounded-full border border-indigo-100 bg-white px-3 py-1.5 text-[11px] font-semibold text-indigo-600">
            <span className="h-1.5 w-1.5 rounded-full bg-indigo-500" /> MADE FOR
            MINISTRIES WITH A MESSAGE
          </div>
          <h1 className="mt-6 text-[38px] font-semibold leading-[1.13] tracking-[-0.045em] text-[#101828] sm:text-[48px] xl:text-[54px]">
            Your church’s message deserves a{" "}
            <span className="text-indigo-600">wider reach.</span>
          </h1>
          <p className="mt-6 max-w-[470px] text-[15px] leading-7 text-slate-500 sm:text-base">
            Discover relevant Christian communities, organize your content
            distribution and help your ministry reach beyond its existing
            audience.
          </p>
          <div className="mt-8 flex flex-wrap gap-3">
            <PrimaryLink />
            <Link
              to="/how-it-works"
              className="inline-flex items-center justify-center rounded-lg border border-slate-200 bg-white px-5 py-3.5 text-[13px] font-semibold text-slate-700 transition hover:border-indigo-200 hover:text-indigo-600"
            >
              See how it works
            </Link>
          </div>
          <div className="mt-8 flex items-center gap-2 text-[12px] text-slate-500">
            <ShieldCheck size={16} className="text-indigo-500" /> Built for
            thoughtful, team-led sharing
          </div>
        </div>
        <DashboardPreview />
      </div>
    </section>
  );
}

function Intro() {
  return (
    <section className="border-y border-slate-200/80 bg-white">
      <div className="mx-auto grid max-w-[1200px] gap-6 px-5 py-16 sm:px-8 lg:grid-cols-[1fr_1.1fr] lg:gap-20 lg:py-20">
        <div>
          <Eyebrow>THE CHALLENGE</Eyebrow>
          <h2 className="mt-3 max-w-[430px] text-[29px] font-semibold leading-tight tracking-[-0.035em] text-[#101828] sm:text-[34px]">
            Posting is just the beginning.
          </h2>
        </div>
        <div>
          <p className="text-[15px] leading-7 text-slate-500">
            Your messages have the power to encourage people far beyond your
            existing followers. But finding the right communities and
            coordinating every share can take time your team doesn’t have.
          </p>
          <p className="mt-4 text-[15px] font-medium leading-7 text-slate-700">
            GospelReach is being built to make that journey simpler, together.
          </p>
        </div>
      </div>
    </section>
  );
}
function Features({ full = false }) {
  return (
    <section id="features" className="bg-[#f8fafc] py-20 sm:py-24">
      <div className="mx-auto max-w-[1200px] px-5 sm:px-8">
        <div className="max-w-[650px]">
          <Eyebrow>ONE CONNECTED WORKSPACE</Eyebrow>
          <h2 className="mt-3 text-[29px] font-semibold leading-tight tracking-[-0.035em] text-[#101828] sm:text-[36px]">
            Everything your media team needs in one place.
          </h2>
          <p className="mt-4 text-[15px] leading-7 text-slate-500">
            A thoughtful way to move from creating a message to sharing it with
            the right communities.
          </p>
        </div>
        <div className="mt-10 grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
          {features.map(({ icon: Icon, title, text }, i) => (
            <article
              key={title}
              className="rounded-xl border border-slate-200 bg-white p-6 shadow-[0_2px_8px_rgba(16,24,40,0.02)]"
            >
              <span
                className={`grid h-11 w-11 place-items-center rounded-xl ${i === 1 ? "bg-emerald-50 text-emerald-600" : i === 2 ? "bg-amber-50 text-amber-600" : "bg-indigo-50 text-indigo-600"}`}
              >
                <Icon size={20} />
              </span>
              <h3 className="mt-6 text-[15px] font-semibold text-slate-900">
                {title}
              </h3>
              <p className="mt-3 text-[13px] leading-6 text-slate-500">
                {text}
              </p>
            </article>
          ))}
        </div>
        <p className="mt-5 text-xs text-slate-400">
          Content, discovery, campaigns and analytics features are in
          development.
        </p>
        {!full && (
          <Link
            to="/features"
            className="mt-6 inline-flex items-center gap-2 text-[13px] font-semibold text-indigo-600 hover:text-indigo-800"
          >
            Explore the features <ArrowRight size={15} />
          </Link>
        )}
      </div>
    </section>
  );
}
function HowItWorks({ full = false }) {
  return (
    <section id="how-it-works" className="bg-white py-20 sm:py-24">
      <div className="mx-auto max-w-[1200px] px-5 sm:px-8">
        <div className="flex flex-wrap items-end justify-between gap-4">
          <div>
            <Eyebrow>SIMPLE BY DESIGN</Eyebrow>
            <h2 className="mt-3 text-[29px] font-semibold tracking-[-0.035em] text-[#101828] sm:text-[36px]">
              A little more reach, step by step.
            </h2>
            <p className="mt-3 text-[15px] leading-7 text-slate-500">
              From your church to the communities you hope to reach.
            </p>
          </div>
          {!full && (
            <Link
              to="/how-it-works"
              className="inline-flex items-center gap-2 text-[13px] font-semibold text-indigo-600"
            >
              See how it works <ArrowRight size={15} />
            </Link>
          )}
        </div>
        <div className="mt-12 grid gap-7 sm:grid-cols-2 lg:grid-cols-4">
          {steps.map(([title, text], i) => (
            <div key={title}>
              <div className="flex items-center gap-3">
                <span className="grid h-10 w-10 shrink-0 place-items-center rounded-full border border-indigo-100 bg-indigo-50 text-xs font-bold text-indigo-600">
                  0{i + 1}
                </span>
                <span className="h-px w-full bg-slate-100" />
              </div>
              <h3 className="mt-5 text-[15px] font-semibold text-slate-900">
                {title}
              </h3>
              <p className="mt-2 max-w-[230px] text-[13px] leading-6 text-slate-500">
                {text}
              </p>
            </div>
          ))}
        </div>
        <div className="mt-10 flex items-start gap-3 rounded-xl border border-indigo-100 bg-indigo-50/50 p-4 text-[13px] leading-6 text-slate-600">
          <ShieldCheck size={18} className="mt-0.5 shrink-0 text-indigo-600" />
          <p>
            <strong className="text-slate-700">Sharing with care.</strong>{" "}
            Facebook Group sharing is assisted: your team reviews the group’s
            rules and shares manually. These workflow features are still in
            development.
          </p>
        </div>
      </div>
    </section>
  );
}
function Pricing({ full = false }) {
  return (
    <section id="pricing" className="bg-[#f8fafc] py-20 sm:py-24">
      <div className="mx-auto max-w-[1200px] px-5 sm:px-8">
        <div className="text-center">
          <Eyebrow>PLANS FOR YOUR MINISTRY</Eyebrow>
          <h2 className="mt-3 text-[29px] font-semibold tracking-[-0.035em] text-[#101828] sm:text-[36px]">
            Room to grow, together.
          </h2>
          <p className="mx-auto mt-4 max-w-[600px] text-[15px] leading-7 text-slate-500">
            From a small media team to a growing ministry, GospelReach is
            designed to grow with you.
          </p>
        </div>
        <div className="mt-10 grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
          {plans.map(({ name, description, points }) => (
            <article
              key={name}
              className={`flex flex-col rounded-xl border bg-white p-6 ${name === "Growth" ? "border-indigo-300 shadow-[0_8px_24px_rgba(79,70,229,0.08)]" : "border-slate-200"}`}
            >
              <div className="flex items-center justify-between">
                <h3 className="font-semibold text-slate-900">{name}</h3>
                {name === "Growth" && (
                  <span className="rounded-full bg-indigo-50 px-2 py-1 text-[10px] font-semibold text-indigo-600">
                    PLANNED
                  </span>
                )}
              </div>
              <p className="mt-3 min-h-[48px] text-[13px] leading-6 text-slate-500">
                {description}
              </p>
              <p className="mt-5 text-sm font-semibold text-slate-700">
                Pricing to be announced
              </p>
              <div className="my-5 h-px bg-slate-100" />
              <ul className="flex-1 space-y-3">
                {points.map((point) => (
                  <li
                    key={point}
                    className="flex gap-2 text-[12px] leading-5 text-slate-600"
                  >
                    <Check
                      size={15}
                      className="mt-0.5 shrink-0 text-indigo-600"
                    />
                    {point}
                  </li>
                ))}
              </ul>
            </article>
          ))}
        </div>
        <p className="mt-5 text-center text-xs leading-5 text-slate-400">
          Plans, limits and billing are in development and are not yet
          available.
        </p>
        {!full && (
          <div className="mt-6 text-center">
            <Link
              to="/pricing"
              className="inline-flex items-center gap-2 text-[13px] font-semibold text-indigo-600"
            >
              View plan details <ArrowRight size={15} />
            </Link>
          </div>
        )}
      </div>
    </section>
  );
}
function FinalCta() {
  return (
    <section className="bg-white px-5 py-16 sm:px-8 sm:py-20">
      <div className="relative mx-auto overflow-hidden rounded-2xl bg-[#101828] px-6 py-12 text-center sm:px-12 sm:py-16">
        <div className="absolute -left-16 -top-24 h-60 w-60 rounded-full bg-indigo-600/15 blur-3xl" />
        <div className="relative">
          <p className="text-[11px] font-bold uppercase tracking-[0.16em] text-indigo-300">
            YOUR MESSAGE MATTERS
          </p>
          <h2 className="mx-auto mt-4 max-w-[650px] text-[29px] font-semibold leading-tight tracking-[-0.035em] text-white sm:text-[38px]">
            Give every message an opportunity to reach further.
          </h2>
          <p className="mx-auto mt-4 max-w-[520px] text-[14px] leading-7 text-slate-300">
            Build a more intentional way to organize your ministry’s digital
            outreach.
          </p>
          <div className="mt-7">
            <PrimaryLink light>Start with GospelReach</PrimaryLink>
          </div>
        </div>
      </div>
    </section>
  );
}
export function Footer() {
  return (
    <footer className="border-t border-slate-200 bg-white">
      <div className="mx-auto max-w-[1200px] px-5 pb-6 pt-14 sm:px-8">
        <div className="grid gap-10 sm:grid-cols-2 lg:grid-cols-[2fr_1fr_1fr_1fr]">
          <div>
            <Brand />
            <p className="mt-4 max-w-[260px] text-[13px] leading-6 text-slate-500">
              One message. More communities. Greater reach.
            </p>
          </div>
          <div>
            <h3 className="text-xs font-semibold text-slate-900">Explore</h3>
            <div className="mt-4 flex flex-col gap-3 text-[13px] text-slate-500">
              <Link to="/features">Features</Link>
              <Link to="/how-it-works">How it works</Link>
              <Link to="/pricing">Pricing</Link>
            </div>
          </div>
          <div>
            <h3 className="text-xs font-semibold text-slate-900">
              GospelReach
            </h3>
            <div className="mt-4 flex flex-col gap-3 text-[13px] text-slate-500">
              <Link to="/about">About</Link>
              <Link to="/login">Log in</Link>
              <Link to="/register">Get started</Link>
            </div>
          </div>
          <div>
            <h3 className="text-xs font-semibold text-slate-900">Legal</h3>
            <div className="mt-4 flex flex-col gap-3 text-[13px] text-slate-500">
              <Link to="/privacy">Privacy policy</Link>
              <Link to="/terms">Terms of service</Link>
            </div>
          </div>
        </div>
        <div className="mt-12 flex flex-wrap items-center justify-between gap-2 border-t border-slate-100 pt-6 text-[11px] text-slate-400">
          <span>
            © GospelReach. All rights reserved.
          </span>
          <span>Made for messages that matter.</span>
        </div>
      </div>
    </footer>
  );
}
function Layout({ children }) {
  return (
    <>
      <Header />
      <main>{children}</main>
      <Footer />
    </>
  );
}
export function Home() {
  return (
    <Layout>
      <Hero />
      <Intro />
      <Features />
      <HowItWorks />
      <Pricing />
      <FinalCta />
    </Layout>
  );
}
function PageHeading({ eyebrow, title, text }) {
  return (
    <section className="mx-auto max-w-[1200px] px-5 pb-8 pt-16 sm:px-8 sm:pt-24">
      <Eyebrow>{eyebrow}</Eyebrow>
      <h1 className="mt-4 max-w-3xl text-4xl font-semibold tracking-[-0.04em] text-[#101828] sm:text-5xl">
        {title}
      </h1>
      <p className="mt-5 max-w-2xl text-[15px] leading-7 text-slate-500">
        {text}
      </p>
    </section>
  );
}
export function FeaturesPage() {
  return (
    <Layout>
      <PageHeading
        eyebrow="FEATURES"
        title="Bring your message and your team together."
        text="GospelReach is being built to help your ministry organize its content and share with intention."
      />
      <Features full />
      <FinalCta />
    </Layout>
  );
}
export function HowPage() {
  return (
    <Layout>
      <PageHeading
        eyebrow="HOW IT WORKS"
        title="A more thoughtful path to wider reach."
        text="A simple, team-led workflow for getting your church’s messages to relevant communities."
      />
      <HowItWorks full />
      <FinalCta />
    </Layout>
  );
}
export function PricingPage() {
  return (
    <Layout>
      <PageHeading
        eyebrow="PRICING"
        title="A plan for every stage of your ministry."
        text="Explore the planned GospelReach tiers. Pricing and billing have not been announced."
      />
      <Pricing full />
      <FinalCta />
    </Layout>
  );
}
export function AboutPage() {
  return (
    <Layout>
      <PageHeading
        eyebrow="ABOUT GOSPELREACH"
        title="One message. More communities. Greater reach."
        text="GospelReach is an independent platform being built for churches and Christian ministries of every size."
      />
      <section className="mx-auto max-w-[1200px] px-5 py-14 sm:px-8">
        <div className="grid gap-6 md:grid-cols-3">
          {[
            [
              Globe2,
              "Our vision",
              "Help meaningful messages reach relevant communities beyond an existing audience.",
            ],
            [
              UsersRound,
              "Built for teams",
              "Bring church leaders, administrators and media teams together in one workspace.",
            ],
            [
              ShieldCheck,
              "Thoughtful by design",
              "Support responsible, team-led sharing that respects community rules and platform policies.",
            ],
          ].map(([Icon, title, text]) => (
            <article
              key={title}
              className="rounded-xl border border-slate-200 bg-white p-7"
            >
              <Icon size={22} className="text-indigo-600" />
              <h2 className="mt-5 font-semibold">{title}</h2>
              <p className="mt-3 text-sm leading-6 text-slate-500">{text}</p>
            </article>
          ))}
        </div>
      </section>
      <FinalCta />
    </Layout>
  );
}
export function LegalPage({ type }) {
  const privacy = type === "privacy";
  return (
    <Layout>
      <PageHeading
        eyebrow="LEGAL"
        title={privacy ? "Privacy policy" : "Terms of service"}
        text="This document is not yet available."
      />
      <section className="mx-auto max-w-[1200px] px-5 pb-24 pt-6 sm:px-8">
        <div className="max-w-2xl rounded-xl border border-amber-200 bg-amber-50 p-6 text-sm leading-7 text-amber-900">
          {privacy
            ? "The privacy policy is pending preparation and review. Please do not submit personal information until it has been published."
            : "The terms of service are pending preparation and review. No terms have been approved or published yet."}
        </div>
      </section>
    </Layout>
  );
}
