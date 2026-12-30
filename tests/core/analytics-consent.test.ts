// @vitest-environment jsdom
import { beforeEach, expect, it, vi } from "vitest";
import { consentConfig } from "../fixtures/consent-config";

beforeEach(() => {
	vi.resetModules();
	localStorage.clear();
	delete window.gtag;
	window.dataLayer = [];
	window.__cookieConsent = consentConfig({ googleAnalyticsConsent: true, detectedServices: ["ga4"] });
});

const calls = () => window.dataLayer!.map(entry => Array.from(entry));

it("syncs a direct GA4 tag without loading GTM, including after reload and withdrawal", async () => {
	const config = window.__cookieConsent!;
	const { runConsentInit } = await import("../../src/core/consent-state");
	const { applyConsent } = await import("../../src/core/consent-actions");
	runConsentInit(config);
	runConsentInit(config);
	expect(calls()).toEqual([["consent", "default", expect.objectContaining({ analytics_storage: "denied", ad_storage: "denied" })]]);
	applyConsent(config, { essential:true, analytics:true, marketing:false, services:{ga4:true} });
	expect(calls().at(-1)).toEqual(["consent", "update", {analytics_storage:"granted"}]);
	expect(document.querySelector('script[src*="gtm.js"]')).toBeNull();
	vi.resetModules();
	window.dataLayer = [];
	(await import("../../src/core/consent-state")).runConsentInit(config);
	expect(calls().at(-1)).toEqual(["consent", "update", {analytics_storage:"granted"}]);
	(await import("../../src/core/consent-actions")).applyConsent(config,{essential:true,analytics:false,marketing:false,services:{ga4:false}});
	expect(calls().at(-1)).toEqual(["consent", "update", {analytics_storage:"denied"}]);
});

it("respects refusal of the GA4 service even with analytics enabled", async () => {
	const { applyConsent } = await import("../../src/core/consent-actions");
	applyConsent(window.__cookieConsent!, { essential:true, analytics:true, marketing:false, services:{ga4:false} });
	expect(calls()).toEqual([["consent","update",{analytics_storage:"denied"}]]);
});

it("leaves previews and unrelated standalone installations alone", async () => {
	const { runConsentInit } = await import("../../src/core/consent-state");
	runConsentInit(consentConfig({ googleAnalyticsConsent:true,preview:true }));
	runConsentInit(consentConfig());
	expect(calls()).toEqual([]);
});
