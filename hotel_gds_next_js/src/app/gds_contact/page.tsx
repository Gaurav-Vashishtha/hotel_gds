import GdsServiceLayout from "@/components/GdsServiceLayout";
import QueryForm from "@/components/QueryForm";
import { Globe, Mail, MapPin, Phone } from "lucide-react";

export default function GdsContactPage() {
  return (
    <GdsServiceLayout
      title="Contact Us for GDS Representation Service"
      subtitle="Partner with HotelsGDS.com for global GDS, IDS, and booking engine connectivity"
      activePath="/gds_contact"
    >
      <div className="grid grid-cols-1 md:grid-cols-2 gap-5">
        <div className="rounded-xl border border-slate-200 bg-slate-50 p-5 space-y-2.5 text-sm">
          <div className="font-bold text-slate-900">
            HotelsGDS.com (A Unit of GDS Hotels Private Limited)
          </div>
          <div className="flex items-start gap-2 text-slate-600">
            <MapPin className="w-4 h-4 text-blue-600 shrink-0 mt-0.5" />
            <span>WZ-73, Near B1, Janakpuri East Metro Station, New Delhi - 110058, India</span>
          </div>
          <div className="flex items-start gap-2 text-slate-600">
            <Phone className="w-4 h-4 text-blue-600 shrink-0 mt-0.5" />
            <div className="space-y-1">
              <div><span className="font-semibold text-slate-800">Phone:</span> +91 11 32-02-02-02</div>
              <div>
                <span className="font-semibold text-slate-800">Mobile (India):</span> +91 742 88 22 22 0,
                +91 742 88 33 33 0
              </div>
              <div>
                <span className="font-semibold text-slate-800">International:</span> +91 99 99 10 22 22,
                +91 9999989548, +91 742 88 44 44 0
              </div>
              <div><span className="font-semibold text-slate-800">Fax:</span> +91 11 26781007</div>
            </div>
          </div>
          <div className="flex items-start gap-2 text-slate-600">
            <Mail className="w-4 h-4 text-blue-600 shrink-0 mt-0.5" />
            <span>
              <a href="mailto:info@hotelsgds.com" className="text-blue-600 hover:underline">info@hotelsgds.com</a>
              {" · "}
              <a href="mailto:customercare@hotelsgds.com" className="text-blue-600 hover:underline">
                customercare@hotelsgds.com
              </a>
            </span>
          </div>
          <div className="flex items-start gap-2 text-slate-600">
            <Globe className="w-4 h-4 text-blue-600 shrink-0 mt-0.5" />
            <span>
              <a href="https://www.hotelsgds.com" target="_blank" rel="noopener noreferrer" className="hover:underline">
                www.HotelsGDS.com
              </a>
              {" · "}
              <a href="https://www.myhoteltrip.com" target="_blank" rel="noopener noreferrer" className="hover:underline">
                www.MyHotelTrip.com
              </a>
            </span>
          </div>
        </div>

        <QueryForm
          hotelName="GDS Representation Services"
          title="Send GDS Partnership Enquiry"
          compact
        />
      </div>
    </GdsServiceLayout>
  );
}
