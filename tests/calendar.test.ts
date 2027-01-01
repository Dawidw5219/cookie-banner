// @vitest-environment jsdom
import { expect, it } from "vitest";
import { createContentPlaceholder } from "../src/core/content-placeholder";

const url = "https://calendar.google.com/calendar/appointments/schedules/abc_def-123?gv=true&hl=en";
function placeholder(src: string) {
  return createContentPlaceholder(undefined, "external-calendar.google.com", "en", () => {
    throw new Error("No consent action expected");
  }, null, src);
}
it("keeps appointment navigation separate from embed consent", () => {
  const box = placeholder(url);
  const link = box.querySelector<HTMLAnchorElement>("a[data-cb-appointment]");
  expect(link?.href).toBe(url);
  expect(link?.rel).toContain("noreferrer");
  expect(box.querySelector("iframe")).toBeNull();
  expect(box.querySelector("button")?.textContent).toBe("Advanced Settings");
});
it.each(["javascript:alert(1)",url.replace(".com/",".com.example.org/"),url.replace("https:","http:"),url.replace("calendar.google","test@calendar.google"),url.replace("schedules/","redirect/"),url+"&next=https://example.com",url+"#test"] )("ignores unexpected appointment URL %s", src => {
  expect(placeholder(src).querySelector("[data-cb-appointment]")).toBeNull();
});
