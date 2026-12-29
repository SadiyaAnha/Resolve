
# Campus Issue Reporting & Resolution Management System

CSE470 project. Students report campus problems, admins assign them to staff, staff update
their progress, and everyone involved gets in-app notifications.

The project includes the existing reporting, assignment, discussion and moderation work, plus Feature 18 (hidden content management), structured campus locations, and SLA deadlines/escalation.

## Technology

- Language: PHP 8.2 or newer
- Framework: Laravel 12 (MVC)
- Frontend: Blade (HTML), CSS and small vanilla JavaScript interactions; no frontend build step
- Database: SQLite by default, MySQL supported
- Third-party packages: only Laravel's defaults

## Setup

```bash
composer install
cp .env.example .env
php artisan key:generate
php artisan migrate:fresh --seed
php artisan serve
```

Open http://127.0.0.1:8000. With SQLite, create an empty `database/database.sqlite` file first
if it does not exist.

## Demo accounts

The password for every account is `password` except Admin, Admin password is 1234. They are for local use only.

| Role | Email |
|---|---|
| Student | student@campus.test |
| Student | student2@campus.test |
| Staff | staff@campus.test |
| Staff | staff2@campus.test |
| Admin | admin@gmail.com |

## Tests

```bash
php artisan test
```


## Report overlay and admin direct delete (Feature 19)

- The Report button opens an overlay asking for a title (3 to 120 characters) and a description (10 to
  1000 characters). Admins read both on the report, and on the hidden post or comment page.
- "Your comment has been hidden" opens that comment in the discussion, unless the post is hidden too.
  "Your post has been hidden" opens the hidden post. Notifications about deleted posts lead nowhere.
- Admins have a three-dots menu next to every post on the All issues board, and next to the post and
  every comment in a discussion. Delete asks for a reason (5 to 180 characters), which is sent to the
  author. Deleting a comment also deletes its replies.

## Direct contact (Feature 22)

- Students can message any other student or staff member, from the Messages page or from a profile.
- Staff can reply to students who wrote to them, but cannot start a conversation. Admins take no part.
- Messages has an unread count. Opening a conversation marks the other person's messages as read.
- Limitation: new messages appear when the page is loaded again; there is no live update.

## Location hierarchy

Issue locations are stored as Campus → Building → Floor → Room foreign-key relationships.
The legacy `location_details` value is retained for existing records and legacy callers. New
reports created through the form use the structured hierarchy and save a breadcrumb for display.

## SLA rules

SLA policies are stored in `sla_policies` by `category_text` and severity tier. A category-specific
policy is preferred, then a default policy for the severity tier. If no seeded/configured policy
exists, the application fallback is: Low 24h/7d, Medium 8h/3d, High 2h/1d, Critical 30m/6h
(response/resolution).

The current schema has `student`, `staff`, and `admin` roles, with no separate manager or supervisor
role. Therefore, admins are the supervisor recipients for escalation notices. Severity 3 (High)
and 4 (Critical) are treated as high priority; this is the severity field, not the vote-based board
rank. The first legitimate response is recorded when an admin assigns/reassigns staff or when
staff/admin changes the issue status. Escalation level 1 begins at the deadline; level 2 begins
24 hours after that deadline. A unique `(issue_id, deadline_type, level)` key prevents duplicate
notifications/audit entries.

The scheduled command is registered hourly:

```bash
php artisan schedule:list
php artisan sla:check-escalations
```

The scheduler must be running in the deployment environment (for example, via Laravel's scheduler
cron entry) for automatic escalation checks.
