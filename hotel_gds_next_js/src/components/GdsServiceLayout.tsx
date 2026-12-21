import Link from "next/link";
import PortalShell from "./PortalShell";
import { ArrowLeft, ChevronRight } from "lucide-react";

const GDS_MENU = [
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
            <nav className="divide-y divide-slate-100">
              {GDS_MENU.map((item) => {
                const active = activePath === item.href;
                return (
                  <Link
                    key={item.href}
                    href={item.href}
                    className={`flex items-center justify-between px-4 py-3 text-sm transition ${
                      active
                        ? "bg-blue-50 text-blue-700 font-semibold"
                        : "text-slate-700 hover:bg-slate-50"
                    }`}
                  >
                    <span>{item.label}</span>
                    <ChevronRight className="w-4 h-4 text-slate-400" />
                  </Link>
                );
              })}
            </nav>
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
