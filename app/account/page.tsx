import type { Metadata } from "next";
import Shell from "../Shell";
import { BP, WP } from "@/lib/theme";

export const metadata: Metadata = {
  title: { absolute: "Sign in | FizurPro" },
  description: "Sign in to your FizurPro account.",
  robots: { index: false, follow: true },
};

/** Sign-in page. The form posts to WordPress's own login, which sets the session and redirects. */
export default function Account() {
  const body = `<header class="c-hero sm"><div class="veil"></div><div class="c-hero-in"><h1 data-fade>Sign in</h1><p data-fade>Welcome back. Sign in to your FizurPro account.</p></div></header>
<section class="acc-sec"><form class="acc-card" method="post" action="${WP}/wp-login.php">
<label>Email or username<input type="text" name="log" autocomplete="username" required></label>
<label>Password<input type="password" name="pwd" autocomplete="current-password" required></label>
<div class="acc-row"><label><input type="checkbox" name="rememberme" value="forever"> Remember me</label><a href="${WP}/wp-login.php?action=lostpassword">Forgot password?</a></div>
<input type="hidden" name="redirect_to" value="${WP}/wp-admin/">
<button type="submit">Sign in</button>
<p class="acc-note">New here? <a href="${BP}/resources/">Get free access to our resource library</a>.</p>
</form></section>`;
  return <Shell active="account" body={body} />;
}
