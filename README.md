# Find My Check

A PHP interface for the existing iFreeiCloud Find My service. Check with **one IMEI
or one serial number** per device. This reports Find My/iCloud status, not carrier
or SIM lock status.

## Setup and updates

Requires PHP 8.0+ with cURL, ctype, PDO, and PDO SQLite. No Composer dependencies.

1. Copy `.env.example` to `.env` and configure `API_KEY` or numbered `API_KEY_1`,
   `API_KEY_2`, etc. Existing environment variables override matching file entries.
2. Use the existing `users.db` and sign in through `index.php`. Existing password
   hashes and users remain compatible; this project does not create a default user.
3. Ensure PHP can read `.env`, write sessions, and access the SQLite database.

For an existing installation, pull the repository and reload the form. Keep the
server's `.env` and `users.db`; both are ignored by Git. The API now requires the
same signed-in session as the form, and submissions require the form's CSRF token.
An old open form should be reloaded after updating.

Apache's included `.htaccess` blocks downloads of `.env` and SQLite files when
overrides are enabled. Configure equivalent restrictions for other web servers;
PHP's development server does not apply `.htaccess`.

## Using the form

Choose an account and enter an IMEI or serial number. For multiple devices,
separate identifiers with whitespace, commas, or semicolons. The entire batch is
validated first, and duplicate identifiers are checked once. Batches are limited
to 100 unique identifiers. IMEIs must have 15 digits and a valid check digit;
serials must have 8–12 alphanumeric characters, including at least one letter.

Model information remains enabled by default to preserve the original form's
behavior. Uncheck it to make only the Find My lookup. Balance information is
refreshed after the batch. Status badges show ON, OFF, or Unknown; provider errors
are never interpreted as OFF. Provider HTML is rendered as escaped, readable text.

The main form, results, and login share a responsive layout and system typography.
Key names appear immediately; their balance labels populate in the background
without resetting the selected account. An unavailable balance does not prevent
selection of a configured key. Submitting disables the button to help avoid
accidental duplicate paid requests, and returning to the form restores it.

## Performance

- Fetch balances in parallel, four unique credentials at a time. Duplicate key
  aliases remain visible but share one balance request.
- Release PHP's session lock before provider calls, so a balance refresh does not
  lock other requests from the same user on a server with available workers.
- Reuse the connection for device lookups and optional model information.
- No automatic retries or cached Find My results. A timeout may still incur a
  provider charge; retrying is an explicit user action.

The provider determines lookup latency, pricing, and IP authorization. Parallel
balance loading reduces local waiting, but does not guarantee faster device
lookups. Account-specific observations and live device samples stay local.

## Command line

```sh
php check.php --imei=YOUR_IMEI --key=API_KEY_1
php check.php --sn=YOUR_SERIAL --key=API_KEY_1
php check.php --imei=YOUR_IMEI --key=API_KEY_1 --model
php check.php --balance --key=API_KEY_1
```

Commands return JSON and exit with code 1 on failed or inconclusive Find My checks.
`--key` takes a configured name, never the secret itself. If omitted, it uses the
first configured key. CLI checks do not require a browser login. Each live device
check may charge the selected account; offline tests do not contact the provider.

## Code

- `config.php`: configuration loading.
- `IfreeClient.php`: shared request handling, structured Find My parsing, and
  concurrent balances.
- `checks.php`: identifier validation, deduplication, and batch orchestration.
- `api2.php`: authenticated form/API controller; `?format=json` returns JSON.
- `auth.php`: shared login guard and HTML escaping.
- `results.php` and `app.css`: result rendering and shared styling.
- `check.php`: CLI entry point.

Verification scripts, fixtures, reports, API keys, and live device test data are
kept local and excluded from version control.
