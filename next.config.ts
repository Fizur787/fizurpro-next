import type { NextConfig } from "next";

// Static preview build for staging.fizurpro.com/preview/ (no Node slot free on Hostinger yet).
// For the Node.js app later: remove `output`, `basePath` and `images.unoptimized`.
const isPreview = process.env.FP_TARGET !== "node";
const basePath = isPreview ? process.env.BASE_PATH ?? "/preview" : "";

const nextConfig: NextConfig = {
  ...(isPreview ? { output: "export" as const, basePath } : {}),
  env: { NEXT_PUBLIC_BASE_PATH: basePath },
  staticPageGenerationTimeout: 180, // leaves room for the WordPress retries in lib/wp.ts
  trailingSlash: true,
  images: { unoptimized: true },
};

export default nextConfig;
