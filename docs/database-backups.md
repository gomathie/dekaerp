# Database backups

Production runs on Supabase's free plan, which keeps no backups you can
restore. Every night at 01:30 UTC, the GitHub Actions workflow
`.github/workflows/db_backup.yml` dumps the database, encrypts it, and stores
it in a Cloudflare R2 bucket.

- **Where:** Cloudflare R2. That is a different company from Laravel Cloud
  and Supabase, so a restricted or closed account at either one does not take
  the backups with it.
- **What:** a `pg_dump` of the `public` schema in custom format, so it can be
  restored table by table.
- **Encryption:** age, with the owner's public key. The file is encrypted
  before it leaves the GitHub runner. Without the owner's private key, nobody
  can read a backup: not the repository's readers, and not Cloudflare.
- **Retention:** 14 nightly copies, plus the first of each month for 12
  months. An R2 lifecycle rule deletes the older ones.
- **Cost:** R2 is free up to 10 GB, and downloads cost nothing. GitHub Actions
  minutes are free for a public repository. The app on Laravel Cloud is never
  woken by this backup.

## One-time setup (owner)

Do not paste any key or connection string into a chat, an issue, a commit or
this file.

1. **Encryption key, on your own computer.**
   - Install age (`winget install FiloSottile.age`, or download it from
     github.com/FiloSottile/age).
   - Run `age-keygen -o deka-backup-key.txt`.
   - The line starting `# public key: age1...` is the public key.
   - Keep `deka-backup-key.txt` offline, for example in a password manager and
     on a USB stick. **If this file is lost, no backup can ever be opened.**
2. **R2 bucket.** In the Cloudflare dashboard:
   1. Go to R2 and create a bucket, for example `deka-db-backups`.
   2. Leave public access off.
   3. Under the bucket's settings, add these lifecycle rules:
      - prefix `daily/`: delete objects after 14 days;
      - prefix `monthly/`: delete objects after 365 days.
   4. Go to R2, then Manage API tokens, and create a token with **Object Read
      & Write**, limited to this bucket only.
   5. Note the token's Access Key ID and Secret Access Key, and the account's
      S3 endpoint (`https://<account-id>.r2.cloudflarestorage.com`).
3. **Database connection.** In Supabase:
   1. Go to Project Settings, then Database, then Connection string.
   2. Choose the **Session pooler** string (port 5432). GitHub runners cannot
      reach the IPv6-only direct connection.
   3. Fill in the database password.
4. **GitHub secrets.** In the repository, go to Settings, then Secrets and
   variables, then Actions, then New repository secret. Add these:
   - `BACKUP_DATABASE_URL`: the session pooler connection string.
   - `BACKUP_AGE_PUBLIC_KEY`: the `age1...` public key.
   - `BACKUP_R2_ACCESS_KEY_ID`: the R2 token's access key ID.
   - `BACKUP_R2_SECRET_ACCESS_KEY`: the R2 token's secret access key.
   - `BACKUP_R2_ENDPOINT`: the R2 S3 endpoint.
   - `BACKUP_R2_BUCKET`: the bucket name.
5. **First run.**
   1. Go to Actions, then Nightly database backup, then Run workflow.
   2. Check that a file appears under `daily/` in the bucket.

If a nightly run fails, GitHub emails the account that owns the workflow
schedule. A run also fails if the encrypted file is smaller than 100 KB,
because that means the dump was empty or broken. Nothing that small is stored.

## Restoring

Never restore over production without deciding it first. Restore into a copy,
check the copy, then switch.

1. Download a backup from the bucket, for example
   `daily/dekaerp-2026-12-27T013000Z.dump.age`.
2. Decrypt it on your own computer:
   `age --decrypt -i deka-backup-key.txt -o dekaerp.dump dekaerp-....dump.age`
3. Restore it into an empty PostgreSQL 17 database (a new Supabase project, or
   the local Sail database for a check):
   `pg_restore --no-owner --no-privileges --dbname "<target connection string>" dekaerp.dump`
4. Check the copy: sign in, open a few invoices, and compare record counts.
   Only then point the app (`DB_*` in Laravel Cloud) at it.
5. Delete the decrypted `dekaerp.dump` when you are done: it holds every
   client's data in plain form.
