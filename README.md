# Custom AffiliateWP Extension for WooCommerce

This professional module is a deep-level extension of the [AffiliateWP](https://affiliatewp.com/) core. It transforms the standard commission model into a flexible "Distributed Pricing" system, ideal for businesses that want to empower their affiliates (CTVs) with competitive pricing control.

## 💡 The "Win-Win" Pricing Philosophy

Unlike traditional affiliate systems with fixed percentages, this module allows for a dynamic margin-based approach:

1.  **Admin Controls the Cost (COGS):** The Store Admin assigns a "Cost Price" (Base Price) to an affiliate for specific products or entire categories.
2.  **Affiliate Controls the Markup:**
    *   **Max Profit Scenario:** If the affiliate does **not** set a custom price, the product is sold at the default store price. The affiliate earns the *entire* difference between the retail price and their assigned cost price.
    *   **Competitive Advantage Scenario:** The affiliate can choose to **lower the selling price** (markup). While this reduces their immediate profit per unit, it provides the end-customer with a "Referral Discount," making the affiliate much more competitive in the market.
3.  **Outcome:** This creates a perfect win-win. The affiliate decides their own strategy (High Margin vs. High Volume), and the customer receives personalized value through the affiliate's link.

## 🪙 Loyalty & Wallet Integration (myCred)

This module integrates deeply with [myCred](https://mycred.me/) to handle affiliate earnings as a versatile digital currency:

-   **Commission to Points:** Earned referrals are automatically converted into loyalty points within the affiliate's wallet.
-   **Dual-Purpose Balance:** Affiliates can use their accumulated points for:
    1.  **Store Credit:** Purchasing other products directly on the site using their points (boosting internal circulation).
    2.  **Cash Withdrawals:** Requesting a payout where points are converted back to currency (handled through a custom `withdraw` request system).
-   **Secure Validation:** Built-in balance checks ensure affiliates cannot request withdrawals exceeding their actual current point balance.

## 🚀 Key Features

- **Core Extension:** Built specifically to extend AffiliateWP's referral and tracking engine.
- **Hierarchical Pricing Engine:**
  1.  **Individual Cost:** Specific price overrides for high-performing affiliates.
  2.  **Group Pricing:** Automated cost tiers based on user groups (Taxonomy).
  3.  **Category Commissions:** Percent-based base costs for entire categories.
- **Interactive Affiliate Dashboard:** Integrated into WooCommerce `My Account`. Affiliates can manage markups and see real-time profit calculations.
- **Automated Payout Workflow:** Synchronizes order status with commission maturity (Pending -> Unpaid/Locked -> Paid).
- **REST API Integration:** Secure endpoints for mobile apps or external CRM systems to track affiliate performance.

## 🛠 Installation & Integration

1.  **Prerequisites:** Requires **AffiliateWP**, **WooCommerce**, and **myCred** to be installed and active.
2.  **Deployment:** Place the `affiliate/` directory into your theme or custom plugin.
3.  **Registration:** Add the endpoint logic to your `functions.php`:
   ```php
   add_action('init', function () {
       add_rewrite_endpoint('affiliate', EP_ROOT | EP_PAGES);
   });

   add_action('woocommerce_account_affiliate_endpoint', function () {
       include_once get_template_directory() . '/affiliate/template.php';
   });
   ```
4.  **Shortcode:** Use `[affiliate_editable_list]` to render the admin management interface.

## 📂 Architecture

- `functions.php`: The engine that calculates margins, handles myCred point deductions, and overrides WooCommerce prices.
- `ajax.php`: Handles real-time pricing updates and permission management.
- `api.php`: REST API for external data synchronization.
- `template.php`: Frontend UI for the affiliate's control panel and wallet overview.

---
*Empowering affiliates with the tools to build their own competitive marketplace.*
