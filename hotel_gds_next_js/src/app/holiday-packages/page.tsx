import type { Metadata } from "next";
import Link from "next/link";
import PortalShell from "@/components/PortalShell";
import { PackagesView } from "@/components/HotelSubpages";
import { PackageRow } from "@/components/PackageCard";
import { apiFetch, GdsPackage, LISTING_REVALIDATE } from "@/lib/api";
import { buildHotelMetadata, loadHotelBundle } from "@/lib/hotelContext";
import { getServerHostContext } from "@/lib/serverHost";
import { canonicalFullUrl } from "@/lib/urls";
import Pagination from "@/components/Pagination";
import { Luggage, Search } from "lucide-react";

interface PackagesApiResp {
  packages: {
    data: GdsPackage[];
    current_page: number;
    last_page: number;
    total: number;
    per_page?: number;
    from?: number | null;
    to?: number | null;
  };
  categories: Array<{ id: number; name: string }>;
}

export async function generateMetadata({
  searchParams,
}: {
  searchParams: Promise<Record<string, string | string[] | undefined>>;
}): Promise<Metadata> {
  const sp = await searchParams;
  const ctx = await getServerHostContext();
  if (ctx.subdomain || sp.hurl || sp.hotel_id) {
    const bundle = await loadHotelBundle(sp);
    if (bundle) {
      return buildHotelMetadata("packages", "/holiday-packages", "Holiday Packages", sp, bundle);
    }
  }
  return {
    title: "Holiday Packages | HotelsGDS.com",
    description: "Browse holiday and tour packages across India with hotels from the HotelsGDS.com network.",
    alternates: { canonical: canonicalFullUrl(ctx, null, "/holiday-packages") },
  };
}

export default async function HolidayPackagesPage({
  searchParams,
}: {
  searchParams: Promise<Record<string, string | string[] | undefined>>;
}) {
  const sp = await searchParams;
  const ctx = await getServerHostContext();

  if (ctx.subdomain || sp.hurl || sp.hotel_id) {
    const bundle = await loadHotelBundle(sp);
    if (bundle) {
      return <PackagesView bundle={bundle} />;
    }
  }

  const str = (v: string | string[] | undefined) => (typeof v === "string" ? v.trim() : "");
  const city = str(sp.city);
  const q = str(sp.q);
  const packid = str(sp.packid);
  const page = Math.max(1, Number(str(sp.page)) || 1);

  const params = new URLSearchParams();
  if (city) params.set("city", city);
  if (q) params.set("q", q);
  if (packid) params.set("packid", packid);
  if (page > 1) params.set("page", String(page));

  let data: PackagesApiResp | null = null;
  try {
    data = await apiFetch<PackagesApiResp>(`/packages${params.toString() ? `?${params}` : ""}`, {
      revalidate: LISTING_REVALIDATE,
    });
  } catch {
    data = null;
  }

  const packages = data?.packages?.data ?? [];

  return (
    <PortalShell activeNav="packages">
      <section className="bg-gradient-to-r from-slate-900 to-blue-950 text-white py-12 border-b border-slate-800">
        <div className="max-w-7xl mx-auto px-4 sm:px-6 space-y-5">
          <div className="space-y-2">
            <div className="inline-flex items-center gap-1.5 text-xs font-bold uppercase tracking-wider text-amber-400">
              <Luggage className="w-4 h-4" /> Holiday Packages
            </div>
            <h1 className="text-3xl font-extrabold">
              {city ? `Holiday Packages in ${city}` : "Holiday Packages for Memorable Stays"}
            </h1>
            <p className="text-sm text-slate-300">
              Tour and holiday packages across India, combined with hotels from the HotelsGDS.com network.
            </p>
          </div>

          <form action="/holiday-packages" method="GET" className="max-w-3xl flex flex-col sm:flex-row gap-3">
            <input
              type="text"
              name="city"
              defaultValue={city}
              placeholder="Destination city (e.g. Delhi)"
              className="flex-1 rounded-xl bg-white text-slate-900 px-4 py-3 text-sm outline-none"
            />
            <div className="relative flex-1">
              <Search className="w-4 h-4 text-slate-400 absolute left-3.5 top-1/2 -translate-y-1/2" />
              <input
                type="text"
                name="q"
                defaultValue={q}
                placeholder="Search package name..."
                className="w-full rounded-xl bg-white text-slate-900 pl-10 pr-4 py-3 text-sm outline-none"
              />
            </div>
            {data && data.categories.length > 0 && (
              <select
                name="packid"
                defaultValue={packid}
                className="rounded-xl bg-white text-slate-900 px-4 py-3 text-sm outline-none"
              >
                <option value="">All Categories</option>
                {data.categories.map((c) => (
                  <option key={c.id} value={c.id}>
                    {c.name}
                  </option>
                ))}
              </select>
            )}
            <button
              type="submit"
              className="px-6 py-3 rounded-xl bg-amber-500 hover:bg-amber-400 text-slate-950 font-bold text-sm transition"
            >
              Search
            </button>
          </form>
        </div>
      </section>

      <section className="max-w-7xl mx-auto px-4 sm:px-6 py-12 space-y-8">
        {!data ? (
          <div className="bg-amber-50 border border-amber-200 rounded-2xl p-6 text-sm text-amber-900">
            Could not reach the backend API. Start the Laravel server to load holiday packages.
          </div>
        ) : packages.length === 0 ? (
          <div className="bg-white rounded-2xl border border-slate-200 p-10 text-center text-slate-500 text-sm space-y-3">
            <p>No holiday packages found{city ? ` for ${city}` : ""}.</p>
            {(city || q || packid) && (
              <Link href="/holiday-packages" className="inline-block text-blue-600 font-semibold hover:underline">
                View all packages
              </Link>
            )}
          </div>
        ) : (
          <>
            <div id="packages" className="text-sm text-slate-500 scroll-mt-24">{data.packages.total} packages found</div>
            <div className="space-y-6">
              {packages.map((pkg, idx) => (
                <PackageRow key={pkg.fld_id} pkg={pkg} idx={idx} ctx={ctx} />
              ))}
            </div>
            <Pagination
              meta={data.packages}
              basePath="/holiday-packages"
              params={{ city, q, packid }}
              label="packages"
              anchor="packages"
            />
          </>
        )}
      </section>
    </PortalShell>
  );
}
