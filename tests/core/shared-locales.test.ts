// @vitest-environment jsdom
import { expect, it, beforeEach } from "vitest";
import { consentConfig } from "../fixtures/consent-config";
import { getConsentState, hasConsented, saveConsentState } from "../../src/core/consent-storage";

function visit(lang: string, version = "bundle-1") {
	window.__cookieConsent = consentConfig({
		lang, noticeVersion: version, sharedConsentLocales: ["en", "pl"],
		purposes: lang === "pl" ? "Pomiar odwiedzin" : "Measure visits",
		privacyPolicyUrl: "/" + lang + "/privacy",
	});
}
function decide(allow: boolean) {
	saveConsentState({ essential: true, analytics: allow, marketing: false, services: { ga4: allow, youtube: false } });
}
beforeEach(() => {
	localStorage.clear();
	document.documentElement.removeAttribute("data-cb-revoked");
});
it.each([["pl","en"],["en","pl"]])("preserves choices from %s to %s without rewriting evidence", (from, to) => {
	visit(from);
	decide(true);
	const original = localStorage.getItem("cb_consent_record");
	visit(to);
	expect(getConsentState()).toMatchObject({analytics:true, marketing:false, services:{ga4:true,youtube:false}});
	expect(localStorage.getItem("cb_consent_record")).toBe(original);
	decide(false);
	visit(from);
	expect(hasConsented()).toBe(true);
	expect(getConsentState().analytics).toBe(false);
});
it.each(["version","controller","locale","disabled"])("rejects mismatched %s", reason => {
	visit("pl");
	decide(true);
	visit(reason === "locale" ? "de" : "en", reason === "version" ? "bundle-2" : "bundle-1");
	if (reason === "controller") window.__cookieConsent!.controller = {name:"Different"};
	if (reason === "disabled") delete window.__cookieConsent!.sharedConsentLocales;
	expect(hasConsented()).toBe(false);
});
