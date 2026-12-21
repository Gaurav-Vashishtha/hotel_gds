"use client";

import { FormEvent, useState } from "react";
import { apiFetch, GdsHotel, GdsRoom } from "@/lib/api";
import { CheckCircle2, CreditCard, Loader2 } from "lucide-react";

export default function BookingCheckoutClient({
  hotel,
  rooms,
  initialRoomId,
  initialRate = 0,
}: {
  hotel: GdsHotel;
  rooms: GdsRoom[];
  initialRoomId?: number;
  initialRate?: number;
}) {
  const defaultRoom =
    rooms.find((r) => r.fld_id === initialRoomId) || rooms[0] || null;

  const [today] = useState(() => new Date().toISOString().slice(0, 10));
  const [roomId, setRoomId] = useState<number>(defaultRoom?.fld_id || 0);
  const [arrivalDate, setArrivalDate] = useState(() => new Date().toISOString().slice(0, 10));
  const [departureDate, setDepartureDate] = useState(() =>
    new Date(Date.now() + 86400000).toISOString().slice(0, 10)
  );
  const [noRooms, setNoRooms] = useState(1);
  const [adults, setAdults] = useState(2);
  const [children, setChildren] = useState(0);
  const [guestName, setGuestName] = useState("");
  const [guestEmail, setGuestEmail] = useState("");
  const [guestMobile, setGuestMobile] = useState("");
  const [guestAddress, setGuestAddress] = useState("");
  const [specialRequest, setSpecialRequest] = useState("");
  const [loading, setLoading] = useState(false);
  const [error, setError] = useState<string | null>(null);
  const [confirmed, setConfirmed] = useState<{
    booking_no: string;
    total_amount: number;
    nights: number;
  } | null>(null);

  const selectedRoom = rooms.find((r) => r.fld_id === roomId) || defaultRoom;
  const nightlyRate =
    initialRate > 0
      ? initialRate
      : selectedRoom
      ? selectedRoom.fld_cont_sing > 0
        ? selectedRoom.fld_cont_sing
        : selectedRoom.fld_rackrate_sing
      : 0;

  const nights = Math.max(
    1,
    Math.round(
      (new Date(departureDate).getTime() - new Date(arrivalDate).getTime()) /
        86400000
    ) || 1
  );
  const totalEstimate = nightlyRate * noRooms * nights;

  async function handleSubmit(e: FormEvent) {
    e.preventDefault();
    setError(null);
    if (!roomId) {
      setError("Please select a room type.");
      return;
    }
    if (new Date(departureDate) <= new Date(arrivalDate)) {
      setError("Departure date must be after arrival date.");
      return;
    }

    setLoading(true);
    try {
      const res = await apiFetch<{
        booking_no: string;
        total_amount: number;
        nights: number;
      }>("/bookings", {
        method: "POST",
        body: JSON.stringify({
          hotel_id: hotel.fld_id,
          room_id: roomId,
          arrival_date: arrivalDate,
          departure_date: departureDate,
          no_rooms: noRooms,
          adults,
          children,
          price: nightlyRate,
          tax: 0,
          guest_name: guestName,
          guest_email: guestEmail,
          guest_mobile: guestMobile,
          guest_address: guestAddress,
          special_request: specialRequest,
        }),
      });
      setConfirmed(res);
    } catch (err) {
      setError(err instanceof Error ? err.message : "Booking failed.");
    } finally {
      setLoading(false);
    }
  }

  if (confirmed) {
    return (
      <div className="bg-white rounded-2xl border border-emerald-200 shadow-sm p-8 text-center space-y-4">
        <div className="w-14 h-14 mx-auto rounded-full bg-emerald-100 text-emerald-700 flex items-center justify-center">
          <CheckCircle2 className="w-8 h-8" />
        </div>
        <h2 className="text-2xl font-extrabold text-slate-900">
          Reservation Request Confirmed
        </h2>
        <p className="text-sm text-slate-600">
          Booking Reference:{" "}
          <span className="font-mono font-bold text-blue-700 text-base">
            {confirmed.booking_no}
          </span>
        </p>
        <div className="max-w-md mx-auto bg-slate-50 rounded-xl p-4 text-sm text-slate-700 space-y-1">
          <div>
            <strong>Hotel:</strong> {hotel.fld_hotelname}
          </div>
          <div>
            <strong>Stay:</strong> {arrivalDate} &rarr; {departureDate} ({confirmed.nights} night(s))
          </div>
          <div>
            <strong>Total Amount:</strong> INR {Number(confirmed.total_amount).toLocaleString()}
          </div>
        </div>
      </div>
    );
  }

  return (
    <form onSubmit={handleSubmit} className="grid grid-cols-1 lg:grid-cols-12 gap-8">
      <div className="lg:col-span-8 bg-white rounded-2xl border border-slate-200 shadow-sm p-6 space-y-5">
        <h2 className="text-lg font-bold text-slate-900 border-b border-slate-100 pb-3">
          Guest &amp; Stay Details
        </h2>

        {error && (
          <div className="rounded-xl bg-rose-50 border border-rose-200 px-4 py-3 text-sm text-rose-700">
            {error}
          </div>
        )}

        <div className="grid grid-cols-1 sm:grid-cols-2 gap-4">
          <div className="sm:col-span-2">
            <label className="block text-xs font-semibold text-slate-600 mb-1">
              Room Type *
            </label>
            <select
              value={roomId}
              onChange={(e) => setRoomId(Number(e.target.value))}
              required
              className="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm bg-white"
            >
              {rooms.length === 0 && <option value={0}>No rooms configured</option>}
              {rooms.map((r) => {
                const rate = r.fld_cont_sing > 0 ? r.fld_cont_sing : r.fld_rackrate_sing;
                return (
                  <option key={r.fld_id} value={r.fld_id}>
                    {r.room_type_name || `Room #${r.fld_id}`}
                    {rate > 0 ? ` — INR ${Number(rate).toLocaleString()}/night` : ""}
                  </option>
                );
              })}
            </select>
          </div>

          <div>
            <label className="block text-xs font-semibold text-slate-600 mb-1">Check-in Date *</label>
            <input
              type="date"
              value={arrivalDate}
              min={today}
              onChange={(e) => setArrivalDate(e.target.value)}
              required
              className="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm"
            />
          </div>
          <div>
            <label className="block text-xs font-semibold text-slate-600 mb-1">Check-out Date *</label>
            <input
              type="date"
              value={departureDate}
              min={arrivalDate || today}
              onChange={(e) => setDepartureDate(e.target.value)}
              required
              className="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm"
            />
          </div>

          <div>
            <label className="block text-xs font-semibold text-slate-600 mb-1">No. of Rooms</label>
            <input
              type="number"
              min={1}
              max={10}
              value={noRooms}
              onChange={(e) => setNoRooms(Math.max(1, Number(e.target.value)))}
              className="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm"
            />
          </div>
          <div className="grid grid-cols-2 gap-3">
            <div>
              <label className="block text-xs font-semibold text-slate-600 mb-1">Adults</label>
              <input
                type="number"
                min={1}
                max={20}
                value={adults}
                onChange={(e) => setAdults(Math.max(1, Number(e.target.value)))}
                className="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm"
              />
            </div>
            <div>
              <label className="block text-xs font-semibold text-slate-600 mb-1">Children</label>
              <input
                type="number"
                min={0}
                max={10}
                value={children}
                onChange={(e) => setChildren(Math.max(0, Number(e.target.value)))}
                className="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm"
              />
            </div>
          </div>

          <div>
            <label className="block text-xs font-semibold text-slate-600 mb-1">Full Name *</label>
            <input
              type="text"
              required
              value={guestName}
              onChange={(e) => setGuestName(e.target.value)}
              className="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm"
            />
          </div>
          <div>
            <label className="block text-xs font-semibold text-slate-600 mb-1">Email *</label>
            <input
              type="email"
              required
              value={guestEmail}
              onChange={(e) => setGuestEmail(e.target.value)}
              className="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm"
            />
          </div>
          <div>
            <label className="block text-xs font-semibold text-slate-600 mb-1">Mobile *</label>
            <input
              type="tel"
              required
              value={guestMobile}
              onChange={(e) => setGuestMobile(e.target.value)}
              className="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm"
            />
          </div>
          <div>
            <label className="block text-xs font-semibold text-slate-600 mb-1">Address / City</label>
            <input
              type="text"
              value={guestAddress}
              onChange={(e) => setGuestAddress(e.target.value)}
              className="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm"
            />
          </div>
          <div className="sm:col-span-2">
            <label className="block text-xs font-semibold text-slate-600 mb-1">Special Requests</label>
            <textarea
              rows={2}
              value={specialRequest}
              onChange={(e) => setSpecialRequest(e.target.value)}
              className="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm"
            />
          </div>
        </div>
      </div>

      <div className="lg:col-span-4">
        <div className="bg-white rounded-2xl border border-slate-200 shadow-sm p-6 space-y-4 sticky top-24">
          <h3 className="text-base font-bold text-slate-900 border-b border-slate-100 pb-3">
            Reservation Summary
          </h3>
          <div className="space-y-2 text-sm text-slate-600">
            <div className="flex justify-between">
              <span>Hotel</span>
              <span className="font-semibold text-slate-900 text-right">{hotel.fld_hotelname}</span>
            </div>
            <div className="flex justify-between">
              <span>Room</span>
              <span className="font-semibold text-slate-900 text-right">
                {selectedRoom?.room_type_name || "Standard"}
              </span>
            </div>
            <div className="flex justify-between">
              <span>Nights &times; Rooms</span>
              <span className="font-semibold text-slate-900">
                {nights} &times; {noRooms}
              </span>
            </div>
            <div className="flex justify-between">
              <span>Nightly Rate</span>
              <span className="font-semibold text-slate-900">
                INR {Number(nightlyRate).toLocaleString()}
              </span>
            </div>
            <div className="pt-3 border-t border-slate-200 flex justify-between text-base font-extrabold text-slate-900">
              <span>Estimated Total</span>
              <span className="text-blue-700">INR {Number(totalEstimate).toLocaleString()}</span>
            </div>
          </div>

          <button
            type="submit"
            disabled={loading || rooms.length === 0}
            className="w-full inline-flex items-center justify-center gap-2 rounded-xl bg-blue-600 hover:bg-blue-700 text-white font-semibold py-3 px-4 text-sm shadow-sm transition disabled:opacity-60"
          >
            {loading ? <Loader2 className="w-4 h-4 animate-spin" /> : <CreditCard className="w-4 h-4" />}
            {loading ? "Processing Booking..." : "Confirm Reservation"}
          </button>
        </div>
      </div>
    </form>
  );
}
