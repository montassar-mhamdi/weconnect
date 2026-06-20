# WeConnect — Civic Collaboration Platform

A PHP MVC web platform for citizen participation — users create projects, submit proposals, take quizzes, and engage on a community forum.

## What it does

Three user roles (citizen, association, admin) interact through a shared platform. Citizens submit proposals that go through an admin validation workflow. Associations create collaborative projects with task management and real-time chat. Everyone can take quizzes, read blog posts, attend courses, and post on the forum. All major actions trigger HTML email notifications via PHPMailer.

## Tech stack

- **PHP 7.4+** — custom MVC framework, no external framework
- **MySQL** — 20+ relational tables
- **PDO** — all queries use prepared statements
- **PHPMailer** — SMTP email notifications (15+ notification types)
- **JavaScript / AJAX** — real-time chat polling, async interactions
- **HTML5 / CSS3** — responsive front office and back office

## Key features

- User auth with 2FA (6-digit code, 10-minute expiry)
- Project management with task assignment, participation, and real-time chat
- Citizen proposals with milestone tracking and admin validation workflow
- Content recommendation engine based on user interests
- Course system with PDF/video upload and sponsor approval workflow
- Quiz builder with scoring and statistics
- Community forum with posts, comments, likes, retweets, follow/unfollow
- Blog with moderated comments, view counters, and donation system
- Admin dashboard with user management (block/unblock, role changes)

## Security

Password hashing (bcrypt), CSRF protection, SQL injection prevention (prepared statements), XSS protection (`htmlspecialchars` throughout), 2FA on login.

## What I learned / what was hard

Building a full MVC router from scratch in plain PHP — `index.php` dispatches 80+ routes based on the `action` parameter. The recommendation engine was the most interesting part: it filters proposals by user history and trending activity without any external library.

## How to run

**Prerequisites:** PHP 7.4+, MySQL 5.7+, Apache (XAMPP/WAMP or equivalent)

```bash
git clone https://github.com/montassar-mhamdi/weconnect.git
cd weconnect
```

1. Create a MySQL database named `weconnect`
2. Import `config/weconnect.sql`
3. Update `config/database.php` with your DB credentials
4. Update `services/MailService.php` with your SMTP credentials
5. Place the project in your web server root (`htdocs` or `www`)
6. Visit `http://localhost/weconnect/`
