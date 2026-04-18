# WebSupportDesk Order WhatsApp

Magento 2-module: bij een geplaatste order een bericht versturen via de **Meta WhatsApp Cloud API** (Graph API).

---

## Nederlands

### Wat doet deze module?

Na het event `sales_order_place_after` wordt (als de module aan staat) een WhatsApp-bericht opgebouwd en verstuurd naar:

- **Shop / staff** — één of meer nummers (kommagescheiden), optioneel aan te zetten;
- **Klant** — het telefoonnummer op het **factuuradres**, optioneel aan te zetten.

Het bericht kan placeholders gebruiken (o.a. ordernummer, verzendadres, regels per product, totaal).

### Configuratie

**Stores → Configuration → WebSupportDesk → Order WhatsApp**

- **Enable order WhatsApp** — hoofdschakelaar.
- **Message template** — tekst met placeholders (`{{increment_id}}`, `{{shipping_address}}`, enz.).
- **Who receives** — shop/staff en/of klant (billing phone).
- **WhatsApp Cloud API** — Graph API-versie (bijv. `v25.0`), **Phone number ID**, **access token** (van Meta: WhatsApp → API setup; geen App Secret van “Settings → Basic”).
- **Test recipient** — nummer voor de testknop (of eerste shop-nummer als dit leeg is).

Er is geen apart admin-menu-item onder System; alleen deze configuratiesectie.

### Test vs. echte orders

- De **Test WhatsApp API connection**-knop stuurt een **template** (`hello_world`), zoals in de Meta-voorbeeld-curl.
- **Orders** gebruiken in de code **`type: text`** (vrije tekst). Meta kan vrije tekst beperken tot het **24-uurs servicvenster**; voor eerste contact of buiten dat venster zijn vaak **goedgekeurde message templates** nodig. Controleer fouten in de logs.

### Logs

Zoek in `var/log/system.log` op `WebSupportDesk_OrderWhatsapp` voor traceerregels (o.a. of de observer draait en of de API accepteert). API-fouten staan ook als `ERROR` met response-body.

### Beveiliging

Beperk admin-toegang tot configuratie. Het access token is gevoelig; roteer het bij lekken en plak nooit tokens in tickets of git.

### Donatie

Vind je deze module handig? Een vrijwillige bijdrage wordt gewaardeerd.

- **IBAN:** `NL12 BUNQ 2150 2834 33`
- **Tenaamstelling:** `R.Hajjari`
- **Contact:** [redouanhajjari@gmail.com](mailto:redouanhajjari@gmail.com?subject=Donatie%20WebSupportDesk_OrderWhatsapp)

---

## English

### What does this module do?

After the `sales_order_place_after` event, if the feature is enabled, it builds and sends a WhatsApp message via the **Meta WhatsApp Cloud API** (Graph API) to:

- **Shop / staff** — one or more comma-separated numbers (optional);
- **Customer** — telephone on the **billing address** (optional).

The message supports placeholders (order id, shipping address, line items, total, etc.).

### Configuration

**Stores → Configuration → WebSupportDesk → Order WhatsApp**

- **Enable order WhatsApp** — master switch.
- **Message template** — text with placeholders.
- **Who receives** — shop/staff and/or customer billing phone.
- **WhatsApp Cloud API** — Graph API version (e.g. `v25.0`), **Phone number ID**, **access token** (from Meta: WhatsApp → API setup; not the App Secret from “Settings → Basic”).
- **Test recipient** — number used by the test button (or first shop number if empty).

There is no separate entry under **System** in the admin menu; configuration is only in this section.

### Test vs. production orders

- The **Test WhatsApp API connection** button sends a **template** message (`hello_world`), matching Meta’s sample curl.
- **Orders** use **`type: text`** (free-form body). Meta may restrict free text to the **24-hour customer care window**; outside that window you often need **approved message templates**. Check API responses in the logs.

### Logging

Search `var/log/system.log` for `WebSupportDesk_OrderWhatsapp` to see trace lines (observer ran, API accepted, etc.). Failures are also logged as `ERROR` with the API response body.

### Security

Restrict admin access to this configuration. Treat the access token as secret; rotate it if exposed and never commit or paste tokens into tickets or repositories.

### Donation

If you find this module useful, a voluntary contribution is appreciated.

- **IBAN:** `NL12 BUNQ 2150 2834 33`
- **Account holder:** `R.Hajjari`
- **Contact:** [redouanhajjari@gmail.com](mailto:redouanhajjari@gmail.com?subject=Donation%20WebSupportDesk_OrderWhatsapp)

---

Package: `websupportdesk/module-order-whatsapp` · License: OSL-3.0 / AFL-3.0 · Source: [github.com/redouan-hajjari/Websupportdesk_OrderWhatsapp](https://github.com/redouan-hajjari/Websupportdesk_OrderWhatsapp)
