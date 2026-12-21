
import type { Metadata } from "next";

export const metadata: Metadata = {
  title: "Resources | MyHotelTrip.com",
  description: "Resources from MyHotelTrip.com, India's online hotel reservation and travel portal.",
  keywords: "MyHotelTrip Resources, Hotels in India, Hotel Reservations, Travel Packages India",
};

export default function ResourcesPage() {
  return (
    <main className="w-full">
      <div className="mx-auto w-[95%] max-w-[1200px] py-8">
        <div className="border-t border-red-700 mb-6" />

        <h1 className="text-2xl font-semibold text-gray-800 leading-8">
          Resources
        </h1>

        <section className="w-[95%] mx-auto min-h-[100px] py-6" />

        <section className="w-[97%] mx-auto py-4">
          {/* Hotel admin contact details */}
        </section>

        <div className="border-t border-red-700 mt-6" />
      </div>
    </main>
  );
}
