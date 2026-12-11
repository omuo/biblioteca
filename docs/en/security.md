# Security, accounts and roles

## Accounts
- There is no public sign-up. Accounts are created by a **general administrator**, either with a temporary password that must be changed at first login, or by email invitation (the person picks their own password via a link).
- Passwords: at least 12 characters with letters and numbers. Login is limited to 5 attempts per username+IP.
- Login uses **username or email**; library members are added by username.
- Each user chooses their interface language (es/en) in their profile.

## Mandatory TOTP
- After the password, every account must set up TOTP (authenticator app) before using anything else. The secret is stored **encrypted** and codes cannot be reused.
- 10 one-time **recovery codes** (stored hashed, shown once; users can regenerate them by confirming their password).
- **Administrative reset**: a general administrator (never on their own account) enters their password and a mandatory reason; the secret and codes are wiped and the person must set up again at next login. It is recorded in the audit log with the reason.
- Optional setting "Also require TOTP for readers" (on by default = mandatory for everyone). Turning it off only exempts people who are solely readers.

## Roles
| Role | Scope |
|---|---|
| General administrator | Accounts, libraries (create/delete), settings, audit log, trash, TOTP reset. **Cannot see a library's catalogue** unless a member (but can manage its members, to appoint the first administrator). |
| Library administrator | Members (existing accounts) and catalogue of their library. At least one always remains. |
| Editor | Maintains the catalogue. |
| Reader | Read-only access. |

The **last general administrator** is protected (cannot be deactivated, demoted or deleted).

## Audit log and trash
- `audit_logs` records logins (and failures), TOTP events, account/library/member changes, settings and installation. Passwords, secrets and codes are never stored. General administrators see it under "Audit log"; library administrators see their library's entries.
- Deleted users and libraries go to the **trash** (`SoftDeletes`) and can be restored from "Trash". There is no automatic purge.

## Other measures
Security headers and a strict CSP (no inline scripts or styles), secure session cookies in production, CSRF protection, SMTP password stored encrypted, `.env` outside `public/`.
