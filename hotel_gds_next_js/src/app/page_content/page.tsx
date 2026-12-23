import type { Metadata } from "next";
import PortalShell from "@/components/PortalShell";
import QueryForm from "@/components/QueryForm";
import { resolveImageUrl } from "@/lib/api";
import {
  cmsMetaDescription,
  cmsMetaKeywords,
  cmsMetaTitle,
  fetchCmsPage,
  formatContentHtml,
} from "@/lib/gdsCms";
import { getServerHostContext } from "@/lib/serverHost";
import { canonicalFullUrl } from "@/lib/urls";

/**
 * Footer pages (About Us, Contact Us, Privacy Policy, ...) managed in admin "Manage Footer".
 * Opened as /page_content?page_id=<id> (legacy URLs) or ?page_id=<seo-url>.
 */
type Props = { searchParams: Promise<Record<string, string | string[] | undefined>> };

async function pageIdFrom(searchParams: Props["searchParams"]): Promise<string> {
  const sp = await searchParams;
  return typeof sp.page_id === "string" && sp.page_id.trim() ? sp.page_id.trim() : "2";
}

export async function generateMetadata({ searchParams }: Props): Promise<Metadata> {
  const pageId = await pageIdFrom(searchParams);
  const [ctx, page] = await Promise.all([getServerHostContext(), fetchCmsPage(pageId)]);

  return {
    title: cmsMetaTitle(page),
    description: cmsMetaDescription(page),
    keywords: cmsMetaKeywords(page),
    alternates: {
      canonical: canonicalFullUrl(ctx, null, "/page_content", { page_id: pageId }),
    },
  };
}

export default async function PageContent({ searchParams }: Props) {
  const pageId = await pageIdFrom(searchParams);
  const page = await fetchCmsPage(pageId);

  const heading = page?.heading || page?.title || "Page Information";
  const contentHtml = formatContentHtml(page?.content);
  const image = page?.image ? resolveImageUrl(page.image) : null;
  const isContactPage = pageId === "1" || page?.id === 1 || page?.slug === "contact-us";

  return (
    <PortalShell>
      <section className="bg-slate-900 text-white py-10 border-b border-slate-800">
        <div className="max-w-5xl mx-auto px-4 sm:px-6">
          <h1 className="text-3xl font-extrabold">{heading}</h1>
          {page?.subtitle && <p className="text-sm text-slate-300 mt-2">{page.subtitle}</p>}
        </div>
      </section>
      <section className="max-w-5xl mx-auto px-4 sm:px-6 py-12 space-y-8">
        {page ? (
          <div className="bg-white rounded-2xl border border-slate-200 p-6 sm:p-8 shadow-sm text-slate-700 leading-relaxed space-y-6">
            {image && (
              <img
                src={image}
                alt={heading}
                className="w-full max-h-[420px] object-cover rounded-xl border border-slate-200"
              />
            )}
            {contentHtml ? (
              <div
                className="prose-html gds-content text-sm sm:text-base overflow-x-auto"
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
        {isContactPage && (
          <div className="max-w-2xl">
            <QueryForm title="Send Message to HotelsGDS" />
          </div>
        )}
      </section>
    </PortalShell>
  );
}
