# Project Agent Guide

## Project overview

- This is a Laravel 12 application running on PHP 8.2 or newer.
- The frontend uses Blade views and Vite with Tailwind CSS.
- The application manages customers, customer groups, periods and tariffs, consumption records, purchases, official bills, reports, and procurement advice.

## Architecture map

- `app/Http/Controllers/` handles HTTP requests and prepares view or JSON responses.
- `app/Services/Bill/` contains bill calculation components. `CustomerBillService` prepares data and calls `BillEngine`.
- `app/Services/Procurement/` contains procurement optimization.
- `app/Services/Report/` contains bill reconciliation and report calculations.
- `app/Services/AiExtractors/` contains the AI extractor manager and provider implementations; shared normalization and matching live in `BaseExtractor`.
- `app/Models/`, `app/DTO/`, and `app/ValueObjects/` contain persistence models and calculation data structures.
- `routes/web.php` defines the web, AJAX, report, and procurement routes.
- `resources/views/` contains Blade templates; frontend source files are in `resources/js/` and `resources/css/`.
- `database/migrations/` defines the database schema.

## Important user constraint

- Never read, inspect, print, parse, or otherwise access the contents of `.env`.
- Never modify, replace, or delete `.env`.
- This restriction applies even when debugging configuration or AI provider credentials. Use `.env.example`, configuration files, or sanitized presence checks that do not expose `.env` values when appropriate.

## Working practices

- Keep changes focused on the user's request and preserve existing behavior unless asked otherwise.
- Before changing AI bill extraction, trace the data shape from the extractor through normalization and the form/controller save path. Keep provider outputs aligned with the shared payload contract.
- Do not run tests or other verification commands unless the user asks for verification.
- Do not change Git configuration to work around repository ownership warnings without the user's request.
