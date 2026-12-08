import { useEffect, useRef, useState } from "react";
import countries from "country-list/data.json";
import { ChevronDown } from "lucide-react";
import { inputClass } from "./AuthLayout";

const countryOptions = [...countries].sort((a, b) => a.name.localeCompare(b.name));

export function CountryCombobox({ value, onChange, error, disabled }) {
  const [query, setQuery] = useState(value || "");
  const [open, setOpen] = useState(false);
  const [filtering, setFiltering] = useState(false);
  const [active, setActive] = useState(-1);
  const listRef = useRef(null);
  const matches = filtering
    ? countryOptions.filter(({ name }) => name.toLowerCase().includes(query.trim().toLowerCase()))
    : countryOptions;

  useEffect(() => {
    if (open && active >= 0) listRef.current?.children[active]?.scrollIntoView({ block: "nearest" });
  }, [active, open]);

  function choose(country) {
    onChange(country);
    setQuery(country);
    setFiltering(false);
    setActive(-1);
    setOpen(false);
  }

  return (
    <div className="relative">
      <input
        id="auth-country"
        name="country"
        role="combobox"
        type="text"
        autoComplete="off"
        placeholder="Select your country"
        value={query}
        disabled={disabled}
        className={`${inputClass} pr-10 ${error ? "border-red-400" : ""}`}
        aria-autocomplete="list"
        aria-expanded={open}
        aria-controls="country-options"
        aria-activedescendant={open && active >= 0 && matches[active] ? `country-${matches[active].code}` : undefined}
        aria-invalid={!!error}
        aria-describedby={error ? "error-country" : undefined}
        onFocus={() => { setOpen(true); setActive(-1); }}
        onClick={() => setOpen(true)}
        onBlur={() => { setOpen(false); setActive(-1); }}
        onChange={(event) => {
          setQuery(event.target.value);
          setFiltering(true);
          setOpen(true);
          setActive(-1);
          onChange("");
        }}
        onKeyDown={(event) => {
          if (event.key === "ArrowDown" || event.key === "ArrowUp") {
            event.preventDefault();
            setOpen(true);
            if (matches.length) setActive((current) => event.key === "ArrowDown"
              ? Math.min(current + 1, matches.length - 1)
              : current <= 0 ? matches.length - 1 : current - 1);
          } else if (event.key === "Enter" && open && active >= 0 && matches[active]) {
            event.preventDefault();
            choose(matches[active].name);
          } else if (event.key === "Escape" && open) {
            event.preventDefault();
            setOpen(false);
            setActive(-1);
          }
        }}
      />
      <ChevronDown aria-hidden="true" size={16} className="pointer-events-none absolute right-3 top-6 text-slate-400" />
      {open && (
        <ul id="country-options" role="listbox" aria-label="Countries" ref={listRef}
          className="absolute z-20 mt-1 max-h-60 w-full overflow-y-auto rounded-lg border border-slate-200 bg-white py-1 shadow-lg">
          {matches.map(({ code, name }, index) => (
            <li key={code} id={`country-${code}`} role="option" aria-selected={value === name}
              className={`cursor-pointer px-3.5 py-2 text-sm text-slate-800 ${index === active ? "bg-indigo-100" : "hover:bg-indigo-50"}`}
              onMouseDown={(event) => event.preventDefault()}
              onClick={() => choose(name)}>
              {name}
            </li>
          ))}
          {!matches.length && <li className="px-3.5 py-2 text-sm text-slate-500">No countries found.</li>}
        </ul>
      )}
    </div>
  );
}
