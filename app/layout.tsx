import type { Metadata } from "next";
import Script from "next/script";
import { BP, fontsHref, meta } from "@/lib/theme";
import { SITE, robotsMeta } from "@/lib/seo";

export const metadata: Metadata = {
  metadataBase: new URL(SITE),
  title: "FizurPro | AI Automation Agency",
  robots: robotsMeta, // noindex on the staging preview (FP_INDEX unset)
  icons: {
    icon: (meta._icons || []).filter((i) => i.rel === "icon").map((i) => ({ url: i.url, sizes: i.sizes })),
    apple: (meta._icons || []).filter((i) => i.rel === "apple-touch-icon").map((i) => i.url),
  },
};

const CSS = ["style", "extra", "extra2", "contact", "pages", "detail", "brand"];

export default function RootLayout({ children }: { children: React.ReactNode }) {
  return (
    <html lang="en-US">
      <head>
        <link rel="preconnect" href="https://fonts.googleapis.com" />
        {fontsHref && <link rel="stylesheet" href={fontsHref} />}
        {CSS.map((c) => <link key={c} rel="stylesheet" href={`${BP}/theme/${c}.css`} />)}
      </head>
      <body className="fzv2">
        {children}
        <Script src="https://cdnjs.cloudflare.com/ajax/libs/hls.js/1.5.13/hls.min.js" strategy="afterInteractive" />
        <Script src={`${BP}/theme/app.js`} strategy="afterInteractive" />
        <Script src={`${BP}/theme/extra.js`} strategy="afterInteractive" />
      </body>
    </html>
  );
}
