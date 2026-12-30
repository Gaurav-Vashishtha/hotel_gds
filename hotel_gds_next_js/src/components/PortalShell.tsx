"use client";

import Link from "next/link";
import { useState } from "react";
import { Building2, Globe, Menu, Phone, X } from "lucide-react";
import { useHostContext } from "./UrlProvider";
import { useSiteMenus } from "./SiteMenuProvider";
import { cityHref, countryHref, portalHref } from "@/lib/urls";
import { SHOW_GDS } from "@/lib/features";

/** Used only when the API is unreachable; the real list comes from admin "Manage Footer". */
const FALLBACK_FOOTER_PAGES = [
  { id: 2, title: "About Us" },
  { id: 1, title: "Contact Us" },
  { id: 4, title: "Services" },
  { id: 5, title: "Refund Policy" },
  { id: 6, title: "Agreement" },
  { id: 3, title: "Privacy Policy" },
] as { id: number; title: string; menu_label?: string }[];

/** Portal contact number shown in the top strip and footer. */
const CONTACT_PHONE = "+91 11 65660303";
const CONTACT_TEL = `tel:${CONTACT_PHONE.replace(/[^\d+]/g, "")}`;

export default function PortalShell({
  activeNav = "home",
  hideGds = false,
  children,
}: {
  activeNav?: string;
  /** Force GDS promotional links/text off on this page (they are also off site-wide while SHOW_GDS is false). */
  hideGds?: boolean;
  children: React.ReactNode;
}) {
  const [open, setOpen] = useState(false);
  const ctx = useHostContext();
  const { footer: footerPages } = useSiteMenus();
  // GDS links/text are switched off site-wide for now (SHOW_GDS in lib/features); hideGds forces them off per page.
  const showGds = SHOW_GDS && !hideGds;
  const footerList = footerPages.length ? footerPages : FALLBACK_FOOTER_PAGES;

  return (
    <div className="min-h-screen flex flex-col bg-slate-50 overflow-x-clip">
      {/* Top strip + header stay pinned together while scrolling (also on mobile). */}
      <div className="sticky top-0 z-40">
      {/* Top strip: only "Asia Hotels and Resorts" (link to home) and the contact number.
          Removed for now: "HotelsGDS.com" label, tagline and the Support link. */}
      <div className="bg-slate-950 text-slate-300 text-xs border-b border-slate-800">
        <div className="max-w-7xl mx-auto px-3 sm:px-6 min-h-9 py-1.5 flex items-center justify-between gap-3">
          <Link
            href={portalHref(ctx, "/")}
            className="font-semibold text-amber-400 hover:text-amber-300 transition truncate min-w-0"
          >
            Asia Hotels and Resorts
          </Link>
          <a
            href={CONTACT_TEL}
            className="inline-flex items-center gap-1.5 font-semibold text-white hover:text-amber-300 whitespace-nowrap shrink-0"
            aria-label={`Call ${CONTACT_PHONE}`}
          >
            <Phone className="w-3.5 h-3.5 text-amber-400" />
            {CONTACT_PHONE}
          </a>
        </div>
      </div>

      <header className="bg-white/95 backdrop-blur border-b border-slate-200 shadow-xs">
        <div className="max-w-7xl mx-auto px-4 sm:px-6 h-16 flex items-center justify-between gap-4">
          <Link href={portalHref(ctx, "/")} className="flex items-center gap-2.5">
            <div className="w-10 h-10 rounded-xl bg-gradient-to-br from-blue-600 to-indigo-700 text-white flex items-center justify-center shadow-sm">
              <Building2 className="w-5 h-5" />
            </div>
            <div>
              <div className="text-lg font-extrabold text-slate-900 leading-tight">
                HotelsGDS<span className="text-blue-600"></span>
              </div>
              <div className="text-[11px] text-slate-500">Worldwide Hotel Network</div>
            </div>
          </Link>

          <nav className="hidden md:flex items-center gap-1 text-sm font-medium text-slate-700">
            <Link
              href={portalHref(ctx, "/")}
              className={`px-3 py-2 rounded-lg transition ${
                activeNav === "portal" ? "bg-blue-50 text-blue-700 font-semibold" : "hover:bg-slate-100"
              }`}
            >
              Portal Home
            </Link>
            {/* <Link
              href={portalHref(ctx, "/home")}
              className={`px-3 py-2 rounded-lg transition ${
                activeNav === "home" ? "bg-blue-50 text-blue-700 font-semibold" : "hover:bg-slate-100"
              }`}
            >
              Hotel Microsite
            </Link> */}
            <Link
              href={countryHref(ctx, "India")}
              className={`px-3 py-2 rounded-lg transition ${
                activeNav === "country" ? "bg-blue-50 text-blue-700 font-semibold" : "hover:bg-slate-100"
              }`}
            >
              Countries
            </Link>
            <Link
              href={cityHref(ctx, "Goa")}
              className={`px-3 py-2 rounded-lg transition ${
                activeNav === "city" ? "bg-blue-50 text-blue-700 font-semibold" : "hover:bg-slate-100"
              }`}
            >
              Cities
            </Link>
            {/* <Link
              href={portalHref(ctx, "/deals")}
              className={`px-3 py-2 rounded-lg transition ${
                activeNav === "deals" ? "bg-blue-50 text-blue-700 font-semibold" : "hover:bg-slate-100"
              }`}
            >
              Deals
            </Link> */}
            {/* <Link
              href={portalHref(ctx, "/holiday-packages")}
              className={`px-3 py-2 rounded-lg transition ${
                activeNav === "packages" ? "bg-blue-50 text-blue-700 font-semibold" : "hover:bg-slate-100"
              }`}
            >
              Packages
            </Link> */}
            {showGds && (
            <Link
              href={portalHref(ctx, "/gds")}
              className={`ml-2 px-4 py-2 rounded-xl font-semibold transition inline-flex items-center gap-1.5 ${
                activeNav === "gds"
                  ? "bg-amber-500 text-slate-950"
                  : "bg-slate-900 hover:bg-slate-800 text-white"
              }`}
            >
              <Globe className="w-4 h-4" />
              <span>GDS Services for Hotels</span>
            </Link>
            )}
          </nav>

          <button
            type="button"
            onClick={() => setOpen(!open)}
            className="md:hidden p-2 rounded-lg border border-slate-200 text-slate-700"
          >
            {open ? <X className="w-5 h-5" /> : <Menu className="w-5 h-5" />}
          </button>
        </div>

        {open && (
          <div className="md:hidden border-t border-slate-200 bg-white px-4 py-3 space-y-1 text-sm">
            <Link href={portalHref(ctx, "/")} className="block px-3 py-2 rounded-lg hover:bg-slate-100">Portal Home</Link>
            {/* <Link href={portalHref(ctx, "/home")} className="block px-3 py-2 rounded-lg hover:bg-slate-100">Hotel Microsite</Link> */}
            <Link href={countryHref(ctx, "India")} className="block px-3 py-2 rounded-lg hover:bg-slate-100">Countries</Link>
            <Link href={cityHref(ctx, "Goa")} className="block px-3 py-2 rounded-lg hover:bg-slate-100">Cities</Link>
            {/* <Link href={portalHref(ctx, "/deals")} className="block px-3 py-2 rounded-lg hover:bg-slate-100">Deals</Link> */}
            {/* <Link href={portalHref(ctx, "/holiday-packages")} className="block px-3 py-2 rounded-lg hover:bg-slate-100">Packages</Link> */}
            {showGds && (
              <Link href={portalHref(ctx, "/gds")} className="block px-3 py-2 rounded-lg bg-slate-900 text-white font-semibold">
                GDS Services for Hotels
              </Link>
            )}
            <a href={CONTACT_TEL} className="flex items-center gap-2 px-3 py-2 rounded-lg text-blue-700 font-semibold hover:bg-slate-100">
              <Phone className="w-4 h-4" /> Call {CONTACT_PHONE}
            </a>
          </div>
        )}
      </header>
      </div>

      <main className="flex-1">{children}</main>

      <footer className="bg-slate-900 text-slate-300 border-t border-slate-800 mt-14">
        <div className="max-w-7xl mx-auto px-4 sm:px-6 py-10 space-y-6">
          <div className="flex flex-wrap items-center justify-center gap-x-4 gap-y-2 text-xs">
            <Link href={portalHref(ctx, "/")} className="hover:text-white">Home</Link>
            {footerList.map((p) => (
              <Link
                key={String(p.id)}
                href={portalHref(ctx, "/page_content", { page_id: String(p.id) })}
                className="hover:text-white"
              >
                {p.menu_label || p.title}
              </Link>
            ))}
            {/* <Link href={portalHref(ctx, "/resources")} className="hover:text-white">Resources</Link> */}
            {/* {showGds && <Link href={portalHref(ctx, "/gds")} className="hover:text-white">GDS Representation</Link>} */}
            <Link href={countryHref(ctx, "India")} className="hover:text-white">India Hotels</Link>
            {/* <Link href={portalHref(ctx, "/deals")} className="hover:text-white">Last Minute Deals</Link> */}
            {/* <Link href={portalHref(ctx, "/holiday-packages")} className="hover:text-white">Holiday Packages</Link> */}
          </div>
          <div className="flex justify-center">
            <a
              href={CONTACT_TEL}
              className="inline-flex items-center gap-2 px-4 py-2 rounded-xl bg-white/5 border border-white/10 hover:bg-white/10 text-sm font-semibold text-white"
              aria-label={`Call ${CONTACT_PHONE}`}
            >
              <Phone className="w-4 h-4 text-amber-400" />
              <span>Call us: {CONTACT_PHONE}</span>
            </a>
          </div>
          <div className="text-center text-xs text-slate-500">
            HotelsGDS.com (A Unit of GDS Hotels Private Limited) · New Delhi, India · &copy; {new Date().getFullYear()}
          </div>
        </div>
      </footer>
    </div>
  );
}
