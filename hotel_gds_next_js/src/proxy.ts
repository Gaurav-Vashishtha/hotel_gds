import { NextRequest, NextResponse } from "next/server";
import {
  canonicalMicrositePath,
  parseHostContext,
  subdomainOrigin,
  toSlug,
} from "./lib/urls";

const PHP_REDIRECTS: Record<string, string> = {
  "/index.php": "/",
  "/gds.php": "/gds",
  "/page_content.php": "/page_content",
  "/tariffs.php": "/room-tariff",
  "/photogallery.php": "/photo-gallery",
  "/contactus.php": "/contact-us",
  "/aboutus.php": "/about-us",
  "/rooms.php": "/rooms-category",
  "/amenities.php": "/hotel-amenities",
  "/restaurant.php": "/restaurant",
  "/conferencesbanquet.php": "/conferences-and-banquet",
  "/packages.php": "/holiday-packages",
  "/attraction.php": "/city-attractions",
  "/book_now.php": "/book-now",
  "/query.php": "/query",
};

const MICROSITE_PATH_SET = new Set([
  "/",
  "/home",
  "/about-us",
  "/aboutus",
  "/hotel-amenities",
  "/amenities",
  "/restaurant",
  "/conferences-and-banquet",
  "/conferencesbanquet",
  "/rooms-category",
  "/rooms",
  "/room-tariff",
  "/tariffs",
  "/holiday-packages",
  "/packages",
  "/photo-gallery",
  "/photogallery",
  "/contact-us",
  "/contactus",
  "/city-attractions",
  "/attraction",
  "/book-now",
  "/book_now",
  "/query",
  "/room-detail",
  "/room_detail",
]);

function isMicrositePath(pathname: string): boolean {
  return MICROSITE_PATH_SET.has(pathname) || pathname.startsWith("/room-detail/");
}

function buildSearchString(params: URLSearchParams, omitKeys: string[] = []): string {
  const copy = new URLSearchParams(params.toString());
  for (const key of omitKeys) {
    copy.delete(key);
  }
  const s = copy.toString();
  return s ? `?${s}` : "";
}

export function proxy(request: NextRequest) {
  const rawHost =
    request.headers.get("x-forwarded-host") || request.headers.get("host") || "localhost:3000";
  const rawProto = request.headers.get("x-forwarded-proto");
  const ctx = parseHostContext(rawHost, rawProto);

  const url = request.nextUrl;
  const pathname = url.pathname.length > 1 ? url.pathname.replace(/\/+$/, "") : url.pathname;
  const searchParams = url.searchParams;

  const requestHeaders = new Headers(request.headers);
  requestHeaders.set("x-gds-host", rawHost.split(",")[0].trim());
  requestHeaders.set("x-gds-proto", ctx.protocol);
  requestHeaders.set("x-gds-root-domain", ctx.rootDomain);
  requestHeaders.set("x-gds-portal-host", ctx.portalHost);
  if (ctx.subdomain) {
    requestHeaders.set("x-gds-subdomain", ctx.subdomain);
  } else {
    requestHeaders.delete("x-gds-subdomain");
  }

  // 1. Legacy .php path redirects (combine with any ?hurl= / ?city= / ?country= / ?state= param in 1 hop)
  const phpTarget = PHP_REDIRECTS[pathname];
  const effectivePath = phpTarget || pathname;

  // 2. Legacy query-parameter URLs -> clean subdomain URLs
  if (effectivePath === "/city_lending" || effectivePath === "/city") {
    const cityParam = (searchParams.get("city") || searchParams.get("name") || "").trim();
    if (cityParam) {
      const qs = buildSearchString(searchParams, ["city", "name", "id"]);
      return NextResponse.redirect(`${subdomainOrigin(ctx, cityParam)}/city${qs}`, 308);
    }
  }

  if (effectivePath === "/country") {
    const countryParam = (searchParams.get("country") || "").trim();
    if (countryParam) {
      const qs = buildSearchString(searchParams, ["country"]);
      return NextResponse.redirect(`${subdomainOrigin(ctx, countryParam)}/country${qs}`, 308);
    }
    if (!ctx.subdomain) {
      return NextResponse.redirect(`${subdomainOrigin(ctx, "india")}/country`, 307);
    }
  }

  if (effectivePath === "/state") {
    const stateParam = (searchParams.get("state") || "").trim();
    if (stateParam) {
      const qs = buildSearchString(searchParams, ["state"]);
      return NextResponse.redirect(`${subdomainOrigin(ctx, stateParam)}/state${qs}`, 308);
    }
  }

  if (effectivePath === "/location") {
    const cityParam = (searchParams.get("city") || "").trim();
    const locParam = (searchParams.get("location") || "").trim();
    if (cityParam && locParam) {
      const locSlug = locParam.toLowerCase() === "others" ? "others" : toSlug(locParam);
      const qs = buildSearchString(searchParams, ["city", "location"]);
      return NextResponse.redirect(
        `${subdomainOrigin(ctx, cityParam)}/location/${locSlug}${qs}`,
        308
      );
    }
    if (cityParam) {
      return NextResponse.redirect(`${subdomainOrigin(ctx, cityParam)}/city`, 308);
    }
  }

  // 3. Hotel ?hurl= / ?hotel_id= / ?hid= query redirects -> hotel subdomain
  const hurlParam = (
    searchParams.get("hurl") ||
    searchParams.get("hotel_id") ||
    searchParams.get("hid") ||
    ""
  ).trim();
  if (hurlParam && isMicrositePath(effectivePath)) {
    const targetPath = canonicalMicrositePath(effectivePath);
    const qs = buildSearchString(searchParams, ["hurl", "hotel_id", "hid"]);
    return NextResponse.redirect(
      `${subdomainOrigin(ctx, hurlParam)}${targetPath}${qs}`,
      308
    );
  }

  if (phpTarget) {
    const qs = buildSearchString(searchParams);
    const origin = ctx.subdomain ? subdomainOrigin(ctx, ctx.subdomain) : `${ctx.protocol}://${ctx.portalHost}`;
    return NextResponse.redirect(`${origin}${phpTarget}${qs}`, 308);
  }

  // 4. External path-based geo URLs (/country/india, /state/goa, /city/goa) -> subdomain URLs
  if (pathname.startsWith("/country/")) {
    const slug = pathname.slice("/country/".length).split("/")[0];
    if (slug) {
      const qs = buildSearchString(searchParams);
      return NextResponse.redirect(`${subdomainOrigin(ctx, decodeURIComponent(slug))}/country${qs}`, 308);
    }
  }
  if (pathname.startsWith("/state/")) {
    const slug = pathname.slice("/state/".length).split("/")[0];
    if (slug) {
      const qs = buildSearchString(searchParams);
      return NextResponse.redirect(`${subdomainOrigin(ctx, decodeURIComponent(slug))}/state${qs}`, 308);
    }
  }
  if (pathname.startsWith("/city/")) {
    const slug = pathname.slice("/city/".length).split("/")[0];
    if (slug) {
      const qs = buildSearchString(searchParams);
      return NextResponse.redirect(`${subdomainOrigin(ctx, decodeURIComponent(slug))}/city${qs}`, 308);
    }
  }

  // 5. Subdomain normalization & legacy path redirects
  if (ctx.subdomain) {
    if (pathname === "/" && ctx.subdomain === "india") {
      return NextResponse.redirect(`${subdomainOrigin(ctx, "india")}/country`, 307);
    }

    if (pathname === "/city_lending") {
      const qs = buildSearchString(searchParams);
      return NextResponse.redirect(`${subdomainOrigin(ctx, ctx.subdomain)}/city${qs}`, 308);
    }

    if (pathname === "/home") {
      const qs = buildSearchString(searchParams);
      return NextResponse.redirect(`${subdomainOrigin(ctx, ctx.subdomain)}/${qs}`, 308);
    }

    if (pathname.startsWith("/location/location/")) {
      const locRest = pathname.slice("/location/location/".length);
      if (locRest) {
        const locSlug = locRest.toLowerCase() === "others" ? "others" : toSlug(decodeURIComponent(locRest));
        const qs = buildSearchString(searchParams);
        return NextResponse.redirect(
          `${subdomainOrigin(ctx, ctx.subdomain)}/location/${locSlug}${qs}`,
          308
        );
      }
    }
  }

  return NextResponse.next({ request: { headers: requestHeaders } });
}

export const config = {
  matcher: [
    "/((?!api|_next/static|_next/image|assets|images|uploads|favicon.ico|.*\\.(?:png|jpg|jpeg|gif|webp|svg|ico|css|js|map|woff2?|ttf)$).*)",
  ],
};
