# Changelog

All notable changes to the **BizBot** plugin are documented in this file.

---

## [2.3.2] - 2026-01-13
### Fixed
- **Abandoned Cart Templates**: Fixed logic to correctly use specific templates for attempts 1, 2, and 3.
- **Reminder Timing**: Changed cron schedule to 1 minute for accurate timing.
- **Billing Address Placeholder**: `[billing_address]` now shows only address components (Street, City, Zip), excluding Name/Country.
- **Bulk Sender**: Implemented missing "Auto-Pause" logic in JavaScript.

## [2.3.1] - 2026-01-05
### Updated
- **Support Video**: Updated the tutorial video link in the Support section to the latest version.

---

## [2.3.0] - 2025-12-22
### Added
- **`BizBot_Common_Utils` Trait**: Centralized utility functions for phone sanitization and placeholder resolution, improving code reuse across all modules.
- **`BizBot_Messenger` Service**: Unified messaging engine to handle WhatsApp and SMS delivery through a single service with built-in fallback and logging logic.
- **HPOS Compatibility**: Full support for WooCommerce High-Performance Order Storage (HPOS) in the Bulk Sender and Order Integration modules.
- **Context-Aware Logging**: Enhanced logging with specific categories (e.g., "Abandoned Cart", "Courier Update") for easier troubleshooting.
- **Secure GUID Integration**: Automated GUID retrieval directly from obfuscated security files via `BizBot_Security`.

### Changed
- **Architectural Harmonization**: Complete refactor of WooCommerce Integration, Bulk Sender, Abandoned Cart, and Courier Handler to use the unified messaging architecture.
- **Code Optimization**: Removed hundreds of lines of redundant code by centralizing logic into shared traits and services.
- **Improved Success Rate**: Enhanced phone number and template validation before triggering delivery.

### Fixed
- Constructor argument mismatches across multiple classes during dependency injection.
- HPOS-related query issues in the Bulk Sender filtering logic.

---

## [2.2.0] - 2025-12-21
### Added
- **Status-Specific Courier Templates**: Users can now define unique message templates for various delivery stages (Delivered, Out for Delivery, Cancelled, Hold).
- **Rider Info Integration**: Support for `[rider_name]` and `[rider_phone]` shortcodes in courier notifications.
- **Courier Messaging Channels**: Independent channel selection (WhatsApp, SMS, Both, or Fallback) specifically for courier updates.
- **Bangla Defaults**: Localized Bengali templates for all new courier status messages.

### Changed
- Optimized Courier Handler to intelligently select templates based on both status and tracking notes.

---

## [2.1.0] - 2025-12-16
### Added
- **Steadfast Courier Integration**: Automatic polling and webhook support for live delivery status updates from Steadfast.
- **Real-time Tracking**: Background processing of courier updates via WP-Cron.

### Fixed
- Reliability issues with high-frequency webhook notifications.

---

## [2.0.0] - 2025-12-10
### Added
- **Abandoned Cart Recovery**: Automatic capture of checkout data and 3-step recovery sequence via WhatsApp/SMS.
- **Major Modularization**: Split the plugin into dedicated classes for Admin UI, API Handlers, and Business Logic for better scalability.
- **New Logging System**: Detailed success/error logs with a dedicated viewer in the admin panel.

---

## [1.5.0] - 2025-12-01
### Added
- **Multi-Channel SMS**: Integration with BulkSMSBD and GreenWeb SMS gateways.
- **Bulk Messaging**: Campaign management tool to send messages to all customers or specific product buyers.
- **Custom Filters**: Added "Manual Input" for phone numbers in the Bulk Sender.
- **Recipient Optimization**: Support forcomma-separated multiple recipients for admin alerts.

---

## [1.2.0] - 2025-11-20
### Added
- **Status Mapping**: Ability to map custom WooCommerce order statuses to messaging events.
- **Shortcode Preview**: Instant preview of message templates in the admin settings.

### Changed
- Switched from native cURL to `wp_remote_post()` for better WordPress compatibility.

---

## [1.0.0] - 2024-11-15
### Added
- **Initial Release**: Basic WooCommerce WhatsApp notifications.
- **Core Connection**: Initial API bridge to the BizBot WhatsApp gateway.
- **Admin Settings**: Simple configuration for API keys and basic message templates.
