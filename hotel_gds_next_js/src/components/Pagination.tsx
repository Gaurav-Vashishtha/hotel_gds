import Link from "next/link";
import { ChevronLeft, ChevronRight } from "lucide-react";
import PrefetchPages from "./PrefetchPages";

export interface PageMeta {
  current_page: number;
  last_page: number;
  per_page?: number;
  total: number;
  from?: number | null;
  to?: number | null;
}

/** Builds the href for page `p`, keeping the other query parameters. */
export function pageHref(
  basePath: string,
  params: Record<string, string | undefined>,
  p: number,
  anchor?: string
): string {
  const qs = new URLSearchParams();
  for (const [k, v] of Object.entries(params)) {
    if (k !== "page" && v !== undefined && v !== "") qs.set(k, v);
  }
  if (p > 1) qs.set("page", String(p));
  const s = qs.toString();
  return `${s ? `${basePath}?${s}` : basePath}${anchor ? `#${anchor}` : ""}`;
}

/** Page numbers to show: first, last, and a window around the current page. */
function pageWindow(current: number, last: number): (number | "gap")[] {
  const pages = new Set<number>([1, last, current - 1, current, current + 1]);
  if (current <= 3) [2, 3, 4].forEach((p) => pages.add(p));
  if (current >= last - 2) [last - 1, last - 2, last - 3].forEach((p) => pages.add(p));
  const sorted = [...pages].filter((p) => p >= 1 && p <= last).sort((a, b) => a - b);
  const out: (number | "gap")[] = [];
  sorted.forEach((p, i) => {
    if (i > 0 && p - sorted[i - 1] > 1) out.push("gap");
    out.push(p);
  });
  return out;
}

/**
 * Server-rendered page links for listings. The neighbouring pages are prefetched in the
 * background, so moving to the next page is instant.
 */
export default function Pagination({
  meta,
  basePath,
  params = {},
  label = "results",
  anchor,
}: {
  meta?: PageMeta | null;
  basePath: string;
  params?: Record<string, string | undefined>;
  label?: string;
  /** Element id to scroll to after changing page (e.g. the listing heading). */
  anchor?: string;
}) {
  if (!meta || meta.total <= 0) return null;
  const { current_page: current, last_page: last, total } = meta;
  const from = meta.from ?? (current - 1) * (meta.per_page ?? 10) + 1;
  const to = meta.to ?? Math.min(total, current * (meta.per_page ?? 10));
  const href = (p: number) => pageHref(basePath, params, p, anchor);

  const btn = "inline-flex items-center justify-center min-w-9 h-9 px-3 rounded-lg border text-sm font-semibold transition";
  const idle = `${btn} border-slate-300 bg-white text-slate-700 hover:bg-slate-50 hover:border-slate-400`;
  const off = `${btn} border-slate-200 bg-slate-50 text-slate-300 cursor-not-allowed`;
  const on = `${btn} border-blue-600 bg-blue-600 text-white shadow-sm`;

  const prefetch = [current + 1, current - 1]
    .filter((p) => p >= 1 && p <= last)
    .map((p) => pageHref(basePath, params, p));

  return (
    <nav aria-label="Pagination" className="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 pt-2">
      <p className="text-xs text-slate-500">
        Showing <strong className="text-slate-700">{from.toLocaleString()}</strong>–
        <strong className="text-slate-700">{to.toLocaleString()}</strong> of{" "}
        <strong className="text-slate-700">{total.toLocaleString()}</strong> {label}
      </p>
      {last > 1 && (
        <div className="flex flex-wrap items-center gap-1.5">
          {current > 1 ? (
            <Link href={href(current - 1)} className={idle} rel="prev">
              <ChevronLeft className="w-4 h-4" /> <span className="sr-only sm:not-sr-only sm:ml-1">Prev</span>
            </Link>
          ) : (
            <span className={off} aria-disabled="true">
              <ChevronLeft className="w-4 h-4" />
            </span>
          )}
          {pageWindow(current, last).map((p, i) =>
            p === "gap" ? (
              <span key={`gap-${i}`} className="px-1 text-slate-400 text-sm">
                …
              </span>
            ) : p === current ? (
              <span key={p} className={on} aria-current="page">
                {p.toLocaleString()}
              </span>
            ) : (
              <Link key={p} href={href(p)} className={idle} prefetch={false}>
                {p.toLocaleString()}
              </Link>
            )
          )}
          {current < last ? (
            <Link href={href(current + 1)} className={idle} rel="next">
              <span className="sr-only sm:not-sr-only sm:mr-1">Next</span> <ChevronRight className="w-4 h-4" />
            </Link>
          ) : (
            <span className={off} aria-disabled="true">
              <ChevronRight className="w-4 h-4" />
            </span>
          )}
        </div>
      )}
      <PrefetchPages hrefs={prefetch} />
    </nav>
  );
}
