# BlueFairy_PackagistProvisionerHyva

Hyvä theme frontend for `BlueFairy_PackagistProvisioner`. Adds a **My Licences** block to the customer account dashboard and a full My Licences page, both behind step-up password verification, both showing the masked token with Reveal/Copy.

---

## Requirements

- Magento 2.4.8 – 2.4.9 (the versions this has been run on; see the base package README)
- PHP 8.1 – 8.5

The PHP constraint is enumerated (`~8.1.0 || … || ~8.5.0`) rather than `>=8.1`,
which admitted PHP 9 and everything after it (M2MAP-280). The range is broad and
safe because Composer installs only the intersection with your Magento release's
own PHP requirement — 2.4.9 requires `~8.3.0||~8.4.0||~8.5.0`, so an incoherent
pair cannot be selected whatever this package says.
- [Hyvä Theme](https://hyva.io) 1.3+
- [`bluefairy/module-packagist-provisioner`](https://github.com/bluefairydevelopment/module-packagist-provisioner) ^1.2

---

## Installation

### 1. Add the Private Packagist repository for the core module

This companion is free and open source, published on public Packagist. It needs no repository
configuration and no credentials of its own.

The core module it extends, `bluefairy/module-packagist-provisioner`, is a paid package distributed
through Private Packagist. It is not on public Packagist, so `composer require` cannot find it until
the repository and your credentials are configured. If the core module is already installed, this is
done: go on with step 2. Otherwise run this first, in your Magento project root:

```bash
composer config repositories.bluefairy composer \
    https://bluefairy.repo.packagist.com/<your-repository-slug>/
composer config --auth http-basic.bluefairy.repo.packagist.com \
    <your-username> <your-password>
```

`composer config --auth` writes `auth.json` in the project root. If you prefer to create it by
hand, it takes this shape:

```json
{
    "http-basic": {
        "bluefairy.repo.packagist.com": {
            "username": "<your-username>",
            "password": "<your-password>"
        }
    }
}
```

The credentials email sent with your purchase gives your repository address, which ends in your
slug, and your username. Your password is your licence token: the email either contains it or links
to the page where you can copy it.

### 2. Require the packages

```bash
# Core module (paid, from Private Packagist)
composer require bluefairy/module-packagist-provisioner

# This Hyvä companion (free, from public Packagist)
composer require bluefairy/module-packagist-provisioner-hyva
```

### 3. Enable the modules, run setup and compile

```bash
php bin/magento module:enable BlueFairy_PackagistProvisioner BlueFairy_PackagistProvisionerHyva
php bin/magento setup:upgrade
php -d memory_limit=2G bin/magento setup:di:compile
```

### 4. Rebuild your theme's CSS

This package registers its templates with Hyvä's Tailwind build
(`view/frontend/tailwind/module.css`, picked up by `hyva:config:generate`). Hyvä
purges every utility class its build has not seen, so until your theme's CSS is
rebuilt the account pages render with the classes your theme already happens to
use and nothing more - the token and repository values still fit their row, but
badges and spacing may look off. Run your theme's build command, for example
`npm run build`, in the theme's `web/tailwind` directory:

```bash
php bin/magento hyva:config:generate
cd app/design/frontend/<Vendor>/<theme>/web/tailwind
npm run build
```

### 5. Deploy static content and flush the cache

Deploy after the stylesheet has been rebuilt, never before: in production mode the store serves the
deployed copy. Back in the Magento project root:

```bash
# Production mode only
php bin/magento setup:static-content:deploy
php bin/magento cache:flush
```

---

## Features

### My Licences — Dashboard Block

A summary block appears on the customer account dashboard (below the address panel) listing the customer's licences of every status with status badges - the token and repository URL are shown for ACTIVE ones once verified - and a link through to the full My Licences page.

### My Licences Page

Accessible at `/customer/account/licences`. Shows a table of all licences with:

| Column | Details |
|---|---|
| Package | Composer package name |
| Order | Order increment ID |
| Status | Colour-coded badge (Active / Pending / Expired / Revoked / Failed) |
| Expires | Formatted date with days-remaining countdown |
| Actions | The token, masked, with Reveal and Copy; the repository URL with Copy; and *Expiring soon - purchase again to extend.* on an ACTIVE licence inside 60 days |

### Step-Up Verification

Before accessing the My Licences page the customer must re-enter their password. The verified state is held in the customer session for **15 minutes** (`StepUpSession::WINDOW_SECONDS`), after which the password is asked for again.

### Renewal

Renewal is a repurchase: the customer buys the package again and the new order extends the licence from whichever is later, its current expiry or the order date (the base package's `ProvisioningService::handleRenewal()`). An active licence with 60 days or fewer remaining shows an *Expiring soon - purchase again to extend* prompt on My Licences. There is no free renewal control; the one that shipped through 1.1.0 issued a full-term licence with no order behind it (M2MAP-619).

---

## Troubleshooting

**My Licences block not appearing on dashboard**
- Confirm `BlueFairy_PackagistProvisionerHyva` is enabled: `bin/magento module:status BlueFairy_PackagistProvisionerHyva`
- Flush layout cache: `bin/magento cache:flush layout block_html full_page`

**My Licences shows "You have no licences yet"**
- Check that `BlueFairy_PackagistProvisioner` has licences attached to the logged-in customer's **account** (customer id, not email) in **BlueFairy → Packagist Licences**. A guest purchase is attached with the grid's *Link to Customer* action.

**Verify page does not redirect after password entry**
- Ensure there is no conflicting `customer_account_verify` layout handle from another module.
- Check browser console for JavaScript errors that might be intercepting the form submit.

---

## About Blue Fairy Development

Blue Fairy Development specialises in Magento 2 and Hyvä theme development, building performant, maintainable e-commerce solutions for merchants who need more than out-of-the-box Magento provides.

- **Website:** [bluefairydevelopment.com](https://bluefairydevelopment.com)
- **Support & enquiries:** [support@bluefairydevelopment.com](mailto:support@bluefairydevelopment.com)
