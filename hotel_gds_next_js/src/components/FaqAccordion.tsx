"use client";

import { useState } from "react";
import { ChevronDown } from "lucide-react";
import { GdsFaq, stripHtml } from "@/lib/api";

interface FaqAccordionProps {
  faqs?: GdsFaq[];
  hotelName: string;
  cityName: string;
  address: string;
  phone: string;
  amenities: string[];
  roomTypes: string[];
}

export default function FaqAccordion({
  faqs = [],
  hotelName,
  cityName,
  address,
  phone,
  amenities,
  roomTypes,
}: FaqAccordionProps) {
  const [openIdx, setOpenIdx] = useState<number | null>(0);

  const amenityText = amenities.length ? amenities.slice(0, 10).join(", ") : "modern hospitality amenities";
  const roomText = roomTypes.length ? Array.from(new Set(roomTypes)).join(", ") : "comfortable guest rooms and suites";

  // Static questions shown on every hotel page
  // (same set as the legacy HotelsGDS microsite includes/faq.php).
  const defaultFaqs: Array<{ q: string; a: string }> = [
    {
      q: `How do I book a room at ${hotelName}?`,
      a: `You can book a room at ${hotelName} by visiting our official website or by calling our reservation hotline ${phone}.`,
    },
    {
      q: `What amenities are offered at ${hotelName}?`,
      a: `${hotelName} offers a range of amenities including ${amenityText} and many more.`,
    },
    {
      q: `What types of rooms do you offer at ${hotelName}?`,
      a: `${hotelName} offers a variety of room types including ${roomText}.`,
    },
    {
      q: `Are there any restaurants near ${hotelName}?`,
      a: `Yes, there are several restaurants and cafes located near ${hotelName}. Our staff will be happy to provide recommendations.`,
    },
    {
      q: `Is parking available at ${hotelName}?`,
      a: `Yes, ${hotelName} has on-site parking available for our guests.`,
    },
    {
      q: `Does ${hotelName} provide airport transportation?`,
      a: `Yes, ${hotelName} offers airport transportation for an additional fee. Please contact our front desk for more information and to arrange pick-up/drop-off.`,
    },
    {
      q: `Are there any tourist attractions near ${hotelName}?`,
      a: `Yes, there are several tourist attractions located near ${hotelName}${cityName ? ` in ${cityName}` : ""}. Our staff can provide information on nearby attractions and assist with arranging tours or transportation.`,
    },
    {
      q: `Is breakfast included in the room rate?`,
      a: `It depends upon the rate plan which you have chosen.`,
    },
    {
      q: `Can I make a reservation on call at ${hotelName}?`,
      a: `Yes, you can contact ${phone} for making a reservation.`,
    },
    {
      q: `What is the address of ${hotelName}?`,
      a: `The address of the hotel is: ${hotelName}, ${address}${cityName && !address.includes(cityName) ? `, ${cityName}` : ""}.`,
    },
    {
      q: `What is the overall guest rating of ${hotelName}?`,
      a: `${hotelName} has an overall guest rating of 4.2/5.`,
    },
    {
      q: `Which IDs are accepted during check-in at ${hotelName}?`,
      a: `Valid photo ID proof is accepted by ${hotelName}, i.e. Aadhaar Card, Driving License or Passport.`,
    },
    {
      q: `Does ${hotelName} provide rooms for couples?`,
      a: `Yes, ${hotelName} provides rooms for couples with valid photo ID proof, i.e. Aadhaar Card, Driving License or Passport.`,
    },
    {
      q: `Will I get a ${hotelName} confirmation voucher after making the booking?`,
      a: `Yes, after making the reservation you will get an automatically generated ${hotelName} confirmation on your registered email id. You need to show it at the hotel reception during check-in.`,
    },
  ];

  // The static questions always come first; FAQs added in the admin are appended after them.
  // Admin FAQs with an empty question, or one identical to a static question, are skipped.
  const normalize = (s: string) => s.replace(/\s+/g, " ").trim().toLowerCase();
  const staticQuestions = new Set(defaultFaqs.map((item) => normalize(item.q)));

  const backendFaqs = (faqs ?? []).filter((item) => {
    const q = normalize(stripHtml(item.fld_question ?? ""));
    return q !== "" && !staticQuestions.has(q);
  });

  const items = [
    ...defaultFaqs.map((item, idx) => ({
      key: `default-${idx}`,
      q: item.q,
      a: item.a,
      isHtml: false,
    })),
    ...backendFaqs.map((item, idx) => ({
      key: `admin-${item.fld_id ?? idx}`,
      q: stripHtml(item.fld_question),
      a: item.fld_answer || "",
      isHtml: true,
    })),
  ];

  return (
    <div className="space-y-3">
      {items.map((item, idx) => {
        const isOpen = openIdx === idx;
        return (
          <div
            key={item.key}
            className="bg-white rounded-xl border border-slate-200 overflow-hidden shadow-xs"
          >
            <button
              type="button"
              onClick={() => setOpenIdx(isOpen ? null : idx)}
              className="w-full px-5 py-4 text-left flex items-center justify-between gap-4 hover:bg-slate-50 transition"
            >
              <span className="font-semibold text-sm sm:text-base text-slate-900">
                {item.q}
              </span>
              <ChevronDown
                className={`w-4 h-4 text-slate-500 shrink-0 transition-transform ${
                  isOpen ? "rotate-180 text-blue-600" : ""
                }`}
              />
            </button>
            {isOpen && (
              <div className="px-5 pb-4 text-sm text-slate-600 leading-relaxed border-t border-slate-100 pt-3">
                {item.isHtml ? (
                  item.a ? (
                    <div
                      className="prose-html text-sm"
                      dangerouslySetInnerHTML={{ __html: item.a }}
                    />
                  ) : (
                    <p>Details available on request.</p>
                  )
                ) : (
                  <p>{item.a}</p>
                )}
              </div>
            )}
          </div>
        );
      })}
    </div>
  );
}
