// Adapter for WordPress 1.x, before per-service receipts were introduced.
import { denyAnalyticsByDefault, syncAnalytics } from "../src/core/google-analytics";

denyAnalyticsByDefault();
let previous = false;
function reconcile() {
	let allowed = false;
	try {
		allowed = localStorage.getItem("cb_has_consented") === "1" &&
			localStorage.getItem("cb_consent_analytics") === "granted";
	} catch { /* Storage unavailable. Keep analytics disabled. */ }
	if (allowed !== previous) {
		syncAnalytics({ analytics: allowed });
		previous = allowed;
	}
	if (!allowed) return;
	const tag = document.getElementById("google_gtagjs-js");
	const src = tag?.getAttribute("data-cookie4-src");
	if (!tag || !src || !/^https:\/\/www\.googletagmanager\.com\/gtag\/js\?id=G-[A-Z0-9]+(&|$)/.test(src)) return;
	const script = document.createElement("script");
	script.setAttribute("data-cfasync", "false");
	script.async = true;
	script.src = src;
	script.id = tag.id;
	tag.replaceWith(script);
}
window.addEventListener("cb:consent-update", reconcile);
window.addEventListener("storage", reconcile);
document.addEventListener("DOMContentLoaded", reconcile, { once: true });
reconcile();
