# Personal Expense Tracker - Setup Guide

## Step 1: Install XAMPP

1. Download XAMPP from: **https://www.apachefriends.org/download.html**
2. Install it with default settings (just keep clicking Next)
3. It will install to `C:\xampp`

---

## Step 2: Copy Project Files

1. Copy the entire **`expense tracker`** folder
2. Paste it inside: **`C:\xampp\htdocs\`**
3. Rename the folder to **`expense-tracker`** (with a hyphen, no spaces)

So the final path should look like:
```
C:\xampp\htdocs\expense-tracker\
    ├── admin\
    ├── assets\
    ├── auth\
    ├── config\
    ├── dashboard.php
    ├── database.sql
    ├── index.php
    └── ... (other files)
```

---

## Step 3: Start the Servers

1. Open **XAMPP Control Panel** (search "XAMPP" in Start menu, or run `C:\xampp\xampp-control.exe`)
2. Click the **Start** button next to **Apache**
3. Click the **Start** button next to **MySQL**
4. Both should turn **green** — that means they are running

![XAMPP Control Panel](https://i.imgur.com/placeholder.png)

---

## Step 4: Create the Database

1. Open your browser and go to: **http://localhost/phpmyadmin**
2. Click on the **SQL** tab at the top
3. Open the file **`database.sql`** from the project folder in Notepad
4. Copy ALL the text from that file
5. Paste it into the SQL text box in phpMyAdmin
6. Click the **Go** button at the bottom
7. You should see a success message — the database is now created!

---

## Step 5: Open the Website

1. Open your browser
2. Go to: **http://localhost/expense-tracker/**
3. The website should load!

---

## Login Credentials

| Account    | Email                        | Password   |
|------------|------------------------------|------------|
| Admin      | admin@expensetracker.com     | admin123   |
| Demo User  | demo@expensetracker.com      | user123    |

You can also **Register** a new account from the website.

---

## Troubleshooting

### "This site can't be reached"
- Make sure Apache and MySQL are running (green) in XAMPP Control Panel

### "Port 80 is busy"
- Close Skype or any other app using port 80
- Or in XAMPP, click Config > Apache > change port to 8080
- Then access: `http://localhost:8080/expense-tracker/`

### "Table doesn't exist" or database errors
- Make sure you ran the `database.sql` file in phpMyAdmin (Step 4)

### "Access denied" for MySQL
- Default XAMPP MySQL has no password. If yours does, edit the file:
  `expense-tracker/config/database.php` and set your password there

---

## Built With
- **PHP 8** — Server-side logic
- **MySQL (MariaDB)** — Database
- **Bootstrap 5** — UI framework
- **Chart.js** — Dashboard charts
- **FPDF** — PDF report generation
- **XAMPP** — Local development server
