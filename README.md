
# Healthy Eating Advice

A web application that provides advice and recommendations on healthy eating.

## Project Information

- Framework: Yii2 Basic
- Backend: PHP
- Database: MySQL
- Version control: Git / GitHub

## Installation

1. Clone the repository.
2. Install dependencies:

   composer install

3. Copy the database configuration:

   Copy config/db.example.php to config/db.php

4. Configure your local database credentials
   in config/db.php.

5. Start the development server:

   php -S localhost:8080 -t web web/index.php

6. Open http://localhost:8080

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
