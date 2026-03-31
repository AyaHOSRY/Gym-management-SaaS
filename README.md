# Gym SaaS Platform

A multi-tenant Software-as-a-Service (SaaS) application built for fitness centers to manage schedules, member bookings, subscriptions, and facility analytics. Built on Laravel 11.

## 🚀 Project Overview

The Gym SaaS platform empowers gym owners to launch their own branded portals for class management and user scheduling. Rather than deploying fragmented databases for every gym that signs up, this application utilizes a **single-database, multi-tenant** architecture to ensure scalable and performant data isolation. 

From automated billing reminders to high-concurrency booking endpoints, this system is designed for massive scale.

## 🏗 Architecture Decisions

- **Framework**: Laravel 11 (PHP 8.3)
- **Database**: MySQL 8.4 (via Docker)
- **Caching & Queues**: Redis Alpine
- **Frontend**: Vite + TailwindCSS + Blade Components
- **Testing**: PHPUnit (Feature-driven)

### Strategic Choices:
1. **Background Processing**: We utilize the `database` queue driver alongside Laravel's Task Scheduler (`routes/console.php`) to dispatch background jobs (e.g., subscription expiry checks and email confirmations) asynchronously, avoiding blocking the main thread during high-traffic booking windows.
2. **Aggressive Cache Tagging**: Due to the heavy nature of dashboard analytics and availability grids, responses are cached using **Redis Cache Tags**. This guarantees fast page loads while enabling instant, surgical invalidation whenever a specific tenant's data changes via Eloquent Observers.

## 🏢 Multi-Tenancy Approach

This application implements **Row-Level (Single Database) Multi-Tenancy**, enforcing strict isolation using Eloquent Global Scopes.

- **Data Identification**: Every business entity (`GymClass`, `ClassBooking`, `Subscription`, `User`) holds a `tenant_id` foreign key.
- **`TenantContext` Singleton**: When an authenticated user hits the application, the `IdentifyTenant` middleware statically binds their tenant ID to the runtime application context.
- **The `BelongsToTenant` Trait**: All tenant-aware models use this custom trait. It automatically intercepts all database queries (via Global Scopes) forcing a `WHERE tenant_id = ?` clause dynamically to prevent horizontal data leaks, freeing up developers from manually scoping data in every controller.
- **Automatic Assignment**: The exact same trait hooks into the `creating` event, automatically stamping new records with the current tenant's ID so data never leaks to a global state.

## ✨ Features

- **Multi-Tenant Scoping**: 100% data isolation for distinct gyms/organizations using the same platform.
- **Role-Based Dashboards**: Real-time stats isolated depending on if you are an Admin vs an Owner vs a Member.
- **Subscription Engine**: Native `CheckSubscription` middleware validates active subscriptions, gracefully handling renewals and expiration warnings. 
- **Automated Queuing**: Scheduled email dispatches using queued Mailables for Booking Confirmations and Subscription Expire Warnings.
- **High-Performance Caching**: Redis-backed cache layer dynamically tagged per-tenant for paginated classes and dashboard aggregations.

## 🐳 How to Run

This project uses **Laravel Sail** for out-of-the-box Docker orchestration. You don't need PHP, Composer, node, or MySQL installed locally—just Docker!

### Requirements
- Docker Desktop (Running)

### 1-Click Start (Windows)
Double-click the `start.bat` script located in the root directory. 

### Manual Startup (Mac/Linux)
Run the following from your terminal:
```bash
# 1. Boot up the Docker instances in detached mode
./vendor/bin/sail up -d

# 2. Install PHP Dependencies via Composer
./vendor/bin/sail composer install

# 3. Build your local SQLite/MySQL Database
./vendor/bin/sail artisan migrate

# 4. Compile frontend assets
./vendor/bin/sail npm install
./vendor/bin/sail npm run dev
```

The application will be universally available at: **http://localhost**

### Testing
Run the comprehensive test suite locally using:
```bash
./vendor/bin/sail artisan test
```
