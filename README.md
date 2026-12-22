# CricLearn — Interactive Cricket Training Platform

A full-stack web application built with PHP, MySQL, and DomPDF for learning cricket fundamentals, analyzing batting/bowling/fielding mechanics, practicing interactive fielding placements, and earning quiz certificates.

## Features

- **Structured Learning Modules**: Guides covering cricket rules, pitch anatomy, batting, bowling, and fielding techniques.
- **Video Lesson Library**: Supports both YouTube embeds and Google Drive video integration with watch-progress tracking and bookmarks.
- **Interactive Fielding Positions Trainer**: Visual field map and strategic set explorer for bowling styles and match phases.
- **Player Showcase**: Profiles of international players and signature techniques.
- **Assessments & PDF Certificates**: Interactive quizzes with score tracking, leaderboard, and automated DomPDF certificate generation.
- **Community Q&A Forum**: Student discussion board with admin moderation.
- **Admin Dashboard**: Full CRUD management for modules, videos, players, fielding sets, quiz questions, and results.

## Tech Stack

- **Backend**: PHP 8+, PDO (MySQL)
- **PDF Generation**: DomPDF (`composer.json`)
- **Frontend**: HTML5, CSS3, Vanilla JavaScript

## Setup

1. Clone the repository and install PHP dependencies:
   ```bash
   composer install
   ```
2. Create a MySQL database (default: `criclearn`) and import `database/criclearn.sql`, or let `config/db.php` auto-initialize core tables.
3. Configure database and SMTP settings via environment variables (`DB_HOST`, `DB_NAME`, `DB_USER`, `DB_PASS`, `SMTP_HOST`, `SMTP_PORT`, `SMTP_USER`, `SMTP_PASS`) or update `config/db.php` and `config/mail.php`.
4. Serve the project using Apache/XAMPP/Laragon or PHP's built-in server:
   ```bash
   php -S localhost:8000
   ```
