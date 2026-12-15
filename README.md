# fizurpro-next

Next.js front end for fizurpro.com. WordPress (fizurpro.com) stays the back end for content, the FizurPro CRM and forms.

- `npm run dev` – local dev (set `WP_OFFLINE=1` without network)
- `npm run build` – static export with `basePath: /preview` for the staging preview
- `FP_TARGET=node npm run build` – normal Next.js server build (for a Hostinger Node.js app later)

GitHub Actions builds the preview on every push to `main` and every 6 hours, and publishes `out/` to the `preview-build` branch, served at https://staging.fizurpro.com/preview/.
