# Changelog

## Version 1.6.1

- Preorder and restock ("Ponowna dostawa") products are now sold on backorder in the shop: through filters, their stock quantity is 0, backorders are allowed (`yes`, a product set to `notify` keeps it) and their stock status is `onbackorder`, so they can be added to the cart even when out of stock. A variation follows its parent product
- A restock product stays "Ponowna dostawa" whatever its stock, also with positive stock, until its checkbox is cleared
- Removed the automatic end of a restock once the product is back in stock: the `nt_restock_auto_end` setting, the warning on the product edit screen, the "ended restocks" notice and filter on the product list (`?nt_restock_ended=1`) and the `Product::is_restock_ended()` helper
- The filters apply on the shop side only (not in the admin, except AJAX) and never while a product is saved, so the real stock values are what is stored
- Added filter `nt_preorder_sold_on_backorder` and `Product::is_sold_on_backorder()` helper

## Version 1.6.0

- Added "Ponowna dostawa" (restock) option for products that were sold before and are back on order: a second checkbox in the product options, mutually exclusive with "Przedsprzedaż" (when both are checked, preorder wins)
- Added restock text in the product title (setting `nt_restock_text`, default `[PONOWNA DOSTAWA]`, same position as the preorder text)
- Added expected delivery date (`_nt_restock_date`, hidden once it passes) and a note (`_nt_restock_note`) shown on the product page
- Added setting `nt_restock_auto_end` (default on): the restock marking ends by itself once the product is back in stock
- Added admin warning on the product edit screen and a notice with a filter on the product list (`?nt_restock_ended=1`) for restocks that already ended
- Added "Ponowna dostawa" column in the product import/export
- Added `Product::is_restock_active()` and `Product::is_restock_ended()` helpers for the theme

## Version 1.5.1

- Fixed the release date on the product page being altered by machine translation (e.g. GTranslate showed a wrong date in DE/FR); the date is now wrapped in `<time class="notranslate" translate="no">`
- Added `nt-preorder-date` class to the release date paragraph

## Version 1.5.0

- Added admin warning on the product edit screen when preorder is checked but the release date has already passed
- Added admin notice on the product list with the number of expired preorders and a filter showing them (`?nt_preorder_expired=1`)
- Added `Product::is_preorder_active()` and `Product::is_preorder_expired()` helpers (single source of truth for the theme)
- Added explanation of the release date behaviour to the preorder checkbox and release date field
- Fixed release date comparison using the server's UTC date instead of the site timezone
- Fixed malformed release dates being compared as text (which could hide the preorder text); invalid dates are no longer saved and the value is sanitized

## Version 1.4.0

- Added preorder date
- Added validation for preorder date (for displaying preorder text)

## Version 1.3.0

- Added support for post search
- Added setting for possible preorder text in search results

## Version 1.2.2

- Fixed bug with the preorder text not showing in cart and checkout page

## Version 1.2.1

- Added default value for the preorder text and position

## Version 1.2

- Added handling preorder option in the import/export

## Version 1.1

- Added option for the preorder text
- Added option for the preorder text position

## Version 1.0

- Added option for the product
- Added display of preorder text after the product title