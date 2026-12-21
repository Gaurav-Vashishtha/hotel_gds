import type { Metadata } from "next";
import { StateDirectoryView, StateResp } from "@/components/GeoViews";
import { apiFetch, LISTING_REVALIDATE } from "@/lib/api";
import { getServerHostContext } from "@/lib/serverHost";
import { canonicalFullUrl, toSlug } from "@/lib/urls";

async function fetchState(state: string, page?: string): Promise<StateResp | null> {
  try {
    const qs = page ? `?page=${encodeURIComponent(page)}` : "";
    return await apiFetch<StateResp>(`/gds/geo/state${state ? `/${encodeURIComponent(state)}` : ""}${qs}`, {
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
  const slug = (typeof sp.state === "string" && sp.state) || ctx.subdomain || "";
  const data = await fetchState(slug);
  const name = data?.state?.fld_state_name || slug;
  const country = data?.country?.fld_country_name;
  const canonical = canonicalFullUrl(ctx, toSlug(name || ctx.subdomain || "state"), "/state");
  return {
    title: `Hotels in ${name}${country ? `, ${country}` : ""} | HotelsGDS.com`,
    description: `Book hotels in ${name}${country ? `, ${country}` : ""}. Explore cities, hotel tariffs, and instant booking deals on HotelsGDS.com.`,
    alternates: { canonical },
  };
}

export default async function StatePage({
  searchParams,
}: {
  searchParams: Promise<Record<string, string | string[] | undefined>>;
}) {
  const sp = await searchParams;
  const ctx = await getServerHostContext();
  const state = (typeof sp.state === "string" && sp.state) || ctx.subdomain || "";
  const page = typeof sp.page === "string" ? sp.page : "";
  const data = await fetchState(state, page);
  return <StateDirectoryView data={data} nav={{ basePath: "/state" }} />;
}
