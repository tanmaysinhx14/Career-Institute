import type { Metadata, Viewport } from "next";
import Script from "next/script";
import type { ReactNode } from "react";

import { Analytics } from "@vercel/analytics/next";
import { SpeedInsights } from "@vercel/speed-insights/next";

import { ClientDateCounters } from "@/components/client-date-counters";
import { SiteCredits } from "@/components/site-credits";
import { SiteHeader } from "@/components/site-header";
import "./globals.css";

export const metadata: Metadata = {
  title: "Career Institute",
  description:
    "Career Institute offers academic support, board preparation, and competitive exam coaching in Patna.",
};

export const viewport: Viewport = {
  width: "device-width",
  initialScale: 0.75,
  themeColor: "#ffffff",
};

export default function RootLayout({ children }: Readonly<{ children: ReactNode }>) {
  return (
    <html lang="en">
      <head>
        <link
          rel="apple-touch-icon"
          sizes="180x180"
          href="/library/favicon/apple-touch-icon.png"
        />
        <link
          rel="icon"
          type="image/png"
          sizes="32x32"
          href="/library/favicon/favicon-32x32.png"
        />
        <link
          rel="icon"
          type="image/png"
          sizes="16x16"
          href="/library/favicon/favicon-16x16.png"
        />
        <link
          rel="mask-icon"
          color="#5bbad5"
          href="/library/favicon/safari-pinned-tab.svg"
        />
        <meta name="msapplication-TileColor" content="#2d89ef" />
        <meta
          name="msapplication-TileImage"
          content="/library/favicon/mstile-144x144.png"
        />
        <link rel="stylesheet" href="/library/css/libs.bundle.css" />
        <link rel="stylesheet" href="/library/css/theme.bundle.css" />
      </head>
      <body>
        <SiteHeader />
        {children}
        <ClientDateCounters />
        <SiteCredits />
        <Script
          src="/library/js/vendor.bundle.js"
          strategy="afterInteractive"
          async={false}
        />
        <Script
          src="/library/js/theme.bundle.js"
          strategy="afterInteractive"
          async={false}
        />
        <Script
          src="https://kit.fontawesome.com/dba62debdb.js"
          strategy="afterInteractive"
          async={false}
          crossOrigin="anonymous"
        />
      </body>
    </html>
  );
}
