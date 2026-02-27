
# Loans Management System

## Overview

Loans Management System is a Laravel-based app for managing loan clients, payments, and reports. It supports PDF generation, NativePHP desktop integration, and multi-database storage.

## Features

- Manage clients and loans
- Generate PDF reports
- NativePHP desktop support
- SQLite and NativePHP database modes
- User-friendly interface

## Installation

1. Clone the repository:
	```bash
	git clone https://github.com/yourusername/LoanManagementSystem.git
	cd LoanManagementSystem
	```
2. Install PHP dependencies:
	```bash
	composer install
	```
3. Install Node dependencies:
	```bash
	npm install
	```
4. Copy `.env.example` to `.env` and set your environment variables:
	```bash
	cp .env.example .env
	php artisan key:generate
	```
5. Run migrations:
	```bash
	php artisan migrate
	```
6. Build frontend assets:
	```bash
	npm run build
	```

## Usage

- Start the server:
  ```bash
  php artisan serve
  ```
- For NativePHP desktop mode:
  ```bash
  php artisan native:run
  ```

## Testing

Run tests with:
```bash
php artisan test
```

## License

MIT License
