# Customer Custom Attributes: guide for store owners

This guide explains, without technical details, what the module does, how it is installed and how you set up your own
fields. The developer documentation is in [the user guide](guide/README.md).

## What the module does

Magento asks your customers for a fixed set of details: name, email, address, phone. Many shops need more: a VAT number
for business customers, a preferred delivery time, how the customer heard about you, a membership number.

With this module you add those questions yourself, in the admin, without a developer:

- **Customer fields** belong to the customer: "Customer type", "Company name", "VAT number". They can appear in the
  registration form, in the customer's account and in the checkout.
- **Address fields** belong to an address: "Preferred delivery time", "Leave in a safe place", "Delivery instructions".
  They appear in the address book and in the shipping and billing address of the checkout.
- **Fields that appear only when needed**: "VAT number" only for business customers, "Safe place" only when the customer
  says the parcel can be left outside.
- **Every value is kept on the order.** You see it in the admin order, and you can list it in the order and invoice emails.

The module is made first for shops that use the **Hyvä** theme and the **Hyvä Checkout**; see "Good to know" for Luma.

![Customer fields in the Hyvä Checkout](images/checkout.webp)

## Before you start

You need:

- a store running Magento Open Source 2.4.9 or Mage-OS,
- the Hyvä theme (with Hyvä Checkout if you want customer fields in the checkout) or the Luma theme,
- someone who can install modules on your store: your developer, agency or hosting partner. Installing takes a few
  minutes; everything after that is done by you in the admin.

Try the module on a copy of your store (a staging or test store) first, then install it on the live store.

## Installing the module

Send these steps to the person who looks after your store. They are the usual steps for any Magento module.

1. Install the module, and the Hyvä Checkout add-on if you use the Hyvä Checkout:

   ```bash
   composer config repositories.mageos-cca vcs https://github.com/mage-os-lab/module-customer-custom-attributes
   composer config repositories.mageos-cca-hyva vcs https://github.com/mage-os-lab/module-customer-custom-attributes-hyva-checkout
   composer require mage-os/module-customer-custom-attributes
   composer require mage-os/module-customer-custom-attributes-hyva-checkout
   ```

2. Switch the modules on and update the store:

   ```bash
   bin/magento module:enable MageOS_CustomerCustomAttributes MageOS_CustomerCustomAttributesHyvaCheckout
   bin/magento setup:upgrade
   bin/magento cache:flush
   ```

3. Rebuild the styles of the Hyvä theme, so the new fields look like the rest of your forms:

   ```bash
   bin/magento hyva:config:generate
   ```

   then `npm run build` in the theme's `web/tailwind` folder. On a live store also run the usual deployment commands
   (`setup:di:compile`, `setup:static-content:deploy`).

When it is done, log in to the admin and open **Stores → Attributes**. You see three new entries:
**Customer Attributes**, **Customer Address Attributes** and **Attribute Relations**. That is all the configuration there is:
the module has no other settings page you need to change.

If your store already has custom customer fields made by another module or by a developer, ask them to read
"Installing on a store that already has customer attributes" in the [installation guide](guide/02-installation.md) before going live.

## Where to find everything

| You want to… | Go to |
|---|---|
| add or change a question about the customer | Stores → Attributes → **Customer Attributes** |
| add or change a question about an address | Stores → Attributes → **Customer Address Attributes** |
| show a field only when another field has a certain answer | Stores → Attributes → **Attribute Relations** |
| choose which emails list the values | the field's **Storefront Properties** tab ("Show in Emails") |
| see the answers of a customer | Customers → All Customers → the customer |
| see the answers given with an order | Sales → Orders → the order |

Each list shows only the fields you made; the standard Magento fields (name, street, …) are not listed and cannot be changed
there.

## Creating a field

Open **Customer Attributes** (or **Customer Address Attributes**) and click **Add New…**. The page has four tabs.

### Properties: the question itself

- **Default Label**: the question your customers see, for example "VAT number".
- **Attribute Code**: a short internal name with lowercase letters, numbers and underscores, for example `vat_number`. Your
  customers never see it. It cannot be changed later.
- **Input Type**: what kind of answer you expect. It cannot be changed later, so choose carefully:

  | Input type | Good for |
  |---|---|
  | Text Field | a short answer: VAT number, membership number |
  | Text Area | a longer answer: delivery instructions |
  | Date | a date: birthday of a child, company founding date |
  | Yes/No | a simple yes or no: "Leave in a safe place" |
  | Dropdown | one choice from a list: customer type, delivery time |
  | Multiple Select | several choices from a list: interests |

- **Display As** (dropdown, yes/no and multiple select): show the choices as a list, or as **radio buttons** and
  **checkboxes**, which are easier to read when there are only a few choices.
- **Values Required**: the customer must answer before going on.
- **Default Value**: the answer that is filled in until the customer changes it.
- **Options** (dropdown and multiple select): the choices. Drag them to change their order and mark the default one.
- **Input Validation**: checks the answer as it is typed, for example "numbers only", "email", or a minimum and maximum length.
  For dates, an earliest and latest date.

### Manage Labels: other languages

If your store has several languages, type the question in each language here. Choices of a dropdown are translated in the
Options table of the Properties tab.

### Storefront Properties: where the field appears

- **Enabled**: switch the field on or off without deleting it.
- **Sort Order**: lower numbers come first.
- **Show in Forms**: the forms that show the field (see the next chapter).
- **Customer Groups**: show the field only to some groups, for example only to "Wholesale". Leave it empty for everybody.

![Storefront Properties of a customer field](images/admin-attribute.webp)

### Websites: different rules per website

After the field is saved, the **Websites** tab lets each of your websites switch the field on or off, make it required or not,
and use another default answer. Leave "Use Default" ticked to keep the main settings. Example: the VAT number is required on
your business website and optional on your retail website.

Click **Save Attribute**. The field appears in the forms you chose straight away.

## Choosing where the field appears

### Customer fields

| Show in Forms | Where the customer sees it |
|---|---|
| Customer Registration | the "Create an Account" form |
| Customer Account Edit | "Account Information" in the customer's account |
| Admin Order Create | the order form your staff use in the admin |
| Hyvä Checkout | its own place in the checkout (see below) |

![New fields in the registration form](images/registration.webp)

### Address fields

| Show in Forms | Where the customer sees it |
|---|---|
| Registration Address Form | the address part of the registration form, if your store asks for one |
| Address Book (Customer Account) | "Add New Address" and "Edit Address" in the customer's account |
| Hyvä Checkout Address Forms | the shipping and billing address in the checkout |
| Address Text | the answer is printed with the address: in the address book, on the order, in emails and on invoices |

![Address fields in the checkout](images/address.webp)

![The answers printed with the saved address](images/address-book.webp)

Your staff always see every field in the admin customer and address forms.

## Customer fields or address fields?

Both kinds look alike to you in the admin, but they belong to different things, and that decides where they appear and how they
behave.

| | Customer field | Address field |
|---|---|---|
| Belongs to | the person | one address |
| Example | Customer type, VAT number, "How did you hear about us?" | Preferred delivery time, Leave in a safe place |
| Customer account | **Account Information** | **Address Book**, in "Add/Edit Address" |
| Checkout | its **own section**, at the place you choose | part of the **shipping and billing address** |
| A customer with two addresses has | one answer | one answer per address |
| Saved on the order | with the order (Account Information) | with the order address |

![Customer fields in Account Information, address fields in the address book](images/customer-vs-address.webp)

**In the account**, a customer changes their own answers in Account Information, and the answers of an address in the Address
Book. Fields that depend on another answer show and hide at once:

![Company name and VAT number appear only for Business](images/dependency-account.webp)

![Address fields when editing an address](images/address-edit.webp)

**In the checkout**, a logged-in customer finds the customer fields in their own section, filled in from the account when
"Prefill from Customer" is on. The saved addresses show the address answers together with the address, so the customer sees
at a glance what the courier will receive:

![The same fields in the checkout for a logged-in customer](images/checkout-account.webp)

A new customer or guest types the address answers in the address form, and the customer fields in their section.

## Fields in the checkout

When you tick **Hyvä Checkout** for a customer field, four more settings appear on the Storefront Properties tab:

- **Position at Checkout Step**: where the field sits: above or below the shipping address, above or below the shipping
  methods, above or below the payment methods, or in the order summary.
- **Checkout Sort Order**: the order of several fields in the same place.
- **Prefill from Customer**: a logged-in customer finds their saved answer already filled in.
- **Also Save to Customer Account**: the answer typed in the checkout is also saved in the customer's account. When this is
  off (the default), the answer belongs to that order only, which is what you want for questions like "How did you hear about us?".

Guests see the checkout fields too. A required field must be filled in before the order can be placed.

![A question below the payment methods](images/payment-section.webp)

**Tip:** a field ticked only for "Hyvä Checkout" works as an *order question*: it is asked at every order and saved on the order,
never on the customer.

## Showing a field only when needed

Open **Stores → Attributes → Attribute Relations** and click **Add New Relation**.

1. Give the relation a name you will recognise, for example "Business customers".
2. Choose whether it is for customer fields or for address fields.
3. Add one rule per field to show: *when* **Customer type** *has the option* **Business**, *show* **Company name**. Add a second
   rule for **VAT number**.
4. Click **Save Relation**.

![A relation: company name and VAT number only for business customers](images/admin-relation.webp)

What your customers notice:

- The dependent field is hidden until the right answer is chosen, and appears at once when it is, in the checkout and in the
  account forms.
- A hidden field is never required, even when it is marked required. Example: the VAT number is required, but only for business
  customers.
- If a customer changes the answer back, the hidden field's value is not saved.

The parent field must be a dropdown, a yes/no or a multiple select. Rules can build on each other (a field shown by one rule can
show another field), and the admin refuses rules that go round in a circle. Make sure the parent field is in the same forms as the
fields it shows; the relation page warns you when it is not.

## Orders, emails and your staff

- **Every order keeps the answers it was placed with.** Changing, renaming or even deleting a field later does not change
  old orders.
- The admin order page lists the customer answers under **Account Information** and the address answers with each address.
- Your staff can see and correct the answers when they create an order in the admin or edit an order address.

![The answers on the admin order](images/admin-order.webp)

On the Storefront Properties tab of a customer field you also find:

- **Save on Orders**: switch it off for internal values that do not belong on the order.
- **Show in Emails**: list the answer in the New Order, Invoice, Shipment or Credit Memo emails, in an "Additional
  Information" section.
- **Customer Cannot Change This Value**: for internal values (a price level, a customer number from your ERP). The customer
  never sees the field; your staff and connected systems can still change it. It cannot be shown in the checkout.

Address answers ticked for **Address Text** are printed with the address in emails and PDFs as well.

## Example: business customers and delivery wishes

The screenshots in this guide come from this setup. It takes about fifteen minutes.

1. **Customer type** (customer field): Dropdown shown as radio buttons, options "Private" and "Business". Forms: registration,
   account edit, Hyvä Checkout above the shipping address, prefill from customer. Show in emails: New Order and Invoice.
2. **Company name** (customer field): Text Field, same forms.
3. **VAT number** (customer field): Text Field, required, length between 8 and 14 characters, same forms.
4. **How did you hear about us?** (customer field): Dropdown with "Search engine", "Social media", "A friend", "Other",
   only in the Hyvä Checkout, below the payment methods.
5. **Please tell us more** (customer field): Text Field, same place.
6. **Preferred delivery time** (address field): Dropdown "Morning", "Afternoon", "Evening".
7. **Leave in a safe place** (address field): Yes/No shown as radio buttons, and **Safe place** (Text Field).
8. **Delivery instructions** (address field): Text Area.
9. The address fields are ticked for the address book, the Hyvä Checkout address forms and the address text.
10. Three relations: "Business customers" (Business shows Company name and VAT number), "Tell us more" (Other shows
    Please tell us more) and "Safe place" (Yes shows Safe place).

## Good to know

- **Making a customer field required when you already have customers.** Customers who registered before have no answer yet.
  When they open the checkout, Magento first sends them to "Account Information" to fill it in (once), and your staff cannot
  save such a customer in the admin until the field is filled. Either fill the value for existing customers first (an import
  or the admin), or accept that they give it at their next checkout. A required field is required everywhere it is shown.
- **New fields look unstyled.** The Hyvä styles need to be rebuilt after installing or updating the module (step 3 of the
  installation).
- **A field does not show up.** Check that it is **Enabled**, ticked in the right **Show in Forms**, switched on for the website
  (Websites tab), allowed for the customer's group, and not hidden by a relation.
- **Removing the module.** Delete the fields you no longer need in the admin first, then ask your developer to uninstall the
  module (see the [installation guide](guide/02-installation.md)). Orders keep their answers as long as the module's order data
  is kept.
- **The Luma theme** works too: the account forms and the address forms of the Luma checkout. Customer fields in their own
  places in the checkout need Hyvä Checkout.

More answers are in [Troubleshooting](guide/09-troubleshooting.md).
