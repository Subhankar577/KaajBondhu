# UI reference inventory — owner-supplied captures

**Collected:** 2026-12-16

**Purpose:** visual evidence for the planned Phase 1.5 site-wide UI audit. These are current-state references, not approved target designs.

## Google Drive folder

[KaajBondhu - Phase 1.5 UI References](https://drive.google.com/drive/folders/1dwYs3GquLTGCAlMpgXplNPem3ct23Viw)

The folder was created in the connected Google Drive and contains **13 uploaded files**: six PDFs (27 PDF pages total) and seven original JPEG screenshots. No sharing permissions were changed. File inventory was checked in Drive after upload.

## Page PDFs

- `Everyday Problems_ Find the Right Solution and the Right Person _ KaajBondhu.PDF` — Home page, 10 pages.
- `Find Local Workers _ KaajBondhu.PDF` — worker search, 5 pages.
- `Become a Worker _ KaajBondhu.PDF` — worker registration, 4 pages.
- `AI Problem-Solving Assistant _ KaajBondhu.PDF` — AI assistant, 3 pages.
- `About KaajBondhu _ KaajBondhu.PDF` — About page, 3 pages.
- `Login _ KaajBondhu.PDF` — login and footer, 2 pages.

## Android browser screenshots

All are owner-provided Samsung Browser JPEGs dated 2026-12-16; their exact device model, Android/browser version, viewport, and browser dark-mode settings have not been recorded.

- `Screenshot_20261216_174705_Samsung Browser.jpg` — login screen (dark-rendered capture).
- `Screenshot_20261216_174710_Samsung Browser.jpg` — footer/navigation capture (dark-rendered capture).
- `Screenshot_20261216_174741_Samsung Browser.jpg` — worker registration form.
- `Screenshot_20261216_174747_Samsung Browser.jpg` — AI assistant and configuration notice.
- `Screenshot_20261216_174751_Samsung Browser.jpg` — worker-search filter form.
- `Screenshot_20261216_174805_Samsung Browser.jpg` — About page.
- `Screenshot_20261216_174809_Samsung Browser.jpg` — home hero and navigation.

## Preliminary evidence to investigate in Phase 1.5

These are prompts for verification, not final findings or implementation instructions:

1. The login/footer captures appear dark while the other page captures appear light. Confirm whether Samsung Browser/Android forced dark mode or a site theme setting explains this before treating it as inconsistent page styling.
2. Several phone captures show long, vertically stacked content/forms. Check task effort, scroll length, responsive spacing, focus/keyboard behavior, and whether important controls stay discoverable.
3. The repeated demo banner and shared header/navigation should be assessed as one shared-shell system across routes.
4. The AI page's prominent configuration notice should remain understandable without overwhelming its task; AI is intentionally unavailable without server configuration.
5. The Home/About captures include “PILOT REGION: DEBRA” / “Launched with an initial pilot focus in Debra” wording. Exact launch geography remains an open owner decision in `DECISIONS.md`; verify and correct content claims through the appropriate product decision, not by silently restyling or endorsing them.
6. Search visually groups many filters. In Phase 1.5, check hierarchy and discoverability without changing search semantics or API behavior.

## Evidence limits

- The user reports that local search works with six fictional demo workers and that the overall UI is poor. The local Termux smoke-test details are recorded in [`TERMUX_HISTORY.md`](TERMUX_HISTORY.md).
- Screenshots establish a phone capture context but not a full device/browser/viewport test matrix. No accessibility, contrast, performance, multilingual, desktop, or cross-browser result is implied.
- The PDF exports appear to be current-state page captures, not design specifications. Treat their content and visual states as evidence to audit; do not infer approval of every displayed statement or visual treatment.
- The folder is an external Drive reference; no attachment binaries are added to the Git repository.
- **2026-12-16 connector limit (accepted):** Connected Google Drive `read_file_text` extracted full text from all 6 PDFs (`0` Drive comments), while the 7 Samsung Browser JPEG screenshots could not be pixel-rendered via the Drive connector (metadata-only `1080×2340` verified).
- **Phase 1 follow-through (`2026-12-16`):** Items #3 (shared shell/demo banner styling), #5 (footer pilot region reads `kb_setting('pilot_*')` while preserving copy pending owner geography confirmation), and #6 (collapsed 8 secondary filters inside `<details class="more-filters">` on `find-worker.php` with auto-open when active) were addressed for the core discovery screens. Items #1 (Samsung Browser dark-mode cause), #2 (non-discovery forms), and #4 (AI page notice) remain open for Phase 1.5.
