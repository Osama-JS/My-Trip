---
trigger: always_on
description: Keep context lean and minimize token usage on every turn in this Laravel project.
---

# Token Efficiency Rules

- **Read selectively:** Use `StartLine`/`EndLine` and targeted `Select-String` searches instead of reading entire large files (`routes/*.php`, `frontend.css`, controllers > 300 lines).
- **Batch independent calls:** Issue independent reads, edits, and searches in parallel in a single turn.
- **Avoid redundant re-reads:** Do not re-read files or code already in context unless changed externally.
- **Trim shell output:** Filter command output (`Select-Object -First 30`, `php -l`, targeted `php artisan test <file>`) rather than dumping full logs or test suites.
- **Keep replies concise:** Summarize changes, root cause, and clickable `file://` links directly—do not paste unchanged code blocks or repeat tool output verbatim.
- **Use scratch scripts for PHP CLI checks:** On Windows PowerShell 5.1, write one-off snippets to scratch files rather than retrying escaped `php -r` quotes.
- **Skip unasked refactoring:** Make the smallest safe change that solves the user's request cleanly.
