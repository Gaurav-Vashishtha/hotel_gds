"use client";

import Link from "next/link";
import { ChevronRight } from "lucide-react";
import { useSiteMenus } from "./SiteMenuProvider";
import { gdsPagePath } from "@/lib/gdsCms";

/** Used only when the API is unreachable; the real menu comes from admin "Manage Footer" (GDS Service Pages). */
const FALLBACK_MENU = [
  { href: "/gds", label: "GDS Overview" },
  { href: "/gds_representation_services", label: "GDS Representation" },
  { href: "/major_global_distibution_system", label: "Global Distribution" },
  { href: "/internet_distribution_system", label: "Internet Distribution" },
  { href: "/Pegasus_Distribution", label: "Pegasus Distribution" },
  { href: "/hotel_property_management_services", label: "Property Management" },
  { href: "/website_booking_engine", label: "Website Booking Engine" },
  { href: "/ta_commission_process", label: "TA Commission Process" },
  { href: "/consortia_rfp_program", label: "Consortia & RFP" },
  { href: "/channel_management_system", label: "Channel Management" },
  { href: "/revenue_management_system", label: "Revenue Management" },
  { href: "/Seamless-Intregration", label: "Seamless Integration" },
  { href: "/gds_contact", label: "Contact Us" },
];

export default function GdsSideMenu({ activePath }: { activePath: string }) {
  const { gds } = useSiteMenus();
  const items = gds.length
    ? gds.map((p) => ({ href: gdsPagePath(p), label: p.menu_label || p.title }))
    : FALLBACK_MENU;

  return (
    <nav className="divide-y divide-slate-100">
      {items.map((item) => {
        const active = activePath === item.href;
        return (
          <Link
            key={item.href}
            href={item.href}
            className={`flex items-center justify-between px-4 py-3 text-sm transition ${
              active ? "bg-blue-50 text-blue-700 font-semibold" : "text-slate-700 hover:bg-slate-50"
            }`}
          >
            <span>{item.label}</span>
            <ChevronRight className="w-4 h-4 text-slate-400" />
          </Link>
        );
      })}
    </nav>
  );
}
