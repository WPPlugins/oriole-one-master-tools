=== OrioleOne Master Tools ===
Contributors: rashidsharafat
Tags: utilities, dns, subnet, morse, hash
Requires at least: 6.0
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 2.3.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

WordPress utility suite for Morse, subnet, DNS, text cleaning, hash, text compare, password generation, public IP, and IP lookup tools.

== Description ==

OrioleOne Master Tools provides a clean collection of lightweight utilities through simple shortcodes and a centralized admin settings page.

The plugin is designed for sites that need reliable technical helpers without installing multiple separate plugins.

= Features =

* Morse code converter for text-to-Morse and Morse-to-text workflows
* IPv4 subnet calculator with optional bit-level explanation
* Subnet Split Calculator for dividing CIDR ranges into equal subnets
* Text cleaner for removing HTML, CSS fragments, and noisy characters
* Hash generator for common text-based hashes such as MD5, SHA1, SHA256, and SHA512
* Safe public DNS lookup tool for A, AAAA, MX, TXT, CNAME, NS, SOA, and CAA records with TTL details
* Text compare checker with side-by-side compare, case/whitespace options, and copy-ready output
* Secure password generator with configurable length, character sets, and batch generation
* What is My Public IP tool with IPv4/IPv6 visibility and ISP/location details
* IP lookup tool for country, region, city, ISP, ASN, timezone, and coordinates
* Combined tabbed tools view through a single shortcode
* Admin settings for default behavior, conditional asset loading, AJAX control, and optional dark mode

= Available Shortcodes =

* [oomt_morse]
* [oomt_subnet]
* [oomt_subnet_divider]
* [oomt_clean]
* [oomt_hash]
* [oomt_dns]
* [oomt_text_compare]
* [oomt_password_generator]
* [oomt_public_ip]
* [oomt_ip_lookup]
* [oomt_tools]

== Installation ==

= First-time installation =

1. In your WordPress admin, go to Plugins and select Add New.
2. Click Upload Plugin and choose the plugin ZIP file.
3. Click Install Now, then Activate.
4. After activation, open the OrioleOne Master Tools admin page from your dashboard menu.
5. Review the default settings for each tool and save any changes you want.
6. Add one of the included shortcodes to a page, post, or widget-ready area.
7. Visit the front end to confirm the selected tool is displaying correctly.

= Basic setup after activation =

1. Open the plugin settings screen.
2. Enable or disable the modules you want to use.
3. Choose defaults such as the hash type, DNS record type, and Morse conversion mode.
4. Keep conditional assets enabled for the best performance on most sites.
5. Save your settings and test each shortcode you plan to publish.

= Common setup pitfalls =

* If a tool does not appear, make sure its module is enabled in the plugin settings.
* If live results do not update, confirm that AJAX has not been disabled in the global settings.
* If your theme styling affects the tool layout, place the shortcode on a full-width content area first to test compatibility.
* If DNS results are empty, check whether your hosting environment supports standard DNS lookups.

= Default settings =

By default, all modules are enabled, AJAX support is turned on, and plugin assets are loaded only when a shortcode is used. The default hash algorithm is SHA256 and the default DNS record type is A.

== External services ==

The **What Is My Public IP** (`[oomt_public_ip]`) and **IP Lookup** (`[oomt_ip_lookup]`) modules connect to external IP geolocation APIs only when a visitor submits one of those two tools. No external requests are made on page load or by any other tool.

* **ipwho.is (primary provider):** When a visitor triggers Public IP or IP Lookup, the plugin sends the validated globally routable IP address via HTTPS to `https://ipwho.is/` to retrieve approximate country, region, city, ISP, ASN, timezone, and coordinate metadata.
  * Terms of Service: https://ipwhois.io/terms
  * Privacy Policy: https://ipwhois.io/privacy
* **ipapi.co (fallback provider):** Used only if `ipwho.is` is unavailable or returns an invalid response, receiving the same validated globally routable IP address via HTTPS at `https://ipapi.co/`.
  * Terms of Service: https://ipapi.co/terms/
  * Privacy Policy: https://ipapi.co/privacy/

Private, reserved, loopback, link-local, multicast, documentation, and other non-global addresses are rejected locally before any external request is attempted. Lookup responses are returned only for the active request and are not stored by the plugin.

== Frequently Asked Questions ==

= What does this plugin do? =

It provides several utility tools inside WordPress, including Morse conversion, subnet calculation, subnet division, text cleaning, hashing, DNS lookups, text comparison, secure password generation, public IP detection, and IP lookup.

= Do I need technical knowledge to use it? =

No. Most users only need to activate the plugin, choose a shortcode, and place it on a page or post.

= Which shortcodes are available? =

You can use [oomt_morse], [oomt_subnet], [oomt_subnet_divider], [oomt_clean], [oomt_hash], [oomt_dns], [oomt_text_compare], [oomt_password_generator], [oomt_public_ip], [oomt_ip_lookup], or [oomt_tools].

= Why is a tool not showing on my site? =

Check that the related module is enabled in the plugin settings. Also make sure the shortcode is pasted correctly into the page content.

= Why are live results not working? =

Live results depend on AJAX being enabled. If the feature has been turned off in the global settings, the tools may not update until you re-enable it.

= Why is the DNS tool returning no records? =

Some domains may not have the selected record type, and some hosting environments restrict DNS lookup functions. Try another record type or another domain first.

= Does the plugin store my submitted text or lookup results? =

OrioleOne Master Tools does not persist submitted text, passwords, hash input or output, DNS input or results, generated passwords, visitor IP lookup results, or provider responses. Short-lived rate-limit counters may be stored to protect the public tools. Each counter uses a keyed, one-way identifier derived from the request address and a WordPress site salt; the stored identifier does not contain the raw address.

= Do the IP tools contact another service? =

Only when a visitor uses Public IP or IP Lookup, the plugin may send the detected or entered globally routable public IP address to the currently fixed providers `ipwho.is` and, as fallback, `ipapi.co`. Full lookup results are returned for that request and are not persisted by the plugin. Private, reserved, loopback, link-local, multicast, documentation, and other non-global addresses are rejected before a provider request.

By default, Public IP uses only the direct connection address and ignores forwarding headers. Reverse-proxy operators may use the `oomt_trusted_proxy_addresses` filter to return an array of exact proxy addresses or CIDR ranges. For a trusted peer, the plugin walks `X-Forwarded-For` from right to left, skips configured trusted hops, and accepts the first untrusted hop only when it is a valid globally routable address. Malformed or private untrusted hops cause detection to fail rather than trusting an address farther left. Rate limiting uses the same trusted-proxy resolution when configured.

= Are MD5 and SHA1 suitable for passwords? =

No. MD5 and SHA1 remain available as intentional text-hash and compatibility options, but they are unsuitable for password storage and modern cryptographic-security uses. Use WordPress password APIs for passwords and a modern algorithm appropriate to the security task.

== Screenshots ==

1. Admin dashboard with module settings and global options.
2. Morse converter interface with Swap & Flip and multiline conversion.
3. Subnet calculator showing summary and detailed output.
4. DNS lookup tool displaying public record results.
5. Combined tools view using the all-in-one shortcode.

== Changelog ==

= 2.3.0 =
* Security: Added a cumulative per-request word-diff budget (`MAX_TOTAL_WORD_LCS_CELLS`) and invalid UTF-8 / null-byte sanitization in Text Compare to prevent CPU amplification on large inputs, and hardened external IP provider redirect checks to reject explicit ports, credentials, and protocol-relative redirect paths.
* Performance: Extracted a lightweight `OOMT_Options` store so front-end pages and AJAX requests never autoload the 31 KB admin settings class, added `add_option_oomt_settings` cache invalidation, and made rate limiting object-cache-aware (`wp_using_ext_object_cache()`) to eliminate redundant `wp_options` reads on Redis/Memcached hosts.
* Compatibility & CSS Isolation: Scoped `[data-tooltip]` rules strictly inside `.oomt-tool-card` and `.oomt-tabs-wrapper` to prevent styling leaks into themes and other plugins, fixed `.oomt-grid.two-col` input-to-checkbox vertical spacing across themes that reset input margins, removed dead legacy CSS rules, and consolidated duplicated remote IP lookup/normalization logic with empty-string fallback handling.
* Accessibility & UI/UX: Added contextual `aria-label` attributes to repeated Copy and Dashboard Configure controls (WCAG 2.4.4 / 4.1.2), scoped `[oomt_tools]` theme-toggle DOM queries, rendered the initial `Light mode` button label server-side when dark mode is active, fixed copy-button double-click timer races and mobile fallback scroll jumps, cleared stale outputs on failed AJAX requests, added `Clear / Reset` to Text Cleaner, added `maxlength="256"` on Hash verification input, fixed dark-mode diff dividers and IP Lookup spacing, and synced Dashboard `[oomt_tools]` status and documentation copy.

= 2.2.0 =
* Hardened rate limiting to honor `oomt_trusted_proxy_addresses` with fixed-window counters, expanded IPv6 non-public and internal DNS suffix blocks (`.internal`, `.arpa`, `.lan`, `.home`, `.corp`), and added `Cache-Control: no-store` headers on Password Generator and Public IP responses.
* Upgraded all 10 utility modules: Morse Swap & Flip + punctuation/newline/variant parsing; Hash expected-checksum verifier, Uppercase toggle, and All-algorithms mode; Password length slider, quick presets, entropy bits, and per-row Copy; DNS `NS`/`SOA`/`CAA` support with TTLs and URL paste cleanup; IP Subnet CIDR paste auto-split and IPv4 scope classification; Subnet Divider prefix-bit hints and Copy/Download CSV export; Public IP ASN/Timezone fields and IP Lookup per-field Copy + OpenStreetMap link with inline privacy notes.
* Upgraded Text Compare with bounded LCS line alignment, inline word-level change highlighting, non-copyable line numbers, Show Differences Only filter, Swap button, and clean per-column Copy actions.
* Fixed Text Cleaner stripping HTML/CSS when options were unchecked, added a 3-mode Line Breaks selector (`Keep paragraph breaks`, `Keep all line breaks`, `Remove all line breaks`) with admin default setting and HTML paragraph preservation, hardened cleaner regular expressions against backtracking and PHP 8.1+ null deprecations, and corrected misleading Hash Generator UI wording.
* Added WordPress Privacy Policy Guide integration (`wp_add_privacy_policy_content`) and explicit External Services documentation in `readme.txt`.
* Improved performance with a static class-map autoloader, on-demand module and AJAX loading, deferred front-end script localization, and autoloaded upgrader version tracking.
* Fixed dark mode contrast in Subnet Divider results and status messages, fixed Password Generator length typing and entropy strength syncing, improved mobile table labels, exposed form labels, added `prefers-reduced-motion` support, and hardened front-end AJAX error and clipboard handling.
* Replaced wrapping horizontal admin tabs with a grouped vertical sidebar navigation displaying live module status indicators, improved admin accessibility (`label_for` associations, toggle focus positioning, `aria-current="page"`), added a Plugins list Settings link and Dashboard shortcode copy actions, retired no-op UI settings while preserving stored option compatibility, and verified compatibility with WordPress 7.2.

= 2.1.1 =
* Normalized brand naming strictly to single-word "OrioleOne" across entrypoint, documentation, and UI components.
* Modernized JavaScript assets to strict ES6+ block scoping and WordPress script standards.
* Refactored CSS selectors to resolve descending specificity violations and optimize theme compatibility.
* Verified compatibility with WordPress 7.1 and updated project toolchain isolation.

= 2.1.0 =
* Fixed conditional front-end script loading and restored functional forms in the combined tools shortcode.
* Fixed PHP 7.4 Unicode Morse handling and added strict hash and DNS selector validation.
* Preserved literal Text Compare input, corrected its admin routing, and bounded submitted text sizes.
* Bounded and validated remote-provider responses and improved public IP trusted-proxy handling.
* Stopped persisting full IP/provider lookup results and rejected non-public lookup addresses before provider requests.
* Added unique per-instance IDs, complete keyboard tab interaction, improved form semantics, and 32-bit-safe IPv4 subnet calculations.
* Updated privacy disclosures and clarified that MD5 and SHA1 are unsuitable for password storage or modern cryptographic security uses.

= 2.0.0 =
* Added the Text Compare module.
* Added the Password Generator module.
* Added the What Is My Public IP Address module.
* Added the IP Lookup module.
* Updated release metadata and version to 2.0.0.

= 1.0.2 =
* Updated tool introduction text for clearer, more user-friendly guidance.
* Improved Subnet Split Calculator result wording and table labels for better readability.
* Refined readme language and release metadata for consistency.

= 1.0.1 =
* Refined module UI copy and headers for cleaner, more consistent tool cards.
* Improved subnet workflows by reducing unintended live interactions and clarifying action-driven behavior.
* Updated Morse converter experience with simplified mode selection and live preview removal.

= 1.0.0 =
* Initial stable release.

== Upgrade Notice ==

= 2.3.0 =
Recommended update: adds Text Compare DoS protection, eliminates admin settings autoloading on front-end pages, improves Redis/Memcached rate limiting, isolates tooltip CSS from themes, and adds WCAG accessibility labels across tools and the admin dashboard.
