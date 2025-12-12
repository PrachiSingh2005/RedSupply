Red Supply - A Blood Bank Directory

A lightweight PHP-based directory that displays all blood banks of a selected Indian state in a clean, searchable UI.
It includes a simple backend, ETL automation using Python, and map integration for better location visibility.

Live Project: https://prachisingh.infinityfree.me

Tech Stack: PHP • MySQL • HTML/CSS • JavaScript • Python (ETL)

Project Overview - 
The Blood Bank Directory provides a central, easy-to-browse list of registered Indian blood banks.
It loads data from MySQL, displays it in a clean HTML table, and includes Google Map integration for location display.

The project uses:
PHP — backend + data fetching
MySQL — database storage
HTML/CSS/JS — frontend UI
Python ETL script — converts CSV → SQL inserts

Features-
List of all verified blood banks
Searchable & responsive table
Shows name, type, district, contact, and status
Map integration to view locations
ETL script (a.py) generates SQL insert commands
Fully works on XAMPP / InfinityFree hosting
Minimal folder structure for fast deployment

Folder Structure
bloodbank_directory/
│
├── config/
│   └── db.php          # Database connection
│
├── sql/
│   └── inserts.sql     # Auto-generated SQL data
│
├── a.py                # ETL script: CSV → SQL inserts
│
└── index.php           # PHP backend + HTML/CSS/JS UI + map integration


Live Deployment
The project is hosted on InfinityFree using PHP 8+.
Live URL: https://prachisingh.infinityfree.me




