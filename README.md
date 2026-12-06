# Turvey 2.5 — Doctor Appointment Management

A legacy PHP/MySQL doctor appointment-management project with separate administrator, doctor and patient workflows.

> **Status:** Legacy learning project. The checked-in Dockerfile uses PHP 7.3, which is end-of-life. The Docker Compose file contains weak development credentials and must not be exposed or reused in production. This project is not presented as production-ready.

## Main workflows

- **Administrator:** manage doctors, schedules, sessions and patient bookings
- **Doctor:** view appointments and scheduled sessions, manage account details
- **Patient:** register, book appointments and review bookings

## Technology

- PHP with Apache
- MySQL / MariaDB
- Docker and Docker Compose configuration
- SQL schema: `SQL_Database_edoc.sql`

## Local setup

The repository includes both a Docker configuration and a traditional XAMPP-oriented setup. Review the configuration before starting services.

### Docker (development only)

```bash
docker compose up --build
```

The web service is configured for `http://localhost:8080`. The compose file exposes the database port and defines development credentials. Run this only on a trusted local machine; replace all credentials, restrict network exposure and use supported runtime images before any deployment.

### XAMPP

1. Install XAMPP with Apache, PHP and MariaDB/MySQL.
2. Place the project under the local `htdocs` directory.
3. Create a database named `edoc`.
4. Review and import `SQL_Database_edoc.sql`.
5. Update `connection.php` to use a dedicated local database account.
6. Open the project through the local Apache server.

## Demo accounts

The repository's legacy README lists shared demo accounts with the password `123`. Treat them as local demonstration credentials only. Do not use them on an internet-facing deployment; remove or reset seeded demo users and require unique passwords.

## Security and maintenance

Before using this code with real users:

- Upgrade the PHP runtime and dependencies to supported versions.
- Move database credentials out of source code and use environment-based configuration.
- Replace default database credentials and do not expose the database port publicly.
- Review authentication, authorization, password hashing, CSRF protection, SQL query parameterization and session handling.
- Add database migrations, automated tests and a documented backup/restore process.
- Replace the placeholder `SECURITY.md` with a real vulnerability-reporting process.

## Validation

No current PHP compatibility check, automated test run or security assessment is claimed by this README.
