"use client";

import Link from "next/link";
import { useState } from "react";
import { Building2, Globe, Menu, Phone, X } from "lucide-react";
import { useHostContext } from "./UrlProvider";
import { useSiteMenus } from "./SiteMenuProvider";
import { cityHref, countryHref, portalHref } from "@/lib/urls";

/** Used only when the API is unreachable; the real list comes from admin "Manage Footer". */
const FALLBACK_FOOTER_PAGES = [
  { id: 2, title: "About Us" },
  { id: 1, title: "Contact Us" },
  { id: 4, title: "Services" },
  { id: 5, title: "Refund Policy" },
  { id: 6, title: "Agreement" },
  { id: 3, title: "Privacy Policy" },
] as { id: number; title: string; menu_label?: string }[];

export default function PortalShell({
  activeNav = "home",
  children,
}: {
  activeNav?: string;
  children: React.ReactNode;
}) {
  const [open, setOpen] = useState(false);
  const ctx = useHostContext();
  const { footer: footerPages } = useSiteMenus();

  return (
    <div className="min-h-screen flex flex-col bg-slate-50">
      <div className="bg-slate-950 text-slate-300 text-xs border-b border-slate-800">
        <div className="max-w-7xl mx-auto px-4 sm:px-6 h-9 flex items-center justify-between">
          <div className="flex items-center gap-3">
            <span className="font-semibold text-amber-400">HotelsGDS.com</span>
            <span className="hidden sm:inline text-slate-500">|</span>
            <span className="hidden sm:inline">Global Hotel Reservations &amp; GDS Representation</span>
          </div>
          <div className="flex items-center gap-4">
            <span className="inline-flex items-center gap-1 text-slate-300">
              <Phone className="w-3 h-3 text-amber-400" />
              +91 11 65660303
            </span>
            <Link href={portalHref(ctx, "/gds_contact")} className="hover:text-white">
              Support
            </Link>
          </div>
        </div>
      </div>

      <header className="sticky top-0 z-40 bg-white/95 backdrop-blur border-b border-slate-200 shadow-xs">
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
            <Link href={portalHref(ctx, "/gds")} className="block px-3 py-2 rounded-lg bg-slate-900 text-white font-semibold">
              GDS Services for Hotels
            </Link>
          </div>
        )}
      </header>

      <main className="flex-1">{children}</main>

      <footer className="bg-slate-900 text-slate-300 border-t border-slate-800 mt-14">
        <div className="max-w-7xl mx-auto px-4 sm:px-6 py-10 space-y-6">
          <div className="flex flex-wrap items-center justify-center gap-x-4 gap-y-2 text-xs">
            <Link href={portalHref(ctx, "/")} className="hover:text-white">Home</Link>
            {(footerPages.length ? footerPages : FALLBACK_FOOTER_PAGES).map((p) => (
              <Link
                key={String(p.id)}
                href={portalHref(ctx, "/page_content", { page_id: String(p.id) })}
                className="hover:text-white"
              >
                {p.menu_label || p.title}
              </Link>
            ))}
            {/* <Link href={portalHref(ctx, "/resources")} className="hover:text-white">Resources</Link> */}
            <Link href={portalHref(ctx, "/gds")} className="hover:text-white">GDS Representation</Link>
            <Link href={countryHref(ctx, "India")} className="hover:text-white">India Hotels</Link>
            <Link href={portalHref(ctx, "/deals")} className="hover:text-white">Last Minute Deals</Link>
            <Link href={portalHref(ctx, "/holiday-packages")} className="hover:text-white">Holiday Packages</Link>
          </div>
          <div className="text-center text-xs text-slate-500">
            HotelsGDS.com (A Unit of GDS Hotels Private Limited) · New Delhi, India · &copy; {new Date().getFullYear()}
          </div>
        </div>
      </footer>
    </div>
  );
}
