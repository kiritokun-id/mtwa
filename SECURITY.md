# Security Policy

Please **do not** open a public issue for security vulnerabilities.
Report them privately through GitHub: *Security → Report a vulnerability*, including steps to reproduce and the affected version.

Hardening checklist for production: run behind HTTPS, replace every `CHANGE_ME` value in `.env`, set `DEVELOPMENT=DISABLE` when you are not deploying, enforce 2FA for admins, and restrict access (VPN / IP allow-list) if the UI is exposed publicly.
