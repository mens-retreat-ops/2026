# Retreat Planning Repository

This repository serves two purposes:

1. **Checklist & task tracking** — managed via GitHub Projects (see the Projects tab above)
2. **WordPress code snippets** — the PHP files below, used on the retreat registration website

---

## PHP Files

These files are installed on the WordPress site using the **[Code Snippets](https://wordpress.org/plugins/code-snippets/)** plugin. They are **not** uploaded as traditional plugin files — you paste the contents directly into the Code Snippets interface within WordPress.

### wp_forms_registration_cap.php

This is the main snippet. It does three things:

- **Retreat registration (form 2037)** — Tracks the number of *people* registered (not just form submissions). If someone selects "2 Registrations" it counts as 2. "Donation Only" submissions are skipped entirely. Blocks the form when the cap is reached.
- **Scholarship registration (form 2039)** — Each submission counts as 1. Blocks the form when the cap is reached.
- **Waiting list (form 2054)** — Each submission counts as 1. No cap — just tracks the total for visibility.

All three counters are displayed in the **WordPress admin bar** (the black bar at the top of the screen) for logged-in admins. Regular visitors do not see them.

### wp_forms_counter_reset.php

A simple one-liner to reset a counter back to 0. Activate it once, then **immediately deactivate it** — otherwise it resets the count on every page load.

---

## How to Install / Update a Snippet

1. Log in to the WordPress admin dashboard
2. Go to **Snippets → All Snippets** (in the left sidebar)
3. To **edit an existing snippet**: click its name, make changes, click **Save Changes**
4. To **add a new snippet**: click **Add New**, give it a name, paste the code (skip the `<?php` on line 1 — Code Snippets adds that automatically), set it to **"Run snippet everywhere"**, and click **Save Changes and Activate**

---

## Things You'll Likely Need to Change Each Year

All of these are at the top of `wp_forms_registration_cap.php` in the **CONFIGURATION** section:

| Setting | What it does | Example |
|---|---|---|
| `RETREAT_MAX_REGISTRANTS` | Max number of people allowed for the retreat | `50` |
| `SCHOLARSHIP_MAX_REGISTRANTS` | Max number of scholarship spots | `10` |
| `RETREAT_COUNT_OPTION` | Database key for retreat counter | `'retreat_reg_count_2027'` |
| `SCHOLARSHIP_COUNT_OPTION` | Database key for scholarship counter | `'scholarship_reg_count_2027'` |
| `WAITLIST_COUNT_OPTION` | Database key for waiting list counter | `'waitlist_reg_count_2027'` |

**Tip:** The easiest way to start fresh each year is to change the year in the option names (e.g., `_2026` → `_2027`). This automatically starts all counters at 0 without needing to run the reset snippet. The old data stays harmlessly in the database.

If the WPForms **form IDs** change (because new forms were created), update these as well:

| Setting | Current value |
|---|---|
| `RETREAT_FORM_ID` | `2037` |
| `SCHOLARSHIP_FORM_ID` | `2039` |
| `WAITLIST_FORM_ID` | `2054` |
| `RETREAT_DROPDOWN_FIELD_ID` | `6` |

You can find form IDs in **WPForms → All Forms** (shown in the shortcode column). Field IDs are visible when you click a field in the form builder — look for "ID #" at the top of the field settings panel.

---

## How to Reset a Counter

**Option A — Change the option name** (preferred for yearly reset):
Change `'retreat_reg_count_2026'` to `'retreat_reg_count_2027'` in the main snippet. Starts fresh at 0.

**Option B — Use the reset snippet:**
1. Go to **Snippets → All Snippets**
2. Edit `wp_forms_counter_reset.php`
3. Make sure it contains the right option name, e.g.: `update_option( 'retreat_reg_count_2026', 0 );`
4. **Activate** the snippet
5. **Immediately deactivate** it (important!)
6. Refresh any page — the admin bar counter should show 0

---

## How to Change a Cap Mid-Season

Edit the main snippet and change the number. For example, to increase the retreat cap to 60:

```php
define( 'RETREAT_MAX_REGISTRANTS', 60 );
```

Save the snippet. The counter keeps its current value — only the cap changes.

---

## Optional Shortcodes

You can place these on any WordPress page to show counts to visitors:

| Shortcode | What it shows |
|---|---|
| `[retreat_spots_remaining]` | "12 of 50 spots remaining" or "Registration is full." |
| `[scholarship_spots_remaining]` | "7 of 10 scholarship spots remaining" or "All scholarship spots have been filled." |
| `[waitlist_count]` | "15 people on the waiting list." |

To add a shortcode to a page: edit the page, add a **Shortcode** block (or just type it into a paragraph block), paste the shortcode, and publish.

---

## Hosting / Infrastructure Notes

- The WordPress site is hosted on **Network Solutions**
- Payment processing uses the **WPForms PayPal Commerce** addon (inline checkout — users pay on-site, not redirected to PayPal)
- The Code Snippets plugin stores snippets in the WordPress database — they survive theme updates
- These snippets do **not** interact with or replace the WPForms Form Locker addon — they work alongside it

---

## Troubleshooting

**Admin bar counter not showing:**
Make sure you're logged in as an administrator and the snippet is active. Try refreshing the page.

**Counter seems wrong:**
Go to **WPForms → Entries**, select the form, and manually count the entries. If the counter drifted (e.g., you deleted entries from WPForms but the counter didn't adjust), use the reset snippet to set it to the correct number — you can set it to any value, not just 0:
```php
update_option( 'retreat_reg_count_2026', 34 );
```

**Form still accepting submissions after cap is reached:**
Double-check that the form ID in the snippet matches the actual form. Go to **WPForms → All Forms** and verify.

**Snippet causes an error or white screen:**
Go to **Snippets → All Snippets** and deactivate the snippet. If you can't access the admin dashboard, add `?snippets-safe-mode=true` to your WordPress login URL to disable all snippets temporarily.
