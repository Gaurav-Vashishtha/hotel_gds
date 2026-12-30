"use client";

import { KeyboardEvent, ReactNode, useEffect, useMemo, useRef, useState } from "react";
import { Check, ChevronDown, Search, X } from "lucide-react";

export interface SearchOption {
  name: string;
  href: string;
  /** Active hotels; shown as a badge when > 0. */
  count?: number;
  /** Optional group heading (e.g. "Popular cities"); options of a group should be adjacent. */
  group?: string;
}

/** Rows rendered at once when nothing is typed (long lists such as 2,000 cities); searching covers everything. */
const MAX_ROWS = 250;

/**
 * Searchable dropdown used for "Switch Country" / "Switch City" on the directory pages:
 * dark trigger button, white panel with a search box, keyboard support, hotel-count badges.
 */
export default function SearchSelect({
  label,
  icon,
  currentHref,
  currentName,
  options,
  placeholder = "Search...",
  noun = "items",
}: {
  label: string;
  icon?: ReactNode;
  currentHref: string;
  currentName: string;
  options: SearchOption[];
  placeholder?: string;
  /** Plural noun for the footer count, e.g. "countries". */
  noun?: string;
}) {
  const [open, setOpen] = useState(false);
  const [query, setQuery] = useState("");
  const [active, setActive] = useState(0);
  const rootRef = useRef<HTMLDivElement>(null);
  const inputRef = useRef<HTMLInputElement>(null);
  const listRef = useRef<HTMLUListElement>(null);

  const filtered = useMemo(() => {
    const q = query.trim().toLowerCase();
    if (!q) return options;
    // name matches first, then matches inside the name; groups are dropped while searching
    const starts: SearchOption[] = [];
    const contains: SearchOption[] = [];
    const seen = new Set<string>();
    for (const o of options) {
      if (seen.has(o.href)) continue;
      const n = o.name.toLowerCase();
      if (n.startsWith(q)) starts.push({ ...o, group: undefined });
      else if (n.includes(q)) contains.push({ ...o, group: undefined });
      else continue;
      seen.add(o.href);
    }
    return [...starts, ...contains];
  }, [options, query]);
  const shown = filtered.slice(0, MAX_ROWS);
  const totalUnique = useMemo(() => new Set(options.map((o) => o.href)).size, [options]);

  useEffect(() => {
    if (!open) return;
    const onDown = (e: MouseEvent) => {
      if (rootRef.current && !rootRef.current.contains(e.target as Node)) setOpen(false);
    };
    document.addEventListener("mousedown", onDown);
    return () => document.removeEventListener("mousedown", onDown);
  }, [open]);

  useEffect(() => {
    if (!open) return;
    listRef.current?.querySelector<HTMLElement>(`[data-index="${active}"]`)?.scrollIntoView({ block: "nearest" });
  }, [active, open]);

  function openPanel() {
    const idx = options.findIndex((o) => o.href === currentHref);
    setQuery("");
    setActive(idx >= 0 && idx < MAX_ROWS ? idx : 0);
    setOpen(true);
    requestAnimationFrame(() => inputRef.current?.focus());
  }

  function choose(o: SearchOption) {
    setOpen(false);
    if (o.href !== currentHref) window.location.href = o.href;
  }

  function onKeyDown(e: KeyboardEvent<HTMLInputElement>) {
    if (e.key === "ArrowDown") {
      e.preventDefault();
      setActive((i) => Math.min(shown.length - 1, i + 1));
    } else if (e.key === "ArrowUp") {
      e.preventDefault();
      setActive((i) => Math.max(0, i - 1));
    } else if (e.key === "Enter") {
      e.preventDefault();
      if (shown[active]) choose(shown[active]);
    } else if (e.key === "Escape") {
      setOpen(false);
    }
  }

  if (options.length === 0) return null;

  return (
    <div ref={rootRef} className="relative w-full sm:w-72">
      <span className="block text-[11px] font-semibold uppercase tracking-wider text-slate-400 mb-1">{label}</span>
      <button
        type="button"
        onClick={() => (open ? setOpen(false) : openPanel())}
        aria-haspopup="listbox"
        aria-expanded={open}
        className="w-full flex items-center gap-2.5 rounded-xl bg-white/10 hover:bg-white/15 border border-white/20 px-3.5 py-2.5 text-left text-sm text-white transition focus:outline-none focus:ring-2 focus:ring-amber-400/60"
      >
        {icon && <span className="text-amber-400 shrink-0 [&>svg]:w-4 [&>svg]:h-4">{icon}</span>}
        <span className="flex-1 truncate font-semibold">{currentName}</span>
        <ChevronDown className={`w-4 h-4 text-slate-300 shrink-0 transition ${open ? "rotate-180" : ""}`} />
      </button>

      {open && (
        <div className="absolute right-0 left-0 sm:left-auto sm:w-80 mt-2 z-50 rounded-2xl bg-white text-slate-800 shadow-2xl ring-1 ring-slate-900/10 overflow-hidden">
          <div className="p-2.5 border-b border-slate-100">
            <div className="relative">
              <Search className="w-4 h-4 text-slate-400 absolute left-3 top-1/2 -translate-y-1/2" />
              <input
                ref={inputRef}
                type="text"
                value={query}
                onChange={(e) => {
                  setQuery(e.target.value);
                  setActive(0);
                }}
                onKeyDown={onKeyDown}
                placeholder={placeholder}
                aria-label={placeholder}
                className="w-full rounded-xl bg-slate-50 border border-slate-200 pl-9 pr-9 py-2.5 text-base sm:text-sm outline-none focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20"
              />
              {query && (
                <button
                  type="button"
                  onClick={() => {
                    setQuery("");
                    setActive(0);
                    inputRef.current?.focus();
                  }}
                  aria-label="Clear search"
                  className="absolute right-2 top-1/2 -translate-y-1/2 p-1 rounded-md text-slate-400 hover:text-slate-600 hover:bg-slate-100"
                >
                  <X className="w-3.5 h-3.5" />
                </button>
              )}
            </div>
          </div>

          <ul ref={listRef} role="listbox" aria-label={label} className="max-h-72 overflow-y-auto py-1.5 overscroll-contain">
            {shown.length === 0 ? (
              <li className="px-4 py-6 text-center text-sm text-slate-500">No match for &ldquo;{query}&rdquo;</li>
            ) : (
              shown.map((o, i) => {
                const selected = o.href === currentHref;
                const heading = o.group && o.group !== shown[i - 1]?.group ? o.group : null;
                return (
                  <li key={`${o.group ?? ""}|${o.href}`} role="presentation">
                    {heading && (
                      <div className="px-4 pt-2.5 pb-1 text-[11px] font-bold uppercase tracking-wider text-slate-400">
                        {heading}
                      </div>
                    )}
                    <div
                      role="option"
                      aria-selected={selected}
                      data-index={i}
                      onMouseEnter={() => setActive(i)}
                      onClick={() => choose(o)}
                      className={`mx-1.5 flex items-center gap-2.5 rounded-lg px-3 py-2 text-sm cursor-pointer ${
                        i === active ? "bg-blue-50 text-blue-800" : "text-slate-700"
                      } ${selected ? "font-semibold" : ""}`}
                    >
                      <span className="w-7 h-7 shrink-0 rounded-md bg-slate-100 text-slate-500 flex items-center justify-center text-[10px] font-bold">
                        {o.name.slice(0, 2).toUpperCase()}
                      </span>
                      <span className="flex-1 truncate">{o.name}</span>
                      {o.count ? (
                        <span className="shrink-0 rounded-full bg-emerald-50 text-emerald-700 px-2 py-0.5 text-[11px] font-semibold">
                          {o.count} {o.count === 1 ? "hotel" : "hotels"}
                        </span>
                      ) : null}
                      {selected && <Check className="w-4 h-4 text-blue-600 shrink-0" />}
                    </div>
                  </li>
                );
              })
            )}
          </ul>
          <div className="px-4 py-2 border-t border-slate-100 text-[11px] text-slate-400">
            {query
              ? `${filtered.length} of ${totalUnique} ${noun}`
              : filtered.length > MAX_ROWS
              ? `Showing ${MAX_ROWS} of ${totalUnique} ${noun} — type to search all`
              : `${totalUnique} ${noun}`}
          </div>
        </div>
      )}
    </div>
  );
}
