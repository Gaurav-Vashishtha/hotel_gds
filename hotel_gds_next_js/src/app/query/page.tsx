import type { Metadata } from "next";
import BreadcrumbBanner from "@/components/BreadcrumbBanner";
import MicrositeShell from "@/components/MicrositeShell";
import QueryForm from "@/components/QueryForm";
import { buildHotelMetadata, loadHotelBundle } from "@/lib/hotelContext";
import { getServerHostContext } from "@/lib/serverHost";
import { hotelHref } from "@/lib/urls";

export async function generateMetadata({
  searchParams,
}: {
  searchParams: Promise<Record<string, string | string[] | undefined>>;
}): Promise<Metadata> {
  return buildHotelMetadata("contact", "/query", "Send Enquiry", await searchParams);
}

export default async function QueryPage({
  searchParams,
}: {
  searchParams: Promise<Record<string, string | string[] | undefined>>;
}) {
  const sp = await searchParams;
  const ctx = await getServerHostContext();
  const bundle = await loadHotelBundle(sp);
  if (!bundle) return null;
  const packageName = typeof sp.package === "string" ? sp.package.trim() : "";
  const { hotel } = bundle;
  const hurl = hotel.fld_seourl || String(hotel.fld_id);

  return (
    <MicrositeShell bundle={bundle} activeNav="contact">
      <BreadcrumbBanner
        title="Send Query"
        homeHref={hotelHref(ctx, hurl, "/")}
        crumbs={[{ label: "Send Query" }]}
      />
      <section className="max-w-3xl mx-auto px-4 sm:px-6 py-12">
        <QueryForm
          hotelId={hotel.fld_id}
          hotelName={hotel.fld_hotelname}
          cityName={hotel.city_name || ""}
          stateId={hotel.fld_state}
          title={
            packageName
              ? `Holiday Package Enquiry — ${packageName}`
              : `Send Booking or Group Enquiry — ${hotel.fld_hotelname}`
          }
          initialMessage={packageName ? `I am interested in the holiday package: ${packageName}.` : ""}
        />
      </section>
    </MicrositeShell>
  );
}
