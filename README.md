# Woo Course Cart Pro

Custom WooCommerce cart replacement for course-based products.

Woo Course Cart Pro keeps WooCommerce's native cart and checkout logic active behind the scenes, but replaces the default `/cart` table with a cleaner course-focused layout.

## Current Version

`1.0.7`

Latest packaged zip in this repo:

- `woo-course-cart-pro-1.0.7.zip`

## What It Does

- Replaces the default WooCommerce cart table UI on the cart page
- Shows a custom course table with optional product image support
- Pulls course data from product meta / ACF-compatible fields
- Calculates state filing fees per course and adds them into WooCommerce totals
- Applies bundle pricing logic based on total cart hours
- Prevents duplicate course adds when enabled
- Restricts cart items to the same state when enabled
- Adds a styled WooCommerce settings page for plugin controls

## Requirements

- WordPress
- WooCommerce
- PHP 7.4+

Optional:

- ACF, if you want to manage the fields through Advanced Custom Fields

The plugin does not require ACF to be active at runtime. It falls back to `get_post_meta()`.

## Installation

### Option 1: Upload the Zip in WordPress

1. In WordPress admin, go to `Plugins > Add New > Upload Plugin`
2. Upload `woo-course-cart-pro-1.0.7.zip`
3. Click `Install Now`
4. Activate `Woo Course Cart Pro`

### Option 2: Install from Source

1. Copy the `woo-course-cart-pro/` folder into `wp-content/plugins/`
2. Go to `Plugins` in WordPress admin
3. Activate `Woo Course Cart Pro`

## Where to Find Settings

After activation, go to:

- `WooCommerce > Woo Course Cart Pro`

The plugin also adds a `Settings` link on the Plugins page.

## Product Setup Instructions

Each WooCommerce course product can use these custom fields:

- `course_hours`
- `course_type`
- `state_fee`

### Field Meanings

- `course_hours`: integer course hours
- `course_type`: free text course type label
- `state_fee`: fee per hour

### Fallback Logic

- If `state_fee` is empty, missing, or invalid, the plugin uses the `State Fee Default` setting
- Default fallback state fee is `1.5`

### Product State for Strict State Validation

If `Enable Strict State` is turned on, the plugin checks the product state using WooCommerce attributes in this order:

- `pa_state`
- `state`

If the cart already contains a course from one state, another course from a different state cannot be added.

## Cart Calculations

### State Filing Fee

Per item:

`course_hours x state_fee`

Line subtotal shown in the custom cart:

`product price + calculated state filing fee`

### Bundle Pricing Rules

If bundle pricing is enabled:

- `6-17` hours target bundled subtotal: `$29.95`
- `18-24` hours target bundled subtotal: `$44.95`
- `25-50` hours target bundled subtotal: `$54.95`

The plugin calculates:

`bundle discount = course price subtotal - target bundled subtotal`

Only qualifying carts with a course subtotal above the target receive a bundle discount.

WooCommerce receives the bundle discount as a negative fee so checkout totals stay aligned with the custom cart.

## Cart UI

The custom cart shows:

### Courses Table

- Optional product image
- Course name
- Type
- Hours
- Price
- State fee
- Sub total
- Remove action

### Totals Table

- Optional `Price Sub Total`
- `Total Hours`
- Optional bundle target row like `Sub Total (6-17) hrs`
- `State Filing Fees`
- Optional `Bundle Discount`
- `Grand Total`

## Settings Overview

### Labels / Links

- `Courses Section Title`
- `Add Courses Button URL`
- `Show Product Image`

### Cart Rules

- `Enable Product Add Once`
- `Enable Strict State`
- `Enable Bundle Discount`

### Fee Defaults

- `State Fee Default`

### Total Table Rows

- `Show Price Sub Total`
- `Show Bundle Target Sub Total`
- `Show Bundle Discount`

### Styling

- `Custom CSS`

Custom CSS is scoped to the custom cart wrapper so it only affects the plugin cart UI.

## Frontend Behavior

- Product names are clickable
- Product images can be shown or hidden in settings
- `Add Courses` button can use a custom URL from settings
- `Empty Cart` asks for confirmation before clearing the cart
- Cart remove action uses a trash icon

## Order / Checkout Integration

- `State Filing Fees` are added into WooCommerce totals using cart fees
- Bundle discount is applied as a negative WooCommerce fee
- `State Filing Fees` are saved into order meta after checkout
- `State Filing Fees` are shown in WooCommerce admin order details

## Default Settings

- State Fee Default: `1.5`
- Enable Product Add Once: `enabled`
- Enable Bundle Discount: `enabled`
- Enable Strict State: `disabled`
- Show Product Image: `enabled`
- Show Price Sub Total: `enabled`
- Show Bundle Target Sub Total: `enabled`
- Show Bundle Discount: `enabled`

## Recommended Setup Flow

1. Install and activate WooCommerce
2. Install and activate Woo Course Cart Pro
3. Create or update WooCommerce products
4. Add the product meta fields:
   - `course_hours`
   - `course_type`
   - `state_fee`
5. Add a state attribute if you plan to use strict state validation
6. Open `WooCommerce > Woo Course Cart Pro`
7. Set your preferred defaults and row visibility options
8. Test the cart, totals, and checkout with sample products

## Development Notes

Plugin structure:

```text
woo-course-cart-pro/
├── assets/
│   ├── css/
│   │   ├── admin.css
│   │   └── frontend.css
│   └── js/
│       └── frontend.js
├── includes/
│   ├── class-wccp-cart.php
│   ├── class-wccp-fees.php
│   └── class-wccp-settings.php
└── woo-course-cart-pro.php
```

## Quick Testing Checklist

- Add one course and confirm state filing fee is added
- Add multiple courses and confirm total hours are correct
- Verify bundle discount appears only in qualifying hour ranges
- Verify totals match WooCommerce checkout totals
- Test duplicate add prevention
- Test strict state validation
- Test product image hide/show
- Test custom `Add Courses` URL
- Test `Empty Cart` confirmation

## License

Proprietary / private project unless you decide otherwise.
