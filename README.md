
# Personal Finance Management System

A web-based application developed to help users manage their personal finances efficiently by tracking income, expenses, monthly budgets, and savings goals.

## Features

- User Registration and Login
- Secure User Authentication
- Income Management (Add, View, Edit, Delete)
- Expense Management (Add, View, Edit, Delete)
- Custom Income and Expense Categories
- Monthly Budget Management
- Savings Goals and Contributions
- Financial Analytics and Reports
- Monthly Income and Expense Comparison Charts
- Expense Category Breakdown
- User-specific Financial Data Management

## Technologies Used

- HTML5
- CSS3
- JavaScript
- Core PHP
- MySQL
- PDO
- Chart.js
- XAMPP

## Project Structure

```text
PersonalFinance/
├── assets/
│   ├── css/
│   ├── js/
│   └── images/
├── config/
├── includes/
├── screenshots/
├── index.php
├── register.php
├── login.php
├── dashboard.php
├── income.php
├── expense.php
├── categories.php
├── budgets.php
├── savings_goals.php
├── analytics.php
├── logout.php
├── pfms_db.sql
├── .gitignore
└── README.md
```

## Installation and Setup

1. Install XAMPP.
2. Clone this repository:

   ```bash
   git clone https://github.com/Sipitha/Personal-Finance-management-System.git
   ```

3. Move the downloaded project folder into the XAMPP `htdocs` directory.
4. Start Apache and MySQL from XAMPP Control Panel.
5. Open phpMyAdmin.
6. Create a database named `pfms_db`.
7. Import the `pfms_db.sql` file.
8. Configure the database connection in `config/database.php`.
9. Open the application:

   `http://localhost/PersonalFinance/`

## Database

MySQL is used to store user accounts, categories, transactions, budgets, savings goals, and savings contributions.

## Application Screenshots

### Dashboard
![Dashboard](screenshots/dashboard.png)

### Income Management
![Income Management](screenshots/income.png)

### Expense Management
![Expense Management](screenshots/expenses.png)

### Budget Management
![Budget Management](screenshots/budgets.png)

### Savings Goals
![Savings Goals](screenshots/savings-goals.png)

### Analytics and Reports
![Analytics](screenshots/analytics.png)

## Developer

**Sipitha Nanthakumar**

Individual Full-Stack Web Development Project
