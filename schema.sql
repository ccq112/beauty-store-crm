-- ============================================================
-- 美容美发门店管理系统 · SQLite Schema v1.1
-- 权威账本：wallet_transactions（钱）、stock_records（货）
--
-- 【升级 MySQL 预案】严格遵守以下约定：
--   1. 所有金额字段单位为「分」，类型 INTEGER（对应 MySQL INT / BIGINT）
--      命名统一 *_cents，禁止用 REAL/浮点存钱（浮点累加会让余额和提成漂移）
--   2. 不使用 SQLite 方言函数（strftime / datetime('now') 等）
--      时间一律由 PHP 生成 'Y-m-d H:i:s' 字符串 → MySQL DATETIME 直接兼容
--   3. 写入前在 Service 层做类型与必填校验，不依赖 SQLite 的宽松类型
--   4. 自增主键用 INTEGER PRIMARY KEY AUTOINCREMENT（迁移时改 AUTO_INCREMENT）
--   5. 迁移对照文件：schema.mysql.sql
-- ============================================================

PRAGMA foreign_keys = ON;

-- ===== 账号 / 员工 / 角色 =====
CREATE TABLE IF NOT EXISTS role_types (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  name TEXT NOT NULL,
  permissions TEXT,
  is_system INTEGER DEFAULT 0
);

CREATE TABLE IF NOT EXISTS staff (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  name TEXT NOT NULL,
  phone TEXT,
  role_type_id INTEGER REFERENCES role_types(id),
  status TEXT DEFAULT 'active',
  hire_date TEXT,
  note TEXT,
  created_at TEXT NOT NULL
);

CREATE TABLE IF NOT EXISTS users (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  username TEXT UNIQUE NOT NULL,
  password_hash TEXT NOT NULL,
  staff_id INTEGER REFERENCES staff(id),
  is_active INTEGER DEFAULT 1,
  created_at TEXT NOT NULL
);

-- ===== 客户 / 开发 =====
CREATE TABLE IF NOT EXISTS customers (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  name TEXT NOT NULL,
  phone TEXT UNIQUE,
  gender TEXT,
  birthday TEXT,
  source TEXT,
  tags TEXT,
  preferred_staff_id INTEGER,
  advisor_staff_id INTEGER,
  balance_cents INTEGER DEFAULT 0,
  note TEXT,
  created_at TEXT NOT NULL,
  last_visit_at TEXT
);

CREATE TABLE IF NOT EXISTS leads (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  name TEXT NOT NULL,
  phone TEXT,
  source TEXT,
  intent_level TEXT,
  status TEXT DEFAULT 'new',
  owner_staff_id INTEGER,
  note TEXT,
  created_at TEXT NOT NULL,
  customer_id INTEGER
);

CREATE TABLE IF NOT EXISTS follow_ups (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  lead_id INTEGER NOT NULL REFERENCES leads(id),
  staff_id INTEGER,
  content TEXT NOT NULL,
  result TEXT,
  next_follow_at TEXT,
  created_at TEXT NOT NULL
);

-- ===== 房间 =====
CREATE TABLE IF NOT EXISTS room_types (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  name TEXT NOT NULL,
  note TEXT,
  is_active INTEGER DEFAULT 1
);

CREATE TABLE IF NOT EXISTS rooms (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  name TEXT NOT NULL,
  room_type_id INTEGER REFERENCES room_types(id),
  capacity INTEGER DEFAULT 1,
  status TEXT DEFAULT 'available',
  note TEXT
);

-- ===== 价目 / 产品 / 库存 =====
CREATE TABLE IF NOT EXISTS service_items (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  name TEXT NOT NULL,
  category TEXT,
  duration_min INTEGER,
  price_cents INTEGER DEFAULT 0,
  is_active INTEGER DEFAULT 1
);

CREATE TABLE IF NOT EXISTS products (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  name TEXT NOT NULL,
  category TEXT,
  spec TEXT,
  price_cents INTEGER DEFAULT 0,
  cost_price_cents INTEGER,
  stock_qty REAL DEFAULT 0,
  stock_alert_qty REAL DEFAULT 0,
  is_active INTEGER DEFAULT 1
);

CREATE TABLE IF NOT EXISTS stock_records (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  product_id INTEGER NOT NULL REFERENCES products(id),
  change_type TEXT NOT NULL,
  qty_change REAL NOT NULL,
  stock_after REAL NOT NULL,
  source_type TEXT,
  source_id TEXT,
  unit_cost_cents INTEGER,
  operator_id INTEGER,
  reason TEXT,
  created_at TEXT NOT NULL
);

-- ===== 预约/服务单 + 明细 =====
CREATE TABLE IF NOT EXISTS bookings (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  customer_id INTEGER NOT NULL,
  staff_id INTEGER,
  room_id INTEGER,
  start_at TEXT NOT NULL,
  end_at TEXT,
  status TEXT DEFAULT 'booked',
  total_amount_cents INTEGER DEFAULT 0,
  paid_balance_cents INTEGER DEFAULT 0,
  paid_cash_cents INTEGER DEFAULT 0,
  paid_other_cents INTEGER DEFAULT 0,
  pay_note TEXT,
  note TEXT,
  created_at TEXT NOT NULL
);

CREATE TABLE IF NOT EXISTS booking_items (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  booking_id INTEGER NOT NULL REFERENCES bookings(id),
  item_type TEXT NOT NULL,
  service_item_id INTEGER,
  product_id INTEGER,
  staff_id INTEGER,
  item_name TEXT,
  unit_price_cents INTEGER DEFAULT 0,
  qty REAL DEFAULT 1,
  amount_cents INTEGER DEFAULT 0,
  refunded_qty REAL DEFAULT 0,
  note TEXT
);

CREATE TABLE IF NOT EXISTS amount_logs (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  entity_type TEXT NOT NULL,
  entity_id INTEGER NOT NULL,
  field_name TEXT,
  old_value INTEGER,
  new_value INTEGER,
  operator_id INTEGER,
  reason TEXT,
  created_at TEXT NOT NULL
);

-- ===== 储值钱包 =====
CREATE TABLE IF NOT EXISTS recharge_orders (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  customer_id INTEGER NOT NULL,
  pay_amount_cents INTEGER NOT NULL,
  gift_amount_cents INTEGER DEFAULT 0,
  gift_rule_id INTEGER,
  pay_method TEXT,
  staff_id INTEGER,
  note TEXT,
  created_at TEXT NOT NULL
);

CREATE TABLE IF NOT EXISTS recharge_gift_rules (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  name TEXT,
  min_pay_amount_cents INTEGER,
  gift_amount_cents INTEGER,
  gift_percent REAL,
  sort_order INTEGER DEFAULT 0,
  is_active INTEGER DEFAULT 1
);

CREATE TABLE IF NOT EXISTS wallet_transactions (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  customer_id INTEGER NOT NULL,
  type TEXT NOT NULL,
  amount_cents INTEGER NOT NULL,
  balance_after_cents INTEGER NOT NULL,
  source_type TEXT,
  source_id TEXT,
  operator_id INTEGER,
  note TEXT,
  created_at TEXT NOT NULL
);

-- ===== 提成 =====
CREATE TABLE IF NOT EXISTS commission_rules (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  priority INTEGER DEFAULT 0,
  staff_id INTEGER,
  role_type_id INTEGER,
  service_item_id INTEGER,
  category TEXT,
  scope TEXT NOT NULL DEFAULT 'service',
  rate REAL NOT NULL,
  is_active INTEGER DEFAULT 1
);

CREATE TABLE IF NOT EXISTS commissions (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  booking_id INTEGER,
  booking_item_id INTEGER NOT NULL,
  staff_id INTEGER NOT NULL,
  base_amount_cents INTEGER NOT NULL,
  rate REAL,
  amount_cents INTEGER NOT NULL,
  rule_snapshot TEXT,
  status TEXT DEFAULT 'pending',
  adjusted_amount_cents INTEGER,
  adjust_reason TEXT,
  is_reversal INTEGER DEFAULT 0,
  period TEXT,
  created_at TEXT NOT NULL
);

CREATE TABLE IF NOT EXISTS settings (
  key TEXT PRIMARY KEY,
  value TEXT
);
