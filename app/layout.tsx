import type { Metadata } from "next";
import Script from "next/script";
import { BP, fontsHref } from "@/lib/theme";

export const metadata: Metadata = {
  title: "FizurPro | AI Automation Agency",
  robots: { index: false, follow: false }, // staging preview only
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
