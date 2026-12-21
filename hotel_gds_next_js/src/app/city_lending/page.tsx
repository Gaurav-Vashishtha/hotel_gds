import type { Metadata } from "next";
import { CityDirectoryView, CityResp } from "@/components/GeoViews";
import { apiFetch, LISTING_REVALIDATE } from "@/lib/api";
import { getServerHostContext } from "@/lib/serverHost";
import { canonicalFullUrl, toSlug } from "@/lib/urls";

async function fetchCity(city: string, id?: string, page?: string): Promise<CityResp | null> {
  try {
    const qs = new URLSearchParams();
    if (id) qs.set("id", id);
    if (page) qs.set("page", page);
    const q = qs.toString() ? `?${qs}` : "";
    const path = city ? `/gds/geo/city/${encodeURIComponent(city)}${q}` : `/gds/geo/city${q}`;
    return await apiFetch<CityResp>(path, { revalidate: LISTING_REVALIDATE });
  } catch {
    return null;
  }
}

export async function generateMetadata({
  searchParams,
}: {
  searchParams: Promise<Record<string, string | string[] | undefined>>;
}): Promise<Metadata> {
  const sp = await searchParams;
  const ctx = await getServerHostContext();
  const str = (v: string | string[] | undefined) => (typeof v === "string" ? v : "");
  const slug = str(sp.city) || str(sp.name) || ctx.subdomain || "";
  const data = await fetchCity(slug, str(sp.id));
  const name = data?.city?.fld_city || slug;
  const country = data?.country?.fld_country_name;
  const canonical = canonicalFullUrl(ctx, toSlug(name || ctx.subdomain || "city"), "/city");
  return {
    title:
      data?.city?.fld_metatitle?.trim() ||
      `Hotels in ${name}${country ? `, ${country}` : ""} | HotelsGDS.com`,
    description:
      data?.city?.fld_metadesc?.trim() ||
      `Find verified hotels in ${name}${country ? `, ${country}` : ""}. Compare tariffs, locations, star categories, and book online on HotelsGDS.com.`,
    alternates: { canonical },
  };
}

export default async function CityLendingPage({
  searchParams,
}: {
  searchParams: Promise<Record<string, string | string[] | undefined>>;
}) {
  const sp = await searchParams;
  const ctx = await getServerHostContext();
  const str = (v: string | string[] | undefined) => (typeof v === "string" ? v : "");
  const city = str(sp.city) || str(sp.name) || ctx.subdomain || "";
  const id = str(sp.id);
  const page = str(sp.page);
  const data = await fetchCity(city, id, page);
  return <CityDirectoryView data={data} nav={{ basePath: "/city" }} />;
}
