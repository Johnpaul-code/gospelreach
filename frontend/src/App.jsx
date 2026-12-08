import { useEffect, useState } from "react";
import {
  BrowserRouter,
  Navigate,
  Route,
  Routes,
} from "react-router-dom";
import { Dashboard } from "./pages/Dashboard";
import { Onboarding } from "./pages/Onboarding";
import { VerificationGate } from "./pages/VerificationGate";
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
} from "./pages/AccountPages";

function AuthenticatedApp() {
  const [session, setSession] = useState(null);
  const [sessionError, setSessionError] = useState("");
  const [retry, setRetry] = useState(0);
  const [loading, setLoading] = useState(() =>
    Boolean(sessionStorage.getItem("gospelreach_session")),
  );
  useEffect(() => {
    const token = sessionStorage.getItem("gospelreach_session");
    if (!token) return;
    request("/me", { token })
      .then((data) => { setSession({ ...data, token }); setSessionError(""); })
      .catch((error) => {
        if (error.status === 401) { sessionStorage.removeItem("gospelreach_session"); setSession(null); }
        else setSessionError("We could not load your workspace. Please try again.");
      })
      .finally(() => setLoading(false));
  }, [retry]);
  function onAuth(data) {
    setSessionError("");
    sessionStorage.setItem("gospelreach_session", data.token);
    setSession(data);
  }
  function clearSession() {
    sessionStorage.removeItem("gospelreach_session");
    setSession(null);
  }
  const workspaceError = <div className="p-8"><p role="alert">{sessionError}</p><button className="mt-3 font-semibold text-indigo-600" onClick={() => { setLoading(true); setRetry(current => current + 1); }}>Try again</button></div>;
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
            ) : sessionError ? workspaceError : session ? (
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
          path="/onboarding"
          element={loading ? <p className="p-8" role="status">Loading workspace…</p> : sessionError ? workspaceError : session ? <Onboarding session={session} setSession={setSession} /> : <Navigate to="/login" replace />}
        />
        <Route
          path="/dashboard"
          element={
            loading ? (
              <p className="p-8">Loading…</p>
            ) : sessionError ? workspaceError : session ? (
              !session.user.email_verified_at
                ? <VerificationGate session={session} setSession={setSession} />
                : session.churches[0] && !session.churches[0].onboarding_completed_at
                  ? <Navigate to="/onboarding" replace />
                  : <Dashboard session={session} setSession={setSession} />
            ) : (
              <Navigate to="/login" replace />
            )
          }
        />
        <Route path="/dashboard/*" element={loading ? <p className="p-8" role="status">Loading workspace…</p> : sessionError ? workspaceError : !session ? <Navigate to="/login" replace /> : !session.user.email_verified_at ? <VerificationGate session={session} setSession={setSession} /> : session.churches[0] && !session.churches[0].onboarding_completed_at ? <Navigate to="/onboarding" replace /> : <Dashboard session={session} setSession={setSession} />} />
        <Route path="*" element={<Navigate to="/" replace />} />
      </Routes>
    </BrowserRouter>
  );
}

// This branch is compiled out of every Vite build. It is not controlled
// by a deploy-time flag, and never initializes the real session or API client.
export default function App() {
  const path = window.location.pathname;
  if (__GOSPEL_REVIEW_DEV__ && (path === "/preview-dashboard" || path === "/preview-onboarding" || (__GOSPEL_REVIEW_ROOT__ && path === "/"))) {
    const demo = {
      user: { name: "Demo User", email_verified_at: "demo" },
      churches: [{ name: "Hope Community Church (Demo)", country: "Ghana", location: "Example City", description: "A fictional ministry for visual review.", website: "https://example.org", pivot: { role: "owner" } }],
    };
    return <BrowserRouter>{path === "/preview-onboarding" ? <Onboarding session={demo} preview /> : <Dashboard session={demo} preview />}</BrowserRouter>;
  }
  return <AuthenticatedApp />;
}
