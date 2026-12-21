import type { Metadata } from "next";
import PortalShell from "@/components/PortalShell";
import QueryForm from "@/components/QueryForm";
import { apiFetch, GdsFooterPage, stripHtml } from "@/lib/api";
import { getServerHostContext } from "@/lib/serverHost";
import { canonicalFullUrl } from "@/lib/urls";

async function fetchGdsPage(pageId: string): Promise<GdsFooterPage | null> {
  try {
    const res = await apiFetch<{ page: GdsFooterPage }>(
      `/gds/pages/${encodeURIComponent(pageId)}`
    );
    return res?.page ?? null;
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
  const pageId = typeof sp.page_id === "string" && sp.page_id.trim() ? sp.page_id.trim() : "2";
  const page = await fetchGdsPage(pageId);

  const title =
    page?.meta_title?.trim() ||
    (page?.title ? `${page.title} | HotelsGDS.com` : "HotelsGDS.com");
  const description =
    page?.meta_description?.trim() ||
    (page?.content ? stripHtml(page.content).slice(0, 160) : undefined);

  return {
    title,
    description,
    alternates: {
      canonical: canonicalFullUrl(ctx, null, "/page_content", { page_id: pageId }),
    },
  };
}

function formatContentHtml(raw: string): string {
  const trimmed = raw.trim();
  if (!trimmed) return "";
  if (/<(p|div|table|ul|ol|h[1-6]|br)\b/i.test(trimmed)) {
    return trimmed;
  }
  return trimmed
    .split(/\r?\n\r?\n+/)
    .map((para) => `<p>${para.replace(/\r?\n/g, "<br />")}</p>`)
    .join("");
}

export default async function PageContent({
  searchParams,
}: {
  searchParams: Promise<Record<string, string | string[] | undefined>>;
}) {
  const sp = await searchParams;
  const pageId = typeof sp.page_id === "string" && sp.page_id.trim() ? sp.page_id.trim() : "2";
  const page = await fetchGdsPage(pageId);

  const heading = page?.heading || page?.title || "Page Information";
  const contentHtml = page?.content ? formatContentHtml(page.content) : "";

  return (
    <PortalShell>
      <section className="bg-slate-900 text-white py-10 border-b border-slate-800">
        <div className="max-w-5xl mx-auto px-4 sm:px-6">
          <h1 className="text-3xl font-extrabold">{heading}</h1>
        </div>
      </section>
      <section className="max-w-5xl mx-auto px-4 sm:px-6 py-12 space-y-8">
        {page ? (
          <div className="bg-white rounded-2xl border border-slate-200 p-6 sm:p-8 shadow-sm text-slate-700 leading-relaxed">
            {contentHtml ? (
              <div
                className="prose-html text-sm sm:text-base overflow-x-auto"
                dangerouslySetInnerHTML={{ __html: contentHtml }}
              />
            ) : (
              <p className="text-sm text-slate-500">Content is currently empty.</p>
            )}
          </div>
        ) : (
          <div className="bg-amber-50 border border-amber-200 rounded-2xl p-6 text-sm text-amber-900">
            This page is unavailable or inactive, or the backend API could not be reached.
          </div>
        )}
        {pageId === "1" && (
          <div className="max-w-2xl">
            <QueryForm title="Send Message to HotelsGDS" />
          </div>
        )}
      </section>
    </PortalShell>
  );
}
