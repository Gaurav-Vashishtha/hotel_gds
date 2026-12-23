"use client";

import Link from "next/link";
import { useEffect, useState } from "react";
import { ChevronDown, Loader2 } from "lucide-react";
import { useHostContext } from "./UrlProvider";
import { hotelHref, toSlug } from "@/lib/urls";

type HotelLink = { fld_id: number; fld_hotelname: string; fld_seourl?: string | null };

/**
 * "Quick Online Hotels Booking Links": every hotel of the city after the first cards, by name only.
 * The page renders with the cards first; this list is fetched in the background afterwards.
 */
export default function CityHotelLinks({
  cityId,
  cityName,
  offset,
  count,
}: {
  cityId: number;
  cityName: string;
  /** Hotels already shown as cards. */
  offset: number;
  /** How many more hotels the city has (from the city API). */
  count: number;
}) {
  const ctx = useHostContext();
  const [hotels, setHotels] = useState<HotelLink[] | null>(null);
  const [failed, setFailed] = useState(false);
  const [open, setOpen] = useState(true);

  useEffect(() => {
    if (count <= 0) return;
    const controller = new AbortController();
    fetch(`/api/v1/gds/geo/city/${encodeURIComponent(toSlug(cityName))}/hotels?id=${cityId}&offset=${offset}`, {
      headers: { Accept: "application/json" },
      signal: controller.signal,
    })
      .then((r) => (r.ok ? r.json() : Promise.reject(new Error(String(r.status)))))
      .then((d: { hotels?: HotelLink[] }) => setHotels(d.hotels ?? []))
      .catch((e) => {
        if (e?.name !== "AbortError") setFailed(true);
      });
    return () => controller.abort();
  }, [cityId, cityName, offset, count]);

  if (count <= 0 || (hotels && hotels.length === 0)) return null;

  return (
    <section className="bg-white rounded-2xl border border-slate-200 shadow-xs overflow-hidden">
      <button
        type="button"
        onClick={() => setOpen(!open)}
        className="w-full flex items-center gap-2 px-5 py-3 bg-slate-50 border-b border-slate-200 text-left"
        aria-expanded={open}
      >
        <ChevronDown className={`w-4 h-4 text-slate-500 transition ${open ? "" : "-rotate-90"}`} />
        <h3 className="font-bold text-slate-900 text-sm sm:text-base">
          Quick Online Hotels Booking Links – Book {cityName} Hotels with Instant Confirmation!
        </h3>
        <span className="ml-auto text-xs font-semibold text-slate-500 whitespace-nowrap">
          {(hotels?.length ?? count).toLocaleString()} more hotels
        </span>
      </button>

      {open && (
        <div className="p-5">
          {hotels ? (
            <ul className="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-x-6 gap-y-2 text-sm">
              {hotels.map((h) => (
                <li key={h.fld_id} className="flex items-start gap-2 min-w-0">
                  <span className="text-slate-400 mt-0.5">&#10022;</span>
                  <Link
                    href={hotelHref(ctx, h.fld_seourl || String(h.fld_id), "/")}
                    className="text-blue-700 hover:underline"
                    prefetch={false}
                  >
                    {h.fld_hotelname}
                  </Link>
                </li>
              ))}
            </ul>
          ) : failed ? (
            <p className="text-sm text-slate-500">The full hotel list could not be loaded. Please refresh the page.</p>
          ) : (
            <p className="flex items-center gap-2 text-sm text-slate-500">
              <Loader2 className="w-4 h-4 animate-spin" /> Loading {count.toLocaleString()} more hotels…
            </p>
          )}
        </div>
      )}
    </section>
  );
}
