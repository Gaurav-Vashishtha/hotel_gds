import type { Metadata } from "next";
import { CityDirectoryView, CityResp } from "@/components/GeoViews";
import { apiFetch, LISTING_REVALIDATE } from "@/lib/api";
import { getServerHostContext } from "@/lib/serverHost";
import { canonicalFullUrl, toSlug } from "@/lib/urls";

async function fetchCity(slug: string, page?: string): Promise<CityResp | null> {
  try {
    const qs = page ? `?page=${encodeURIComponent(page)}` : "";
    return await apiFetch<CityResp>(`/gds/geo/city/${encodeURIComponent(slug)}${qs}`, {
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
  const data = await fetchCity(slug);
  const name = data?.city?.fld_city || slug;
  const country = data?.country?.fld_country_name;
  const canonical = canonicalFullUrl(ctx, toSlug(name), "/city");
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

export default async function CitySlugPage({
  params,
  searchParams,
}: {
  params: Promise<{ slug: string }>;
  searchParams: Promise<Record<string, string | string[] | undefined>>;
}) {
  const { slug } = await params;
  const sp = await searchParams;
  const page = typeof sp.page === "string" ? sp.page : "";
  const data = await fetchCity(slug, page);
  return <CityDirectoryView data={data} nav={{ basePath: "/city" }} />;
}
