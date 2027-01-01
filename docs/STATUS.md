# Status

Version 0.1.3, feature-complete; open work is testing and release housekeeping. The verified and open test cases are
listed one by one in [TESTING.md](TESTING.md); the code map is in [ARCHITECTURE.md](ARCHITECTURE.md).

## Implemented
- **Luma** ([guide](guide/10-luma.md)): registration, Account Information and Add/Edit Address forms; the address attributes of the
  Luma checkout (shipping and billing forms) with client validation, dependency rules and group restrictions; "Label: value" in the
  checkout address cards and summaries. Not on Luma: customer attributes in their own checkout sections, the saved-address notice.
- **Admin:** Stores → Attributes → Customer Attributes and Customer Address Attributes (grid, create, edit, delete, mass enable,
  disable, delete, AJAX validation, labels per store view, options, validation rules, forms assignment, customer groups, per-website
  scope), Attribute Relations, one ACL resource per entity and for relations.
- **Input types:** text field, text area, date, yes/no, dropdown, multiple select; dropdown and yes/no as radio buttons and multiple
  select as checkboxes ("Display As").
- **Address attributes:** Hyvä Checkout address forms, quote address, order address snapshot, customer address (address book),
  address text everywhere an address is displayed (checkout cards, account, order pages, emails, PDFs, admin order, invoice, shipment),
  account Add/Edit Address form with native validation.
- **Customer attributes:** Hyvä registration and account edit forms, order snapshot, admin order view and admin order create
  ("Account Information").
- **Customer attributes in the Hyvä Checkout** (companion module): sections at seven positions, sort order, prefill from the customer,
  values kept on the quote and the order only, rules and groups, instant show and hide, required values enforced (one-page, multi-step and mobile tested).
- **Admin orders:** order create (customer and address attributes, saved address prefill), reorder (the address values are carried over) and Edit Order Address.
- **Dependencies and groups:** relations (parent option → dependent attribute, nested, cycle-safe), customer group restriction,
  enforced on the server (hidden attributes are not required and not kept) and applied instantly in the browser, in the Hyvä account
  forms and in Hyvä Checkout (companion module).
- **Server-side validation** of all values when an order is placed (checkout, REST) and when an order address is edited in the admin.
  Outside the admin only the attributes of the Hyvä Checkout address forms (enabled for the website) are kept on the quote and the
  order; values posted for hidden fields of the account forms are not saved.
- **Saved address missing a required attribute:** checkout notice with an edit link, clear place-order message.
- **API:** `custom_attributes` on cart addresses and `customers/me`; extension attributes `custom_attribute_values` (order addresses)
  and `customer_attribute_values` (orders).
- **Release tooling:** `dev/check.sh` (269 unit tests of `Service/` and the schema whitelist), `phpunit.magento.xml.dist` (adapter tests of plugins and observers, run in a
  Magento install and in CI), `phpstan.neon.dist` (level 8), `i18n/en_US.csv`, `CHANGELOG.md`,
  `.github/workflows/` (the Mage-OS check-extension checks, a dependency audit and the adapter tests), `Setup/Uninstall` (drops the tables and form assignments; attributes stay).

## Verified
`setup:di:compile`, PHPStan level 8, the unit tests, the install and uninstall paths, and the feature areas marked ✅ in
[TESTING.md](TESTING.md) (checkout persistence, orders, address book, snapshots, admin screens, ACL, display, API, customer
attributes, admin orders, validation, dependencies, radio/checkbox, REST, website scope, saved-address notice) on Magento 2.4.9
with Hyvä Theme and Hyvä Checkout (one-page variant).

Automated end-to-end checks (REST suite, database checks, browser tests; `dev/e2e/run-all.sh`, with `--variants` for the multi-step and
mobile checkouts, `--quick` for the main paths only) cover the rows marked `automated` in
TESTING.md, among them the dependency rows DEP12 to DEP16. They found one bug, now fixed: the account address form could not be saved
when a required attribute was hidden by a dependency rule (DEP14), and the same for the account information form with a required customer attribute (CUS8). A required address attribute that is only in the address book form blocks the checkout (core's behaviour, kept); the admin warns about it (VAL6).

Run of 2026-12-12 (PHPStan level 8, PHPCS and translation changes, with the companion's level 8 changes): PHPStan and PHPCS
report nothing, the unit and adapter tests pass and `setup:di:compile` succeeds. The browser specs were run in targeted groups
(admin, ACL, validation, customer, snapshot, Luma, Hyvä, checkout, dependency, radio/checkbox and website scope), not as one
full run and without `--variants`; after the fixes each failing spec passed on a re-run, but the groups run before the last
changes were not all repeated. Failures found were in the test tooling: a static call and a template pattern in
`assertions.php`, a shared customer left on an option that requires more attributes (SNAP11), and a session race for a new
visitor on product pages with Stripe (a REST or Magewire reply without a session replaces the one holding the cart; the
checkout helpers now get a session first). `Test/Integration` holds four tests of the way from the cart to the order (values kept after the attribute is deleted, a
required value, an attribute outside the checkout, saved address and account values); CI runs them on Mage-OS. They passed here
on Magento 2.4.9 with the third-party modules switched off in the test installation. `StorageTest` covers the customer groups of an
attribute and the rules of a relation in the real tables; three processes saving at once gave no deadlock.

After the `(string)` casts in the admin controllers and the attribute edit block, the admin and ACL browser specs were run again
(48 browser tests, 75 API checks and 21 database checks, no failures).

Full run of 2026-12-12 on `main` (one-page checkout, without `--variants`, about two hours): 75 API checks and 21 database checks
passed; browser tests 261 passed, 3 failed, 4 skipped (no session or variant command). The 3 failures (LUM5 to LUM8) came from
the tests: DEP16 deleted an option of a fixture attribute that the Luma tests use later. DEP16 now has its own two attributes. The
re-run of those spec files passed these, and failed LUM14 and LUM15, which had passed in the full run: with a click on Next
within about 2 seconds of the last address edit, core Luma's delayed rate estimate replaces the shipping address, and the payment
step opens with "My billing and shipping address are the same" unticked. The test helper now waits before Next; after that all
Luma tests passed (19 browser tests, 75 API and 21 database checks). The whole suite was not run again after these two test
changes. That a shopper sees the same unticked box without the module was not checked. The multi-step and mobile checkout
tests were not run.

## Open
- Performance with the module on and off: measured twice (TESTING.md, ROB4: all pages within the noise of a developer-mode test store, including the logged-in checkout and the admin order create page, same number of requests of the shop itself, time to first byte at most 100 ms more); production mode measured once (checkout about 140 ms more with the module, same number of requests); a cold cache is not measured. These figures date from before the checkout query reduction (see
  CHANGELOG). After it, a guest checkout page runs 10 module queries instead of 38 (122 instead of 150 in total). The timings were
  not measured again. The module's statements per page are checked by `dev/e2e/count-queries.sh` (ROB6).
- The ☐ rows in [TESTING.md](TESTING.md).
- The admin forms apply no rules in the browser, so their own check still asks for a required field that a rule hides (the server
  does not require it, VAL9).
- Hyvä Checkout 3.x: run once on 3.0.2 (INS13): every browser spec passes, with `Hyva_CheckoutV1bc` enabled and disabled.
- Customer attributes in the checkout: the open rows CCO in TESTING.md (one-page, multi-step and mobile were tested with guests and logged-in customers).
- Manual checks: other Hyvä Checkout variants (multi-step, mobile), a second store view with another locale, card payments with
  3D Secure, real order emails and PDF files, keyboard and screen reader use.

- **Save to account and order email:** "Also Save to Customer Account" (logged-in checkout, per attribute) and "Show in Emails" (a multiselect per attribute: new order, invoice, shipment and credit memo emails, section "Additional Information", variable `mageos_additional_information_html` always filled; the setting "Add the Section Automatically" in Sales Emails, default Yes, puts it into the standard templates, which have the payment and shipping method cells). Verified: unit, adapter, ACC1, EML1, EML2 and EML3 browser tests (EML3: emails of invoices, shipments and credit memos created through REST, and asynchronous sending by cron; EML4: the heading in the language of the order's store view for emails sent from the admin, REST and cron).

## Not built (by decision)
Multiline, file and image types, GraphQL, per-option control of dependent options,
import/export of attribute definitions, grid columns or filters for the values, an admin warning and back-fill tool for attributes
that become required after addresses exist.

## Future improvements
- **Values on the account dashboard.** A per-attribute setting to list the value read-only on the storefront dashboard (My Account), for
  values the customer cannot see elsewhere: attributes set to "Customer Cannot Change This Value" or shown only in the checkout.
- **A change log of attribute values** (who changed a value, when, old and new value, admin / API / import) and a **REST endpoint to set one
  attribute value** of a customer without sending the whole customer.
- **Customer attribute settings not built yet:** "Show in the admin order view" (a saved row can be hidden in the admin only by not saving
  it, "Save on Orders"); "Customer Cannot Change This Value" for address attributes (customer attributes only); a command that
  removes the rows of an attribute that was switched off for orders.
- **Required in the checkout only.** A customer attribute has one "required" flag. The checkout validation, the field in the checkout
  and the admin customer form all read it, and `adminhtml_customer` is a mandatory form of every customer attribute. A shop that
  needs a value to place an order, but has existing customers without one, cannot make the attribute required: the admin could no
  longer save those customers. Today an attribute is required everywhere or optional (by design for this version): the admin fills the
  value in first, or the shop checks it at order placement in its own code.
  Possible design, not scheduled: a per-attribute setting "Required in the checkout" (key `mageos_checkout_required` in the validate rules, next to the other
  checkout settings; a missing key means off, so nothing changes for existing installs). `CustomerCheckoutAttributes::validate()` and
  the field attributes would use "required or required in the checkout"; `is_required` stays 0, so the account and admin forms
  stay optional. Rule: a visible field must have a value on the quote when the order is placed (a prefilled value counts). Tests: unit
  (flag on, empty, hidden, virtual cart), adapter (field attributes), browser (guest and logged-in checkout refuse the order; the
  admin customer save still works without the value).
  Findings of 2026-11-30 (CUS14), to keep in mind for this design:
  - With core's "Values Required" a merchant already gets "ask once": core's checkout controller validates the logged-in customer before
    the checkout opens (`Magento\Checkout\Controller\Action::_preDispatchValidateCustomer()`, also used by Hyvä Checkout) and sends a
    customer without the value to Account Information with core's message "The "…" attribute value is empty. Set the attribute and try
    again."; once saved there, the checkout opens and the order takes the account value. For such a customer, login, the newsletter,
    the address book and the password reset keep working (core skips its customer check there); `PUT /V1/customers/me`, creating a
    customer without the value and the admin customer save are refused until it is given.
  - So this setting is only needed when a shop wants the value asked in the checkout itself (and from guests) without core's required
    flag. It could then also be shown only while the account has no value (hidden for a customer whose account has it, a posted value
    ignored, the order taking the account value, "Also Save to Customer Account" filling the account the first time).
  - Small options next to core's behaviour, not scheduled: a clearer message than core's and a link back to the checkout after saving
    Account Information; showing a checkout field to guests only.
- **Validate only the checkout sections that were shown.** Required customer attributes are checked when Hyvä Checkout places the
  order. A custom checkout layout that removes a section (while the companion stays enabled) still has that section's required attributes checked, so the order is refused without a field to fill in. Tracking which sections rendered would
  close it.
- **PHPStan in the companion's CI.** The companion has `phpstan.neon.dist`, but public CI cannot install Hyvä Checkout; stubs for the
  few Hyvä interfaces it uses would let CI catch signature changes between Checkout releases.

