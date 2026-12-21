import Link from "next/link";
import { ChevronRight } from "lucide-react";

export default function BreadcrumbBanner({
  title,
  homeHref,
  crumbs,
}: {
  title: string;
  homeHref: string;
  crumbs: { label: string; href?: string }[];
}) {
  return (
    <section
      className="relative bg-slate-900 text-white py-12 bg-cover bg-center border-b border-slate-800"
      style={{ backgroundImage: "url('/assets/breadcrumbs/gallery.jpg')" }}
    >
      <div className="absolute inset-0 bg-slate-950/75" />
      <div className="relative max-w-7xl mx-auto px-4 sm:px-6 flex flex-wrap items-center justify-between gap-4">
        <h1 className="text-2xl sm:text-3xl font-extrabold tracking-tight">{title}</h1>
        <nav className="flex flex-wrap items-center gap-1.5 text-xs sm:text-sm text-slate-300">
          <Link href={homeHref} className="hover:text-white font-medium">
            Home
          </Link>
          {crumbs.map((c, idx) => (
            <span key={idx} className="inline-flex items-center gap-1.5">
              <ChevronRight className="w-3.5 h-3.5 text-slate-500" />
              {c.href ? (
                <Link href={c.href} className="hover:text-white font-medium">
                  {c.label}
                </Link>
              ) : (
                <span className="text-amber-400 font-semibold">{c.label}</span>
              )}
            </span>
          ))}
        </nav>
      </div>
    </section>
  );
}
