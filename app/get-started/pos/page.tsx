import type { Metadata } from "next";
import Script from "next/script";
import { BP, WP } from "@/lib/theme";
import { SITE } from "@/lib/seo";
import { signupScreen } from "@/lib/auth";
import { countryOptions } from "@/lib/countries";
import { POS_PLANS } from "@/lib/pos";

export const metadata: Metadata = {
  title: { absolute: "Get 3 months of FizurPro POS free | Early access" },
  description: "Join early access for FizurPro POS and get 3 months free once your POS is set up. For shops, restaurants and online stores. No card needed.",
  alternates: { canonical: `${SITE}/get-started/pos/` },
};

export default function PosSignup() {
  const card = `<form class="au-card" id="auSignup" data-api="${WP}/wp-json/fizurpro-headless/v1/pos-signup" data-busy="Sending..." data-event="pos_early_access" novalidate>
<img class="au-mark" src="https://fizurpro.com/wp-content/themes/fizurpro-wordpress-theme/assets/img/fizurpro-mark.svg" alt="" width="44" height="44">
<div class="au-step" data-s="1">
<h1>Get 3 months of FizurPro POS free.</h1>
<p class="au-sub">Join early access. Your free months start when your POS is ready, not today. No card needed.</p>
<label>Business email<input type="email" name="email" autocomplete="email" placeholder="name@business-email.com" required></label>
<button type="button" class="au-btn" data-next>Next</button>
</div>
<div class="au-step" data-s="2" hidden>
<button type="button" class="au-back" data-back>&larr; <span data-email></span></button>
<h1>Tell us about your business</h1>
<label>Full name<input type="text" name="name" autocomplete="name" maxlength="120" required></label>
<label>Business name<input type="text" name="company" autocomplete="organization" maxlength="190" required></label>
<label>Business type<select name="kind"><option>Retail shop</option><option>Restaurant or cafe</option><option>E-commerce store</option><option>Other</option></select></label>
<label>How many users?<select name="plan">${POS_PLANS.map(([k, n]) => `<option value="${k}">${n}</option>`).join("")}<option value="domain">My own domain (custom quote)</option></select></label>
<label>Country<select name="country" autocomplete="country-name" required><option value="" data-code="">Choose your country</option>${countryOptions()}</select></label>
<label>Phone number<div class="au-ph"><span class="au-cc" data-cc aria-label="Country code">+ code</span><input type="tel" name="phone" autocomplete="tel-national" inputmode="tel" maxlength="20" placeholder="Choose a country first" required></div></label>
<input class="au-hp" type="text" name="website" tabindex="-1" autocomplete="off" aria-hidden="true">
<label class="au-chk"><input type="checkbox" name="consent" value="1"> <span>I agree to the <a href="${BP}/terms/" target="_blank">Terms</a> and <a href="${BP}/privacy-policy/" target="_blank">Privacy Policy</a>.</span></label>
<button type="submit" class="au-btn">Join early access</button>
</div>
<div class="au-step" data-s="3" hidden>
<div class="au-ok">&#10003;</div>
<h1>You&rsquo;re on the list</h1>
<p class="au-sub">Thanks, <span data-name></span>. We&rsquo;ll write to <b data-email></b> to plan your set-up. Nothing is charged now.</p>
<a class="au-btn" href="${BP}/services/pos-system/">Back to FizurPro POS</a>
</div>
<p class="au-err" role="alert" hidden></p>
<p class="au-note">Looking for the CRM? <a href="${BP}/get-started/">Get the free CRM</a></p>
</form>`;
  return (
    <>
      <div dangerouslySetInnerHTML={{ __html: signupScreen(card) }} style={{ display: "contents" }} />
      <Script src={`${BP}/theme/auth.js?v=${(process.env.GITHUB_SHA || "dev").slice(0, 7)}`} strategy="afterInteractive" />
    </>
  );
}
