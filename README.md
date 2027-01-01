<p align="center">
  <a href="https://shopperphp.com">
    <img src="https://raw.githubusercontent.com/shopperlabs/art/main/logomark.svg" alt="Shopper logo" height="96">
  </a>
</p>

<h3 align="center">Shopper</h3>

<h4 align="center">
  <a href="https://docs.shopperphp.com/3.x">Documentation</a> |
  <a href="https://shopperphp.com">Website</a> |
  <a href="https://shopperphp.com/discord">Discord</a>
</h4>

<p align="center">The e-commerce engine for Laravel</p>

<p align="center">
  <a href="https://github.com/shopperlabs/shopper/actions/workflows/tests.yml"><img src="https://github.com/shopperlabs/shopper/actions/workflows/tests.yml/badge.svg?branch=3.x" alt="Tests"></a>
  <a href="https://packagist.org/packages/shopper/framework"><img src="https://img.shields.io/packagist/v/shopper/framework" alt="Latest stable version"></a>
  <a href="https://packagist.org/packages/shopper/framework"><img src="https://img.shields.io/packagist/dt/shopper/framework" alt="Total downloads"></a>
  <a href="LICENSE.md"><img src="https://img.shields.io/packagist/l/shopper/framework" alt="License"></a>
</p>

Shopper adds an admin panel, a Store API and a typed SDK to the Laravel app you already have. Build the storefront with Livewire, React, Vue, Next.js or any other stack.

## Getting Started

You need PHP 8.3 or later, and Laravel 12.77+ or 13.46+. Install the package:

```bash
composer require shopper/framework
```

Prepare your `User` model as shown in the [installation guide](https://docs.shopperphp.com/3.x/installation), then run the installer and create your first admin user:

```bash
php artisan shopper:install
php artisan shopper:user
```

To start from a working storefront, pick a [starter kit](https://docs.shopperphp.com/3.x/starter-kits). To move a 2.x store to 3.0, follow the [upgrade guide](https://docs.shopperphp.com/3.x/upgrade).

## Packages

This repository holds the source of every package below.

| Path | Contents |
| --- | --- |
| [`admin`](./packages/admin) | `shopper/framework`, the admin panel, built on [Filament](https://filamentphp.com) and Livewire |
| [`core`](./packages/core) | Models and business logic: catalog, customers, orders, inventory |
| [`cart`](./packages/cart) | Cart and totals |
| [`payment`](./packages/payment), [`stripe`](./packages/stripe) | Payment drivers |
| [`shipping`](./packages/shipping), [`ups`](./packages/ups), [`fedex`](./packages/fedex), [`usps`](./packages/usps) | Carrier drivers |
| [`api`](./packages/api), [`http`](./packages/http) | Store API, in JSON:API format |
| [`sdk`](./packages/sdk), [`types`](./packages/types) | TypeScript SDK and types, published on npm |
| [`sidebar`](./packages/sidebar) | Sidebar builder used by the admin panel |
| [`upgrade`](./packages/upgrade) | Command that moves a 2.x store to 3.0 |

## Community

Ask questions and share ideas in [GitHub Discussions](https://github.com/shopperlabs/shopper/discussions) or on [Discord](https://shopperphp.com/discord), and report bugs in [GitHub Issues](https://github.com/shopperlabs/shopper/issues). To send a pull request, read the [contribution guide](CONTRIBUTING.md) first.

Follow [@laravelshopper](https://x.com/laravelshopper) on X for announcements.

Report a security vulnerability by following the [security policy](https://github.com/shopperlabs/shopper/security/policy), never in a public issue.

## Credits

Shopper is built by [Arthur Monney](https://github.com/mckenziearts), [Jean-Vincent Quilichini](https://github.com/sense) and [all contributors](https://github.com/shopperlabs/shopper/graphs/contributors). The logo is by [Caneco](https://twitter.com/caneco).

## License

Shopper is open-source software licensed under the [MIT license](LICENSE.md).
