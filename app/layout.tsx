import type { Metadata } from "next";
import Link from "next/link";
import "./globals.css";

export const metadata: Metadata = {
  title: "FizurPro | AI Automation Agency",
  description: "Plan Smarter. Automate Faster. Build Reliable Digital Operations.",
  robots: { index: false, follow: false }, // staging preview only
};

export default function RootLayout({ children }: { children: React.ReactNode }) {
  return (
    <html lang="en">
      <head>
        <link rel="preconnect" href="https://fonts.googleapis.com" />
        <link href="https://fonts.googleapis.com/css2?family=Roboto:wght@400;600;700&display=swap" rel="stylesheet" />
      </head>
      <body>
        <div className="wrap">
          <header className="site">
            <Link href="/" className="brand">FizurPro</Link>
            <nav>
              <Link href="/">Home</Link><a href="#">Services</a><a href="#">About</a><Link href="/insights/">Insights</Link><a href="#">Contact</a>
            </nav>
          </header>
          {children}
          <footer className="site">© {new Date().getFullYear()} FizurPro. Next.js staging preview.</footer>
        </div>
      </body>
    </html>
  );
}
