import fs from "node:fs";
import path from "node:path";
import type { Metadata } from "next";

// Ported FizurPro v2 theme markup (see scripts/port-theme.mjs).
export const BP = process.env.NEXT_PUBLIC_BASE_PATH || "";
const dir = path.join(process.cwd(), "content");
const meta: Record<string, { title: string; description: string }> & { _fonts?: string } =
  JSON.parse(fs.readFileSync(path.join(dir, "meta.json"), "utf8"));

export const fontsHref = (meta._fonts as unknown as string) || "";
export const html = (key: string) => fs.readFileSync(path.join(dir, `${key}.html`), "utf8").replaceAll("__BP__", BP);
export const hasPage = (key: string) => fs.existsSync(path.join(dir, `${key}.html`));
export const pageMeta = (key: string): Metadata => {
  const m = meta[key];
  return m ? { title: m.title, description: m.description || undefined } : {};
};
export const STATIC_PAGES = ["about", "services", "contact", "terms", "privacy-policy", "cookie-policy"];
export const SERVICE_PAGES = fs.readdirSync(dir).filter((f) => f.startsWith("services__")).map((f) => f.slice(10, -5));

/** Primary nav with the current section marked active. */
export function navHtml(active: string) {
  return html("nav")
    .replace(' class="active" aria-current="page"', "")
    .replace(`href="${BP}/${active ? active + "/" : ""}">`, `href="${BP}/${active ? active + "/" : ""}" class="active" aria-current="page">`);
}
