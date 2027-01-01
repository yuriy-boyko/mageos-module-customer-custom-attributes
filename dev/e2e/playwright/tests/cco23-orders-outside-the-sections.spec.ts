import type { Page } from '@playwright/test';
import {
    adminMessages, attributeRow, attributeTab, benchCommand, chooseShippingAndPayment, createAttributes, createWebsiteCustomer, customerEmail, deleteCreated, dropQuotes, expect, field,
    fillCheckout, loginOn, openAttribute, openCheckoutAsGuest, placedOrderSnapshot, placeOrder, saveAttribute, sendMagewireValue,
    setAccountValues, test, uniqueEmail,
} from './helpers';
import { LUMA, LUMA_WEBSITE_ID, lumaNext, openLumaCheckout, setLumaSavedAddress } from './luma';

/**
 * CCO23: "Customer Cannot Change This Value" on a customer attribute that is ticked for the checkout: the attribute screen refuses it. An
 * attribute that has both already (an older version, a data patch): no field, so it does not block the
 * order when it is required, a value sent by hand is not accepted, and the order takes the account value.
 * CCO24: a storefront order that the checkout with the sections does not place (PayPal Express, a website with the Luma checkout): it is not
 * refused for a field the customer did not see, takes the account value, and keeps what was typed in the checkout. Core's
 * checkout/onepage/saveOrder stands in for PayPal: both place the order from a storefront controller.
 */
const INTERNAL = 'e2e_c_audint';
const ACCOUNT_ONLY = 'e2e_c_audacc';
const ASKED = 'e2e_c_audask';
const CHECKOUT = ['mageos_hyva_checkout'];
const POSITION = 'payment_above';

test.afterEach(() => {
    for (const code of [INTERNAL, ACCOUNT_ONLY, ASKED]) {
        deleteCreated(code);
    }
});

/** An admin-only attribute in the checkout, as an older version saved it: the attribute screen (and create-attributes) refuses it now. */
const createInternalInCheckout = (extra: string[] = []) => {
    createAttributes('customer', [INTERNAL], ['adminhtml_customer'], POSITION, ['--admin-only', ...extra]);
    benchCommand('E2E_FIXTURE_CMD', ['set-attribute', INTERNAL, `forms=${CHECKOUT.join(',')}`]);
};

/** Places the order of the session's cart through core's storefront controller. */
const saveOrder = (page: Page) => page.evaluate(async () => {
    const formKey = (document.cookie.match(/form_key=([^;]+)/) || [])[1] || '';
    const send = () => fetch('/checkout/onepage/saveOrder', {
        method: 'POST',
        body: new URLSearchParams({ form_key: formKey, 'payment[method]': 'checkmo' }),
        headers: { 'X-Requested-With': 'XMLHttpRequest' },
    });
    let response = await send();
    if (response.status === 403) {
        // core refuses the first request after the cart was changed and forgets the change; only its own checkout page does that earlier
        response = await send();
    }
    return response.ok ? response.json() : { status: response.status };
});

test('CCO23: the attribute screen refuses the setting for an attribute in the checkout', { tag: ['@CCO23'] }, async ({ adminPage: page }) => {
    createAttributes('customer', [INTERNAL], CHECKOUT, POSITION);
    await openAttribute(page, 'customer', INTERNAL);
    await attributeTab(page, 'Storefront Properties');
    await page.locator('#admin_only').selectOption('1');
    await saveAttribute(page, true);
    expect(await adminMessages(page), 'refused').toContain('cannot be shown in the checkout');
    expect(attributeRow('customer', INTERNAL).rules, 'nothing was saved').not.toHaveProperty('mageos_admin_only');
});

test('CCO23: a required admin-only attribute does not block a guest order, and a value sent by hand is not accepted', { tag: ['@CCO23'] }, async ({ page, magewire }) => {
    createInternalInCheckout(['--required']);
    expect(attributeRow('customer', INTERNAL)).toMatchObject({ required: true, rules: { mageos_admin_only: 1 } });
    await openCheckoutAsGuest(page);
    await fillCheckout(page, magewire);
    await chooseShippingAndPayment(page, magewire);
    await expect(page.locator(`[name="${INTERNAL}"]`)).toHaveCount(0);

    await sendMagewireValue(page, POSITION, INTERNAL, 'sent by hand');
    await magewire.idle();
    await placeOrder(page);
    const { snapshot } = await placedOrderSnapshot(page);
    expect(snapshot.customer[INTERNAL]).toBeUndefined();
});

test('CCO23: the order takes the account value of an admin-only attribute', { tag: ['@CCO23'] }, async ({ customerPage: page, customerMagewire }) => {
    createInternalInCheckout();
    createAttributes('customer', [ACCOUNT_ONLY], ['customer_account_edit'], undefined, ['--admin-only']);
    dropQuotes(customerEmail());
    setAccountValues(customerEmail(), { [INTERNAL]: 'ERP-1', [ACCOUNT_ONLY]: 'ERP-2' });
    await openCheckoutAsGuest(page);
    await fillCheckout(page, customerMagewire);
    await chooseShippingAndPayment(page, customerMagewire);
    await placeOrder(page);
    const { snapshot } = await placedOrderSnapshot(page);
    expect(snapshot.customer[INTERNAL]?.value).toBe('ERP-1');
    expect(snapshot.customer[ACCOUNT_ONLY]?.value, 'not in the checkout: as before').toBe('ERP-2');
});

test('CCO24: an order placed outside the checkout sections keeps the typed values and takes the account value for the rest', { tag: ['@CCO24'] }, async ({ customerPage: page, customerMagewire }) => {
    createAttributes('customer', [ASKED], CHECKOUT, POSITION);
    dropQuotes(customerEmail());
    setAccountValues(customerEmail(), { [ASKED]: 'account value' });
    await openCheckoutAsGuest(page);
    await fillCheckout(page, customerMagewire);
    await chooseShippingAndPayment(page, customerMagewire);
    await field(page, 'e2e_c_order').fill('typed in the checkout');
    await field(page, 'e2e_c_order').press('Tab');
    await customerMagewire.idle();
    await expect(field(page, ASKED), 'prefill is off').toHaveValue('');

    expect(await saveOrder(page)).toMatchObject({ success: true });
    await page.goto('/checkout/onepage/success/');
    const { snapshot } = await placedOrderSnapshot(page);
    expect(snapshot.customer.e2e_c_order?.value).toBe('typed in the checkout');
    expect(snapshot.customer[ASKED]?.value).toBe('account value');
});

test.describe('Luma website', () => {
    test.skip(!LUMA, 'E2E_LUMA_BASE_URL is not set (the Luma website, store code uk)');
    test.use({ baseURL: LUMA || undefined });

    test('CCO24: a storefront order on a website without the sections is not refused and takes the account value', { tag: ['@CCO24', '@LUM'] }, async ({ page }) => {
        const email = uniqueEmail('lumelsewhere');
        createWebsiteCustomer(email, LUMA_WEBSITE_ID);
        setLumaSavedAddress(email, { e2e_a_req: 'saved required' });
        // required only in the checkout; the customer exists already, core would refuse to create one without the value
        createAttributes('customer', [ASKED], [...CHECKOUT, 'customer_account_edit'], POSITION, ['--required']);
        setAccountValues(email, { [ASKED]: 'account value' });
        dropQuotes(email);
        await loginOn(page, LUMA, email);
        await openLumaCheckout(page, false);
        await lumaNext(page);
        await expect(page.locator(`[name*="${ASKED}"]`)).toHaveCount(0);

        expect(await saveOrder(page)).toMatchObject({ success: true });
        await page.goto(`${LUMA}/checkout/onepage/success/`);
        const { snapshot } = await placedOrderSnapshot(page);
        expect(snapshot.customer[ASKED]?.value).toBe('account value');
    });
});
