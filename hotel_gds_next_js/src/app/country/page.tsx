import type { Metadata } from "next";
import { CountryDirectoryView, CountryResp } from "@/components/GeoViews";
import { apiFetch, LISTING_REVALIDATE } from "@/lib/api";
import { getServerHostContext } from "@/lib/serverHost";
import { canonicalFullUrl, toSlug } from "@/lib/urls";

async function fetchCountry(country: string): Promise<CountryResp | null> {
  try {
    return await apiFetch<CountryResp>(`/gds/geo/country/${encodeURIComponent(country)}`, {
      revalidate: LISTING_REVALIDATE,
    });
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
  const slug = (typeof sp.country === "string" && sp.country) || ctx.subdomain || "India";
  const data = await fetchCountry(slug);
  const name = data?.country?.fld_country_name || slug;
  const canonical = canonicalFullUrl(ctx, toSlug(name), "/country");
  return {
    title: `Hotels in ${name} | HotelsGDS.com`,
    description: `Explore hotels, states, and top cities in ${name}. Book verified properties across ${name} with instant confirmation on HotelsGDS.com.`,
    alternates: { canonical },
  };
}

export default async function CountryPage({
  searchParams,
}: {
  searchParams: Promise<Record<string, string | string[] | undefined>>;
}) {
  const sp = await searchParams;
  const ctx = await getServerHostContext();
  const country =
    (typeof sp.country === "string" && sp.country) || ctx.subdomain || "India";
  const data = await fetchCountry(country);
  return <CountryDirectoryView data={data} />;
}
