import type { Metadata } from "next";
import Script from "next/script";
import { BP, fontsHref, meta, tailHtml, analyticsHead, chatConfig, fpVars } from "@/lib/theme";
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

/** Changes with every build, so browsers fetch fresh theme files. */
const V = `?v=${(process.env.GITHUB_SHA || "dev").slice(0, 7)}`;
const CSS = ["style", "extra", "extra2", "contact", "pages", "detail", "brand", "blog", "stack", "process", "crmvideo", "footer", "pos"];

export default function RootLayout({ children }: { children: React.ReactNode }) {
  return (
    <html lang="en-US">
      <head>
        <link rel="preconnect" href="https://fonts.googleapis.com" />
        {fontsHref && <link rel="stylesheet" href={fontsHref} />}
        {CSS.map((c) => <link key={c} rel="stylesheet" href={`${BP}/theme/${c}.css${V}`} />)}
        <link rel="stylesheet" href={`${BP}/theme/chat.css${V}`} />
        <script dangerouslySetInnerHTML={{ __html: fpVars() }} />
        <script dangerouslySetInnerHTML={{ __html: "try{var t=localStorage.getItem('fp-theme');if(t)document.documentElement.setAttribute('data-theme',t)}catch(e){}" }} />
        {analyticsHead().map((a, i) => a.src ? <script key={i} async src={a.src} /> : <script key={i} dangerouslySetInnerHTML={{ __html: a.code! }} />)}
      </head>
      <body className="fzv2">
        {children}
        <Script src="https://cdnjs.cloudflare.com/ajax/libs/hls.js/1.5.13/hls.min.js" strategy="afterInteractive" />
        <Script src={`${BP}/theme/app.js${V}`} strategy="afterInteractive" />
        <Script src={`${BP}/theme/extra.js${V}`} strategy="afterInteractive" />
        <Script src={`${BP}/theme/search.js${V}`} strategy="afterInteractive" />
        <Script src={`${BP}/theme/stack.js${V}`} strategy="afterInteractive" />
        <Script src={`${BP}/theme/process.js${V}`} strategy="afterInteractive" />
        <Script src={`${BP}/theme/crmvideo.js${V}`} strategy="afterInteractive" />
        <Script src={`${BP}/theme/pos.js${V}`} strategy="afterInteractive" />
        <script dangerouslySetInnerHTML={{ __html: chatConfig() }} />
        <Script src={`${BP}/theme/chat.js${V}`} strategy="afterInteractive" />
        <div dangerouslySetInnerHTML={{ __html: tailHtml() }} style={{ display: "contents" }} />
      </body>
    </html>
  );
}
