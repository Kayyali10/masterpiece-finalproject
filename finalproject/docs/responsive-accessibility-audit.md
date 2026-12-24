# WildGuard — Phase 08.12 responsive and accessibility audit

Status: **Phase 08.12: Completed**, within the verification limits stated below. Scope is refinement of the approved user interface; no new redesign phase was started.

## Scope and method

The baseline was the clean local repository at `9359603` and the existing design system. Chrome used the real Laravel application, production Vite assets and synthetic records in a disposable SQLite testing database. The normal `.env`, real database, existing Vite development server and `public/hot` were preserved. No dependencies were installed.

Twenty-five page states were checked in Arabic/RTL and English/LTR: Home; user login, registration and the existing Admin login shell; encyclopedia and article; identification; reports landing, sighting form, bite form, report history and both report details; store landing and catalog; product; cart; checkout; orders and order details; profile overview, personal information, preferences and password; notifications. Shared navigation, footer, cart drawer and Raed were included. Admin Dashboard, Donations and Contact & Support redesigns remain deferred.

The main matrix contains 600 ordinary layouts: 25 states × 2 languages × 2 themes × widths 320, 390, 768, 1024, 1440 and 1920px. Another 100 cases scale the root text to 200% at 320 and 1024px, in dark mode and both languages. This is text-scaling/reflow verification, not a claim that the native browser zoom control was tested. Most layouts use a 900px viewport height; short-screen Home and mobile dialog checks also use 667–844px heights.

The checks combine rendered DOM measurements, Chrome's accessibility tree, accessible control names, image alternative attributes, heading order, target measurements and solid-background contrast sampling with browser keyboard workflows and screenshot review. Applicable criteria were taken from the [W3C WCAG 2.2 quick reference](https://www.w3.org/WAI/WCAG22/quickref/), particularly keyboard operation, bypass blocks, reflow, text resizing, contrast, focus visibility/obscuration and target size. No axe package was available locally; no package was installed for this audit. Automated checks do not establish full WCAG conformance.

## Findings and fixes

| Issue | Affected page and observed conditions | Minimal fix | Verification |
|---|---|---|---|
| Repeated header navigation could not be bypassed | Shared user and authentication layouts; all widths, themes and languages | Localized first-focus skip link, focusable main landmark and sticky-header anchor clearance | Tab/Enter reaches main; existing menus remain usable |
| Oversized short-screen hero | Home, Arabic/light, 320×667 | Reduce mobile top padding from 156 to 72px; retain bottom clearance and move video control to the top | Hero height 730.89 → 646.89px; primary action group bottom 639.89 → 555.89px; approved desktop layout retained |
| English page still contained Arabic interface copy | Home, article and Raed; all widths/themes in English | Use Laravel JSON translations and existing locale selection; localize frontend status/error labels | English interface/LTR verified; user-authored names, stored articles and AI replies retain their original content with automatic text direction |
| Shared cart drawer used Arabic on English pages outside the store | English Home/profile/notifications, both themes, mobile and desktop | Determine shared cart locale from the document rather than a store-page guard | Existing cart drawer opens, receives focus and closes with Escape; labels and JOD formatting follow locale |
| Raed panel stayed RTL in English; label lacked dark-mode contrast | Shared Raed, all pages, both themes/languages, 390 and 1440px comparisons | Inherit panel direction, orient send icon, use semantic `on-primary` text and explicit textarea focus ring; preserve original launcher composition | Keyboard opening/closing, English panel and shared size checks; character and launcher sizing rules unchanged |
| Text overflow at 200% | Home, login/registration, article information/safety/return link, cart progress/summary and checkout summary; 320px, and checkout at 1024px; both languages/dark | Allow real wrapping, shrinkable grid/flex children and wrapping summary rows; no global overflow clipping | Retested at 200% with zero document overflow after corrections |
| Several standalone text targets were shorter than 24px | Article/store breadcrumbs, species details, product-name links, store help link; especially English, mobile and desktop | Scoped 24px minimum block size; sentence-embedded authentication links remain inline | Final target measurements; inline-text exception reviewed separately |
| Advice headings skipped a level | Personal-information/password panels, both languages/themes and all widths | Advice headings become `h2`, retaining their existing styles | Heading outline retested; no visual redesign |
| Focus could sit under a sticky header or Raed | Shared forms/actions, including checkout; both languages/themes | One shared animation-frame-coalesced focus handler measures actual header and launcher bounds; excludes native modal layers and the main skip destination | Focused purchase action clears Raed; native dialog focus remains inside the top layer |
| Map location selection required a pointer | Sighting and bite location steps, 390px and full width/theme/language step matrix | Named map region and instructions; arrows pan and Enter selects map center through the existing coordinate callback; localize zoom titles | Before Enter left latitude empty; after Enter fills latitude/longitude and advances validation. Read-only maps retain read-only behavior |
| Decorative observer could hide essential store content indefinitely | Store/product reveal targets if IntersectionObserver exists but never calls back; 390px/light | Waiting targets remain visible; existing reveal keyframes still run when observation works | Controlled non-firing observer test; no artificial timeout or dependency added |
| Home video continued doing work offscreen | Home, normal/reduced motion, mobile and desktop | Pause on hidden/offscreen/reduced-motion/save-data conditions; retain explicit user pause on return | Targeted lifecycle and reduced-motion checks; poster/error fallback preserved |
| Home FAQ contradicted available checkout methods | Home FAQ, both languages | Point to the methods actually available at checkout | Copy-only correction; checkout availability and Stripe policy unchanged |

## Verification results

- `npm run build`: passed. Existing warnings remain for four authentication image references resolved at runtime and an existing large JavaScript chunk. The referenced images exist and browser checks did not return missing asset responses. No chunk/dependency redesign was attempted.
- Complete existing suite, with testing environment and isolated SQLite: **66 tests passed, 1023 assertions**. Includes authentication/authorization, report workflows, notifications, profiles, cart/inventory, Stripe reconciliation/refunds and donation currencies. No real payment requests were sent.
- Main Chrome matrix: **700 layout/text-scaling cases**, no horizontal document overflow, uncaught JavaScript exceptions, missing alternative attributes or unnamed controls in checked states. Solid-background text samples had no failures against their applicable AA thresholds. Complex photographic/gradient backgrounds require visual review and are not numerically certified by that sampler.
- Additional interaction matrix: **240 layouts** covering all four steps of both report forms in both languages/themes at all six widths (192), loaded product images (24), and simulated identification results (24). Form validation, map keyboard entry and an actual isolated sighting submission passed.
- Actual synthetic account login, keyboard skip link, product image dialog focus/Escape/restoration, add-to-cart, cart drawer, address dialog sizing/internal scrolling, payment-method selection, actual isolated cash order, profile Reset and keyboard tabs, notification selection/actions/Escape, and mocked Raed send/open/close passed in both languages. Card payment was selected only for presentation; no Stripe session or financial transaction was created.
- Identification invalid-file and 503 recovery were exercised before a simulated uncertain response. Gemini was not called. Synthetic image references were supplied with an existing local project image by browser interception; no real user attachment or scientific image was changed.
- **144 intermediate-width cases** passed at 360, 600, 799, 800, 900, 901, 1100 and 1250px on Home, login, encyclopedia/article, product, checkout, sighting, profile and notifications in both languages. Report-detail keyboard tabs, public image dialog focus restoration and private-image reveal/hide also passed in both languages using controlled synthetic images.
- Final focused article verification repeated **28 layout/text-scaling cases** after preserving the desktop safety icon/text alignment. No overflow or browser errors remained. The final heading scan found no skipped levels; standalone targets passed the 24px height check. The remaining short authentication cross-links are embedded in sentences and use the inline-text exception.
- Additional checks passed for the shared Home skip destination, notification filtered-empty/error/retry states, English checkout Confirm/Cancel with Escape cancellation, and video pause on a simulated hidden-document event. The 503 notification response was deliberately intercepted; it is not an unresolved network error in the normal-page matrix.

## Raed, motion and performance

Fifty-six samples compared Home, encyclopedia, reports landing, cart, checkout, profile and notifications at 390×900 and 1440×900, in both themes/languages. Width, height and character image dimensions matched Home exactly within each locale/viewport. Launcher x/y stayed unchanged after scrolling to the bottom. The source retains the existing character, avatar sizes, label padding/typography, shadows, animation system and fixed positioning. Arabic and English labels have different intrinsic widths:

| Viewport width | Arabic launcher | English launcher | Character image | Label font |
|---|---|---|---|---|
| 390px | 157.73×82px | 161.17×82px | 82×82px | 11px |
| 1440px | 195.66×100px | 200.03×100px | 100×100px | 14px |

At a 900px viewport height, mobile x/y were 14/804px and desktop 24/776px. The existing avatar hover and floating-label animations remain; measurements exclude active hover. At 320×667 the open English panel measured 300×647px at x/y 10/10px and remained inside the viewport.

Reduced-motion checks on Home/store/profile/notifications in both languages found no running animation with a duration above 1ms; Home video stayed paused. Separate checks confirmed offscreen pause, resume on return, retained explicit user pause and a visible store when IntersectionObserver callbacks never fire. Existing reveal, product add feedback, cart updates and native dialog transitions were exercised without changing their timing policy.

A controlled Chrome 3× CPU-throttling smoke test scrolled eight animation frames on Home/store/profile/notifications. Chrome task-duration deltas were 323/687/471/517ms and layout-count deltas 3/4/2/3 respectively during the scripted window. These are local diagnostic samples, not FPS, field Core Web Vitals, a before/after performance benchmark or a guarantee on physical low-end devices. The verified optimization is stopping unnecessary offscreen video work.

No animation library, artificial loading delay, blanket horizontal overflow suppression, backend API or persistence change was introduced. Native modal top-layer behavior and the existing internally scrolling address dialog were already correct and were retained. Reduced motion uses the existing shared policy.

## Representative screenshots

All screenshots use isolated synthetic records. Product/article names can remain Arabic in an English interface because stored content is not machine-translated. A snake image in the synthetic product dialog is a test asset, not a catalog edit.

| Evidence | Before | After |
|---|---|---|
| Short mobile Home | [Before](responsive-previews/before-home-short-mobile.png) | [After](responsive-previews/after-home-short-mobile.png) |
| Desktop Home | [Before](responsive-previews/before-home-1440.png) | [After](responsive-previews/final-home-1440.png) |
| English Home | [Before](responsive-previews/before-home-english-mobile.png) | [After](responsive-previews/after-home-english-mobile.png) |
| English article | [Before](responsive-previews/before-article-english-mobile.png) | [After](responsive-previews/after-article-english-mobile.png) |
| English Raed panel | [Before](responsive-previews/before-raed-english-mobile.png) | [After](responsive-previews/after-raed-english-mobile.png) |
| Keyboard map selection | [Before](responsive-previews/before-map-keyboard.png) | [After](responsive-previews/after-map-keyboard.png) |
| Home, English, 200% text | [Before final wrapping fix](responsive-previews/before-text200-home.png) | [After](responsive-previews/after-text200-home.png) |
| Article, English, 200% text | [Before final wrapping fix](responsive-previews/before-text200-article.png) | [After](responsive-previews/after-text200-article.png) |
| Checkout, English, 200% text | [Before final wrapping fix](responsive-previews/before-text200-checkout.png) | [After](responsive-previews/after-text200-checkout.png) |
| Login, English, 200% text | [Before final wrapping fix](responsive-previews/before-text200-login.png) | [After](responsive-previews/after-text200-login.png) |
| Cart, English, 200% text | [Before final wrapping fix](responsive-previews/before-text200-cart.png) | [After](responsive-previews/after-text200-cart.png) |

The 200% “before” captures document failures during iterative audit verification, before their final corrections; they are not all captures of the original commit. Normal-size before captures precede the corresponding locale/hero refinements. Additional after images include tablet product dialogs in Arabic/English, mobile navigation/cart/address dialogs, identification result states, notification empty/error states, desktop dark Home, desktop article safety, isolated report/order success and the non-firing reveal fallback. Only representative evidence is retained; duplicate intermediate images and temporary scripts/data are removed.

## Permanent implementation files

Created: `resources/js/user/accessibility.js`, `lang/en.json`, this audit and representative PNG files in `docs/responsive-previews/`.

Modified:

- `resources/css/shared/design-tokens.css`, `resources/css/auth.css`.
- `resources/css/user/{app,chatbot,encyclopedia,home,profile,reports,store-cart,store-checkout,store-landing}.css`.
- `resources/js/user/{layout,home,chatbot}.js`, `resources/js/user/encyclopedia/show.js`, `resources/js/user/reports/map.js`, `resources/js/user/store/components.js`.
- `resources/views/auth/layout.blade.php`, `resources/views/user/layouts/app.blade.php`, `resources/views/user/home/index.blade.php`, `resources/views/user/encyclopedia/show.blade.php`.
- `resources/views/user/partials/{chatbot,profile-editor}.blade.php`, `resources/views/user/store/partials/cart-drawer.blade.php`.
- `docs/design-system.md`.

No permanent test harness or throwaway audit script is added. Existing regression tests are retained unchanged. Temporary fixture/router/browser scripts, intermediate JSON outputs, token file and the disposable SQLite database are removed after verification, including artifacts from failed probe attempts. Existing project files, previews from prior phases and user data are not removed.

Cleanup retained **40 requested representative PNGs**, removed **56 redundant/intermediate captures** (including the invalid preliminary reveal-fallback “before” capture), and removed **24 task-specific root files**: ten browser/helper CJS scripts, three PHP fixture/router helpers, nine intermediate JSON results, one temporary token and one isolated SQLite database. No `.wg-audit*` file remains. Final Git diff/untracked-file and whitespace checks were reviewed. The `.env` SHA-256 matched its pre-task value; `public/hot` retained the existing development-server address.

## Limits and manual follow-up

This audit is not full WCAG certification. NVDA/VoiceOver and other screen readers, physical touch devices, native browser/OS zoom UI, Safari/Firefox, forced-colors modes and low-bandwidth field performance were not verified. Native Chrome accessibility-tree and keyboard checks complement, but do not replace, those tests. Follow-up should cover these combinations and photograph-backed contrast with final production content. Backend-provided validation text, stored scientific articles and AI responses remain authored in their original language.

The payment gateway, Gemini, email delivery and genuine sensitive attachments were intentionally not exercised. Isolated cash/report submissions verified existing API workflows only; unchanged server regressions cover security and payment consistency. No backend blocker was found in this frontend scope. Controllers, API contracts, authentication/authorization, inventory/order/report/notification business logic, currency conversion, Gemini, migrations/schema and the real `.env` remain unchanged. Phase 08.13 and Figma work were not started.
