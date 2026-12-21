import type { Metadata } from "next";
import "./globals.css";
import { getServerHostContext } from "@/lib/serverHost";
import { UrlProvider } from "@/components/UrlProvider";

export const metadata: Metadata = {
  title: "HotelsGDS.com | Global Hotel Reservations, Microsites & GDS Representation",
  description:
    "Book hotels across India & worldwide with instant confirmation, explore hotel microsites, tariffs, amenities, packages, and GDS hotel representation services.",
};

export default async function RootLayout({
  children,
}: Readonly<{
  children: React.ReactNode;
}>) {
  const hostContext = await getServerHostContext();
  return (
    <html lang="en">
      <body className="min-h-screen bg-slate-50 text-slate-900 antialiased">
        <UrlProvider value={hostContext}>{children}</UrlProvider>
      </body>
    </html>
  );
}
