import type { Metadata } from "next";
import { BP, WP } from "@/lib/theme";
import { authScreen } from "@/lib/auth";

export const metadata: Metadata = {
  title: { absolute: "Log in | FizurPro" },
  description: "Log in to your FizurPro account.",
  robots: { index: false, follow: true },
};

/** Log-in page. The form posts to WordPress's own login, which sets the session and redirects. */
export default function Account() {
  const card = `<form class="au-card" method="post" action="${WP}/wp-login.php">
<img class="au-mark" src="https://fizurpro.com/wp-content/themes/fizurpro-wordpress-theme/assets/img/fizurpro-mark.svg" alt="" width="44" height="44">
<h1>Log in to FizurPro</h1>
<p class="au-sub">Welcome back.</p>
<label>Email or username<input type="text" name="log" autocomplete="username" required></label>
<label>Password<input type="password" name="pwd" autocomplete="current-password" required></label>
<div class="au-row"><label class="au-chk"><input type="checkbox" name="rememberme" value="forever"> <span>Remember me</span></label><a href="${WP}/wp-login.php?action=lostpassword">Forgot password?</a></div>
<input type="hidden" name="redirect_to" value="${WP}/wp-admin/">
<button type="submit" class="au-btn">Log in</button>
<p class="au-note">New to FizurPro? <a href="${BP}/get-started/">Get started free</a></p>
</form>`;
  return <div dangerouslySetInnerHTML={{ __html: authScreen(card, `New to FizurPro? <a href="${BP}/get-started/">Get started free</a>`) }} style={{ display: "contents" }} />;
}
