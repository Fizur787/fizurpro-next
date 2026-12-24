import { BP } from "@/lib/theme";

/** WordPress site that handles the contact form (theme handler + FizurPro CRM). */
const WP_FORMS = process.env.NEXT_PUBLIC_WP_FORMS || "https://staging.fizurpro.com";

/** Point the theme form at WordPress, drop the build-time token (fetched fresh on send), return here afterwards. */
export function contactForm(h: string) {
  return h
    .replace(/<form class="fz-form" id="fzForm" action="[^"]*"/, `<form class="fz-form" id="fzForm" data-wp="${WP_FORMS}" action="${WP_FORMS}/wp-admin/admin-post.php"`)
    .replace(/(name="fizurpro_contact_nonce" value=")[^"]*"/, '$1"')
    .replace(/(name="_wp_http_referer" value=")[^"]*"/, `$1${WP_FORMS.includes("staging") ? "https://staging.fizurpro.com" : "https://fizurpro.com"}${BP}/contact/"`);
}
