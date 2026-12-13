# Changelog

## 2.0.19 — 2026-12-13

- Resume each achievement popup at its remaining display time after full page navigation or reload, including browser back/forward cache restoration. Preserve sticky mode and pause during hover, focus, hidden tabs and page loading.
- Avoid replaying sounds, entrance effects and XP animations on resumed notifications. Retain acknowledgement retry behavior.
- Use a more visible green-to-blue countdown gradient with FreeScout native accent colors and dark-mode support.

## 2.0.18 — 2026-12-13

- Remove the redundant Achievement — Settings entry from the Manage dropdown. The existing Manage → Settings → Achievement section and agent navigation remain available.
- Unify sequential and stacked toast delivery; dismiss only the visible notification, keep sticky notifications until dismissed, and deduplicate pending unlocks.
- Pause auto-dismiss on hover, keyboard focus and hidden tabs, with a separate countdown indicator; retain unacknowledged notifications for retry.
- Use a compact rarity-accented popup with inline level-up, reduced-motion support, and restrained confetti/fireworks for milestone unlocks.
- Preserve preview isolation, existing themes, sound settings and reward data.

## 2.0.17 — 2026-12-13

- Restore access via the Account menu and add a direct admin settings entry alongside the existing navigation.
- Load versioned frontend assets without relying on cached Minify bundles, including when Achievement is disabled in settings.
- Refresh the progress, trophies and leaderboard workspaces using shared navigation and native theme colors.
- Add searchable trophy filtering, visible locked-trophy progress and keyboard-accessible details.
- Recover gracefully from missing migration tables and respect the global enable switch on direct workspace URLs.
- Preserve the quote recorded when a trophy was unlocked; stabilize ordering of equal-XP agents and queued unlocks.
- Optimize high-XP level calculations while retaining shipped thresholds; normalize sparse or descending custom curves.
- Respect reduced-motion preferences and prevent duplicate frontend initialization.
- Add executable regression coverage, PHP/JS/JSON validation, and automated ZIP plus SHA-256 publishing.
- No new database migrations or reset of existing rewards/settings. Live FreeScout 1.8.255 verification remains required.

## 2.0.16

### Fixed

- Adapts the navbar level badge, cards, progress panels, filters and achievement details to FreeScout 1.8.255's native appearance tokens.
- Preserves configurable achievement toast themes and reward logic.

## 2.0.15 — 2026-09-09

### Fixed

- Avoids the PHP 8 `method_exists(null, ...)` fatal when saving an empty mailbox quote-rules setting through Laravel 5.5 validation.
- Makes achievement unlock toasts smaller and tones down the oversized rarity bloom/glow.
- Repairs the historical `2026_02_20_000007_more_triggers_and_counters.php` migration class-name collision reported in issue #21 with a new append-only forward migration.
- Restores the seven missing `overflowachievement_user_stats` counters when absent: `replies_sent_count`, `customer_replies_count`, `pending_set_count`, `spam_marked_count`, `deleted_count`, `customers_merged_count`, and `focus_minutes`.
- Restores any missing built-in achievements for reply-sent, customer-reply, pending, spam, delete, customer-merge, and focus-time triggers without duplicating existing keys.

### Upgrade safety

- The shipped `000007` migration is intentionally left unchanged. Version 2.0.15 adds a new idempotent repair migration so fresh installs, already-affected installs, partially repaired installs, and installs where `000007` previously ran correctly all converge on the same schema/data state.
- The repair migration is forward-fix only and does not drop counters or achievement progress on rollback.

### Verification status

- Source and migration-class resolution were inspected against the repository's pinned Laravel 5.5 migration behavior.
- Live fresh-install and upgrade migration execution across the supported database matrix remains runtime verification for the target installation.
