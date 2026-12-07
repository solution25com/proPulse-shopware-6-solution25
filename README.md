# proPulse for Shopware 6

Connect your Shopware 6 shop to the **proPulse** app and see your orders and revenue on your phone.

The plugin creates a **view-only** Shopware integration for proPulse and shows the shop URL, access key, secret and a QR code in the plugin settings. Copy the values into proPulse or scan the QR code in the app.

[![Shopware 6.6+](https://img.shields.io/badge/Shopware-6.6%2B-189eff)](https://www.shopware.com)
[![Version](https://img.shields.io/badge/version-2.1.0-blue)](CHANGELOG_en-GB.md)

---

## Features

* Creates a Shopware integration automatically when the plugin is activated
* Read-only access: nothing can be edited, created or deleted through the integration
* Shop URL, access key and secret shown in the plugin settings, each with a copy button
* QR code for connecting the proPulse app in one scan
* Dedicated ACL role "proPulse", so you can see exactly what the app may read
* Settings in English and German
* Choose on uninstall whether to keep or remove the plugin's data

---

## Requirements

* Shopware 6.6 or newer
* A reachable shop URL (`APP_URL` must be set correctly in your `.env`)

---

## Installation

1. Clone the repository into the plugins folder of your Shopware installation.

```bash
cd /path/to/shopware
git clone https://github.com/solution25com/propulse-shopware-6-solution25.git custom/plugins/solu1StatHubs
```

2. Install and activate the plugin:

```bash
bin/console plugin:refresh
bin/console plugin:install --activate solu1StatHubs
bin/console cache:clear
```

The integration and its credentials are created when the plugin is activated.

---

## Plugin Configuration

Open **Extensions > My extensions > proPulse > Configure**.

| Field | Description |
|-------|-------------|
| Shop URL | Taken from `APP_URL`. Copy it into proPulse. |
| Access key | Access key of the proPulse integration. |
| Secret key | Secret of the proPulse integration. |
| QR code | Scan it in the proPulse app to fill in all three values. |
| Access level | Shows what proPulse is allowed to read (see below). |

All fields are read-only and can be copied with one click.

---

## Usage

1. Install and activate the plugin.
2. Open the plugin settings and look at the **API credentials** card.
3. In the proPulse app, scan the QR code, or enter the shop URL, access key and secret by hand.
4. proPulse can now show your shop data.

---

## Permissions

The plugin creates the ACL role **proPulse** and assigns it to the integration. The role has **read** access only to:

* Orders, deliveries and transactions
* Payment methods
* State machines and states (order, delivery and payment status)
* Currencies
* Customers, customer groups and order customers

Edit, create and delete rights are never granted. You can review the integration under **Settings > System > Integrations** and the role under **Settings > Users & permissions > Roles**.

---

## Good to Know

* The secret key is shown again in the plugin settings, because Shopware displays it only once in the integrations list.
* If you change your shop domain, `APP_URL` changes with it and the plugin updates the shown shop URL when you open the settings.
* On update, the plugin checks that the integration and role still exist and repairs them if needed. Your existing keys stay the same.
* If you delete the proPulse integration by hand, deactivate and activate the plugin to create it again.

---

## Uninstall

When uninstalling, choose whether to keep the plugin's data:

* **Keep data:** the integration, the role and the settings stay in the shop.
* **Remove data:** the proPulse integration, the proPulse role and all plugin settings are deleted, and the app loses access.

---

## Support

For questions or issues, contact us through [solution25.com](https://solution25.com) or open an issue in this repository.
