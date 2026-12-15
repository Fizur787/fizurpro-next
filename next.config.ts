import type { NextConfig } from "next";

// Static preview build for staging.fizurpro.com/preview/ (no Node slot free on Hostinger yet).
// For the Node.js app later: remove `output`, `basePath` and `images.unoptimized`.
const isPreview = process.env.FP_TARGET !== "node";

const nextConfig: NextConfig = {
  ...(isPreview ? { output: "export" as const, basePath: process.env.BASE_PATH || "/preview" } : {}),
  trailingSlash: true,
  images: { unoptimized: true },
};

export default nextConfig;
