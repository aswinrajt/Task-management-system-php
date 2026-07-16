# Task Management System API

Laravel JSON API for a role-based task management system. Built for consumption by a separate React frontend.

Related docs:

- [API_ENDPOINTS.md](API_ENDPOINTS.md) — full request/response examples
- [ARCHITECTURE.md](ARCHITECTURE.md) — system architecture, domain model, auth & authorization

## Requirements

- PHP 8.3+
- Composer
- MySQL (or SQLite for local/testing)

## Setup

```bash
composer install
cp .env.example .env
php artisan key:generate
```

Configure your database in `.env`, then run:

```bash
php artisan migrate --seed
php artisan serve
```

### Seeded users

| Email | Password | Role |
|-------|----------|------|
| admin@test.com | password | admin |
| head@test.com | password | head |
| user@test.com | password | user |

## Authentication

This API uses **Laravel Sanctum** bearer tokens.

**Headers for protected routes:**

```
Accept: application/json
Content-Type: application/json
Authorization: Bearer {token}
```

### Login

`POST /api/login`

```json
{
  "email": "user@test.com",
  "password": "password"
}
```

**Sample response:**

```json
{
  "user": {
    "id": 3,
    "name": "User",
    "email": "user@test.com",
    "role": "user"
  },
  "token": "1|xxxxxxxxxxxxxxxxxxxxxxxx"
}
```

### Register

`POST /api/register` — default role: `user`

```json
{
  "name": "John Doe",
  "email": "john@example.com",
  "password": "password",
  "password_confirmation": "password"
}
```

Use the returned token on protected requests:

```bash
curl http://localhost:8000/api/tasks \
  -H "Authorization: Bearer YOUR_TOKEN_HERE" \
  -H "Accept: application/json"
```

## API Endpoints

### Auth

| Method | Endpoint | Auth | Description |
|--------|----------|------|-------------|
| POST | `/api/register` | No | Register (default role: `user`) |
| POST | `/api/login` | No | Login and receive token |
| POST | `/api/logout` | Yes | Revoke current token |
| GET | `/api/me` | Yes | Current user profile |

### Tasks

| Method | Endpoint | Auth | Description |
|--------|----------|------|-------------|
| GET | `/api/tasks` | Yes | List visible, non-archived tasks |
| POST | `/api/tasks` | Yes | Create task |
| GET | `/api/tasks/{task}` | Yes | View task |
| PUT/PATCH | `/api/tasks/{task}` | Yes | Update task |
| DELETE | `/api/tasks/{task}` | Yes | Permanently delete (only if one assignee) |

**Status values:** `pending` | `in_progress` | `completed`

**Create task** — basic (any role):

```json
{
  "title": "Prepare monthly report",
  "description": "Compile sales data for March",
  "status": "pending",
  "due_date": "2026-07-25"
}
```

**Create with assignees** (`assignee_ids` — admin / head only):

```json
{
  "title": "Prepare monthly report",
  "description": "Compile sales data for March",
  "status": "pending",
  "due_date": "2026-07-25",
  "assignee_ids": [2, 3]
}
```

**Update examples:**

```json
{ "status": "in_progress" }
```

```json
{ "title": "Final report", "description": "Ready for review", "status": "in_progress", "due_date": "2026-07-30" }
```

Due date changes are restricted to owner / admin. Delete fails with `403` if the task has more than one assignee.

### Assignment

| Method | Endpoint | Auth | Description |
|--------|----------|------|-------------|
| POST | `/api/tasks/{task}/assignees` | Yes | Assign contributors (`user_ids[]`) |
| DELETE | `/api/tasks/{task}/assignees/{user}` | Yes | Remove contributor |

```json
{
  "user_ids": [2, 3]
}
```

Cannot remove the task owner.

### Archive

| Method | Endpoint | Auth | Description |
|--------|----------|------|-------------|
| GET | `/api/tasks/archived` | Yes | List archived tasks |
| POST | `/api/tasks/{task}/archive` | Yes | Archive task (owner/admin) |
| POST | `/api/tasks/{taskId}/restore` | Yes | Restore archived task |

### Users

| Method | Endpoint | Auth | Description |
|--------|----------|------|-------------|
| GET | `/api/users` | Yes | List users (admin/head only) |

Used for assignee dropdowns in the React UI.

## Quick Postman / cURL flow

1. **Login** → copy `token`
2. **Create task** with Bearer token
3. **Login as head** → assign users to the task
4. **Login as assignee** → update status
5. **Login as owner** → archive / restore / delete

```bash
# Login
curl -X POST http://localhost:8000/api/login \
  -H "Content-Type: application/json" \
  -H "Accept: application/json" \
  -d "{\"email\":\"head@test.com\",\"password\":\"password\"}"

# Create task
curl -X POST http://localhost:8000/api/tasks \
  -H "Content-Type: application/json" \
  -H "Accept: application/json" \
  -H "Authorization: Bearer YOUR_TOKEN" \
  -d "{\"title\":\"Demo task\",\"description\":\"Test\",\"status\":\"pending\",\"due_date\":\"2026-07-25\",\"assignee_ids\":[3]}"

# Update status
curl -X PATCH http://localhost:8000/api/tasks/1 \
  -H "Content-Type: application/json" \
  -H "Accept: application/json" \
  -H "Authorization: Bearer YOUR_TOKEN" \
  -d "{\"status\":\"in_progress\"}"
```

## Common error codes

| Code | Meaning |
|------|---------|
| 401 | Missing / invalid token |
| 403 | Not allowed for this role / task |
| 404 | Task or user not found |
| 422 | Validation failed (check `errors` in response) |

## React frontend integration

- API base URL: `http://localhost:8000/api`
- Set `CORS_ALLOWED_ORIGINS` in `.env` to your React dev URL (default includes `http://localhost:5173`)
- Send `Accept: application/json` on all requests
- Handle `401` (unauthenticated), `403` (forbidden), and `422` (validation errors)

## Running tests

```bash
php artisan test
```

## Design notes

**Many-to-many relationship:** Tasks and users are linked through the `task_user` pivot table with a `responsibility` column (`owner` or `contributor`). The task creator is stored as `owner_id` on `tasks` and also attached to the pivot as `owner`.

**Authorization:** Access is enforced with `TaskPolicy` and Laravel Sanctum (`auth:sanctum`). Users can only view tasks they own or are assigned to; admins have full access; heads can manage tasks they created.

**Business rules:** Validation lives in `UpdateTaskRequest` (due date changes, early completion). Delete restrictions are enforced in `TaskPolicy@delete` (cannot delete when multiple assignees exist). Archiving uses soft deletes and is excluded from the default task listing.

**Future improvement:** Add queued email notifications when users are assigned to a task, so contributors are alerted asynchronously without slowing API responses.
