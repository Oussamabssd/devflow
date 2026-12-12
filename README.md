# DevFlow

**DevFlow** is a full-stack project and task management platform designed to help teams organize projects, collaborate, and track their work efficiently.

The project is being developed as a production-oriented SaaS application, with a focus on clean architecture, security, multi-tenancy, testing, and maintainability.

## Technology Stack

| Layer           | Technology                 |
| --------------- | -------------------------- |
| Frontend        | Next.js, React, TypeScript |
| Styling         | Tailwind CSS               |
| Backend         | Laravel 13, PHP 8.4        |
| API             | REST API                   |
| Database        | PostgreSQL 16              |
| Authentication  | Laravel Sanctum            |
| Infrastructure  | Docker, Docker Compose     |
| Version Control | Git, GitHub                |

## Architecture

DevFlow follows a frontend/backend separation:

```text
Browser
   |
   v
Next.js Frontend (Port 3000)
   |
   v
Laravel REST API (Port 8000)
   |
   v
PostgreSQL Database (Port 5433 on host)
```

All application services run inside Docker containers.

## Project Structure

```text
devflow/
├── backend/       # Laravel REST API
├── frontend/      # Next.js application
├── docker/        # Docker-related configuration
├── docs/
│   ├── api/
│   ├── architecture/
│   └── database/
├── docker-compose.yml
├── .env.example
├── .gitignore
└── README.md
```

## Getting Started

### Prerequisites

- Git
- Docker Engine
- Docker Compose

PHP, Composer, Node.js, and npm do not need to be installed locally for the normal Docker development workflow.

### 1. Clone the repository

```powershell
git clone https://github.com/Oussamabssd/devflow.git
cd devflow
```

### 2. Configure environment variables

Create the root environment file:

```powershell
Copy-Item .env.example .env
```

Create the Laravel environment file:

```powershell
Copy-Item backend/.env.example backend/.env
```

Configure your local PostgreSQL credentials in the root `.env`.

### 3. Start the application

```powershell
docker compose up --build -d
```

### 4. Generate the Laravel application key

```powershell
docker compose exec backend php artisan key:generate
```

### 5. Run Laravel migrations

```powershell
docker compose exec backend php artisan migrate
```

### 6. Access the services

- Frontend: http://localhost:3000
- Backend: http://localhost:8000
- Laravel health endpoint: http://localhost:8000/up
- PostgreSQL: localhost:5433

## Development Commands

Start services:

```bash
docker compose up -d
```

View service status:

```bash
docker compose ps
```

View logs:

```bash
docker compose logs -f
```

Run Laravel commands:

```bash
docker compose exec backend php artisan <command>
```

Stop services without deleting database data:

```bash
docker compose stop
```

## Planned Features

- Authentication and user management
- Multi-tenant organizations and memberships
- Role-based access control
- Project and team management
- Task management and Kanban boards
- Comments and activity history
- Notifications and dashboards
- Testing and CI/CD

## Development Status

**Phase 1 — Project Foundation**

- [x] Monorepo structure
- [x] Git and GitHub configuration
- [x] Next.js frontend initialization
- [x] Laravel backend initialization
- [x] Docker Compose environment
- [x] PostgreSQL integration
- [x] Laravel Sanctum installation

**Upcoming phases:** Database design, authentication, multi-tenancy, core application features, automated testing, and CI/CD.

---

This project is actively developed as a full-stack engineering portfolio project.
