# Simple Cafe Billing System

A PHP 8.2 + Cloud Database Cafe Billing & POS web application configured for **Render (Docker + Apache)** and **Cloudflare D1** (with optional MySQL/Aiven SSL support).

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

## Required Environment Variables (Render + Cloudflare D1)

Set these environment variables in your Render Web Service dashboard (**Environment -> Environment Variables**):

| Variable | Description |
| :--- | :--- |
| `CF_API_TOKEN` | Cloudflare API Token with **D1 Edit** permission |
| `CF_ACCOUNT_ID` | Cloudflare Account ID |
| `CF_D1_DATABASE_ID` | Cloudflare D1 Database UUID (`billing-cafe-system`) |
| `BASE_URL` | Public Render Service URL (`https://the-billing-caf-system.onrender.com`) |

> **Note:** When `CF_API_TOKEN`, `CF_ACCOUNT_ID`, and `CF_D1_DATABASE_ID` are set, the app automatically connects to Cloudflare D1 via HTTPS REST API (`D1Connection`). Optional MySQL/Aiven variables (`DB_SERVER`, `DB_PORT`, `DB_USERNAME`, `DB_PASSWORD`, `DB_NAME`, `DB_SSL`) are also supported as fallback.

## Deployment & Setup Guide

1. Push this repository to GitHub (`main` branch).
2. In Render Dashboard, add the Cloudflare D1 Environment Variables (`CF_API_TOKEN`, `CF_ACCOUNT_ID`, `CF_D1_DATABASE_ID`, `BASE_URL`) and trigger deploy.
3. Open `https://the-billing-caf-system.onrender.com/db_setup.php` to verify `CONNECTED` status and tables (`categories`, `orders`, `order_items`, `products`, `system_settings`, `users`).
4. Sign in at `https://the-billing-caf-system.onrender.com/login.php` with `admin` / `admin123`.
