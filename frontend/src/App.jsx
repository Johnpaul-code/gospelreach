import { useEffect, useState } from "react";
import {
  BrowserRouter,
  Link,
  Navigate,
  Route,
  Routes,
  useNavigate,
  useLocation,
} from "react-router-dom";
import { LogOut } from "lucide-react";
import {
  Header,
  Home,
  FeaturesPage,
  HowPage,
  PricingPage,
  AboutPage,
  LegalPage,
} from "./pages/Marketing";
import { request } from "./services/api";
import { AuthForm } from "./pages/AuthForm";
import {
  EmailVerified,
  ForgotPassword,
  Profile,
  ResetPassword,
  VerifyNotice,
} from "./pages/AccountPages";

function Dashboard({ session, setSession }) {
  const navigate = useNavigate();
  const location = useLocation();
  async function logout() {
    try {
      await request("/logout", { method: "POST", token: session.token });
    } catch {
      /* Clear the local session even if the server is unavailable. */
    }
    sessionStorage.removeItem("gospelreach_session");
    setSession(null);
    navigate("/login");
  }
  return (
    <>
      <Header />
      <main className="mx-auto max-w-6xl px-5 py-12">
        <div className="flex flex-wrap items-start justify-between gap-4">
          <div>
            <p className="text-sm font-medium text-indigo-600">
              YOUR WORKSPACE
            </p>
            <h1 className="mt-2 text-3xl font-semibold tracking-tight">
              Welcome, {session.user.name}.
            </h1>
            <p className="mt-2 text-slate-500">
              {session.churches[0]?.name || "Your workspace"} ·{" "}
              {session.churches[0]?.country}
            </p>
          </div>
          <button
            onClick={logout}
            className="flex items-center gap-2 rounded-lg border border-slate-200 bg-white px-4 py-2 text-sm font-medium"
          >
            <LogOut size={16} /> Log out
          </button>
        </div>
        {location.state?.notice && <p role="status" className="mt-5 rounded-lg bg-indigo-50 p-4 text-sm text-indigo-800">{location.state.notice}</p>}
        <VerifyNotice session={session} />
        <Link
          to="/profile"
          className="mt-6 inline-block text-sm font-semibold text-indigo-600"
        >
          Manage profile
        </Link>
        <div className="mt-10 rounded-xl border border-slate-200 bg-white p-7">
          <h2 className="font-semibold">Your workspace is ready</h2>
          <p className="mt-2 text-sm leading-6 text-slate-500">
            Content, campaigns and community discovery are being developed. This
            page shows your actual account and church, not sample statistics.
          </p>
        </div>
      </main>
    </>
  );
}
export default function App() {
  const [session, setSession] = useState(null);
  const [loading, setLoading] = useState(() =>
    Boolean(sessionStorage.getItem("gospelreach_session")),
  );
  useEffect(() => {
    const token = sessionStorage.getItem("gospelreach_session");
    if (!token) return;
    request("/me", { token })
      .then((data) => setSession({ ...data, token }))
      .catch(() => sessionStorage.removeItem("gospelreach_session"))
      .finally(() => setLoading(false));
  }, []);
  function onAuth(data) {
    sessionStorage.setItem("gospelreach_session", data.token);
    setSession(data);
  }
  function clearSession() {
    sessionStorage.removeItem("gospelreach_session");
    setSession(null);
  }
  return (
    <BrowserRouter>
      <Routes>
        <Route path="/" element={<Home />} />
        <Route path="/features" element={<FeaturesPage />} />
        <Route path="/how-it-works" element={<HowPage />} />
        <Route path="/pricing" element={<PricingPage />} />
        <Route path="/about" element={<AboutPage />} />
        <Route path="/privacy" element={<LegalPage type="privacy" />} />
        <Route path="/terms" element={<LegalPage type="terms" />} />
        <Route
          path="/login"
          element={<AuthForm key="login" onAuth={onAuth} />}
        />
        <Route
          path="/register"
          element={<AuthForm key="register" register onAuth={onAuth} />}
        />
        <Route
          path="/forgot-password"
          element={<ForgotPassword Header={Header} />}
        />
        <Route
          path="/reset-password"
          element={<ResetPassword Header={Header} />}
        />
        <Route
          path="/email-verified"
          element={<EmailVerified Header={Header} />}
        />
        <Route
          path="/profile"
          element={
            loading ? (
              <p className="p-8">Loading…</p>
            ) : session ? (
              <Profile
                Header={Header}
                session={session}
                onUpdate={setSession}
                onLogout={clearSession}
              />
            ) : (
              <Navigate to="/login" replace />
            )
          }
        />
        <Route
          path="/dashboard"
          element={
            loading ? (
              <p className="p-8">Loading…</p>
            ) : session ? (
              <Dashboard session={session} setSession={setSession} />
            ) : (
              <Navigate to="/login" replace />
            )
          }
        />
        <Route path="*" element={<Navigate to="/" replace />} />
      </Routes>
    </BrowserRouter>
  );
}
