import type { ConsentState } from "../types";

// Direct Google tag (e.g. Site Kit). Never load a GTM container or opt into ads.
function command(action: "default" | "update", values: Record<string, string>) {
	window.dataLayer ??= [];
	window.gtag ??= function () {
		window.dataLayer!.push(arguments);
	};
	window.gtag("consent", action, values);
}

export function denyAnalyticsByDefault() {
	command("default", {
		analytics_storage: "denied",
		ad_storage: "denied",
		ad_user_data: "denied",
		ad_personalization: "denied",
	});
}

export function syncAnalytics(state: Pick<ConsentState, "analytics" | "services">) {
	const allow = state.analytics === true &&
		(!state.services || state.services.ga4 === true);
	command("update", { analytics_storage: allow ? "granted" : "denied" });
}
