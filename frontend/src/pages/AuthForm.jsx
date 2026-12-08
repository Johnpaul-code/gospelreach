import { useRef, useState } from "react";
import countries from "country-list/data.json";
import { Link, useLocation, useNavigate } from "react-router-dom";
import { ArrowRight, Eye, EyeOff, LoaderCircle } from "lucide-react";
import {
  AuthLayout,
  inputClass,
  Notice,
  primaryClass,
} from "../components/AuthLayout";
import { request } from "../services/api";

const registerFields = [
  ["name", "Full name", "text", "Your full name", "name"],
  ["email", "Email", "email", "you@example.com", "email"],
  [
    "church_name",
    "Church name",
    "text",
    "Your church or ministry",
    "organization",
  ],
  ["country", "Country", "select", "Select your country", "off"],
  ["password", "Password", "password", "Create a password", "new-password"],
  [
    "password_confirmation",
    "Confirm password",
    "password",
    "Re-enter your password",
    "new-password",
  ],
];
const loginFields = [
  ["email", "Email", "email", "you@example.com", "email"],
  [
    "password",
    "Password",
    "password",
    "Enter your password",
    "current-password",
  ],
];
function validate(values, register) {
  const errors = {};
  if (register && !values.name?.trim()) errors.name = "Enter your full name.";
  if (!values.email?.trim()) errors.email = "Enter your email address.";
  else if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(values.email.trim()))
    errors.email = "Enter a valid email address.";
  if (register && !values.church_name?.trim())
    errors.church_name = "Enter your church or ministry name.";
  if (register && !values.country?.trim())
    errors.country = "Select your country.";
  if (!values.password) errors.password = "Enter your password.";
  else if (register && values.password.length < 8)
    errors.password = "Use at least 8 characters.";
  if (register && !values.password_confirmation)
    errors.password_confirmation = "Confirm your password.";
  else if (register && values.password !== values.password_confirmation)
    errors.password_confirmation = "Passwords do not match.";
  if (register && !values.terms)
    errors.terms = "Please accept the terms to continue.";
  return errors;
}
export function AuthForm({ register, onAuth }) {
  const navigate = useNavigate();
  const location = useLocation();
  const [values, setValues] = useState({});
  const [errors, setErrors] = useState({});
  const [error, setError] = useState("");
  const [busy, setBusy] = useState(false);
  const [show, setShow] = useState(false);
  const [countrySearch, setCountrySearch] = useState("");
  const submitting = useRef(false);
  const fields = register ? registerFields : loginFields;
  async function submit(e) {
    e.preventDefault();
    if (submitting.current) return;
    setError("");
    const next = validate(values, register);
    setErrors(next);
    if (Object.keys(next).length) return;
    submitting.current = true;
    setBusy(true);
    try {
      const data = await request(register ? "/register" : "/login", {
        method: "POST",
        body: values,
      });
      onAuth(data);
      navigate("/dashboard", { state: register ? { notice: "Account created successfully. Please verify your email to continue." } : null });
    } catch (err) {
      if (register && err.status === 422 && Object.keys(err.errors).length) {
        const fieldErrors = {};
        for (const [field, messages] of Object.entries(err.errors)) {
          if (registerFields.some(([name]) => name === field) || field === "terms") {
            fieldErrors[field] = field === "email" && messages.some(message => message.toLowerCase().includes("taken"))
              ? "This email address is already registered. Try logging in instead."
              : messages[0];
          }
        }
        setErrors(fieldErrors);
        setError("Please correct the highlighted fields.");
      } else setError(err.message);
    } finally {
      submitting.current = false;
      setBusy(false);
    }
  }
  return (
    <AuthLayout
      eyebrow={register ? "GET STARTED" : "WELCOME BACK"}
      title={register ? "Create your workspace" : "Welcome back"}
      subtitle={
        register
          ? "Bring your church and your team together in one place."
          : "Log in to continue to your church workspace."
      }
    >
      {location.state?.notice && (
        <div className="mb-5">
          <Notice message={location.state.notice} />
        </div>
      )}
      <form onSubmit={submit} noValidate className="space-y-4" aria-busy={busy}>
        {fields.map(([name, label, type, placeholder, autoComplete]) => (
          <div key={name}>
            <div className="flex items-center justify-between">
              <label
                htmlFor={`auth-${name}`}
                className="text-[13px] font-semibold text-slate-700"
              >
                {label}
              </label>
              {!register && name === "password" && (
                <Link
                  to="/forgot-password"
                  className="text-xs font-semibold text-indigo-600 hover:text-indigo-800"
                >
                  Forgot password?
                </Link>
              )}
            </div>
            <div className="relative">
              {name === "country" ? (
                <>
                  <label htmlFor="country-search" className="sr-only">Search countries</label>
                  <input id="country-search" type="search" autoComplete="off" value={countrySearch}
                    onChange={(e) => setCountrySearch(e.target.value)} placeholder="Search countries"
                    className={inputClass} disabled={busy} />
                  <select id="auth-country" name="country" value={values.country || ""} disabled={busy}
                    className={`${inputClass} ${errors.country ? "border-red-400" : ""}`}
                    aria-invalid={!!errors.country} aria-describedby={errors.country ? "error-country" : undefined}
                    onChange={(e) => { setValues({ ...values, country: e.target.value }); setErrors({ ...errors, country: "" }); }}>
                    <option value="">Select your country</option>
                    {countries.filter(({ name: country }) => country.toLowerCase().includes(countrySearch.trim().toLowerCase()) || country === values.country)
                      .map(({ code, name: country }) => <option key={code} value={country}>{country}</option>)}
                  </select>
                </>
              ) : <input
                id={`auth-${name}`}
                name={name}
                className={`${inputClass} ${type === "password" ? "pr-12" : ""} ${errors[name] ? "border-red-400" : ""}`}
                type={type === "password" && show ? "text" : type}
                placeholder={placeholder}
                autoComplete={autoComplete}
                value={values[name] || ""}
                onChange={(e) => {
                  setValues({ ...values, [name]: e.target.value });
                  if (errors[name]) setErrors({ ...errors, [name]: "" });
                }}
                aria-invalid={!!errors[name]}
                aria-describedby={
                  errors[name]
                    ? `error-${name}`
                    : register && name === "password"
                      ? "password-help"
                      : undefined
                }
                disabled={busy}
              />}
              {type === "password" && (
                <button
                  type="button"
                  onClick={() => setShow(!show)}
                  aria-label={show ? "Hide passwords" : "Show passwords"}
                  aria-pressed={show}
                  className="absolute right-3 top-1/2 -translate-y-1/2 rounded p-1 text-slate-400 hover:text-indigo-600"
                >
                  {show ? <EyeOff size={17} /> : <Eye size={17} />}
                </button>
              )}
            </div>
            {errors[name] ? (
              <p id={`error-${name}`} className="mt-1.5 text-xs text-red-700">
                {errors[name]}
              </p>
            ) : register && name === "password" ? (
              <p id="password-help" className="mt-1.5 text-xs text-slate-400">
                At least 8 characters.
              </p>
            ) : null}
          </div>
        ))}
        {register && (
          <div>
            <label className="flex items-start gap-3 text-[13px] leading-5 text-slate-600">
              <input
                type="checkbox"
                name="terms"
                disabled={busy}
                checked={!!values.terms}
                onChange={(e) =>
                  setValues({ ...values, terms: e.target.checked })
                }
                aria-invalid={!!errors.terms}
                aria-describedby={errors.terms ? "error-terms" : undefined}
                className="mt-1 accent-indigo-600"
              />{" "}
              I accept the terms of service.
            </label>
            {errors.terms && (
              <p id="error-terms" className="mt-1.5 text-xs text-red-700">
                {errors.terms}
              </p>
            )}
            <p className="mt-2 text-xs leading-5 text-slate-400">
              The{" "}
              <Link to="/terms" className="text-indigo-600 underline">
                terms
              </Link>{" "}
              and{" "}
              <Link to="/privacy" className="text-indigo-600 underline">
                privacy policy
              </Link>{" "}
              are pending review and publication.
            </p>
          </div>
        )}
        {error && <Notice error={error} />}
        <button type="submit" disabled={busy} className={primaryClass}>
          {busy ? (
            <>
              <LoaderCircle size={16} className="animate-spin" />{" "}
              {register ? "Creating account…" : "Logging in…"}
            </>
          ) : (
            <>
              {register ? "Create account" : "Log in"} <ArrowRight size={16} />
            </>
          )}
        </button>
      </form>
      <p className="mt-6 text-center text-[13px] text-slate-500">
        {register ? "Already have an account? " : "New to GospelReach? "}
        <Link
          className="font-semibold text-indigo-600 hover:text-indigo-800"
          to={register ? "/login" : "/register"}
        >
          {register ? "Log in" : "Get started"}
        </Link>
      </p>
    </AuthLayout>
  );
}
