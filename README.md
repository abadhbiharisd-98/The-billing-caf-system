# Simple Cafe Billing System

A PHP 8.2 + MySQL Cafe Billing & POS web application configured for **Render (Docker + Apache)** and **Aiven Cloud MySQL (SSL + Custom Port)**.

## Live Deployment

- **Live App URL:** https://the-billing-caf-system.onrender.com
- **Database Setup & Health Check:** https://the-billing-caf-system.onrender.com/db_setup.php (JSON health check: `/db_setup.php?health=1`)
- **Login Page:** https://the-billing-caf-system.onrender.com/login.php

## Default Login Credentials

| Role | Username | Password |
| :--- | :--- | :--- |
| **Admin** | `admin` | `admin123` |
| **Staff** | `staff` | `staff123` |

> Change default passwords after first login via **Users** or **Manage Account**.

## Required Environment Variables (Render + Aiven MySQL)

Configure these environment variables in your Render Web Service dashboard (or via `render.yaml` Blueprint):

| Variable | Description | Example |
| :--- | :--- | :--- |
| `DB_SERVER` | Aiven MySQL Service Host | `mysql-xxxx-xxxx.aivencloud.com` |
| `DB_PORT` | Aiven MySQL Custom Port | `26284` |
| `DB_USERNAME` | Aiven MySQL Username | `avnadmin` |
| `DB_PASSWORD` | Aiven MySQL Password | `****************` |
| `DB_NAME` | Aiven Database Name | `defaultdb` (or `cafe_billing_db`) |
| `DB_SSL` | Enforce SSL (`MYSQLI_CLIENT_SSL`) | `true` |
| `BASE_URL` | Public Render Service URL | `https://cafe-billing-system.onrender.com` |

> Optional: `DB_SSL_CA` can be set to either a CA certificate file path or inline PEM certificate contents if strict CA verification is desired.

## Deployment & Setup Guide

### 1. Aiven Cloud MySQL Setup
1. Create a MySQL service on [Aiven Console](https://console.aiven.io/).
2. Copy the **Host**, **Port** (5-digit custom port), **User**, **Password**, and **Database Name** (`defaultdb` or create `cafe_billing_db`).

### 2. Render Web Service Deployment
1. Push this repository to GitHub (`main` branch).
2. In [Render Dashboard](https://dashboard.render.com/), click **New + -> Blueprint** (to use `render.yaml`) or **New + -> Web Service** (Docker runtime).
3. Connect the GitHub repository `abadhbiharisd-98/The-billing-caf-system`.
4. Add the Environment Variables listed above.
5. Wait for the Docker build (`php:8.2-apache`) and deploy to go live.

### 3. 1-Click Database Import
1. Open `https://<your-app>.onrender.com/db_setup.php` in your browser.
2. Verify **Connection Status: CONNECTED** and **SSL Enabled**.
3. Click **1-Click Import SQL to Aiven MySQL** to import `database/cafe_billing_db.sql` cleanly (`SET FOREIGN_KEY_CHECKS=0`).
4. Verify all 6 tables (`categories`, `orders`, `order_items`, `products`, `system_settings`, `users`) and the `admin` user are checked green.
5. Click **Login Now** and sign in with `admin` / `admin123`.

## Architecture & Compatibility Fixes Included
- **PHP 8.2 Compatibility:** Constructor-based DB configuration initialization, `mysqli_result` and null-checks across all queries, strict-mode numeric casting for Aiven MySQL 8.0, and safe error handling on empty databases.
- **Aiven SSL Support:** Uses `mysqli_init()` + `MYSQLI_CLIENT_SSL` with custom 5-digit port support.
- **Render Reverse Proxy Fix:** `start.sh` binds Apache to Render's dynamic `$PORT` and configures `UseCanonicalName Off`, `UseCanonicalPhysicalPort Off`, `ServerName localhost`, `AllowOverride All`, plus port-stripping rules in `.htaccess` to prevent `:10000` redirect leaks.
- **Original Backups:** Pre-edit originals are preserved with `.original` extensions.
