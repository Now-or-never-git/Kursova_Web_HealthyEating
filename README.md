
# Healthy Eating Advice

A blog with advice and recommendations on healthy eating.

## Features

For readers (no registration needed):

- list of published posts with pagination;
- search by post title or tag name, filters by category and tag;
- post page with share buttons;
- reviews with a rating from 1 to 5;
- comments with replies;
- review statistics page.

For authors (after sign-up or sign-in):

- create, edit and delete their own posts, with image upload;
- manage categories and tags;
- moderate reviews and delete comments on their own posts;
- check that `data/comments.json` matches the database and synchronize it.

## Project Information

- Framework: Yii2 Basic
- Backend: PHP 8.2 or newer
- Database: MySQL or MariaDB
- Version control: Git / GitHub

## Installation

Requirements: PHP 8.2+ (with `pdo_mysql`, `mbstring` and `fileinfo`), Composer and MySQL or MariaDB (for example, from XAMPP).

1. Clone the repository.

2. Install dependencies:

       composer install

3. Copy `config/db.example.php` to `config/db.php` and set your database credentials.

4. Create the database in one of two ways.

   **Option A: SQL dump.** Import `db/healthy_blog.sql` (for example, in phpMyAdmin). It creates the `healthy_blog` database with demo data.
   Warning: importing it again deletes all existing data in this database.

   **Option B: migrations.** Create an empty `healthy_blog` database with the `utf8mb4` character set, then run:

       php yii migrate

5. Start the development server:

       php -S localhost:8080 -t web

6. Open http://localhost:8080

## Testing

The project uses Codeception. Tests run against a separate `healthy_blog_test` database, so the main database is not affected. Login and password are taken from `config/db.php`.

### First-time setup

1. Create an empty `healthy_blog_test` database with the `utf8mb4_unicode_ci` collation (for example, in phpMyAdmin).

2. Apply migrations to the test database:

       php tests/Support/bin/yii migrate --interactive=0

   Run this command again whenever new migrations are added.

3. Generate the Codeception support classes:

       php vendor/bin/codecept build

### Running tests

Make sure MySQL is running, then run all unit and functional tests:

    php vendor/bin/codecept run -s Acceptance

## Git Workflow

The project uses the following branches:

- main - stable application version
- feature/* - new functionality
- fix/* - bug fixes

All changes must be submitted through Pull Requests.
Direct commits to main are not allowed.

At least one approval is required before merging.

## Commit Convention

Commits follow this format:

type: short description

Types:

- feat - new functionality
- fix - bug fixes
- docs - documentation
- style - formatting
- refactor - code improvements
- chore - technical changes
