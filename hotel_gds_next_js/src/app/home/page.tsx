import HotelHomeView from "@/components/HotelHomeView";
import { loadHotelBundle } from "@/lib/hotelContext";
import Link from "next/link";

export default async function HomePage({
  searchParams,
}: {
  searchParams: Promise<Record<string, string | string[] | undefined>>;
}) {
  const sp = await searchParams;
  const bundle = await loadHotelBundle(sp);

  if (!bundle) {
    return (
      <div className="min-h-screen flex items-center justify-center bg-slate-50 p-6">
        <div className="max-w-md bg-white rounded-2xl border border-slate-200 p-8 text-center space-y-4 shadow-sm">
          <h1 className="text-xl font-bold text-slate-900">Hotel Not Found</h1>
          <p className="text-sm text-slate-600">
            Could not load hotel details from the backend API.
          </p>
          <Link href="/" className="inline-block px-5 py-2.5 rounded-xl bg-blue-600 text-white text-sm font-semibold">
            Back to Portal
          </Link>
        </div>
      </div>
    );
  }

  return <HotelHomeView bundle={bundle} />;
}
