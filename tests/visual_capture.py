"""Stvarne snimke PHP aplikacije u izoliranoj CI bazi; ne generira makete."""
from pathlib import Path
from playwright.sync_api import sync_playwright, expect
import os

if os.environ.get("CI") != "true" or os.environ.get("FAKTIVO_VISUAL_DB") != "1":
    raise SystemExit("Snimanje je dopušteno samo u izoliranom CI okruženju.")

base = "http://127.0.0.1:8080/"
out = Path("docs/screenshots")
out.mkdir(parents=True, exist_ok=True)

def capture(page, name, heading):
    expect(page.get_by_role("heading", name=heading, exact=True)).to_be_visible()
    for msg in ("Usluga trenutačno nije dostupna", "Podaci trenutačno nisu dostupni", "Stranica nije pronađena"):
        expect(page.get_by_text(msg, exact=False)).to_have_count(0)
    page.screenshot(path=str(out / (name + ".png")), full_page=True, animations="disabled")

with sync_playwright() as p:
    browser = p.chromium.launch()
    page = browser.new_page(viewport={"width": 1440, "height": 1000}, device_scale_factor=1, locale="hr-HR")
    page.goto(base, wait_until="networkidle")
    capture(page, "01-prijava", "Dobro došli")
    page.locator("input[name=email]").fill("preview@example.invalid")
    page.locator("input[name=password]").fill("visual-fixture-only-2026")
    page.get_by_role("button", name="Prijavite se", exact=True).click()
    page.wait_for_load_state("networkidle")
    capture(page, "02-pregled", "Dobro došli u Faktivo")
    page.goto(base + "?page=documents", wait_until="networkidle")
    capture(page, "03-dokumenti", "Svi dokumenti")
    page.goto(base + "?page=kpd&date=2026-12-04&q=62.10.11", wait_until="networkidle")
    capture(page, "04-kpd", "Klasifikacija proizvoda i usluga")
    page.set_viewport_size({"width":390, "height":844})
    page.goto(base + "?page=dashboard", wait_until="networkidle")
    capture(page, "05-mobilni-pregled", "Dobro došli u Faktivo")
    browser.close()
