import Link from "next/link";
import {
  GdsPackage,
  packageBookingLink,
  packageDuration,
  packageImageUrl,
  stripHtml,
} from "@/lib/api";
import { HostContext } from "@/lib/urls";
import { ArrowRight, Calendar, MapPin, Tag } from "lucide-react";
import SafeImage from "@/components/SafeImage";

function BookLink({
  pkg,
  hurl,
  ctx,
  className,
  children,
}: {
  pkg: GdsPackage;
  hurl?: string | null;
  ctx?: HostContext;
  className: string;
  children: React.ReactNode;
}) {
  const { href, external } = packageBookingLink(pkg, hurl, ctx);
  if (external) {
    return (
      <a href={href} target="_blank" rel="noopener noreferrer" className={className}>
        {children}
      </a>
    );
  }
  return (
    <Link href={href} className={className}>
      {children}
    </Link>
  );
}

/** Wide card (image left, details right) used on the packages listing pages. */
export function PackageRow({ pkg, idx, hurl, ctx }: { pkg: GdsPackage; idx: number; hurl?: string | null; ctx?: HostContext }) {
  const img = packageImageUrl(pkg, idx);
  const destinations = pkg.city_names?.filter(Boolean) ?? [];
  const summary = stripHtml(pkg.fld_shortdesc) || stripHtml(pkg.fld_contents);

  return (
    <div className="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden grid grid-cols-1 md:grid-cols-12">
      <BookLink pkg={pkg} hurl={hurl} ctx={ctx} className="md:col-span-5 bg-slate-200 min-h-[220px] block">
        <SafeImage src={img} fallback={`/assets/blog/${(idx % 5) + 1}.jpg`} alt={pkg.fld_travelpartner} className="w-full h-full object-cover" />
      </BookLink>
      <div className="md:col-span-7 p-6 flex flex-col justify-between space-y-4">
        <div className="space-y-3">
          <div className="flex flex-wrap items-start justify-between gap-2">
            <h3 className="text-xl font-bold text-slate-900">
              <BookLink pkg={pkg} hurl={hurl} ctx={ctx} className="hover:text-blue-600">
                {pkg.fld_travelpartner}
              </BookLink>
            </h3>
            {Number(pkg.fld_price) > 0 && (
              <span className="px-3 py-1 rounded-full bg-emerald-50 text-emerald-700 text-xs font-bold">
                INR {Number(pkg.fld_price).toLocaleString()}
              </span>
            )}
          </div>
          {pkg.category_name && (
            <div className="inline-flex items-center gap-1.5 text-xs font-semibold text-amber-600">
              <Tag className="w-3.5 h-3.5" /> {pkg.category_name}
            </div>
          )}
          <div className="space-y-1.5 text-sm text-slate-700">
            <div className="flex items-center gap-2">
              <Calendar className="w-4 h-4 text-blue-600 shrink-0" />
              <span>
                <b>Duration</b>: {packageDuration(pkg)}
              </span>
            </div>
            {destinations.length > 0 && (
              <div className="flex items-start gap-2">
                <MapPin className="w-4 h-4 text-blue-600 shrink-0 mt-0.5" />
                <span>
                  <b>Destinations</b>: {destinations.join(" - ")}
                </span>
              </div>
            )}
          </div>
          {summary && <p className="text-sm text-slate-600 line-clamp-3">{summary}</p>}
        </div>
        <div>
          <BookLink
            pkg={pkg}
            hurl={hurl}
            ctx={ctx}
            className="inline-block px-5 py-2.5 rounded-xl bg-blue-600 hover:bg-blue-700 text-white text-xs font-semibold"
          >
            Book Now
          </BookLink>
        </div>
      </div>
    </div>
  );
}

/** Compact tile used in the "Look Our Best Packages" sections. */
export function PackageTile({ pkg, idx, hurl, ctx }: { pkg: GdsPackage; idx: number; hurl?: string | null; ctx?: HostContext }) {
  const img = packageImageUrl(pkg, idx);
  const destinations = pkg.city_names?.filter(Boolean) ?? [];

  return (
    <div className="rounded-2xl border border-slate-200 overflow-hidden bg-slate-50 flex flex-col">
      <BookLink pkg={pkg} hurl={hurl} ctx={ctx} className="block aspect-[16/10] bg-slate-200 overflow-hidden">
        <SafeImage src={img} fallback={`/assets/blog/${(idx % 5) + 1}.jpg`} alt={pkg.fld_travelpartner} className="w-full h-full object-cover" />
      </BookLink>
      <div className="p-5 flex-1 flex flex-col justify-between space-y-3">
        <div className="space-y-1.5">
          <h3 className="font-bold text-slate-900">
            <BookLink pkg={pkg} hurl={hurl} ctx={ctx} className="hover:text-blue-600">
              {pkg.fld_travelpartner}
            </BookLink>
          </h3>
          <div className="text-xs text-slate-600">
            <b>Duration</b>: {packageDuration(pkg)}
            {Number(pkg.fld_price) > 0 && <> · INR {Number(pkg.fld_price).toLocaleString()}</>}
          </div>
          {destinations.length > 0 && (
            <div className="text-xs text-slate-600">
              <b>Destinations</b>: {destinations.join(" - ")}
            </div>
          )}
          {pkg.fld_shortdesc && (
            <p className="text-xs text-slate-600 line-clamp-2">{stripHtml(pkg.fld_shortdesc)}</p>
          )}
        </div>
        <BookLink
          pkg={pkg}
          hurl={hurl}
          ctx={ctx}
          className="inline-flex items-center gap-1 text-xs font-semibold text-blue-600 hover:underline"
        >
          Book Now <ArrowRight className="w-3.5 h-3.5" />
        </BookLink>
      </div>
    </div>
  );
}
