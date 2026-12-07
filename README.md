# Medis — Neon PostgreSQL

1. Run `database/supabase_schema.sql` in the **Neon SQL Editor**.
2. Fill `.env` using the host, port, database, role, and password displayed in **Neon Console > Connect**. Leave `DB_SSLMODE=require`.
3. Enable PHP extensions `pgsql` and `pdo_pgsql`; `mysqli` alone cannot connect to Supabase.
4. In this project folder run `php -S localhost:8000`, then open `http://localhost:8000`.

Initial login: `admin` / `admin123`. Change or remove this account after logging in.

The MariaDB dump was not used directly because it stored plaintext passwords and duplicate usernames. The included PostgreSQL schema uses password hashes, identity keys, uniqueness rules, relational foreign keys, and data checks.
