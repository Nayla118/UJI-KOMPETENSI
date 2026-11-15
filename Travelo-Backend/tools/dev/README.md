# Dev tools

Ad-hoc scripts used while developing Travelo. **None of these are part of the
application** and they are not loaded by Laravel, Composer, or the test suite.

They used to live in the backend root, which made the project look cluttered and
made it easy to mistake them for real entry points. Keep new one-off scripts in
this folder (or delete them once they have served their purpose).

| Script | Purpose |
| --- | --- |
| `check_schema.php` | Print the current database schema. |
| `check_users.php` | List local accounts and roles. |
| `check-payments.php` | Inspect booking/payment rows. |
| `create_test_user.php` | Create a local test account from `TRAVELO_TEST_*` env vars. |
| `set_password.php` | Rotate a local password from `TRAVELO_*` env vars (never prints it). |
| `test-webhook.php`, `test-webhook-real.php` | Send a fake Midtrans notification to a local server. |
| `test-midtrans-manual.php` | Probe Midtrans credentials/status manually. |
| `_diag_midtrans.php`, `_diag_payments.php` | One-off diagnostics kept for reference. |
| `_qr_gen.php` | Render a QR/token while debugging the ticket scanner. |

These scripts read credentials from the environment and are safe to keep in the
repository, but they are **not** supported tooling. Anything you rely on daily
should become an `artisan` command with tests instead.
