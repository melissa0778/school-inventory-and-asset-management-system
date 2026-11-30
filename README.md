# School Inventory and Asset Management System both website and mobile application 

**Repository name:** `school-inventory-and-asset-management-system`

## Description

A school inventory and asset management system for recording and tracking
school assets and consumable stock. It includes a** PHP web interface and an Expo
mobile app that use a shared PHP API and MySQL database.**

## Overview

The project is organized into three main parts:

- `front_end/` — PHP web dashboard for signing in and managing school
  inventory.
- `back_end/` — PHP API, database connection and shared application functions.
- `app/` — Expo/React Native mobile app for using the inventory system on a
  phone or in a browser.

The system includes asset and stock management, user accounts and profiles,
and dashboard and inventory reports. Both the web interface and mobile app
connect to the same MySQL database through the PHP API.

## Technology

- PHP and MySQL/MariaDB
- HTML, CSS and JavaScript
- React Native and Expo

## Local setup

### Web application and API

1. Install XAMPP and start Apache and MySQL.
2. Put this project folder in XAMPP's `htdocs` directory.
3. In phpMyAdmin, create a database named `school_inventory_db` and import
   [`app/school_inventory_db.sql`](app/school_inventory_db.sql).
4. Check the database settings in [`back_end/config.php`](back_end/config.php)
   and update them if your local MySQL settings differ.
5. Open `http://localhost/school_inventory_system/front_end/setup.php` and
   follow the page to create the first administrator account.

### Mobile app

1. Install Node.js, then open a terminal in the `app/` directory and run
   `npm install`.
2. Create `app/.env.local` with the LAN IP address of the computer running
   XAMPP. For example:

   ```text
   EXPO_PUBLIC_API_HOST=192.168.1.25
   ```

   Use your computer's actual local network IP. A physical phone cannot reach
   the computer's API using `localhost`.
3. Start the app from `app/` with `npm start`, then open it in Expo Go or an
   emulator.

## Author and contributor

- Melissa (`@melissa0778`)
