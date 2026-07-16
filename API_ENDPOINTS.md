# API Endpoints & Sample Request Bodies

Base URL: `http://localhost:8000/api`

**Headers for all protected routes:**

```
Accept: application/json
Content-Type: application/json
Authorization: Bearer {token}
```

**Seeded test users** (password: `password`):

| Email | Role |
|-------|------|
| admin@test.com | admin |
| head@test.com | head |
| user@test.com | user |

---

## 1. Auth

### Register

`POST /api/register` — No auth required

```json
{
  "name": "John Doe",
  "email": "john@example.com",
  "password": "password",
  "password_confirmation": "password"
}
```

### Login

`POST /api/login` — No auth required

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

### Logout

`POST /api/logout` — Auth required

No body.

### Me (current user)

`GET /api/me` — Auth required

No body.

---

## 2. Tasks

### List tasks (non-archived)

`GET /api/tasks` — Auth required

No body.

### Create task

`POST /api/tasks` — Auth required

**Basic (any role):**

```json
{
  "title": "Prepare monthly report",
  "description": "Compile sales data for March",
  "status": "pending",
  "due_date": "2026-07-25"
}
```

**With assignees (admin / head only):**

```json
{
  "title": "Prepare monthly report",
  "description": "Compile sales data for March",
  "status": "pending",
  "due_date": "2026-07-25",
  "assignee_ids": [2, 3]
}
```

**Status values:** `pending` | `in_progress` | `completed`

### Show task

`GET /api/tasks/{task}` — Auth required

No body. Example: `GET /api/tasks/1`

### Update task

`PUT /api/tasks/{task}` or `PATCH /api/tasks/{task}` — Auth required

**Update title / description:**

```json
{
  "title": "Updated report title",
  "description": "Updated notes"
}
```

**Update status only:**

```json
{
  "status": "in_progress"
}
```

**Mark completed:**

```json
{
  "status": "completed"
}
```

**Change due date (owner / admin only):**

```json
{
  "due_date": "2026-08-01"
}
```

**Full update:**

```json
{
  "title": "Final report",
  "description": "Ready for review",
  "status": "in_progress",
  "due_date": "2026-07-30"
}
```

### Delete task (permanent)

`DELETE /api/tasks/{task}` — Auth required

No body. Fails with 403 if the task has more than one assignee.

---

## 3. Assignees

### Assign users (admin / head on own tasks)

`POST /api/tasks/{task}/assignees` — Auth required

```json
{
  "user_ids": [2, 3]
}
```

### Remove assignee

`DELETE /api/tasks/{task}/assignees/{user}` — Auth required

No body. Example: `DELETE /api/tasks/1/assignees/3`  
Cannot remove the task owner.

---

## 4. Archive

### List archived tasks

`GET /api/tasks/archived` — Auth required

No body.

### Archive task (owner / admin)

`POST /api/tasks/{task}/archive` — Auth required

No body. Example: `POST /api/tasks/1/archive`

### Restore archived task (owner / admin)

`POST /api/tasks/{taskId}/restore` — Auth required

No body. Example: `POST /api/tasks/1/restore`

---

## 5. Users

### List users (admin / head only)

`GET /api/users` — Auth required

No body. Used for assignee dropdowns in the React UI.

---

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

---

## Common error codes

| Code | Meaning |
|------|---------|
| 401 | Missing / invalid token |
| 403 | Not allowed for this role / task |
| 404 | Task or user not found |
| 422 | Validation failed (check `errors` in response) |
