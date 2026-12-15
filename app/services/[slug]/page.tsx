import type { Metadata } from "next";
import Shell from "../../Shell";
import { SERVICE_PAGES, html, pageLd, pageMeta } from "@/lib/theme";

type Props = { params: Promise<{ slug: string }> };
export const dynamicParams = false;
export const generateStaticParams = () => SERVICE_PAGES.map((slug) => ({ slug }));
export async function generateMetadata({ params }: Props): Promise<Metadata> {
  return pageMeta(`services__${(await params).slug}`);
}
export default async function Service({ params }: Props) {
  const key = `services__${(await params).slug}`;
  return <Shell active="services" body={html(key)} ld={pageLd(key)} />;
}
