import type { Metadata } from "next";
import { BP, WP } from "@/lib/theme";
import { loginScreen } from "@/lib/auth";

export const metadata: Metadata = {
  title: { absolute: "Log in | FizurPro" },
  description: "Log in to your FizurPro account.",
  robots: { index: false, follow: true },
};

/** Log-in page. The form posts to WordPress's own login, which sets the session and redirects. */
export default function Account() {
  const card = `<form class="au-card au-lcard" method="post" action="${WP}/wp-login.php">
<div class="au-lin">
<a class="au-lmark" href="${BP}/" aria-label="FizurPro home"><img src="https://fizurpro.com/wp-content/themes/fizurpro-wordpress-theme/assets/img/fizurpro-mark.svg" alt="FizurPro" width="64" height="64"></a>
<h1>Log In to FizurPro</h1>
<label>Email or username<input type="text" name="log" autocomplete="username" placeholder="Enter your email address..." required></label>
<label>Password<input type="password" name="pwd" autocomplete="current-password" required></label>
<label class="au-chk"><input type="checkbox" name="rememberme" value="forever"> <span>Remember Me</span></label>
<input type="hidden" name="redirect_to" value="${WP}/wp-admin/">
<button type="submit" class="au-btn">Log In</button>
<div class="au-or"><span>or</span></div>
<a class="au-btn au-btn2" href="${WP}/wp-login.php?action=lostpassword">Forgot Your Password?</a>
</div>
<div class="au-lfoot"><p>Not a customer? <a class="au-try" href="${BP}/get-started/">Try for Free</a></p><p class="au-copy">&copy; ${new Date().getFullYear()} FizurPro. All rights reserved. <a href="${BP}/privacy-policy/">Privacy</a></p></div>
</form>`;
  return <div dangerouslySetInnerHTML={{ __html: loginScreen(card) }} style={{ display: "contents" }} />;
}
