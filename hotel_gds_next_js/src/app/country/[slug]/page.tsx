import type { Metadata } from "next";
import { CountryDirectoryView, CountryResp } from "@/components/GeoViews";
import { apiFetch, LISTING_REVALIDATE } from "@/lib/api";
import { getServerHostContext } from "@/lib/serverHost";
import { canonicalFullUrl, toSlug } from "@/lib/urls";

async function fetchCountry(slug: string): Promise<CountryResp | null> {
  try {
    return await apiFetch<CountryResp>(`/gds/geo/country/${encodeURIComponent(slug)}`, {
      revalidate: LISTING_REVALIDATE,
    });
  } catch {
    return null;
  }
}

export async function generateMetadata({
  params,
}: {
  params: Promise<{ slug: string }>;
}): Promise<Metadata> {
  const { slug } = await params;
  const ctx = await getServerHostContext();
  const data = await fetchCountry(slug);
  const name = data?.country?.fld_country_name || slug;
  const canonical = canonicalFullUrl(ctx, toSlug(name), "/country");
  return {
    title: `Hotels in ${name} | HotelsGDS.com`,
    description: `Explore hotels, states, and top cities in ${name}. Book verified properties across ${name} with instant confirmation on HotelsGDS.com.`,
    alternates: { canonical },
  };
}

export default async function CountrySlugPage({
  params,
}: {
  params: Promise<{ slug: string }>;
}) {
  const { slug } = await params;
  const data = await fetchCountry(slug);
  return <CountryDirectoryView data={data} />;
}
