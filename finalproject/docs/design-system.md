# WildGuard design system

WildGuard pairs forest tones and warm neutral surfaces with restrained highlights for wildlife education and public safety. Keep the existing logo, licensed photography, copy and scientific labels. The CSS source of truth is `resources/css/shared/design-tokens.css`. Public, admin and standalone authentication bundles import it. Page styles that use Tailwind `@reference` inherit tokens from their layout at runtime.

## Color

Brand swatches are forest #103D32, emerald #167D59, mint #35D6A0, sand #E9DFC9, ivory #F8F7F2 and deep forest #081C16. Choose semantic tokens for components. The public accent is interactive mint. The dashboard accent is a selected surface and maps to accent-soft.

| CSS token | Light | Dark |
|---|---|---|
| `--wg-primary` | #103D32 | #35D6A0 |
| `--wg-secondary` | #167D59 | #6EE7B7 |
| `--wg-accent` | #35D6A0 | #35D6A0 |
| `--wg-accent-soft` | #E3F5EC | #173D31 |
| `--wg-background` | #F8F7F2 | #081C16 |
| `--wg-surface` | #FFFFFF | #102C24 |
| `--wg-surface-hover` | #EEF4EF | #17382E |
| `--wg-heading` | #102C24 | #F0F9F5 |
| `--wg-body` | #253D34 | #D9E9E1 |
| `--wg-muted` | #52645D | #A3BFAE |
| `--wg-border` | #DCE7E2 | #25483C |
| `--wg-on-primary` | #FFFFFF | #081C16 |
| `--wg-on-accent` | #081C16 | #081C16 |
| `--wg-success` | #15803D | #4ADE80 |
| `--wg-warning` | #B45309 | #FBBF24 |
| `--wg-danger` | #B91C1C | #F87171 |
| `--wg-info` | #0369A1 | #38BDF8 |
| `--wg-high` | #C2410C | #FDBA74 |
| `--wg-success-soft` | #F2FBF5 | #143624 |
| `--wg-warning-soft` | #FFF9ED | #382D17 |
| `--wg-danger-soft` | #FFF5F5 | #402425 |
| `--wg-info-soft` | #F0F9FF | #123145 |
| `--wg-high-soft` | #FFF7ED | #39291E |

Pair primary and accent fills with their on-colors. For status messages use the matching foreground and soft background. The lowest contrast among the five tested status pairs is 4.75:1 in light mode and 5.07:1 in dark mode. Borders that identify standalone inputs use control-border. Decorative separators use border. Present low, medium, high and critical as visible localized labels with the success, warning, high and danger color pairs respectively.

## Type and layout

Use locally bundled Cairo for Arabic and Outfit for English. Allow Arabic body copy a line height around 1.8. Use display (40–56px), page (32–40px), section (28–32px), subsection (22–24px), card title (18–20px), body (16px), supporting (14px) and caption (13px) tokens according to role. Apply heading sizes to shared components individually. Preserve article and table typography.

Use 4, 8, 12, 16, 24, 32, 40, 48, 64, 80 and 96px spacing. Public `.site-container` caps at 1320px with 16/24/32px inline padding across mobile/tablet/desktop. Compose with `.site-section`, `.section-header` and `.section-title`. Use inline and block properties, honor inherited direction and isolate scientific names, identifiers and numbers when mixing scripts.

## Components

- **Actions.** Use `.btn-primary` for the main action, secondary or outline for alternatives, ghost for low emphasis and danger for destructive actions. Use `.btn-accent` for public highlights. Give `.btn-icon` a localized accessible name. Public actions target 48px height. Keep compact dashboard actions distinct. Preserve keyboard focus, provide visible loading text and set disabled while duplicate submission is unsafe.
- **Forms.** Use `.form-label`, `.form-input`, `.form-help` and `.field-error`. Pair required and invalid indicators with semantic attributes. Associate error text using aria-describedby. Preserve read-only values and visible checked, focused and disabled states.
- **Cards.** Use `.site-card` or `.dashboard-card` for content, products, reports and metrics. Use `.interactive-card` for actionable cards with a keyboard-accessible link or button. Default radii are 8px for small elements, 12px for controls, 16px for cards and 24px for panels. Reserve pills for short badges. Use elevation 1 for controls, 2 for raised cards and menus, and 3 for dialogs.
- **Feedback.** Pair `.status-badge` and status variants or `.feedback-*` with readable text. Use `.danger-low`, `.danger-medium`, `.danger-high` and `.danger-critical` with actual level labels. Empty states explain what the list contains. Pair skeletons and loading indicators with an accessible status. Keep existing Toastify and SweetAlert2 behavior. Tooltips supplement visible or accessible control names.
- **Acceptance.** Test foreground and background together (4.5:1 for normal text, 3:1 for large text and identifying control boundaries). Keep focus visible. Respect reduced motion, use short transitions, and check 360, 390, 768, 1024 and 1440px with both directions and themes before shipping page-specific changes.

## Public navigation

Use one sticky public masthead across the store and public modules. The shield wordmark precedes seven primary destinations and a separate utility group. At 1280px and above they share a row. At 1024–1279px links occupy a second row. Smaller widths use a non-modal disclosure with labeled icons, language selection and guest actions. Focus moves into the opened menu and Escape returns it to the trigger. The current destination has a visible edge and aria-current. Use logical positioning for bounded account and notification panels. The deep-forest footer groups exploration, services and platform information, with the brand and copyright in separate regions. Keep standalone authentication and admin navigation independent.

## Public home page

Lead with the local wildlife poster and deferred video. Align the two-line heading to the reading edge with identification and encyclopedia actions below it. Keep playback and skip-to-services controls clear of the copy. Size the hero against the viewport minus the rendered header, allowing extra height for short screens. Service tiles share equal default styling and row heights. Category photography fills equal-width gallery frames, with the database count and label on a dark lower overlay. Use a forest surface for the identification workflow and its estimate disclaimer.

At wide widths, place editorial introductions beside the evidence cards and FAQ rows. Keep scientific source links with their claim. Keep the home safety guide focused on its prevention cards. Up to three public products use a contained 4:3 image, aligned pricing and a full-width details action. Stack the mission photograph, support actions and account-aware contact form naturally at narrow widths. Preserve native disclosures, localized navigation direction and reduced-motion poster fallback.

## Authentication

From 800px, use a 42% form panel at the reading start and a 58% rounded forest showcase. Center the shield wordmark, mint state icon and heading above a form up to 440px wide. Use Cairo in Arabic and Outfit in English, subtle contour lines on the form surface and 52px inputs with labels, field icons and keyboard-accessible visibility controls. Use the semantic primary, focus and error colors in each theme. Registration and validation states may extend the page vertically.

The public panel introduces WildGuard through four localized feature summaries above a front-facing laptop and overlapping phone. Their WebP screens combine genuine home-page sections and the identification upload interface; the landscape is an optimized derivative of the existing auth artwork. The administration variant uses four management features and the sanitized dashboard capture. Store these static assets in public/assets/shared/images/auth. Keep all copy in HTML and decorative frames out of the tab order. Use two feature columns at intermediate widths. Below 800px, omit the showcase and its background downloads. Preserve the existing locale cookie, independent theme preferences and each role’s authentication flow.

## Reporting center

The public reports landing page connects field observation, community documentation and personal safety. Keep the observer opposite the reading edge and shade only the copy side. The mint action scrolls to the two choices. The second link opens the existing My Reports route. Photo, location and safety captions are illustrative. The permanent emergency notice follows the hero, using a pulse icon, heading and text on the theme's danger-soft surface. Keep it visible before both report links.

Use equal-height injury and sighting cards with angled photographic edges, matching green actions and a restrained red injury icon. Four numbered steps follow the reading direction. The landscape band describes three qualitative benefits. The history promotion shows the actual Arabic interface with clearly labeled synthetic account data. The five native FAQ disclosures sit beside the scorpion photograph and support keyboard use without a script.

Mirror the composition and arrows for Arabic and English. Use shared ivory or deep forest surfaces, semantic foregrounds and visible focus rings. Stack the cards below 991px and switch their photographs to the top below 591px. Below 741px use an image above the hero copy, omit the floating captions and stack the history and FAQ layouts. Raed uses the same shared size, label and fixed lower-left position as the home page throughout scrolling. Respect reduced motion for entrance effects, hover zoom, step reveals and FAQ transitions.

### Reporting photography and previews

- `public/assets/user/images/reports/field-observer.webp` is a local WebP derivative of [Paula Lavalle's photograph](https://unsplash.com/photos/person-taking-photo-of-hills-during-daytime-StI47JBhSNc) under the [Unsplash License](https://unsplash.com/license). The original was taken in the United States. It illustrates phone documentation without claiming a Jordanian location.
- `first-aid.webp` and `sighting.webp` are optimized versions of the existing `bite-report.png` and `creature-report.png` in the same directory. The community and FAQ images reuse `hero/hero-poster.webp` and `donations/scorpion.jpg` under the public user images directory.
- `my-reports.webp` is a Chrome capture of the current overview and statistics from an isolated SQLite test account. Its sample counts describe only that test account. Keep the sample-data caption in both languages. Landing page captures are in `docs/reports-previews/`.

## Bite and sting report

Use the compact .bite-cover with the local first-aid kit and desert poster blended opposite the heading. The kit and landscape are separate illustrative assets. Keep the emergency notice visible before sign-in or the workspace. Guests get the existing sign-in link. Never imply that a submission requests emergency assistance.

The main panel pairs a numbered, non-interactive stepper with one visible section. Mark only the current step with aria-current and replace completed numbers with checks. Keep Previous, the step counter and Next or Submit together. Focus the new heading after navigation and keep inline alerts near invalid inputs. On success show the returned reference, review status explanation and links to details, history and reports.

- Incident uses the existing donations/snake.jpg, scorpion.jpg and spider.jpg photos. The question mark uses a landscape crop of reports/field-observer.webp. Cards start unselected and use pressed state and a check. Keep the required editable type and local date/time.
- Care uses three radio cards including Unknown. Show the private photo notice, camera and file actions, drop area, preparation status, size and removable local preview. Accept JPG, PNG or WebP up to 20 MB before processing and 5 MB afterwards. No AI processing.
- Location retains the optional Leaflet map with OpenStreetMap attribution, explicit location permission, clear action and coordinate readout. Map failures do not prevent manual governorate and area entry.
- Review groups incident, care, location, attachment and description values as text. Keep the acknowledgment unchecked until the user confirms.

At 1024px and above the guide occupies 27% beside the form, with five safety and privacy reminders and the field observer photo. Below that, place guidance after the form without the photo. Use two creature columns below 768px and stacked care options through 740px. Mirror reading order, hero and arrows for Arabic and English. Use theme tokens for surfaces, active steps, alerts and controls, and respect reduced motion. Keep Raed fixed at the shared home dimensions. Allow extra scroll margin and center controls focused behind the launcher.

[Light and dark previews](reports-previews/bite/)

## Wildlife sighting report

The compact hero pairs the existing field-observer.webp phone photograph by Paula Lavalle with hero/hero-poster.webp. This is an illustrative composition, not a documentary photograph of Jordan. Keep the return action at the far edge opposite the title. The green binoculars notice remains above both the guest sign-in prompt and the authenticated workspace.

Use the same numbered stepper, surfaces, wildlife photographs, map, review rows and navigation as the bite form. Mirror the composition and arrows in English. Use the theme's forest and mint tokens and keep the shared Raed launcher fixed at home-page dimensions. Provide bottom scroll clearance and center focused fields that would otherwise be covered.

1. Creature cards start unselected. A checked card fills the editable name. Preserve Arabic preset values and free-text entry. Quantity is optional, from 1 to 10,000.
2. The optional photo supports drop, browse, camera, change and remove. Show the contained preview and prepared size. Accept JPG, PNG or WebP up to 20 MB before processing and 5 MB afterwards. Only a user action requests AI analysis. Show scan corners and the status during the request, with a stationary line under reduced motion. Offer an editable suggestion only for eligible species results. Keep the photo and manual flow available after uncertain responses or errors.
3. Governorate and area are required. Leaflet and OpenStreetMap allow optional coordinates, clearing and explicit geolocation. Location errors leave manual entry available.
4. Review the actual text, attachment, location, optional observation time and required description. Use explicit confirmation and show the returned reference only after submission. Link to details, history and reports without implying acceptance.

The 27% guide includes safe observation, photography, location, privacy and optional AI. Below 1024px it follows the form. Below 768px use two photo columns and stack the quantity field. Narrow screens use stacked upload actions. Light and dark layouts share the same visual order.

[Preview gallery](reports-previews/creature/). The creature-ai-loading, creature-ai-result, creature-ai-uncertain and creature-ai-error previews use mocked responses and a project sample photograph. The suggested name and scientific text are test fixtures, not a species determination. The success preview uses a real response from the isolated test application.

## My Reports dashboard

Use the short forest gradient and decorative leaf SVG on My Reports. Reserve the photographic covers for the landing page and submission forms. The authenticated workspace uses a 23% personal sidebar, default profile icon, new-report and reports links, guidance and home contact link. Guests see a sign-in prompt.

The four account-wide metrics combine the existing owner-scoped statistics for sightings and bites. They show total, pending, submitted this month and under review. Filters affect the list and expandable breakdown by status and creature, with medical-care counts for bites. Missing aggregate data displays a dash. Pending uses blue, under_review amber, rejected red and closed neutral. Confirmed, resolved and reviewed have distinct green labels and icons. Sightings support pending, under_review, confirmed, rejected and resolved. Bites support pending, under_review, reviewed and closed.

Search runs on the server. The status menu follows the selected type. Advanced filters include governorate, exact creature name, date range, sorting, page size and bite care. Date filters use sighting submission or bite incident dates as defined by the APIs. Cards label observation or incident dates and fall back to submission time. Show area and governorate only. Use a submitted public wildlife photo or binoculars. Use the illustrative first-aid.webp for every bite, without fetching any private image. Details is the only report action.

List and grid share the current results. The combined view merges the two sorted, paginated responses at the requested offset. Deeper pages can require extra requests because the APIs paginate independently and do not provide a shared snapshot. Default to five rows, with 10, 20 and 50 also available. Keep filters on page changes. Hide pagination for one page. Use skeletons only during requests, separate first-report and filtered-empty actions, retry on failure and the existing login redirect for expired tokens.

Mirror the layout for Arabic and English. Use semantic surface and text tokens in light and dark mode. Below 991px the sidebar follows results. Through 740px use two summary columns and stacked cards. Keep Raed fixed at its shared dimensions. Move the Arabic details action inward on narrower screens and give focused controls clearance. Respect reduced motion.

[Dashboard previews](reports-previews/my-reports/) use isolated test records and local sample images. The error preview uses a simulated connection failure. The loading preview holds a request open for capture.

## Wildlife identification

The identification hero pairs the existing snake photograph with separate scorpion and spider thumbnails from `public/assets/user/images/donations`. Mirror the split for English. The mint frame and glass label illustrate the image tool. Only the submitted preview shows a moving scan line. Four highlights connect identification, species information, safety and reporting.

The studio uses the shared ivory and forest surfaces, accent-soft guidance and theme-aware risk tokens. Below 991px the image workspace precedes the guide and the report stacks. Below 741px place the photograph above the headline and stack the workflow steps and category links. Keep the shared Raed size, offsets and label. Give focus targets extra bottom scroll margin.

Guests can preview images. Signed-in users explicitly submit the compressed JPEG. The picker, camera and drop zone share validation for JPEG, PNG and WebP originals up to 20 MB. The existing processor limits the longest side to 2048 pixels and the upload to 5 MB. Preview the complete image with contain sizing. Show the grid, corner markers and loading status only during the pending request. Keep the preview available after recoverable failures.

Separate AI observations from GBIF name matching and the encyclopedia risk label. Display a scientific article action only for a local result with an article and a matching same-origin details path. Show unknown risk if no classification is available. Distinguish uncertain, absent-animal and unsuitable-image responses from request failures. The model returns Arabic explanations in both locales. Keep the precaution visible in every state.

Use semantic buttons, focus indicators, alert and status regions, and FAQ buttons with expanded states and inert closed panels. Reduced motion skips the animated reveals and scanning. The previews in `docs/ai-identification-previews` use a synthetic session and a project species photograph. Files ending in `-mock.png` show simulated responses.

## Scientific encyclopedia

The landing page uses the existing local hero-poster.webp at high fetch priority. Keep the rock formations opposite the reading edge and shade the text side. On phones the gradient runs vertically to leave the top of the photograph visible. A mint highlight, tracked Outfit eyebrow and large Cairo or Outfit headline introduce the rounded search field. Search examples come from published results. Enter and example buttons move to the explorer.

Three equal photographic category buttons overlap the hero by 64px on an ivory or deep forest surround. Keep the label, published count and Explore action together over directional shading. Below 721px stack the buttons with a 34px overlap. The editorial introduction sits beside the wrapping category, risk and order controls where space permits. Selected filters use the accent surface. The URL stores search, filters, ordering and page.

Use one column below 640px, two from 640px, three from 1024px and four from 1320px. Each card pairs a 1.52:1 image and text risk badge with the common name, italic LTR scientific name and bottom-aligned details link. Keep the original photo colors in both themes. Use semantic surface, text and risk tokens, visible focus outlines and accessible control names. Reduced motion skips the opening fade, staggered rise and image zoom. Raed uses the shared launcher, including its portrait, animated label and responsive lower-left offsets. The launcher stays fixed during scrolling and hides when the mobile menu opens. Explorer controls have extra scroll margin for keyboard navigation.

On the species route, place the introduction at reading start beside a contained specimen photograph; stack them on phones. Keep taxonomy links and data-derived metadata close to the heading. The same route contains the article with a 26:74 contents-to-reading split on desktop and a collapsible contents list on mobile. Keep stored paragraph breaks, section order, references and warnings. Render source URLs as isolated LTR links; apply theme-aware foregrounds, visible focus, and the shared danger badges. A single photograph has no gallery navigation.

### 08.07.5 Report details

Use the My Reports forest cover, decorative SVG leaves, breadcrumb, compact title and dashboard surfaces. The overview shows the actual numeric reference, submitted date, area, governorate and creature. Red heart and first-aid artwork distinguish bites and stings without exposing an injury. Green binoculars identify sightings, with the submitted public photograph or an icon fallback. Reuse the existing reports/first-aid.webp asset. The quick links return to My Reports and the landing page’s report choices.

The information and attachments tabs support arrows, Home and End. A bite shows incident time, description, reported symptoms and the recorded medical-care answer. Never infer “no” from a missing answer. Sightings show observation time, quantity and description. Location uses governorate, area, landmark and recorded coordinates. The existing read-only Leaflet map uses external OpenStreetMap tiles and zoom controls. Missing coordinates and map failures retain textual location information.

Reuse the My Reports status translations and palette. Both types accept pending and under_review. Bites also accept reviewed and closed. Sightings also accept confirmed, rejected and resolved. Unrecognized values use a neutral fallback. The tracking summary shows submission, current status, last update, attachment and location availability with manual refresh. Last update is not a status-change timestamp. No event history, recipient-facing notes or persisted AI results are provided.

Only wildlife images use public storage and an enlarged dialog. Private images require an explicit request through the authenticated endpoint. Clear the preview and revoke the object URL on hide, tab departure, refresh or page exit. Never render a private storage path. Keep generic unavailable messaging for missing and inaccessible reports, guest sign-in, loading skeletons, retryable network errors and separate attachment errors. An uncached local configuration can prepend CRLF to binary responses from config/chatbot.php. The viewer reports a load failure if decoding fails.

Mirror the desktop grid in RTL and LTR. Stack information below 1191px and move current status directly below the overview through 990px. At 740px and below stack field values and sidebar cards. Preserve the shared light/dark tokens, focus indicators, reduced motion and fixed Raed dimensions. Previews in reports-previews/details use synthetic reports and existing project imagery.
