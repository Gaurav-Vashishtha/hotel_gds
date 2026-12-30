"use client";

import { FormEvent, useState } from "react";
import { apiFetch } from "@/lib/api";
import { Calendar, CheckCircle2, Loader2, Send } from "lucide-react";

interface QueryFormProps {
  hotelName?: string;
  hotelId?: number;
  cityName?: string;
  stateId?: number;
  title?: string;
  compact?: boolean;
  initialMessage?: string;
}

export default function QueryForm({
  hotelName = "",
  hotelId,
  cityName = "",
  stateId,
  title = "Check Availability & Send Enquiry",
  compact = false,
  initialMessage = "",
}: QueryFormProps) {
  const [today] = useState(() => new Date().toISOString().slice(0, 10));
  const [checkIn, setCheckIn] = useState(() => new Date().toISOString().slice(0, 10));
  const [checkOut, setCheckOut] = useState(() =>
    new Date(Date.now() + 86400000).toISOString().slice(0, 10)
  );
  const [name, setName] = useState("");
  const [email, setEmail] = useState("");
  const [mobile, setMobile] = useState("");
  const [adults, setAdults] = useState("2");
  const [kids, setKids] = useState("0");
  const [message, setMessage] = useState(initialMessage);
  const [loading, setLoading] = useState(false);
  const [error, setError] = useState<string | null>(null);
  const [success, setSuccess] = useState<string | null>(null);

  async function handleSubmit(e: FormEvent) {
    e.preventDefault();
    setError(null);
    setSuccess(null);

    if (new Date(checkOut) <= new Date(checkIn)) {
      setError("Check-out date must be after check-in date.");
      return;
    }

    setLoading(true);
    try {
      const res = await apiFetch<{ message: string }>("/gds/query", {
        method: "POST",
        body: JSON.stringify({
          hotel_id: hotelId,
          hotel_name: hotelName,
          city: cityName,
          state: stateId ? String(stateId) : "",
          check_in: checkIn,
          check_out: checkOut,
          name,
          email,
          mobile,
          adults: Number(adults),
          kids: Number(kids),
          message,
          // Exact page (incl. query string) the enquiry was sent from; stored and shown in admin.
          source_url: window.location.href,
        }),
      });
      setSuccess(res.message);
      setName("");
      setEmail("");
      setMobile("");
      setMessage("");
    } catch (err) {
      setError(err instanceof Error ? err.message : "Failed to send enquiry.");
    } finally {
      setLoading(false);
    }
  }

  return (
    <div className="w-full min-w-0 bg-white/95 backdrop-blur rounded-2xl border border-slate-200 shadow-xl p-4 sm:p-6 text-slate-800">
      <div className="flex items-center justify-between mb-4 border-b border-slate-100 pb-3">
        <div>
          <h3 className="text-base sm:text-lg font-bold text-slate-900">{title}</h3>
          {hotelName && (
            <p className="text-xs text-slate-500 mt-0.5">
              {hotelName}{cityName ? `, ${cityName}` : ""}
            </p>
          )}
        </div>
        <Calendar className="w-5 h-5 text-blue-600 shrink-0" />
      </div>

      {success && (
        <div className="mb-4 rounded-xl bg-emerald-50 border border-emerald-200 px-4 py-3 text-sm text-emerald-800 flex items-start gap-2.5">
          <CheckCircle2 className="w-5 h-5 text-emerald-600 shrink-0 mt-0.5" />
          <span>{success}</span>
        </div>
      )}
      {error && (
        <div className="mb-4 rounded-xl bg-rose-50 border border-rose-200 px-4 py-3 text-sm text-rose-700">
          {error}
        </div>
      )}

      <form onSubmit={handleSubmit} className="space-y-3.5">
        <div className="grid grid-cols-1 sm:grid-cols-2 gap-3">
          <div>
            <label className="block text-sm sm:text-xs font-semibold text-slate-600 mb-1">Check-in Date</label>
            <input
              type="date"
              value={checkIn}
              min={today}
              onChange={(e) => setCheckIn(e.target.value)}
              required
              className="w-full min-w-0 rounded-xl border border-slate-300 px-3 py-2.5 text-base sm:text-sm focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20 outline-none"
            />
          </div>
          <div>
            <label className="block text-sm sm:text-xs font-semibold text-slate-600 mb-1">Check-out Date</label>
            <input
              type="date"
              value={checkOut}
              min={checkIn || today}
              onChange={(e) => setCheckOut(e.target.value)}
              required
              className="w-full min-w-0 rounded-xl border border-slate-300 px-3 py-2.5 text-base sm:text-sm focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20 outline-none"
            />
          </div>
        </div>

        <div className="grid grid-cols-1 sm:grid-cols-2 gap-3">
          <div>
            <label className="block text-sm sm:text-xs font-semibold text-slate-600 mb-1">Your Name *</label>
            <input
              type="text"
              value={name}
              onChange={(e) => setName(e.target.value)}
              placeholder="Full Name"
              required
              className="w-full min-w-0 rounded-xl border border-slate-300 px-3 py-2.5 text-base sm:text-sm focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20 outline-none"
            />
          </div>
          <div>
            <label className="block text-sm sm:text-xs font-semibold text-slate-600 mb-1">Email Address *</label>
            <input
              type="email"
              value={email}
              onChange={(e) => setEmail(e.target.value)}
              placeholder="you@example.com"
              required
              className="w-full min-w-0 rounded-xl border border-slate-300 px-3 py-2.5 text-base sm:text-sm focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20 outline-none"
            />
          </div>
        </div>

        <div className="grid grid-cols-2 sm:grid-cols-4 gap-3">
          <div className="col-span-2 min-w-0">
            <label className="block text-sm sm:text-xs font-semibold text-slate-600 mb-1">Mobile No. *</label>
            <input
              type="tel"
              value={mobile}
              onChange={(e) => setMobile(e.target.value)}
              placeholder="+91 98XXXXXXXX"
              required
              className="w-full min-w-0 rounded-xl border border-slate-300 px-3 py-2.5 text-base sm:text-sm focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20 outline-none"
            />
          </div>
          <div>
            <label className="block text-sm sm:text-xs font-semibold text-slate-600 mb-1">Adults</label>
            <select
              value={adults}
              onChange={(e) => setAdults(e.target.value)}
              className="w-full min-w-0 rounded-xl border border-slate-300 px-3 py-2.5 text-base sm:text-sm bg-white focus:border-blue-500 outline-none"
            >
              {[1, 2, 3, 4, 5, 6, 7, 8].map((n) => (
                <option key={n} value={n}>{n}</option>
              ))}
            </select>
          </div>
          <div>
            <label className="block text-sm sm:text-xs font-semibold text-slate-600 mb-1">Kids</label>
            <select
              value={kids}
              onChange={(e) => setKids(e.target.value)}
              className="w-full min-w-0 rounded-xl border border-slate-300 px-3 py-2.5 text-base sm:text-sm bg-white focus:border-blue-500 outline-none"
            >
              {[0, 1, 2, 3, 4].map((n) => (
                <option key={n} value={n}>{n}</option>
              ))}
            </select>
          </div>
        </div>

        <div>
          <label className="block text-sm sm:text-xs font-semibold text-slate-600 mb-1">Requirement / Notes *</label>
          <textarea
            rows={compact ? 2 : 3}
            value={message}
            onChange={(e) => setMessage(e.target.value)}
            placeholder="Room preferences, special requests, meal plans, or group details..."
            required
            className="w-full min-w-0 rounded-xl border border-slate-300 px-3 py-2.5 text-base sm:text-sm focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20 outline-none"
          />
        </div>

        <button
          type="submit"
          disabled={loading}
          className="w-full inline-flex items-center justify-center gap-2 rounded-xl bg-gradient-to-r from-blue-600 to-indigo-600 hover:from-blue-700 hover:to-indigo-700 text-white font-semibold py-3 sm:py-2.5 px-4 text-base sm:text-sm shadow-sm transition disabled:opacity-60"
        >
          {loading ? <Loader2 className="w-4 h-4 animate-spin" /> : <Send className="w-4 h-4" />}
          {loading ? "Submitting Enquiry..." : "Submit Enquiry"}
        </button>
      </form>
    </div>
  );
}
