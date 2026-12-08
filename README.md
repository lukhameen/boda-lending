<div align="center">

# 🏍️ Piki: Boda Boda Lending System

**Free, open-source system for motorcycle (boda boda) hire-purchase with daily payments**

[![License: MIT](https://img.shields.io/badge/License-MIT-green.svg)](LICENSE)
![PHP](https://img.shields.io/badge/PHP-7.4%2B-777BB4?logo=php&logoColor=white)
![MySQL](https://img.shields.io/badge/MySQL-5.7%2B-4479A1?logo=mysql&logoColor=white)
![Made in Tanzania](https://img.shields.io/badge/Made_in-Tanzania_🇹🇿-1EB53A)

</div>

---

In East Africa, many boda boda riders get their motorcycle from an owner and pay it off **a little every day**.
**Piki** keeps track of that deal: how much each rider owes, which days are paid, which days are missed,
and when the agreement is finished. No more notebooks.

## How it works

1. **The owner (admin) registers a rider** with a start date and the number of months.
   Piki calculates the **finish date**, the **total days** and the **total amount** (days × daily rate, 10,000 TZS by default).
2. **Every day the rider records a payment** from their own dashboard.
3. **The owner verifies or rejects** each payment, and only verified money counts.
4. **Piki updates everything automatically:**
   - remaining balance
   - "paid until" date (verified money ÷ daily rate)
   - the exact **unpaid dates** between "paid until" and today
   - **days remaining** until the finish date

When the finish date arrives and everything is paid, the balance and the days remaining both reach **0** and the agreement is complete.

## Features

### 👷 Rider dashboard
- Total amount, verified payments and **remaining balance**
- **Unpaid days** counter, plus a list of the exact dates that are still owed
- Monthly payment calendar
- Add a daily payment and see its status (pending / verified / rejected)
- Payment history

### 🧑‍💼 Owner (admin) dashboard
- Totals: riders, active agreements, pending payments, total verified money
- **Riders:** add a rider and create the agreement in one step, with the finish date and total calculated live
- **Payments:** verify or reject rider payments
- **Balances:** every rider's paid amount, remaining balance and days left at a glance

## Tech stack

Plain **PHP + MySQL (mysqli)**, with no framework and no build step. It runs on any cheap shared host or VPS.
Passwords are hashed with `password_hash()`, all queries use prepared statements, and all output is escaped.

## Installation

### Requirements
- PHP 7.4+ with `mysqli`
- MySQL 5.7+ or MariaDB 10.3+
- Apache or Nginx

### Steps

```bash
# 1. Get the code
git clone https://github.com/lukhameen/boda-lending.git
cd boda-lending

# 2. Create the database and tables
mysql -u root -p < database.sql

# 3. Add your database login (this file is git-ignored)
cp db.local.example.php db.local.php
nano db.local.php
```

4. Point your web server's document root at the project folder and open it in the browser.

### Default login

| Username | Password |
|---|---|
| `admin` | `password` |

> ⚠️ **Change the admin password immediately after your first login.**

## Database

| Table | Purpose |
|---|---|
| `users` | Admin and rider accounts (role `admin` / `worker`) |
| `agreements` | One per rider: start and finish dates, daily rate, total days, total amount |
| `payments` | Daily payments, with verification status and who verified them |

## Project structure

```
├── index.php              # Login page (logged-in users go straight to their dashboard)
├── login.php / logout.php
├── config.php             # DB connection + helpers (reads db.local.php)
├── db.local.example.php   # Copy to db.local.php with your credentials
├── database.sql           # Schema + default admin
├── worker_dashboard.php   # Rider: balance, unpaid days, calendar, add payment
├── worker_payments.php    # Rider: payment history
├── admin_dashboard.php    # Owner: overview
├── admin_users.php        # Owner: add riders and agreements
├── admin_payments.php     # Owner: verify or reject payments
└── admin_balances.php     # Owner: all balances and days left
```

## Security notes

- Change the default `admin` password right after your first login.
- Serve the app over **HTTPS** in production.
- Database credentials live in `db.local.php`, which is git-ignored. Never commit it.
- Forms do not yet use CSRF tokens. Contributions are welcome.

Found a security issue? Please open a private security advisory on GitHub instead of a public issue.

## Roadmap / contribution ideas

- Set the daily rate per rider from the admin screen (the database already supports it)
- Motorcycle details on each agreement (plate number, model)
- Late-payment penalties
- SMS reminders for missed days
- Mobile-money payments (M-Pesa, Airtel Money, Tigo Pesa)
- Swahili interface

Pull requests are welcome!

1. Fork the repo
2. Create a branch: `git checkout -b feature/my-feature`
3. Commit and open a pull request

## License

Released under the [MIT License](LICENSE). Free for personal and commercial use.

---

<div align="center">

Built by **[Lukhameen Sagar](https://github.com/lukhameen)** · **[LK Technology](https://lktech.tz)** 🇹🇿

</div>
