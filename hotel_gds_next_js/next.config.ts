import type { NextConfig } from "next";

// const apiOrigin = process.env.API_ORIGIN || "http://127.0.0.1:8000";
const apiOrigin = process.env.API_ORIGIN || "https://aahr.info/admin/public";

const nextConfig: NextConfig = {
  output: "standalone",
  images: {
    unoptimized: true,
  },
  turbopack: {
    rules: {
      "*.css": {
        loaders: ["@tailwindcss/turbopack"],
        as: "*.css",
      },
    },
  },
  async rewrites() {
    return [
      { source: "/images/:path*", destination: `${apiOrigin}/legacy-images/:path*` },
      { source: "/uploads/:path*", destination: `${apiOrigin}/uploads/:path*` },
      { source: "/api/v1/:path*", destination: `${apiOrigin}/api/v1/:path*` },
    ];
  },
};

export default nextConfig;
