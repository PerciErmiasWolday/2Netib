# Licensing, trademarks and data protection

Not legal advice.

## Software licence

Moodle is GPL v3 or later. Our theme and plugin are derivative works, so they are GPL v3 or later too.

Whoever receives a copy of 2Netib also receives the complete source under the GPL, and may use, change and pass it on under the same terms.

Rules for this repository:

- Keep every copyright header, `COPYING.txt` and `TRADEMARK.txt`.
- No code, text or assets from Canvas LMS, which has a different licence (AGPL v3). None are used.
- Record every third-party asset in a `thirdpartylibs.xml`.

## Trademark

"Moodle" is a trademark. We may say 2Netib "is built on the Moodle™ software". We may not use the name or logo in our product name, company name, domain or advertising, or suggest that we are a Moodle partner. See `TRADEMARK.txt`.

2Netib is an independent project, not affiliated with or endorsed by Moodle. The page footer says that 2Netib is built on Moodle and names its licence.

## Attribution

| Component | Origin | Licence |
|---|---|---|
| Moodle 5.3.2 | Moodle Pty Ltd and contributors | GPL v3+ |
| `public/theme/netib/scss`, `config.php`, `lib.php` | Ours, following Boost's structure | GPL v3+ |
| `public/theme/netib/templates/core/login_layout.mustache` | Ours; replaces Boost's template of that name | GPL v3+ |
| `public/theme/netib/fonts/noto-sans-ethiopic.woff2` | The Noto Project Authors | SIL OFL 1.1 (`fonts/OFL.txt`) |
| `docker/config.php` | Based on Moodle's `config-dist.php` | GPL v3+ |
| `public/local/netib`, the rest of `docker/` | Ours | GPL v3+ |
| `docker/school/fonts`: Patrick Hand, Kalam, Caveat, Gochi Hand. They draw the handwriting of the fictional students and are not part of the application | Patrick Wagesreiter; Indian Type Foundry; The Caveat Project Authors; Juan Pablo del Peral | SIL OFL 1.1 (the `OFL` texts in that folder) |
| `libfaketime` (development image only, not shipped) | Wolfgang Hommel and contributors | GPL v2 |
| Lessons, worksheets, homework, answers and feedback in `docker/school/content` | Written for this project; no textbook was copied | GPL v3+ |
| `playwright-core` (browser test only, not shipped) | Microsoft | Apache 2.0 |

The two-dot mark in `pix/` was drawn for this project.

## Data protection

**Homework kept on a device.** Photographs and answers that have not reached the school are kept in the student's browser, encrypted with a key that only the school's server gives to that student after logging in. They are deleted when they arrive, on logging out, and after 7 days. Until then the unread files stay on that device, which matters on shared computers: students should log out.

Ethiopia's Personal Data Protection Proclamation No. 1321/2024 has been in force since July 2024. We rely on secondary sources here; check the official text.

- Commentators report that personal data collected in Ethiopia must be **stored in Ethiopia**, with conditions on transfers abroad.
- Sensitive data has stricter transfer rules.
- We found nothing specific to minors in those sources.

External services in use: **none**. Email is switched off in development and no analytics, maps, fonts or scripts are loaded from other sites. In production, email and SMS providers will receive personal data and need agreements.

Sources: [Strathmore CIPIT](https://cipit.strathmore.edu/?p=4868), [Mondaq compliance guide](https://www.mondaq.com/privacy-protection/1766200/ethiopian-personal-data-protection-law-proclamation-13212024-business-compliance-guide), [Digital Policy Alert](https://digitalpolicyalert.org/event/24916-implemented-personal-data-protection-proclamation-proclamation-no-13212024-including-data-transfer-regulation), [Canvas FAQ](https://www.github.com/instructure/canvas-lms/wiki/FAQ).
