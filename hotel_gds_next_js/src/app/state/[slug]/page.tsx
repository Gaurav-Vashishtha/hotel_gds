import type { Metadata } from "next";
import { StateDirectoryView, StateResp } from "@/components/GeoViews";
import { apiFetch, LISTING_REVALIDATE } from "@/lib/api";
import { getServerHostContext } from "@/lib/serverHost";
import { canonicalFullUrl, toSlug } from "@/lib/urls";

async function fetchState(slug: string, page?: string): Promise<StateResp | null> {
  try {
    const qs = page ? `?page=${encodeURIComponent(page)}` : "";
    return await apiFetch<StateResp>(`/gds/geo/state/${encodeURIComponent(slug)}${qs}`, {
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
  const data = await fetchState(slug);
  const name = data?.state?.fld_state_name || slug;
  const country = data?.country?.fld_country_name;
  const canonical = canonicalFullUrl(ctx, toSlug(name), "/state");
  return {
    title: `Hotels in ${name}${country ? `, ${country}` : ""} | HotelsGDS.com`,
    description: `Book hotels in ${name}${country ? `, ${country}` : ""}. Explore cities, hotel tariffs, and instant booking deals on HotelsGDS.com.`,
    alternates: { canonical },
  };
}

export default async function StateSlugPage({
  params,
  searchParams,
}: {
  params: Promise<{ slug: string }>;
  searchParams: Promise<Record<string, string | string[] | undefined>>;
}) {
  const { slug } = await params;
  const sp = await searchParams;
  const page = typeof sp.page === "string" ? sp.page : "";
  const data = await fetchState(slug, page);
  return <StateDirectoryView data={data} nav={{ basePath: "/state" }} />;
}
