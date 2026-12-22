---
name: token-optimizer
description: Low-token investigation, editing, and verification workflow for large Laravel/Blade projects like FlyVio. Activate when planning multi-file changes, debugging logs, or optimizing context usage.
---

# Token Optimizer Workflow

Follow this compact workflow to solve tasks accurately while using the fewest possible tokens:

## 1. Locate Before Reading
- Use targeted `Select-String` commands to find exact file paths and line numbers instead of reading full files.
- Pipe long outputs through `Select-Object -First 30`.
- Exclude `vendor/`, `node_modules/`, `storage/logs/`, and large compiled assets from searches.

## 2. Read Minimal Windows
- Read only the relevant 40–100 line window (`StartLine` / `EndLine`) around matched symbols.
- For large views (`admin_v2/settings/index.blade.php`, `frontend/layouts/app.blade.php`) or stylesheets (`frontend.css`), never load the entire file when editing one section.

## 3. Edit & Batch Efficiently
- Combine multiple non-overlapping edits to the same file into a single `edit_file` call using `Edits`.
- Issue independent file edits across different files in parallel in the same turn.
- Do not modify `composer.json` or unrelated files unless explicitly requested.

## 4. Verify Proportionally
- Syntax-check only modified PHP files with `php -l <file>`.
- Clear Blade cache with `php artisan view:clear` only after editing `.blade.php` files.
- Run only the relevant test class (`php artisan test tests/Feature/<RelevantTest>.php`) instead of the entire suite unless asked.

## 5. Communicate Concisely
- Lead with the outcome, list modified files with clickable `file://` links, and state verification results briefly.
- Put long reports or plans into artifacts instead of repeating them in chat.
