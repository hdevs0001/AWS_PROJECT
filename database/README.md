# CloudMart database setup

The application code expects a MySQL database named `cloudmart`. The demo seeder in `setup.php` only inserts sample records; it does not create the application's tables.

## 1. Create the database (once on RDS)

Connect to the RDS MySQL server and run:

```sql
CREATE DATABASE IF NOT EXISTS cloudmart
  CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
```

## 2. Import the schema (once)

From the project root on an EC2 instance:

```bash
mysql -h YOUR_RDS_ENDPOINT -u YOUR_DB_USER -p cloudmart < database/schema.sql
```

The schema uses `CREATE TABLE IF NOT EXISTS`; importing it again does not drop existing tables or records.

## 3. Create the first administrator (once)

Make sure the local `rds_credentials.php` exists and is readable by the current shell user, then run:

```bash
php database/create_admin.php
```

Enter an admin name, email, and a strong password when prompted. The script is CLI-only and refuses to overwrite an existing admin.

## 4. Seed demo content (optional)

Sign in at `/admin/login.php`, then open `/setup.php` and submit the demo-data form. The seeder is designed to run once and does not create duplicate demo records.

## Important

- Do not commit `rds_credentials.php`; it contains database secrets and is intentionally ignored by Git.
- Import the schema only once per shared RDS database. Both EC2 instances use the same RDS database, so they do not need separate schema imports.
- Do not run `DROP DATABASE` or delete existing tables to fix a deployment.
- Remove `setup.php` from the web server after demo seeding is complete.
