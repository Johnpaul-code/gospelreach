import { useEffect, useState } from "react";
import { Link, useNavigate } from "react-router-dom";
import {
  ArrowLeft,
  ArrowRight,
  CheckCircle2,
  LoaderCircle,
  MailCheck,
  ShieldCheck,
} from "lucide-react";
import { request } from "../services/api";
import {
  AuthLayout,
  Notice,
  inputClass,
  primaryClass,
} from "../components/AuthLayout";

const field =
  "mt-1.5 w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm outline-none focus:border-indigo-500 focus:ring-2 focus:ring-indigo-100";
const button =
  "rounded-lg bg-indigo-600 px-4 py-2.5 text-sm font-semibold text-white disabled:opacity-50";
function Shell({ Header, title, children }) {
  return (
    <>
      <Header />
      <main className="mx-auto max-w-md px-5 py-14">
        <div className="rounded-2xl border border-slate-200 bg-white p-7 shadow-sm">
          <h1 className="text-2xl font-semibold">{title}</h1>
          {children}
        </div>
      </main>
    </>
  );
}
function Input({ label, type = "text", value, onChange, autoComplete }) {
  return (
    <label className="block text-sm font-medium">
      {label}
      <input
        className={field}
        type={type}
        value={value}
        onChange={onChange}
        autoComplete={autoComplete}
        required
      />
    </label>
  );
}
export function ForgotPassword() {
  const [email, setEmail] = useState("");
  const [error, setError] = useState("");
  const [message, setMessage] = useState("");
  const [busy, setBusy] = useState(false);
  async function submit(e) {
    e.preventDefault();
    setBusy(true);
    setError("");
    setMessage("");
    try {
      const data = await request("/forgot-password", {
        method: "POST",
        body: { email },
      });
      setMessage(data.message);
    } catch (err) {
      setError(err.message);
    } finally {
      setBusy(false);
    }
  }
  return (
    <AuthLayout
      eyebrow="ACCOUNT RECOVERY"
      title="Reset your password"
      subtitle="Enter the email associated with your account. We’ll help you get back to your workspace."
    >
      <form onSubmit={submit} className="space-y-5" aria-busy={busy}>
        <div>
          <label
            htmlFor="recovery-email"
            className="text-[13px] font-semibold text-slate-700"
          >
            Email
          </label>
          <input
            id="recovery-email"
            className={inputClass}
            type="email"
            placeholder="you@example.com"
            value={email}
            onChange={(e) => setEmail(e.target.value)}
            autoComplete="email"
            required
            disabled={busy}
          />
        </div>
        <Notice error={error} message={message} />
        <button className={primaryClass} disabled={busy}>
          {busy ? (
            <>
              <LoaderCircle size={16} className="animate-spin" /> Sending
              request…
            </>
          ) : (
            <>
              Send reset link <ArrowRight size={16} />
            </>
          )}
        </button>
      </form>
      <p className="mt-5 text-xs leading-5 text-slate-400">
        If an account exists, a reset link may be sent. Delivery depends on the
        configured email service.
      </p>
      <Link
        to="/login"
        className="mt-7 inline-flex items-center gap-2 text-[13px] font-semibold text-indigo-600 hover:text-indigo-800"
      >
        <ArrowLeft size={15} /> Back to login
      </Link>
    </AuthLayout>
  );
}
export function ResetPassword() {
  const [params] = useState(() => {
    const query = new URLSearchParams(window.location.search);
    return { token: query.get("token") || "", email: query.get("email") || "" };
  });
  useEffect(() => {
    window.history.replaceState(null, "", window.location.pathname);
  }, []);
  const [password, setPassword] = useState("");
  const [confirmation, setConfirmation] = useState("");
  const [error, setError] = useState("");
  const [message, setMessage] = useState("");
  const [busy, setBusy] = useState(false);
  const [show, setShow] = useState(false);
  async function submit(e) {
    e.preventDefault();
    setError("");
    if (password.length < 8) {
      setError("Use at least 8 characters for your password.");
      return;
    }
    if (password !== confirmation) {
      setError("Passwords do not match.");
      return;
    }
    setBusy(true);
    try {
      const data = await request("/reset-password", {
        method: "POST",
        body: { ...params, password, password_confirmation: confirmation },
      });
      setMessage(data.message);
      setPassword("");
      setConfirmation("");
    } catch (err) {
      setError(err.message);
    } finally {
      setBusy(false);
    }
  }
  return (
    <AuthLayout
      eyebrow="ACCOUNT RECOVERY"
      title="Choose a new password"
      subtitle="Choose a secure password you haven’t used before."
    >
      {!params.token || !params.email ? (
        <Notice error="This reset link is incomplete. Request another link." />
      ) : message ? (
        <div className="space-y-5">
          <div className="grid h-12 w-12 place-items-center rounded-xl bg-emerald-50 text-emerald-600">
            <CheckCircle2 size={23} />
          </div>
          <Notice message={message} />
        </div>
      ) : (
        <form onSubmit={submit} className="space-y-4" aria-busy={busy}>
          <div>
            <label
              htmlFor="new-password"
              className="text-[13px] font-semibold text-slate-700"
            >
              New password
            </label>
            <input
              id="new-password"
              className={inputClass}
              type={show ? "text" : "password"}
              placeholder="At least 8 characters"
              value={password}
              onChange={(e) => setPassword(e.target.value)}
              autoComplete="new-password"
              aria-describedby="reset-help"
              required
              disabled={busy}
            />
            <p id="reset-help" className="mt-1.5 text-xs text-slate-400">
              Use at least 8 characters.
            </p>
          </div>
          <div>
            <label
              htmlFor="confirm-new-password"
              className="text-[13px] font-semibold text-slate-700"
            >
              Confirm password
            </label>
            <input
              id="confirm-new-password"
              className={inputClass}
              type={show ? "text" : "password"}
              placeholder="Re-enter your password"
              value={confirmation}
              onChange={(e) => setConfirmation(e.target.value)}
              autoComplete="new-password"
              required
              disabled={busy}
            />
          </div>
          <label className="flex items-center gap-2 text-[13px] text-slate-500">
            <input
              type="checkbox"
              checked={show}
              onChange={(e) => setShow(e.target.checked)}
              className="accent-indigo-600"
            />{" "}
            Show passwords
          </label>
          <Notice error={error} />
          <button className={primaryClass} disabled={busy}>
            {busy ? (
              <>
                <LoaderCircle size={16} className="animate-spin" /> Resetting
                password…
              </>
            ) : (
              <>
                Reset password <ArrowRight size={16} />
              </>
            )}
          </button>
        </form>
      )}
      <Link
        to="/login"
        className="mt-7 inline-flex items-center gap-2 text-[13px] font-semibold text-indigo-600 hover:text-indigo-800"
      >
        <ArrowLeft size={15} /> Back to login
      </Link>
    </AuthLayout>
  );
}
export function EmailVerified() {
  return (
    <AuthLayout
      eyebrow="EMAIL VERIFICATION"
      title="Email verified"
      subtitle="Your email verification link has been processed."
    >
      <div className="grid h-12 w-12 place-items-center rounded-xl bg-emerald-50 text-emerald-600">
        <MailCheck size={24} />
      </div>
      <p className="mt-5 text-sm leading-6 text-slate-600">
        If you followed a valid verification link, your email is verified.
        Return to your workspace or log in to continue.
      </p>
      <div className="mt-7">
        <Link to="/dashboard" className={primaryClass}>
          Go to workspace <ArrowRight size={16} />
        </Link>
      </div>
      <p className="mt-5 text-center text-[13px] text-slate-500">
        Need to sign in?{" "}
        <Link to="/login" className="font-semibold text-indigo-600">
          Log in
        </Link>
      </p>
    </AuthLayout>
  );
}
export function Profile({ Header, session, onUpdate, onLogout }) {
  const navigate = useNavigate();
  const [name, setName] = useState(session.user.name);
  const [email, setEmail] = useState(session.user.email);
  const [current, setCurrent] = useState("");
  const [password, setPassword] = useState("");
  const [confirm, setConfirm] = useState("");
  const [error, setError] = useState("");
  const [message, setMessage] = useState("");
  const [busy, setBusy] = useState(false);
  async function submit(e) {
    e.preventDefault();
    setBusy(true);
    setError("");
    setMessage("");
    try {
      const body = { name, email, current_password: current };
      if (password) {
        body.password = password;
        body.password_confirmation = confirm;
      }
      const data = await request("/profile", {
        method: "PATCH",
        token: session.token,
        body,
      });
      if (data.reauthenticate) {
        onLogout();
        navigate("/login", {
          state: {
            notice:
              data.verification_email_queued === false
                ? "Your profile was updated, but the verification email could not be queued. Log in and try resending it."
                : "Your profile was updated. Please log in again.",
          },
        });
        return;
      }
      onUpdate({ ...data, token: session.token });
      setMessage("Profile updated.");
      setCurrent("");
    } catch (err) {
      setError(err.message);
    } finally {
      setBusy(false);
    }
  }
  return (
    <Shell Header={Header} title="Your profile">
      <p className="mt-2 text-sm text-slate-500">
        Changing your email or password signs out all sessions. Your new email
        must be verified.
      </p>
      <form onSubmit={submit} className="mt-6 space-y-4">
        <Input
          label="Full name"
          value={name}
          onChange={(e) => setName(e.target.value)}
        />
        <Input
          label="Email"
          type="email"
          value={email}
          onChange={(e) => setEmail(e.target.value)}
        />
        <Input
          label="Current password"
          type="password"
          value={current}
          onChange={(e) => setCurrent(e.target.value)}
          autoComplete="current-password"
        />
        <label className="block text-sm font-medium">
          New password (optional)
          <input
            className={field}
            type="password"
            value={password}
            onChange={(e) => setPassword(e.target.value)}
            autoComplete="new-password"
          />
        </label>
        {password && (
          <Input
            label="Confirm new password"
            type="password"
            value={confirm}
            onChange={(e) => setConfirm(e.target.value)}
            autoComplete="new-password"
          />
        )}
        <button className={button} disabled={busy}>
          Save profile
        </button>
      </form>
      <Notice error={error} message={message} />
      <Link
        to="/dashboard"
        className="mt-5 inline-block text-sm text-indigo-600"
      >
        Back to workspace
      </Link>
    </Shell>
  );
}
export function VerifyNotice({ session }) {
  const [message, setMessage] = useState("");
  const [error, setError] = useState("");
  const [busy, setBusy] = useState(false);
  async function resend() {
    setBusy(true);
    setError("");
    setMessage("");
    try {
      const data = await request("/email/verification-notification", {
        method: "POST",
        token: session.token,
      });
      setMessage(data.message);
    } catch (err) {
      setError(err.message);
    } finally {
      setBusy(false);
    }
  }
  if (session.user.email_verified_at) return null;
  return (
    <div className="mt-6 rounded-xl border border-amber-200 bg-amber-50 p-5 text-sm">
      <p>
        <ShieldCheck size={17} className="mr-2 inline text-amber-700" />
        Verify your email to access your church workspace.{" "}
        {session.verification_email_queued === false
          ? "We could not queue a verification email. Please try again below."
          : session.verification_email_queued === true
            ? "A verification email is queued. Check your inbox and follow the link."
            : "Check your inbox for the verification link, or request another email below."}
      </p>
      <button
        className="mt-3 font-semibold text-indigo-700"
        disabled={busy}
        onClick={resend}
      >
        {busy ? "Queueing verification email…" : "Resend verification email"}
      </button>
      <Notice error={error} message={message} />
    </div>
  );
}
