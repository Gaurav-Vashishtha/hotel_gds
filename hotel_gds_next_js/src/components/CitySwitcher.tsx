"use client";

import { MapPin } from "lucide-react";

/** "Change city" dropdown on the city page. Hrefs are built on the server (they may point to a city subdomain). */
export default function CitySwitcher({
  label,
  current,
  options,
}: {
  label: string;
  current: string;
  options: { name: string; href: string; count?: number }[];
}) {
  if (options.length === 0) return null;

  return (
    <label className="flex sm:inline-flex w-full sm:w-auto max-w-full min-w-0 items-center gap-2 rounded-xl bg-white/10 border border-white/15 px-3 py-2 sm:py-1.5 text-xs text-slate-200">
      <MapPin className="w-3.5 h-3.5 text-amber-400 shrink-0" />
      <span className="font-semibold whitespace-nowrap shrink-0">{label}</span>
      <select
        aria-label={label}
        value={current}
        onChange={(e) => {
          const href = e.target.value;
          if (href && href !== current) window.location.href = href;
        }}
        className="min-w-0 flex-1 sm:flex-none bg-transparent text-white font-semibold outline-none cursor-pointer w-full sm:w-auto sm:max-w-[14rem] text-sm sm:text-xs"
      >
        {options.map((o, i) => (
          <option key={`${i}-${o.href}`} value={o.href} className="text-slate-900">
            {o.name}
            {o.count ? ` (${o.count})` : ""}
          </option>
        ))}
      </select>
    </label>
  );
}
