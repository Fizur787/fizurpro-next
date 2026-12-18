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
<label>Password<span class="au-pw"><input type="password" name="pwd" autocomplete="current-password" required><button type="button" class="au-eye" aria-label="Show password" aria-pressed="false" onclick="var i=this.previousElementSibling,s=i.type==='password';i.type=s?'text':'password';this.setAttribute('aria-pressed',s);this.setAttribute('aria-label',s?'Hide password':'Show password')"><svg class="au-eo" viewBox="0 0 24 24" aria-hidden="true"><path d="M12 5C6.5 5 2.7 9 1.5 12 2.7 15 6.5 19 12 19s9.3-4 10.5-7C21.3 9 17.5 5 12 5zm0 11.5A4.5 4.5 0 1 1 12 7.5a4.5 4.5 0 0 1 0 9zm0-7a2.5 2.5 0 1 0 0 5 2.5 2.5 0 0 0 0-5z"/></svg><svg class="au-ec" viewBox="0 0 24 24" aria-hidden="true"><path d="M2.3 3.7 3.7 2.3l18 18-1.4 1.4-3.3-3.3c-1.5.7-3.2 1.1-5 1.1-5.5 0-9.3-4-10.5-7 .6-1.5 1.8-3.3 3.5-4.7zm7.3 7.3a2.5 2.5 0 0 0 3.4 3.4zM12 5c5.5 0 9.3 4 10.5 7-.5 1.3-1.4 2.7-2.6 3.9l-3.4-3.4A4.5 4.5 0 0 0 11.5 7.5L8.9 4.9C9.9 5 10.9 5 12 5z"/></svg></button></span></label>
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
