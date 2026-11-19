import { expect, expectNoAxeViolations, test } from "../support/guards";
import { tinker, unique } from "../support/overview";
import { signInAs } from "../support/shell";

test("an Administrator creates an Organisation and a Canvas, fills it through Invoeren and Quick entry, adds Direction and views the Areas", async ({
    page,
}) => {
    const organisation = unique("Stichting");
    const canvas = unique("Operating model");
    tinker("app(App\\Services\\Operations\\InstallSteps::class)->run();");
    await signInAs(page, "administrator");

    await page.goto("/admin/organisations");
    await page.getByRole("button", { name: "Nieuw", exact: true }).click();
    const organisationPanel = page.getByRole("dialog", {
        name: "Nieuwe organisatie",
    });
    await organisationPanel.getByLabel("Naam").fill(organisation);
    await organisationPanel.getByRole("button", { name: "Opslaan" }).click();
    await expect(
        page.getByRole("button", { name: organisation, exact: true }),
    ).toBeVisible();
    await expectNoAxeViolations(page);

    await page.goto("/overview");
    await page.getByRole("button", { name: "Nieuw canvas" }).click();
    const dialog = page.getByRole("dialog", { name: "Nieuw canvas" });
    await dialog.getByLabel("Naam").fill(canvas);
    await dialog.getByRole("combobox", { name: "Organisatie" }).click();
    await page.getByRole("option", { name: organisation }).click();
    await dialog.getByRole("button", { name: "Aanmaken" }).click();
    await page.waitForURL(/\/canvases\/(\d+)\/entry/);
    const id = /\/canvases\/(\d+)\/entry/.exec(page.url())?.[1];

    await page.goto(page.url());
    const areas = page.getByRole("navigation", { name: "Areas" });
    await areas.getByRole("button", { name: /Primaire activiteiten/ }).click();
    const field = page.getByLabel("+ Domein");
    await field.fill("Onderwijs");
    await field.press("Enter");
    const rows = page
        .getByRole("list", { name: "Structuur van Primaire activiteiten" })
        .getByTestId("entry-row");
    await expect(rows.filter({ hasText: "Onderwijs" })).toHaveCount(1);
    await expectNoAxeViolations(page);

    await page.getByRole("button", { name: "Snel invoeren" }).click();
    await page
        .getByLabel("Regels")
        .fill("Onderwijs\n  Lessen\n    Les geven\nOnderzoek");
    await expect(
        page
            .getByRole("list", { name: "Voorbeeld" })
            .getByTestId("quick-entry-line"),
    ).toHaveCount(4);
    await page.getByRole("button", { name: "Opslaan", exact: true }).click();
    await expect(rows.filter({ hasText: "Les geven" })).toHaveCount(1);
    await expect(rows.filter({ hasText: "Onderzoek" })).toHaveCount(1);
    await expectNoAxeViolations(page);

    await areas.getByRole("button", { name: /Koers/ }).click();
    await page
        .getByLabel("Missie", { exact: true })
        .fill("Leren voor het leven");
    await page
        .getByRole("region", { name: "Koers" })
        .getByRole("button", { name: "Opslaan", exact: true })
        .first()
        .click();
    await expect(page.getByLabel("Missie", { exact: true })).toHaveValue(
        "Leren voor het leven",
    );
    await expectNoAxeViolations(page);

    await page.goto(`/canvases/${id}/view`);
    await expect(
        page.getByRole("heading", { level: 1, name: canvas }),
    ).toBeVisible();
    await expect(page.locator("[data-artboard]")).toBeVisible();
    for (const area of ["Koers", "Primaire activiteiten"]) {
        await expect(
            page.getByRole("button", { name: area, exact: true }),
        ).toBeVisible();
    }
    await expect(
        page.getByRole("button", { name: "Onderwijs", exact: true }),
    ).toBeVisible();
    await expect(
        page.getByRole("button", { name: /^Les geven( |$)/ }),
    ).toBeVisible();
    await expect(
        page.getByRole("button", { name: /^Onderzoek( |$)/ }),
    ).toBeVisible();
    await page.getByRole("button", { name: "Koers", exact: true }).click();
    await expect(page.locator("#detail-panel")).toContainText(
        "Leren voor het leven",
    );
    await expectNoAxeViolations(page);
});
