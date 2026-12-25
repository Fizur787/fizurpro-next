// FizurPro POS: homepage section, shared price cards and the early-access copy.
// Prices live here only. Behaviour: public/theme/pos.js, styles: public/theme/pos.css
import { BP } from "@/lib/theme";

export const POS_FREE_MONTHS = "3 months";
/** [key, name, who it is for, USD per month, BDT per month, set-up] */
export const POS_PLANS: [string, string, string, string, string, string][] = [
  ["solo", "1 user", "One till, one owner", "$0.99", "৳99", "Setup guide"],
  ["team", "Up to 3 users", "A small shop or cafe team", "$2.99", "৳299", "Setup guide"],
  ["shop", "Up to 10 users", "Busy shops and restaurants", "$9.99", "৳999", "Guide + CRM connection by us"],
  ["multi", "More than 10 users", "Larger teams", "$29.99", "৳2,999", "Guide + CRM connection by us"],
];

const check = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" aria-hidden="true"><path d="M5 12l5 5 9-10"/></svg>';
const signup = (plan = "") => `${BP}/get-started/pos/${plan ? `?plan=${plan}` : ""}`;

/** Price cards with a USD / BDT switch. USD is in the HTML, so prices show without JavaScript. */
export function posPricing(level: "h3" | "h4" = "h3") {
  return `<div class="pos-price" data-pos-price>
  <div class="pos-cur" role="group" aria-label="Currency"><button type="button" data-cur="usd" aria-pressed="true">USD $</button><button type="button" data-cur="bdt" aria-pressed="false">Bangladesh ৳</button></div>
  <div class="pos-cards">${POS_PLANS.map(([k, n, w, u, b, s]) => `<div class="pos-card${k === "team" ? " hot" : ""}"><${level}>${n}</${level}><p>${w}</p><em>${s}</em><div class="pos-amt"><b data-usd="${u}" data-bdt="${b}">${u}</b><span>/month</span></div><small>after ${POS_FREE_MONTHS} free</small><a href="${signup(k)}" aria-label="Join early access, ${n}">Join early access</a></div>`).join("")}<div class="pos-card own"><${level}>Your own domain</${level}><p>The POS on your web address, with your branding</p><em>Set up by us, paid extra</em><div class="pos-amt"><b>Custom</b></div><small>quoted for your business</small><a href="${BP}/contact/">Contact us</a></div></div>
  <p class="pos-extra">Website connection (WooCommerce, Shopify or custom) is a paid extra on any plan. We check your site and quote first.</p>
</div>`;
}

const ITEMS: [string, string, string][] = [["Flat white", "$3.50", "a"], ["Croissant", "$2.80", "b"], ["Green tea", "$2.20", "c"], ["Club sandwich", "$6.40", "d"], ["Brownie", "$3.10", "e"], ["Orange juice", "$3.90", "f"]];

/** Homepage section, shown right after the CRM tour. */
export function posHtml() {
  return `<section class="pos" id="pos" aria-labelledby="pos-h">
<div class="pos-in">
  <div class="pos-top">
    <div class="pos-copy" data-fade>
      <span class="pos-tag">Early access &middot; ${POS_FREE_MONTHS} free</span>
      <h2 id="pos-h">POS connected to your CRM, website and reports. <em>Easy setup guide.</em></h2>
      <p>For retail shops, restaurants and online stores. Follow a clear guide to add your products and team. On larger plans, we connect your CRM for you.</p>
      <ul>${["Sales and stock in one place", "Customers can be saved to your FizurPro CRM", "Website orders connected as an optional extra"].map((t) => `<li>${check}${t}</li>`).join("")}</ul>
      <div class="pos-btns"><a class="pos-btn" href="${signup()}">Get ${POS_FREE_MONTHS} free</a><a class="pos-link" href="${BP}/services/pos-system/">See how it works</a></div>
      <p class="pos-fine">No card needed. Your free months start when your POS is ready, not when you sign up.</p>
    </div>
    <div class="pos-till" data-fade aria-hidden="true">
      <div class="pt-grid"><div class="pt-h"><b>Counter 1</b><span>Lunch</span></div>${ITEMS.map(([n, p, c]) => `<div class="pt-i ${c}"><b>${n}</b><span>${p}</span></div>`).join("")}</div>
      <div class="pt-rec"><b>Order 118</b><p><span>2 &times; Flat white</span><i>$7.00</i></p><p><span>1 &times; Croissant</span><i>$2.80</i></p><p><span>1 &times; Brownie</span><i>$3.10</i></p><p class="t"><span>Total</span><i>$12.90</i></p><div class="pt-pay">Charge $12.90</div><small>Design preview</small></div>
    </div>
  </div>
  <div data-fade><h3 class="pos-ph">Simple prices after your free months</h3>${posPricing("h4")}</div>
</div>
</section>`;
}
