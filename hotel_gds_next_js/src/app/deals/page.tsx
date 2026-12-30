import type { Metadata } from "next";
import Link from "next/link";
import PortalShell from "@/components/PortalShell";
import { apiFetch, resolveImageUrl, stripHtml } from "@/lib/api";
import { getServerHostContext } from "@/lib/serverHost";
import { canonicalFullUrl, hotelHref } from "@/lib/urls";
import Pagination, { PageMeta } from "@/components/Pagination";
import { Calendar, MapPin, Tag } from "lucide-react";
import { SHOW_HOTEL_LOGO } from "@/lib/features";
import SafeImage from "@/components/SafeImage";

export async function generateMetadata(): Promise<Metadata> {
  const ctx = await getServerHostContext();
  return {
    title: "Hotel Deals & Last Minute Offers | HotelsGDS.com",
    description: "Exclusive discounted hotel deals and seasonal rates across HotelsGDS properties.",
    alternates: { canonical: canonicalFullUrl(ctx, null, "/deals") },
  };
}

interface DealsApiResp {
  deals: {
    data: Array<{
      fld_id: number;
      fld_deal_name: string;
      fld_hotelid: number;
      fld_roomtype: number;
      fld_price_deal: number;
      fld_rackrate_price: number;
      fld_fromdate: string;
      fld_todate: string;
      fld_description?: string;
      fld_hotelname: string;
      fld_address: string;
      fld_seourl: string;
      fld_logo?: string;
      room_name?: string;
    }>;
  } & PageMeta;
  /** The city the list is filtered by (null = all cities). */
  city?: { fld_id: number; fld_city: string } | null;
  /** Admin -> Cities -> "Show in deals menu", in "Deals menu order". */
  menu_cities?: { fld_id: number; fld_city: string; deal_count: number }[];
}

export default async function DealsPage({
  searchParams,
}: {
  searchParams: Promise<Record<string, string | string[] | undefined>>;
}) {
  const sp = await searchParams;
  const ctx = await getServerHostContext();
  const city = typeof sp.city === "string" ? sp.city : "";
  const page = typeof sp.page === "string" ? sp.page : "";

  let deals: DealsApiResp["deals"]["data"] = [];
  let meta: PageMeta | null = null;
  let menuCities: NonNullable<DealsApiResp["menu_cities"]> = [];
  let activeCity: DealsApiResp["city"] = null;
  try {
    const qs = new URLSearchParams();
    if (city) qs.set("city", city);
    if (page) qs.set("page", page);
    const res = await apiFetch<DealsApiResp>(`/deals${qs.toString() ? `?${qs}` : ""}`);
    deals = res.deals?.data || [];
    meta = res.deals ?? null;
    menuCities = res.menu_cities ?? [];
    activeCity = res.city ?? null;
  } catch {
    deals = [];
  }

  return (
    <PortalShell activeNav="deals">
      <section className="bg-gradient-to-r from-slate-900 to-blue-950 text-white py-12 border-b border-slate-800">
        <div className="max-w-7xl mx-auto px-4 sm:px-6 space-y-2">
          <div className="inline-flex items-center gap-1.5 text-xs font-bold uppercase tracking-wider text-amber-400">
            <Tag className="w-4 h-4" /> Special Offers
          </div>
          <h1 className="text-3xl font-extrabold">
            Hotel Deals &amp; Last Minute Offers{activeCity ? ` in ${activeCity.fld_city}` : ""}
          </h1>
          <p className="text-sm text-slate-300">
            Exclusive discounted packages and seasonal rates across HotelsGDS properties.
          </p>
        </div>
      </section>

      <section id="deals" className="max-w-7xl mx-auto px-4 sm:px-6 py-12 space-y-8 scroll-mt-20">
        {menuCities.length > 0 && (
          <nav aria-label="Deals by city" className="flex flex-wrap items-center gap-2">
            <span className="text-xs font-bold uppercase tracking-wider text-slate-500 mr-1">Deals by city:</span>
            <Link
              href="/deals#deals"
              className={`px-3 py-1.5 rounded-lg text-xs font-semibold border transition ${
                !city
                  ? "bg-amber-500 border-amber-500 text-slate-950"
                  : "bg-white border-slate-200 text-slate-700 hover:border-blue-300 hover:text-blue-700"
              }`}
            >
              All Cities
            </Link>
            {menuCities.map((c) => {
              const active = activeCity?.fld_id === c.fld_id;
              return (
                <Link
                  key={c.fld_id}
                  href={`/deals?city=${encodeURIComponent(c.fld_city)}#deals`}
                  className={`px-3 py-1.5 rounded-lg text-xs font-semibold border transition ${
                    active
                      ? "bg-amber-500 border-amber-500 text-slate-950"
                      : "bg-white border-slate-200 text-slate-700 hover:border-blue-300 hover:text-blue-700"
                  }`}
                >
                  {c.fld_city}
                  <span className={`ml-1 ${active ? "text-slate-800" : "text-slate-400"}`}>({c.deal_count})</span>
                </Link>
              );
            })}
          </nav>
        )}

        {deals.length === 0 ? (
          <div className="bg-white rounded-2xl border border-slate-200 p-10 text-center text-slate-500 text-sm space-y-3">
            <p>
              {city
                ? `No active deals in ${activeCity?.fld_city || city} at the moment.`
                : "No active deals found at the moment."}
            </p>
            {city && (
              <Link href="/deals#deals" className="inline-block text-blue-700 font-semibold hover:underline">
                See deals in all cities
              </Link>
            )}
          </div>
        ) : (
          <div className="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
            {deals.map((d) => {
              const slug = d.fld_seourl || String(d.fld_hotelid);
              // Hotel logos are hidden for now (SHOW_HOTEL_LOGO); the default placeholder is shown instead.
              const img = SHOW_HOTEL_LOGO ? resolveImageUrl(d.fld_logo, "hotel_logo") : null;
              return (
                <div key={d.fld_id} className="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden flex flex-col">
                  <div className="h-40 bg-slate-200 relative overflow-hidden">
                    <SafeImage src={img} alt={d.fld_hotelname} className="w-full h-full object-cover" />
                    <span className="absolute top-3 left-3 px-2.5 py-1 rounded-full bg-amber-500 text-slate-950 text-xs font-bold">
                      Deal
                    </span>
                  </div>
                  <div className="p-5 flex-1 flex flex-col justify-between space-y-4">
                    <div className="space-y-1.5">
                      <h2 className="font-bold text-slate-900 text-base">{d.fld_deal_name}</h2>
                      <div className="text-xs font-semibold text-blue-700">{d.fld_hotelname}</div>
                      {d.room_name && <div className="text-xs text-slate-500">Room: {d.room_name}</div>}
                      <div className="flex items-center gap-1 text-xs text-slate-500">
                        <MapPin className="w-3.5 h-3.5 shrink-0" />
                        <span className="truncate">{d.fld_address}</span>
                      </div>
                      <div className="flex items-center gap-1 text-xs text-slate-500">
                        <Calendar className="w-3.5 h-3.5 shrink-0" />
                        <span>{d.fld_fromdate} &rarr; {d.fld_todate}</span>
                      </div>
                      {d.fld_description && (
                        <p className="text-xs text-slate-600 line-clamp-2 pt-1">{stripHtml(d.fld_description)}</p>
                      )}
                    </div>
                    <div className="pt-3 border-t border-slate-100 flex items-center justify-between">
                      <div>
                        <div className="text-lg font-extrabold text-emerald-700">
                          INR {Number(d.fld_price_deal).toLocaleString()}
                        </div>
                        {d.fld_rackrate_price > d.fld_price_deal && (
                          <div className="text-xs line-through text-slate-400">
                            INR {Number(d.fld_rackrate_price).toLocaleString()}
                          </div>
                        )}
                      </div>
                      <Link
                        href={hotelHref(ctx, slug, "/book-now", { room_id: d.fld_roomtype, rate: d.fld_price_deal })}
                        className="px-4 py-2 rounded-xl bg-blue-600 hover:bg-blue-700 text-white text-xs font-semibold"
                      >
                        Book Deal
                      </Link>
                    </div>
                  </div>
                </div>
              );
            })}
          </div>
        )}
        <Pagination meta={meta} basePath="/deals" params={{ city }} label="deals" anchor="deals" />
      </section>
    </PortalShell>
  );
}
