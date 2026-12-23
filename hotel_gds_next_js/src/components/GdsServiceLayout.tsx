import Link from "next/link";
import PortalShell from "./PortalShell";
import GdsSideMenu from "./GdsSideMenu";
import { ArrowLeft } from "lucide-react";


export default function GdsServiceLayout({
  title,
  subtitle,
  activePath,
  children,
}: {
  title: string;
  subtitle?: string;
  activePath: string;
  children: React.ReactNode;
}) {
  return (
    <PortalShell activeNav="gds">
      <div className="bg-gradient-to-r from-slate-900 via-blue-950 to-slate-900 text-white py-10 border-b border-slate-800">
        <div className="max-w-7xl mx-auto px-4 sm:px-6 flex flex-wrap items-center justify-between gap-4">
          <div>
            <div className="text-xs font-semibold uppercase tracking-wider text-amber-400 mb-1">
              GDS Representation Services
            </div>
            <h1 className="text-2xl sm:text-3xl font-extrabold">{title}</h1>
            {subtitle && <p className="text-sm text-slate-300 mt-1">{subtitle}</p>}
          </div>
          <Link
            href="/"
            className="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl bg-white/10 hover:bg-white/20 text-xs font-semibold transition"
          >
            <ArrowLeft className="w-3.5 h-3.5" />
            Back to Portal Home
          </Link>
        </div>
      </div>

      <div className="max-w-7xl mx-auto px-4 sm:px-6 py-10 grid grid-cols-1 lg:grid-cols-4 gap-8">
        <aside className="lg:col-span-1">
          <div className="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden sticky top-24">
            <div className="px-4 py-3 bg-slate-900 text-white text-xs font-bold uppercase tracking-wider">
              GDS Solutions Menu
            </div>
            <GdsSideMenu activePath={activePath} />
          </div>
        </aside>

        <section className="lg:col-span-3">
          <div className="bg-white rounded-2xl border border-slate-200 shadow-sm p-6 sm:p-8 space-y-5 text-slate-700 leading-relaxed text-sm sm:text-base">
            {children}
          </div>
        </section>
      </div>
    </PortalShell>
  );
}
