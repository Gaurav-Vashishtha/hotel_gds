import type { Metadata } from "next";
import Link from "next/link";
import { redirect } from "next/navigation";
import { apiFetch, GdsHotel, GdsPackage, LISTING_REVALIDATE, resolveImageUrl, stripHtml } from "@/lib/api";
import { buildHotelMetadata, loadHotelBundle } from "@/lib/hotelContext";
import { getServerHostContext } from "@/lib/serverHost";
import { canonicalFullUrl, cityHref, countryHref, HostContext, hotelHref, portalHref, toSlug } from "@/lib/urls";
import PortalShell from "@/components/PortalShell";
import HotelHomeView from "@/components/HotelHomeView";
import StarRating from "@/components/StarRating";
// GDS / Deals homepage sections are disabled for now; their icons (ArrowRight, Building2, ShieldCheck, Tag) are re-added when restored.
import { Globe2, MapPin, Search } from "lucide-react";
import SafeImage from "@/components/SafeImage";
import { SHOW_HOTEL_LOGO } from "@/lib/features";

interface PortalData {
  featured_hotels: GdsHotel[];
  top_cities: { fld_id: number; fld_city: string; fld_home_image?: string; hotel_count: number }[];
  countries: { fld_id: number; fld_country_name: string }[];
  /** Countries that have at least one active hotel listed (absent on older API builds). */
  hotel_countries?: { fld_id: number; fld_country_name: string; hotel_count: number }[];
  states: { fld_id: number; fld_state_name: string }[];
  deals: Array<{
    fld_id: number;
    fld_deal_name: string;
    fld_price_deal: number;
    fld_rackrate_price: number;
    fld_hotelname: string;
    fld_seourl: string;
    fld_logo?: string;
  }>;
  packages: GdsPackage[];
}

const RESERVED_SUBDOMAINS = new Set(["www", "localhost", "127", "hotelsgds", "hotel", "india", "admin", "api"]);

export async function generateMetadata({
  searchParams,
}: {
  searchParams: Promise<Record<string, string | string[] | undefined>>;
}): Promise<Metadata> {
  const sp = await searchParams;
  const ctx = await getServerHostContext();
  const hasHotelSubdomain = Boolean(
    ctx.subdomain && !RESERVED_SUBDOMAINS.has(ctx.subdomain) && !/^\d+$/.test(ctx.subdomain)
  );
  if (sp.hurl || sp.hotel_id || hasHotelSubdomain) {
    const bundle = await loadHotelBundle(sp);
    if (bundle) {
      return buildHotelMetadata("home", "/", bundle.hotel.fld_hotelname, sp, bundle);
    }
  }
  return {
    // GDS wording removed from the homepage for now. Previous values:
    // title: "HotelsGDS.com | Global Hotel Reservations, Microsites & GDS Representation",
    // description: "Book hotels across India & worldwide with instant confirmation, explore hotel microsites, tariffs, amenities, packages, and GDS hotel representation services.",
    title: "HotelsGDS.com | Hotel Reservations Across India & Worldwide",
    description:
      "Book hotels across India & worldwide with instant confirmation. Explore hotels by country and city, with tariffs, amenities, photos, and direct enquiries.",
    alternates: { canonical: canonicalFullUrl(ctx, null, "/") },
  };
}

export default async function RootPage({
  searchParams,
}: {
  searchParams: Promise<Record<string, string | string[] | undefined>>;
}) {
  const sp = await searchParams;
  const ctx = await getServerHostContext();
  const hasHotelSubdomain = Boolean(
    ctx.subdomain && !RESERVED_SUBDOMAINS.has(ctx.subdomain) && !/^\d+$/.test(ctx.subdomain)
  );

  if (sp.hurl || sp.hotel_id || hasHotelSubdomain) {
    const bundle = await loadHotelBundle(sp);
    if (bundle) {
      return <HotelHomeView bundle={bundle} />;
    }
    if (hasHotelSubdomain && ctx.subdomain) {
      // Check if subdomain matches a city, state, or country rather than a hotel
      try {
        const cityRes = await apiFetch<{ city?: { fld_city?: string } }>(
          `/gds/geo/city/${encodeURIComponent(ctx.subdomain)}`,
          { revalidate: LISTING_REVALIDATE }
        );
        if (cityRes?.city?.fld_city && toSlug(cityRes.city.fld_city) === ctx.subdomain) {
          redirect("/city");
        }
      } catch {
        // ignore and check state/country
      }
      try {
        const stateRes = await apiFetch<{ state?: { fld_state_name?: string } }>(
          `/gds/geo/state/${encodeURIComponent(ctx.subdomain)}`,
          { revalidate: LISTING_REVALIDATE }
        );
        if (stateRes?.state?.fld_state_name && toSlug(stateRes.state.fld_state_name) === ctx.subdomain) {
          redirect("/state");
        }
      } catch {
        // ignore and check country
      }
      try {
        const countryRes = await apiFetch<{ country?: { fld_country_name?: string } }>(
          `/gds/geo/country/${encodeURIComponent(ctx.subdomain)}`,
          { revalidate: LISTING_REVALIDATE }
        );
        if (countryRes?.country?.fld_country_name && toSlug(countryRes.country.fld_country_name) === ctx.subdomain) {
          redirect("/country");
        }
      } catch {
        // ignore
      }
      return (
        <PortalShell activeNav="portal">
          <div className="max-w-3xl mx-auto px-4 py-16 text-center space-y-4">
            <h1 className="text-2xl font-extrabold text-slate-900">Destination or Hotel Not Found</h1>
            <p className="text-sm text-slate-600">
              We could not find an active hotel or destination matching <code className="font-mono">{ctx.subdomain}</code>.
            </p>
            <Link
              href={portalHref(ctx, "/")}
              className="inline-block px-5 py-2.5 rounded-xl bg-blue-600 hover:bg-blue-700 text-white text-sm font-semibold"
            >
              Go to HotelsGDS Portal
            </Link>
          </div>
        </PortalShell>
      );
    }
  }

  const q = typeof sp.q === "string" ? sp.q.trim() : "";
  let portal: PortalData | null = null;
  try {
    portal = await apiFetch<PortalData>(`/gds/portal${q ? `?q=${encodeURIComponent(q)}` : ""}`);
  } catch {
    portal = null;
  }

  // Top Cities: shown above the hotels normally, and directly below the results when searching.
  const topCitiesSection =
    portal && portal.top_cities.length > 0 ? (
      <section className={`max-w-7xl mx-auto px-4 sm:px-6 ${q ? "pb-12" : "py-12"}`}>
        <div className="flex items-end justify-between mb-6">
          <div>
            <span className="text-xs font-bold uppercase tracking-wider text-blue-600"></span>
            <h2 className="text-2xl font-extrabold text-slate-900 mt-1">Top Cities in HotelsGDS.com</h2>
          </div>
          <Link href={countryHref(ctx, "India")} className="text-sm font-semibold text-blue-600 hover:underline">
            All Destinations &rarr;
          </Link>
        </div>
        <div className="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 lg:grid-cols-6 gap-4">
          {portal.top_cities.map((c) => {
            const cityImg = resolveImageUrl(c.fld_home_image, "city_img");
            return (
              <Link
                key={c.fld_id}
                href={cityHref(ctx, c.fld_city)}
                className="group bg-white rounded-2xl border border-slate-200 overflow-hidden shadow-xs hover:shadow-md transition"
              >
                <div className="h-24 bg-gradient-to-br from-blue-100 to-slate-200 overflow-hidden">
                  <SafeImage
                    src={cityImg}
                    alt={c.fld_city}
                    className="w-full h-full object-cover group-hover:scale-105 transition"
                  />
                </div>
                <div className="p-3">
                  <div className="font-bold text-sm text-slate-900 truncate group-hover:text-blue-600">
                    {c.fld_city}
                  </div>
                  <div className="text-xs text-slate-500">{c.hotel_count} Hotels</div>
                </div>
              </Link>
            );
          })}
        </div>
      </section>
    ) : null;

  return (
    <PortalShell activeNav="portal" hideGds>
      {/* Hero */}
      <section className="relative bg-gradient-to-br from-slate-950 via-blue-950 to-indigo-950 text-white py-14 sm:py-20">
        <div className="max-w-7xl mx-auto px-4 sm:px-6 space-y-8">
          <div className="max-w-3xl space-y-4">
            <span className="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-white/10 border border-white/20 text-xs font-semibold text-amber-300">
              <Globe2 className="w-3.5 h-3.5" />
              {/* GDS wording disabled for now: "HotelsGDS.com · Hotel Microsites & Global Distribution" */}
              HotelsGDS.com · Hotels Across India &amp; Worldwide
            </span>
            <h1 className="text-3xl sm:text-5xl font-extrabold tracking-tight leading-tight">
              Discover Hotels Across India &amp; Book Directly with Instant Confirmation
            </h1>
            <p className="text-sm sm:text-base text-slate-300 max-w-2xl">
              {/* GDS wording disabled for now: "... compare tariffs, or connect your property to global travel agents via GDS." */}
              Explore hotels by country, state &amp; city, compare tariffs, view photos, and send enquiries directly to the hotel.
            </p>
          </div>

          <form action="/" method="GET" className="max-w-2xl flex flex-col sm:flex-row gap-3">
            <div className="relative flex-1">
              <Search className="w-4 h-4 text-slate-400 absolute left-3.5 top-1/2 -translate-y-1/2" />
              <input
                type="text"
                name="q"
                defaultValue={q}
                placeholder="Search hotel name, city, or address..."
                className="w-full rounded-xl bg-white text-slate-900 pl-10 pr-4 py-3 text-sm outline-none shadow-lg"
              />
            </div>
            <button
              type="submit"
              className="px-6 py-3 rounded-xl bg-amber-500 hover:bg-amber-400 text-slate-950 font-bold text-sm shadow-lg transition"
            >
              Search Hotels
            </button>
          </form>

          <div className="flex flex-wrap gap-3 text-xs">
            <Link href="/home" className="px-4 py-2 rounded-xl bg-white/10 hover:bg-white/20 border border-white/15 font-semibold">
              Open Featured Hotel(/home)
            </Link>
            <Link href={countryHref(ctx, "India")} className="px-4 py-2 rounded-xl bg-white/10 hover:bg-white/20 border border-white/15 font-semibold">
              Browse India States &amp; Cities
            </Link>
            {/* GDS link disabled on the homepage for now:
            <Link href="/gds" className="px-4 py-2 rounded-xl bg-white/10 hover:bg-white/20 border border-white/15 font-semibold">
              GDS Services for Hotels (/gds)
            </Link> */}
          </div>
        </div>
      </section>

      {!portal ? (
        <div className="max-w-7xl mx-auto px-4 sm:px-6 py-12">
          <div className="bg-amber-50 border border-amber-200 rounded-2xl p-6 text-sm text-amber-900">
            Could not reach the backend API. Start the Laravel server and MySQL service to load live hotels, cities, and countries.
          </div>
        </div>
      ) : (
        <>
          {!q && topCitiesSection}

          {/* Featured Hotel Microsites */}
          <section className={`max-w-7xl mx-auto px-4 sm:px-6 ${q ? "py-12" : "pb-12"}`}>
            <div className="flex items-end justify-between mb-6">
              <div>
                {/* <span className="text-xs font-bold uppercase tracking-wider text-blue-600">Hotel Microsites</span> */}
                <h2 className="text-2xl font-extrabold text-slate-900 mt-1">
                  {q ? `Search Results for "${q}"` : "Featured Hotels"}
                </h2>
              </div>
            </div>

            {portal.featured_hotels.length === 0 ? (
              <div className="bg-white rounded-2xl border border-slate-200 p-10 text-center text-slate-500 text-sm">
                No matching hotels found.
              </div>
            ) : (
              <div className="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
                {portal.featured_hotels.map((h) => {
                  const hSlug = h.fld_seourl || String(h.fld_id);
                  // Hotel logos are hidden for now: use the slider photo (or the default placeholder).
                  const img = h.slider_image
                    ? resolveImageUrl(h.slider_image, "")
                    : SHOW_HOTEL_LOGO
                    ? resolveImageUrl(h.fld_logo, "hotel_logo")
                    : null;
                  return (
                    <div
                      key={h.fld_id}
                      className="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden flex flex-col hover:shadow-md transition"
                    >
                      <Link href={hotelHref(ctx, hSlug, "/")} className="block h-44 bg-slate-200 overflow-hidden relative">
                        <SafeImage src={img} alt={h.fld_hotelname} className="w-full h-full object-cover" />
                        {h.starting_price && (
                          <span className="absolute bottom-3 right-3 px-3 py-1 rounded-full bg-slate-950/85 text-amber-300 text-xs font-bold">
                            From INR {Number(h.starting_price).toLocaleString()}
                          </span>
                        )}
                      </Link>
                      <div className="p-5 flex-1 flex flex-col justify-between space-y-3">
                        <div>
                          <div className="flex items-center justify-between gap-2">
                            <h3 className="font-bold text-slate-900 text-base truncate">
                              <Link href={hotelHref(ctx, hSlug, "/")} className="hover:text-blue-600">
                                {h.fld_hotelname}
                              </Link>
                            </h3>
                            <StarRating starInfo={h.star_info} size={13} />
                          </div>
                          <div className="flex items-center gap-1 text-xs text-slate-500 mt-1">
                            <MapPin className="w-3.5 h-3.5 text-slate-400 shrink-0" />
                            <span className="truncate">
                              {h.city_name || h.fld_address}
                              {h.fld_state_name ? `, ${h.fld_state_name}` : ""}
                            </span>
                          </div>
                          {h.short_description && (
                            <p className="text-xs text-slate-600 mt-2 line-clamp-2">
                              {stripHtml(h.short_description)}
                            </p>
                          )}
                        </div>
                        <div className="flex items-center gap-2 pt-3 border-t border-slate-100 text-xs">
                          <Link
                            href={hotelHref(ctx, hSlug, "/")}
                            className="flex-1 text-center py-2 rounded-xl bg-blue-600 hover:bg-blue-700 text-white font-semibold"
                          >
                            View Details
                          </Link>
                          <Link
                            href={hotelHref(ctx, hSlug, "/room-tariff")}
                            className="px-3.5 py-2 rounded-xl border border-slate-300 hover:bg-slate-50 text-slate-700 font-semibold"
                          >
                            Tariffs
                          </Link>
                          <Link
                            href={hotelHref(ctx, hSlug, "/photo-gallery")}
                            className="px-3.5 py-2 rounded-xl border border-slate-300 hover:bg-slate-50 text-slate-700 font-semibold"
                          >
                            Photos
                          </Link>
                        </div>
                      </div>
                    </div>
                  );
                })}
              </div>
            )}
          </section>

          {/* When searching: results first, then Top Cities directly below them */}
          {q && topCitiesSection}

          {/* Deals + GDS Highlight — disabled for now (replaced by "Browse Hotels by Country" below). Restore by
              uncommenting and re-adding ArrowRight, Building2, ShieldCheck, Tag to the lucide-react import.
          <section className="max-w-7xl mx-auto px-4 sm:px-6 pb-14 grid grid-cols-1 lg:grid-cols-2 gap-6">
            <div className="bg-white rounded-2xl border border-slate-200 p-6 shadow-sm space-y-4">
              <div className="flex items-center justify-between">
                <div className="flex items-center gap-2">
                  <Tag className="w-5 h-5 text-amber-600" />
                  <h3 className="text-lg font-extrabold text-slate-900">Hot Hotel Deals</h3>
                </div>
                <Link href="/deals" className="text-xs font-semibold text-blue-600 hover:underline">
                  All Deals &rarr;
                </Link>
              </div>
              <div className="divide-y divide-slate-100">
                {portal.deals.slice(0, 4).map((d) => (
                  <Link
                    key={d.fld_id}
                    href={hotelHref(ctx, d.fld_seourl, "/room-tariff")}
                    className="py-3 flex items-center justify-between gap-3 hover:bg-slate-50 px-2 rounded-lg transition"
                  >
                    <div className="min-w-0">
                      <div className="font-semibold text-sm text-slate-900 truncate">{d.fld_deal_name}</div>
                      <div className="text-xs text-slate-500 truncate">{d.fld_hotelname}</div>
                    </div>
                    <span className="shrink-0 font-bold text-sm text-emerald-700">
                      INR {Number(d.fld_price_deal).toLocaleString()}
                    </span>
                  </Link>
                ))}
              </div>
            </div>

            <div className="bg-gradient-to-br from-slate-900 to-blue-950 text-white rounded-2xl p-6 shadow-sm flex flex-col justify-between space-y-5">
              <div className="space-y-3">
                <div className="inline-flex items-center gap-2 text-xs font-bold uppercase tracking-wider text-amber-400">
                  <ShieldCheck className="w-4 h-4" />
                  For Hoteliers &amp; Chains
                </div>
                <h3 className="text-2xl font-extrabold">GDS Representation &amp; Channel Management</h3>
                <p className="text-sm text-slate-300 leading-relaxed">
                  Connect your property seamlessly to Amadeus, Sabre, Galileo, Worldspan, and 2,000+ Internet Distribution websites with zero fixed monthly fees.
                </p>
              </div>
              <div className="flex flex-wrap gap-3">
                <Link
                  href="/gds"
                  className="inline-flex items-center gap-2 px-5 py-2.5 rounded-xl bg-amber-500 hover:bg-amber-400 text-slate-950 font-bold text-xs"
                >
                  Explore GDS Services <ArrowRight className="w-4 h-4" />
                </Link>
                <Link
                  href="/gds_contact"
                  className="inline-flex items-center gap-2 px-5 py-2.5 rounded-xl bg-white/10 hover:bg-white/20 text-white font-semibold text-xs"
                >
                  <Building2 className="w-4 h-4" />
                  Contact GDS Team
                </Link>
              </div>
            </div>
          </section>
          */}

          {/* Countries with hotels (in place of Deals + GDS banner) */}
          <CountriesSection countries={portal.hotel_countries ?? []} ctx={ctx} />

          {/* Holiday Packages */}
          {/* {portal.packages.length > 0 && (
            <section className="max-w-7xl mx-auto px-4 sm:px-6 pb-14">
              <div className="flex items-end justify-between mb-6">
                <div>
                  <span className="text-xs font-bold uppercase tracking-wider text-blue-600">Holiday Packages</span>
                  <h2 className="text-2xl font-extrabold text-slate-900 mt-1">Look Our Best Packages</h2>
                </div>
                <Link href="/holiday-packages" className="text-sm font-semibold text-blue-600 hover:underline">
                  All Packages &rarr;
                </Link>
              </div>
              <div className="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6">
                {portal.packages.slice(0, 4).map((pkg, idx) => (
                  <PackageTile key={pkg.fld_id} pkg={pkg} idx={idx} />
                ))}
              </div>
            </section>
          )} */}
        </>
      )}
    </PortalShell>
  );
}

function CountriesSection({
  countries,
  ctx,
}: {
  countries: { fld_id: number; fld_country_name: string; hotel_count: number }[];
  ctx: HostContext;
}) {
  const list = countries.filter((c) => c.hotel_count > 0 && c.fld_country_name?.trim());
  if (list.length === 0) return null;
  const total = list.reduce((sum, c) => sum + Number(c.hotel_count || 0), 0);

  return (
    <section className="max-w-7xl mx-auto px-4 sm:px-6 pb-14">
      <div className="rounded-3xl bg-gradient-to-br from-slate-900 via-blue-950 to-indigo-950 text-white p-6 sm:p-10 shadow-sm">
        <div className="flex flex-col sm:flex-row sm:items-end sm:justify-between gap-3 mb-6 sm:mb-8">
          <div>
            <span className="inline-flex items-center gap-1.5 text-xs font-bold uppercase tracking-wider text-amber-400">
              <Globe2 className="w-4 h-4" /> Destinations
            </span>
            <h2 className="text-2xl sm:text-3xl font-extrabold mt-1">Browse Hotels by Country</h2>
            <p className="text-sm text-slate-300 mt-1">
              {total.toLocaleString()} hotels listed across {list.length} {list.length === 1 ? "country" : "countries"}.
            </p>
          </div>
        </div>
        <div className="grid grid-cols-1 min-[420px]:grid-cols-2 md:grid-cols-3 lg:grid-cols-4 gap-3 sm:gap-4">
          {list.map((c) => (
            <Link
              key={c.fld_id}
              href={countryHref(ctx, c.fld_country_name.trim())}
              className="group flex items-center gap-3 rounded-2xl bg-white/5 hover:bg-white/15 border border-white/10 hover:border-amber-400/60 px-4 py-3.5 transition"
            >
              <span className="w-10 h-10 shrink-0 rounded-xl bg-amber-500/15 text-amber-300 flex items-center justify-center font-extrabold text-sm">
                {c.fld_country_name.trim().slice(0, 2).toUpperCase()}
              </span>
              <span className="min-w-0 flex-1">
                <span className="block font-bold text-sm truncate group-hover:text-amber-300">
                  {c.fld_country_name.trim()}
                </span>
                <span className="block text-xs text-slate-400">
                  {Number(c.hotel_count).toLocaleString()} {Number(c.hotel_count) === 1 ? "Hotel" : "Hotels"}
                </span>
              </span>
              <MapPin className="w-4 h-4 text-slate-500 group-hover:text-amber-300 shrink-0" />
            </Link>
          ))}
        </div>
      </div>
    </section>
  );
}
