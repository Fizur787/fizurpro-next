import type { Metadata } from "next";
import Script from "next/script";
import { BP, WP, shareMeta } from "@/lib/theme";
import { SITE } from "@/lib/seo";
import { signupScreen } from "@/lib/auth";
import { countryOptions } from "@/lib/countries";

const title = "Get started free with FizurPro CRM | FizurPro";
const description = "Start your free FizurPro CRM. Keep leads, deals and follow-ups in one place. No credit card required.";

export const metadata: Metadata = {
  title: { absolute: title },
  description,
  alternates: { canonical: `${SITE}/get-started/` },
  ...shareMeta(title, description, `${SITE}/get-started/`),
};

export default function GetStarted() {
  const card = `<form class="au-card" id="auSignup" data-api="${WP}/wp-json/fizurpro-headless/v1/crm-signup" novalidate>
<img class="au-mark" src="https://fizurpro.com/wp-content/themes/fizurpro-wordpress-theme/assets/img/fizurpro-mark.svg" alt="" width="44" height="44">
<div class="au-step" data-s="1">
<h1>Let&rsquo;s get you into your free FizurPro CRM.</h1>
<p class="au-sub">No credit card required, no software to install. Just takes a few minutes.</p>
<label>Business email<input type="email" name="email" autocomplete="email" placeholder="name@business-email.com" required></label>
<button type="button" class="au-btn" data-next>Next</button>
<p class="au-fine">By continuing you&rsquo;ll be creating or accessing a FizurPro account.</p>
</div>
<div class="au-step" data-s="2" hidden>
<button type="button" class="au-back" data-back>&larr; <span data-email></span></button>
<h1>Tell us about your business</h1>
<label>Full name<input type="text" name="name" autocomplete="name" maxlength="120" required></label>
<label>Company<input type="text" name="company" autocomplete="organization" maxlength="190" required></label>
<label>Country<select name="country" autocomplete="country-name" required><option value="" data-code="">Choose your country</option>${countryOptions()}</select></label>
<label>Phone number<div class="au-ph"><span class="au-cc" data-cc aria-label="Country code">+ code</span><input type="tel" name="phone" autocomplete="tel-national" inputmode="tel" maxlength="20" placeholder="Choose a country first" required></div></label>
<label>Team size<select name="team"><option value="">Choose</option><option>Just me</option><option>2-5</option><option>6-20</option><option>21-100</option><option>100+</option></select></label>
<input class="au-hp" type="text" name="website" tabindex="-1" autocomplete="off" aria-hidden="true">
<label class="au-chk"><input type="checkbox" name="consent" value="1"> <span>I agree to the <a href="${BP}/terms/" target="_blank">Terms</a> and <a href="${BP}/privacy-policy/" target="_blank">Privacy Policy</a>.</span></label>
<button type="submit" class="au-btn">Create my free CRM</button>
</div>
<div class="au-step" data-s="3" hidden>
<div class="au-ok">&#10003;</div>
<h1>Check your email</h1>
<p class="au-sub">Thanks, <span data-name></span>. Your free FizurPro CRM is ready. We've sent a link to <b data-email></b> to set your password, then you can log in and open your workspace.</p>
<a class="au-btn" href="${BP}/account/">Go to log in</a>
</div>
<p class="au-err" role="alert" hidden></p>
<p class="au-note">Already have an account? <a href="${BP}/account/">Log in</a></p>
</form>`;
  return (
    <>
      <div dangerouslySetInnerHTML={{ __html: signupScreen(card) }} style={{ display: "contents" }} />
      <Script src={`${BP}/theme/auth.js?v=${(process.env.GITHUB_SHA || "dev").slice(0, 7)}`} strategy="afterInteractive" />
    </>
  );
}
