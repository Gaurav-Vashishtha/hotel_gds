import type { Metadata } from "next";
import "./globals.css";
import { getServerHostContext } from "@/lib/serverHost";
import { UrlProvider } from "@/components/UrlProvider";
import { SiteMenuProvider } from "@/components/SiteMenuProvider";
import { fetchSiteMenus } from "@/lib/gdsCms";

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
  const [hostContext, menus] = await Promise.all([getServerHostContext(), fetchSiteMenus()]);
  return (
    <html lang="en">
      <body className="min-h-screen bg-slate-50 text-slate-900 antialiased">
        <UrlProvider value={hostContext}>
          <SiteMenuProvider value={menus}>{children}</SiteMenuProvider>
        </UrlProvider>
      </body>
    </html>
  );
}
