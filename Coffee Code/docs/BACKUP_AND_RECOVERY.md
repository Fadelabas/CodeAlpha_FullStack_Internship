# Backup and recovery

Back up MySQL and `storage/app/public` together on an encrypted off-site daily/weekly rotation. Regularly restore into a non-production environment and run the smoke checklist.

To recover: enter maintenance mode; restore matching database and storage snapshots; verify secrets and `APP_URL`; install dependencies; run migrations, storage linking, asset build, and caches; smoke-test; then leave maintenance mode.

Tokens survive hostname changes, but QR sheets need reprinting. If a token is exposed or misassigned, regenerate that table and immediately reprint it.
