# Architecture & System Design

Detailed architecture documentation for the **Task Management System API** — a Laravel JSON API consumed by a separate React frontend.

Related docs:

- [README.md](README.md) — setup, endpoint overview, curl examples
- [API_ENDPOINTS.md](API_ENDPOINTS.md) — full request/response samples

---

## 1. High-level overview

This project is an **API-only** Laravel application. There is no Blade UI. Clients authenticate with **Laravel Sanctum personal access tokens** (Bearer tokens) and call `/api/*` endpoints.

```mermaid
flowchart LR
  React[React frontend] -->|HTTPS JSON + Bearer token| API[Laravel API]
  API --> Auth[Sanctum tokens]
  API --> Policy[TaskPolicy]
  API --> DB[(MySQL / SQLite)]
```

| Layer | Responsibility |
|-------|----------------|
| `routes/api.php` | HTTP routing, Sanctum middleware |
| `Http/Controllers/Api/*` | Thin orchestration, authorization calls, JSON responses |
| `Http/Requests/*` | Input validation and business-rule checks |
| `Http/Resources/*` | Consistent API response shaping |
| `Policies/TaskPolicy` | Role- and ownership-based authorization |
| `Models` + `Enums` | Domain state and relationships |
| Database | Users, tasks, pivot assignments, tokens |

---

## 2. Directory structure (application code)

```
app/
├── Enums/
│   ├── Role.php              # admin | head | user
│   ├── TaskStatus.php        # pending | in_progress | completed
│   └── Responsibility.php    # owner | contributor (pivot)
├── Http/
│   ├── Controllers/Api/
│   │   ├── AuthController.php
│   │   ├── TaskController.php
│   │   ├── TaskAssigneeController.php
│   │   └── UserController.php
│   ├── Requests/
│   │   ├── Api/LoginRequest.php
│   │   ├── RegisterRequest.php
│   │   ├── StoreTaskRequest.php
│   │   ├── UpdateTaskRequest.php
│   │   └── AssignTaskAssigneesRequest.php
│   └── Resources/
│       ├── TaskResource.php
│       └── UserResource.php
├── Models/
│   ├── User.php
│   └── Task.php
└── Policies/
    └── TaskPolicy.php

routes/
├── api.php                   # All product endpoints
├── web.php                   # Minimal JSON root at /
└── console.php

database/
├── migrations/               # Schema
├── factories/                # UserFactory, TaskFactory
└── seeders/                  # UserSeeder (admin/head/user)
```

---

## 3. Request lifecycle

```mermaid
sequenceDiagram
  participant Client
  participant Route as routes/api.php
  participant MW as auth:sanctum
  participant Ctrl as Api Controller
  participant Form as FormRequest
  participant Pol as TaskPolicy
  participant Model as Eloquent
  participant Res as API Resource

  Client->>Route: HTTP request + Bearer token
  Route->>MW: Authenticate token
  MW->>Ctrl: Authenticated User
  Ctrl->>Form: Validate input (when applicable)
  Ctrl->>Pol: authorize(...)
  Pol-->>Ctrl: allow / deny
  Ctrl->>Model: Query / mutate
  Model-->>Ctrl: Domain result
  Ctrl->>Res: Transform
  Res-->>Client: JSON response
```

Key bootstrap behavior ([`bootstrap/app.php`](bootstrap/app.php)):

- API routes prefixed with `/api`
- `statefulApi()` enabled (Sanctum SPA-friendly middleware stack available)
- Exceptions for `api/*` always render as JSON

---

## 4. Authentication (Sanctum)

### Mechanism

- Uses `Laravel\Sanctum\HasApiTokens` on `User`
- Login / register create a personal access token named `api-token`
- Protected routes use middleware `auth:sanctum`
- Logout deletes the **current** access token only

### Auth endpoints

| Action | Route | Notes |
|--------|-------|-------|
| Register | `POST /api/register` | Always creates role `user` |
| Login | `POST /api/login` | Returns `{ user, token }` |
| Logout | `POST /api/logout` | Requires token |
| Me | `GET /api/me` | Current user profile |

Tokens are stored in `personal_access_tokens`. Clients send:

```
Authorization: Bearer {plainTextToken}
Accept: application/json
```

### CORS

Configured in [`config/cors.php`](config/cors.php):

- Paths: `api/*`, `sanctum/csrf-cookie`
- Origins from `CORS_ALLOWED_ORIGINS` (defaults include Vite/React ports)
- Explicit methods including `PATCH` (avoids preflight issues with `*`)
- `supports_credentials` is `false` (Bearer-token style, not cookie session)

---

## 5. Domain model

### Entity-relationship diagram

```mermaid
erDiagram
  users ||--o{ tasks : owns
  users ||--o{ task_user : assigned
  tasks ||--o{ task_user : has
  users ||--o{ personal_access_tokens : has

  users {
    bigint id PK
    string name
    string email
    string password
    string role
    timestamp email_verified_at
  }

  tasks {
    bigint id PK
    string title
    text description
    enum status
    date due_date
    bigint owner_id FK
    timestamp deleted_at
  }

  task_user {
    bigint id PK
    bigint task_id FK
    bigint user_id FK
    enum responsibility
  }
```

### Users

- Roles: `admin`, `head`, `user` ([`Role`](app/Enums/Role.php) backed enum)
- Helpers: `isAdmin()`, `isHead()`, `isElevated()` (admin or head)
- Relations:
  - `ownedTasks()` — tasks where `owner_id = user.id`
  - `tasks()` — many-to-many via `task_user`

### Tasks

- Soft deletes (`deleted_at`) = **archive** (not permanent delete)
- Permanent delete uses `forceDelete()`
- Status enum: `pending`, `in_progress`, `completed`
- `owner_id` is the creator; also mirrored on pivot as responsibility `owner`

### Pivot: `task_user`

| Column | Meaning |
|--------|---------|
| `task_id` / `user_id` | Unique pair |
| `responsibility` | `owner` or `contributor` |

Important helpers on `Task`:

| Method | Purpose |
|--------|---------|
| `isOwnedBy($user)` | Compares `owner_id` |
| `isAssignedTo($user)` | Exists on pivot |
| `assigneeCount()` | Pivot row count |
| `visibleTo($user)` | Query scope for list/archive |
| `attachOwner($user)` | Pivot row with `owner` |
| `attachContributors($ids)` | Pivot rows with `contributor` (skips owner id) |

### Dual ownership representation

When a task is created:

1. `tasks.owner_id` = creator
2. Pivot row attached with `responsibility = owner`

Contributors are additional pivot rows with `responsibility = contributor`. The owner pivot row **cannot** be removed via the assignee delete endpoint.

---

## 6. Roles and authorization matrix

Authorization is centralized in [`TaskPolicy`](app/Policies/TaskPolicy.php). Controllers call `$this->authorize(...)` (or FormRequest `can(...)`).

| Ability | Admin | Head | User |
|---------|-------|------|------|
| View any / list | All tasks | Own + assigned | Own + assigned |
| View one | Always | Own or assigned | Own or assigned |
| Create | Yes | Yes | Yes |
| Update fields | Always | Own tasks only | Own or assigned |
| Update status | Always | Own tasks only | Own or assigned |
| Assign users | Always | Own tasks only | No |
| Archive / restore | Always | Own tasks only | Own tasks only |
| Permanent delete | If ≤1 assignee | Own + ≤1 assignee | Own + ≤1 assignee |
| List users (`GET /users`) | Yes | Yes | No |

### Extra business rules (beyond policy)

Enforced in [`UpdateTaskRequest`](app/Http/Requests/UpdateTaskRequest.php):

1. **Due date** — only owner or admin may change `due_date`
2. **Early completion** — regular users cannot set `status = completed` before the due date; owner / admin / head can
3. **Status permission** — uses `updateStatus` policy ability

Enforced in [`StoreTaskRequest`](app/Http/Requests/StoreTaskRequest.php):

- `assignee_ids` is only accepted for elevated roles (admin/head)

Enforced in [`TaskAssigneeController`](app/Http/Controllers/Api/TaskAssigneeController.php):

- Cannot remove a user with pivot `responsibility = owner`

---

## 7. Controllers and responsibilities

### `AuthController`

Register, login, logout, me. No task domain logic.

### `TaskController`

| Method | Behavior |
|--------|----------|
| `index` | Non-archived tasks `visibleTo` user, paginated (15), with owner/users |
| `store` | DB transaction: create → attach owner → optional contributors |
| `show` | Authorize view, load relations |
| `update` | Validated fields only (authorization in FormRequest) |
| `destroy` | Authorize delete → `forceDelete()` |
| `archived` | Soft-deleted tasks, same visibility rules |
| `archive` | Soft delete |
| `restore` | Find trashed by id → restore |

### `TaskAssigneeController`

| Method | Behavior |
|--------|----------|
| `store` | Attach contributors (`user_ids`) after request authorization |
| `destroy` | Remove contributor; block owner removal |

### `UserController`

- `index` — paginated user list (50) for assignee pickers; elevated roles only

---

## 8. API resources (response shape)

### `UserResource`

Typical fields: `id`, `name`, `email`, `role`, timestamps (as implemented).

### `TaskResource`

```json
{
  "id": 1,
  "title": "...",
  "description": "...",
  "status": "pending",
  "due_date": "2026-07-25",
  "owner_id": 2,
  "owner": { "...": "UserResource when loaded" },
  "assignees": [
    {
      "id": 2,
      "name": "...",
      "email": "...",
      "responsibility": "owner"
    }
  ],
  "archived_at": null,
  "created_at": "...",
  "updated_at": "..."
}
```

`archived_at` maps from Eloquent `deleted_at` (soft delete).

---

## 9. Routing map

All product routes live in [`routes/api.php`](routes/api.php) under prefix `/api`.

```
POST   /api/register
POST   /api/login

[auth:sanctum]
POST   /api/logout
GET    /api/me
GET    /api/users
GET    /api/tasks
POST   /api/tasks
GET    /api/tasks/archived
GET    /api/tasks/{task}
PUT    /api/tasks/{task}
PATCH  /api/tasks/{task}
DELETE /api/tasks/{task}
POST   /api/tasks/{task}/archive
POST   /api/tasks/{taskId}/restore
POST   /api/tasks/{task}/assignees
DELETE /api/tasks/{task}/assignees/{user}
```

[`routes/web.php`](routes/web.php) only exposes `GET /` as a small JSON identification payload.

Health check: `GET /up`.

---

## 10. Data flow examples

### Create task with assignees (admin/head)

```mermaid
flowchart TD
  A[POST /api/tasks] --> B[StoreTaskRequest validates]
  B --> C[authorize create]
  C --> D[DB transaction]
  D --> E[Insert tasks row]
  E --> F[attachOwner pivot]
  F --> G{assignee_ids?}
  G -->|yes| H[attachContributors]
  G -->|no| I[Load relations]
  H --> I
  I --> J[TaskResource 201]
```

### Archive vs delete

| Action | Eloquent | Visible in `GET /tasks` | Visible in `GET /tasks/archived` |
|--------|----------|-------------------------|----------------------------------|
| Archive | `delete()` (soft) | No | Yes |
| Restore | `restore()` | Yes | No |
| Delete | `forceDelete()` | Gone permanently | Gone permanently |

Permanent delete is blocked when `assigneeCount() > 1` (must remove contributors first, or keep the task archived).

---

## 11. Testing strategy

Tests use **Pest** + `RefreshDatabase` + Sanctum acting-as helpers ([`tests/Pest.php`](tests/Pest.php)).

| Suite | Covers |
|-------|--------|
| `tests/Feature/Api/AuthTest.php` | Register, login, logout, me, token auth |
| `tests/Feature/Api/TaskTest.php` | CRUD, visibility, assign, archive, restore, policies |
| `tests/Feature/ExampleTest.php` | Root JSON payload |

Helpers:

- `createUser($role)`
- `actingAsApi($user)`
- `createTaskFor($owner)`
- `assignContributor($task, $user)`

Run:

```bash
php artisan test
```

---

## 12. Configuration & environment

| Variable | Purpose |
|----------|---------|
| `DB_*` | Database connection |
| `CORS_ALLOWED_ORIGINS` | Allowed React origins (comma-separated) |
| `SANCTUM_STATEFUL_DOMAINS` | Domains for cookie-based SPA mode if used |
| `APP_URL` | Base URL for generated links |

Seeded demo accounts (password `password`): `admin@test.com`, `head@test.com`, `user@test.com`.

---

## 13. Design decisions

1. **API-only** — frontend is external; no Blade/Vite in this repo.
2. **Sanctum tokens** — simple Bearer auth for SPA/mobile clients.
3. **Policy-first authorization** — keeps controllers thin and rules testable.
4. **Soft delete = archive** — reversible hide without a separate `archived` flag.
5. **Owner on both column and pivot** — fast ownership checks via `owner_id`, full assignee list via pivot.
6. **Validation in FormRequests** — complex update rules (due date, early complete) stay out of controllers.
7. **API Resources** — stable JSON contract for the React client.

---

## 14. Future improvements (noted)

- Queued email notifications when users are assigned to a task
- Optional finer-grained permissions / audit log for admin actions
- Rate limiting on auth endpoints for production hardening

---

## 15. Quick reference: who can do what on a task

Assume task owned by **Head H**, with contributor **User U**, and **Admin A**.

| Action | A | H | U | Other user |
|--------|---|---|---|------------|
| View | Yes | Yes | Yes | No |
| Edit title | Yes | Yes | Yes | No |
| Change due date | Yes | Yes | No | No |
| Complete early | Yes | Yes | No | No |
| Assign people | Yes | Yes | No | No |
| Archive | Yes | Yes | No* | No |
| Force delete (solo assignee) | Yes | Yes | No* | No |

\*Archive/delete require ownership (or admin). A regular user who is only a contributor cannot archive or permanently delete.
