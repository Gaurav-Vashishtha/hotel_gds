import type { Metadata } from "next";
import Link from "next/link";
import { notFound } from "next/navigation";
import GdsServiceLayout from "./GdsServiceLayout";
import { resolveImageUrl } from "@/lib/api";
import {
  cmsMetaDescription,
  cmsMetaKeywords,
  cmsMetaTitle,
  fetchCmsPage,
  formatContentHtml,
  gdsPagePath,
  gdsSlug,
} from "@/lib/gdsCms";
import { GDS_PAGES, GdsBlock } from "@/lib/gdsPages";
import { ArrowRight, CheckCircle2, Globe2, Mail } from "lucide-react";

function BulletList({ items }: { items: string[] }) {
  return (
    <ul className="space-y-2.5">
      {items.map((item, idx) => (
        <li key={idx} className="flex items-start gap-2.5 text-sm text-slate-800">
          <CheckCircle2 className="w-4 h-4 text-emerald-600 shrink-0 mt-0.5" />
          <span>{item}</span>
        </li>
      ))}
    </ul>
  );
}

function Block({ block }: { block: GdsBlock }) {
  switch (block.type) {
    case "p":
      return <p className="text-slate-700 leading-relaxed">{block.text}</p>;

    case "heading":
      return <h2 className="text-lg font-bold text-slate-900 pt-2">{block.text}</h2>;

    case "note":
      return <p className="text-xs italic text-slate-500">{block.text}</p>;

    case "list":
      return (
        <div className="bg-slate-50 border border-slate-200 rounded-xl p-5 space-y-3">
          {block.title && <h3 className="text-sm font-bold text-slate-900">{block.title}</h3>}
          <BulletList items={block.items} />
        </div>
      );

    case "provider":
      return (
        <div className="rounded-xl border border-slate-200 bg-white p-5 space-y-3 shadow-xs">
          <div className="flex flex-wrap items-center justify-between gap-3 pb-3 border-b border-dashed border-slate-200">
            <div className="flex items-center gap-3">
              <div className="w-10 h-10 rounded-lg bg-gradient-to-br from-blue-600 to-indigo-700 text-white flex items-center justify-center">
                <Globe2 className="w-5 h-5" />
              </div>
              <div>
                <h2 className="text-lg font-bold text-slate-900 leading-tight">{block.name}</h2>
                {block.region && (
                  <div className="text-xs font-semibold text-amber-600">{block.region}</div>
                )}
              </div>
            </div>
            {block.link && (
              <Link
                href={block.link.href}
                className="inline-flex items-center gap-1 text-xs font-semibold text-blue-600 hover:underline"
              >
                {block.link.label} <ArrowRight className="w-3.5 h-3.5" />
              </Link>
            )}
          </div>
          <p className="text-sm text-slate-700 leading-relaxed">{block.intro}</p>
          {block.items && block.items.length > 0 && <BulletList items={block.items} />}
          {block.outro && <p className="text-sm text-slate-700">{block.outro}</p>}
        </div>
      );

    case "stats":
      return (
        <div className="rounded-xl border border-slate-200 overflow-hidden">
          {block.title && (
            <div className="px-5 py-3 bg-slate-50 border-b border-slate-200 text-sm font-bold text-slate-900">
              {block.title}
            </div>
          )}
          <table className="w-full text-sm">
            <tbody className="divide-y divide-slate-100">
              {block.rows.map(([label, value], idx) => (
                <tr key={idx} className="hover:bg-slate-50">
                  <td className="px-5 py-2.5 text-slate-700">{label}</td>
                  <td className="px-5 py-2.5 text-right font-bold text-blue-700 whitespace-nowrap">{value}</td>
                </tr>
              ))}
            </tbody>
          </table>
        </div>
      );

    case "tags":
      return (
        <div className="space-y-3">
          {block.title && (
            <div className="flex items-center justify-between gap-2">
              <h2 className="text-lg font-bold text-slate-900">{block.title}</h2>
              <span className="text-xs font-semibold text-slate-500">{block.items.length} partners</span>
            </div>
          )}
          <div
            className={`grid gap-2 ${
              block.dense ? "grid-cols-1 sm:grid-cols-2 lg:grid-cols-3" : "grid-cols-1 sm:grid-cols-2"
            }`}
          >
            {block.items.map((item, idx) => (
              <div
                key={`${item}-${idx}`}
                className="px-3 py-2 rounded-lg border border-slate-200 bg-slate-50 text-xs font-medium text-slate-700 truncate"
                title={item}
              >
                {item}
              </div>
            ))}
          </div>
        </div>
      );

    case "image":
      return (
        <img
          src={block.src}
          alt={block.alt}
          className="w-full rounded-xl border border-slate-200 shadow-xs"
        />
      );

    case "contact":
      return (
        <div className="flex items-start gap-3 rounded-xl border border-blue-200 bg-blue-50 p-5 text-sm text-slate-800">
          <Mail className="w-5 h-5 text-blue-600 shrink-0 mt-0.5" />
          <p>
            {block.text}{" "}
            <a href={`mailto:${block.email}`} className="font-semibold text-blue-700 hover:underline">
              {block.email}
            </a>
            .
          </p>
        </div>
      );
  }
}

/** Sidebar item to highlight: per-GDS distribution lists are sub-pages of "Global Distribution". */
function sidebarPath(path: string): string {
  return /_Distribution_List$|-distribution-list$/i.test(path) ? "/major_global_distibution_system" : path;
}

async function loadPage(slug: string) {
  const fallback = Object.hasOwn(GDS_PAGES, slug) ? GDS_PAGES[slug] : null;
  const cms = await fetchCmsPage(gdsSlug(slug));
  return { cms: cms && cms.section !== "footer" ? cms : null, fallback };
}

/** <title>, description and keywords of a GDS service page, as set in admin "Manage Footer". */
export async function gdsPageMetadata(slug: string): Promise<Metadata> {
  const { cms, fallback } = await loadPage(slug);
  return {
    title: cmsMetaTitle(cms, fallback ? `${fallback.title} | HotelsGDS.com` : undefined),
    description: cmsMetaDescription(cms, fallback?.subtitle),
    keywords: cmsMetaKeywords(cms),
  };
}

/**
 * A GDS service page. Content comes from tbl_gds_pages (admin "Manage Footer" -> GDS Service Pages);
 * the static blocks in gdsPages.ts are shown only when the page is missing there or the API is down.
 */
export default async function GdsPageRenderer({ slug }: { slug: string }) {
  const { cms, fallback } = await loadPage(slug);
  const contentHtml = formatContentHtml(cms?.content);

  if (!cms && !fallback) {
    notFound();
  }

  const useCms = Boolean(cms && contentHtml);
  const page = fallback ?? GDS_PAGES.gds;
  const path = cms ? gdsPagePath(cms) : page.slug;
  const image = cms?.image ? resolveImageUrl(cms.image) : null;

  return (
    <GdsServiceLayout
      title={cms?.heading || page.title}
      subtitle={(cms ? cms.subtitle : page.subtitle) || undefined}
      activePath={sidebarPath(path)}
    >
      {image && (
        <img
          src={image}
          alt={cms?.heading || cms?.title || ""}
          className="w-full max-h-[420px] object-cover rounded-xl border border-slate-200 shadow-xs"
        />
      )}

      {useCms ? (
        <div className="prose-html gds-content overflow-x-auto" dangerouslySetInnerHTML={{ __html: contentHtml }} />
      ) : (
        page.blocks.map((block, idx) => <Block key={idx} block={block} />)
      )}

      <div className="pt-4 border-t border-slate-100 flex flex-wrap items-center justify-between gap-4">
        <p className="text-xs text-slate-500">
          Interested in connecting your property to global travel agents?
        </p>
        <Link
          href="/gds_contact"
          className="inline-flex items-center gap-2 px-5 py-2.5 rounded-xl bg-blue-600 hover:bg-blue-700 text-white text-xs font-semibold"
        >
          Contact GDS Representation Team <ArrowRight className="w-4 h-4" />
        </Link>
      </div>
    </GdsServiceLayout>
  );
}
