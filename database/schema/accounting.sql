CREATE TABLE IF NOT EXISTS settings (name TEXT PRIMARY KEY, value TEXT NOT NULL);
CREATE TABLE IF NOT EXISTS users (
    id INTEGER PRIMARY KEY, name TEXT NOT NULL, username TEXT NOT NULL UNIQUE COLLATE NOCASE,
    password TEXT NOT NULL, role TEXT NOT NULL CHECK(role IN ('owner','accountant','viewer')),
    active INTEGER NOT NULL DEFAULT 1
);
CREATE TABLE IF NOT EXISTS accounts (
    id INTEGER PRIMARY KEY, code TEXT NOT NULL UNIQUE, name TEXT NOT NULL,
    type TEXT NOT NULL CHECK(type IN ('asset','liability','equity','revenue','expense')),
    system_key TEXT UNIQUE, cash INTEGER NOT NULL DEFAULT 0
);
CREATE TABLE IF NOT EXISTS customers (
    id INTEGER PRIMARY KEY, code TEXT NOT NULL UNIQUE, name TEXT NOT NULL,
    email TEXT NOT NULL DEFAULT '', phone TEXT NOT NULL DEFAULT '',
    address TEXT NOT NULL DEFAULT '', area TEXT NOT NULL DEFAULT '', active INTEGER NOT NULL DEFAULT 1
);
CREATE TABLE IF NOT EXISTS plans (
    id INTEGER PRIMARY KEY, name TEXT NOT NULL UNIQUE COLLATE NOCASE, speed TEXT NOT NULL DEFAULT '',
    price INTEGER NOT NULL CHECK(price > 0), tax INTEGER NOT NULL DEFAULT 0 CHECK(tax BETWEEN 0 AND 10000),
    active INTEGER NOT NULL DEFAULT 1
);
CREATE TABLE IF NOT EXISTS subscriptions (
    id INTEGER PRIMARY KEY, customer_id INTEGER NOT NULL REFERENCES customers(id),
    plan_id INTEGER NOT NULL REFERENCES plans(id), location TEXT NOT NULL DEFAULT '',
    price INTEGER NOT NULL CHECK(price > 0), tax INTEGER NOT NULL CHECK(tax BETWEEN 0 AND 10000),
    start_date TEXT NOT NULL, end_date TEXT CHECK(end_date IS NULL OR end_date >= start_date)
);
CREATE TABLE IF NOT EXISTS invoices (
    id INTEGER PRIMARY KEY, number TEXT NOT NULL UNIQUE, customer_id INTEGER NOT NULL REFERENCES customers(id),
    issue_date TEXT NOT NULL, due_date TEXT NOT NULL CHECK(due_date >= issue_date),
    billing_month TEXT, subtotal INTEGER NOT NULL CHECK(subtotal > 0), tax INTEGER NOT NULL CHECK(tax >= 0),
    total INTEGER NOT NULL CHECK(total = subtotal + tax), notes TEXT NOT NULL DEFAULT '', snapshot TEXT NOT NULL, void_date TEXT
);
CREATE TABLE IF NOT EXISTS invoice_items (
    id INTEGER PRIMARY KEY, invoice_id INTEGER NOT NULL REFERENCES invoices(id),
    subscription_id INTEGER REFERENCES subscriptions(id), billing_month TEXT, description TEXT NOT NULL,
    quantity INTEGER NOT NULL CHECK(quantity > 0), price INTEGER NOT NULL CHECK(price > 0),
    tax INTEGER NOT NULL CHECK(tax >= 0), released INTEGER NOT NULL DEFAULT 0
);
CREATE TABLE IF NOT EXISTS payments (
    id INTEGER PRIMARY KEY, invoice_id INTEGER NOT NULL REFERENCES invoices(id), date TEXT NOT NULL,
    amount INTEGER NOT NULL CHECK(amount > 0), cash_account_id INTEGER NOT NULL REFERENCES accounts(id),
    reference TEXT NOT NULL DEFAULT '', void_date TEXT
);
CREATE TABLE IF NOT EXISTS expenses (
    id INTEGER PRIMARY KEY, number TEXT NOT NULL UNIQUE, date TEXT NOT NULL, due_date TEXT,
    vendor TEXT NOT NULL, description TEXT NOT NULL, amount INTEGER NOT NULL CHECK(amount > 0),
    account_id INTEGER NOT NULL REFERENCES accounts(id), cash_account_id INTEGER REFERENCES accounts(id), void_date TEXT
);
CREATE TABLE IF NOT EXISTS expense_payments (
    id INTEGER PRIMARY KEY, expense_id INTEGER NOT NULL REFERENCES expenses(id), date TEXT NOT NULL,
    amount INTEGER NOT NULL CHECK(amount > 0), cash_account_id INTEGER NOT NULL REFERENCES accounts(id),
    reference TEXT NOT NULL DEFAULT '', void_date TEXT
);
CREATE TABLE IF NOT EXISTS journals (
    id INTEGER PRIMARY KEY, number TEXT NOT NULL UNIQUE, date TEXT NOT NULL, description TEXT NOT NULL,
    source TEXT NOT NULL, source_id INTEGER, reversal_of INTEGER UNIQUE REFERENCES journals(id),
    user_id INTEGER REFERENCES users(id), created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE(source,source_id)
);
CREATE TABLE IF NOT EXISTS journal_lines (
    id INTEGER PRIMARY KEY, journal_id INTEGER NOT NULL REFERENCES journals(id), account_id INTEGER NOT NULL REFERENCES accounts(id),
    debit INTEGER NOT NULL CHECK(debit >= 0), credit INTEGER NOT NULL CHECK(credit >= 0),
    CHECK((debit > 0 AND credit = 0) OR (credit > 0 AND debit = 0))
);
CREATE TABLE IF NOT EXISTS audit_log (
    id INTEGER PRIMARY KEY, user_id INTEGER REFERENCES users(id), action TEXT NOT NULL,
    description TEXT NOT NULL, created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
);
CREATE TABLE IF NOT EXISTS sequences (name TEXT PRIMARY KEY, value INTEGER NOT NULL);
CREATE TABLE IF NOT EXISTS login_limits (client TEXT PRIMARY KEY, attempts INTEGER NOT NULL, expires INTEGER NOT NULL);
CREATE INDEX IF NOT EXISTS journal_date ON journals(date,id);
CREATE INDEX IF NOT EXISTS journal_lines_account ON journal_lines(account_id,journal_id);
CREATE INDEX IF NOT EXISTS journal_lines_journal ON journal_lines(journal_id);
CREATE INDEX IF NOT EXISTS invoice_customer ON invoices(customer_id,issue_date);
CREATE INDEX IF NOT EXISTS invoice_payment ON payments(invoice_id,date);
CREATE UNIQUE INDEX IF NOT EXISTS invoice_recurring_item ON invoice_items(subscription_id,billing_month) WHERE released=0;
CREATE INDEX IF NOT EXISTS expense_payment ON expense_payments(expense_id,date);
CREATE INDEX IF NOT EXISTS subscription_customer ON subscriptions(customer_id,start_date);
