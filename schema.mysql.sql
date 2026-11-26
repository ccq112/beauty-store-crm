-- ============================================================
-- 美容美发门店管理系统 · MySQL Schema v1.1（升级迁移用）
-- 与 schema.sql 一一对应，仅类型/方言差异：
--   INTEGER AUTOINCREMENT → INT AUTO_INCREMENT
--   TEXT → VARCHAR/TEXT
--   REAL → DOUBLE（非金额）/ DECIMAL（如需）
--   金额字段保持 *_cents INT/BIGINT（单位：分）
-- 用法：
--   1) 建库 CREATE DATABASE store_crm DEFAULT CHARSET utf8mb4;
--   2) mysql store_crm < schema.mysql.sql
--   3) config/database.php 切到 mysql 连接，导入数据
-- ============================================================

SET FOREIGN_KEY_CHECKS = 0;

CREATE TABLE IF NOT EXISTS role_types (
  id INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(50) NOT NULL,
  permissions TEXT,
  is_system TINYINT(1) DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS staff (
  id INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(50) NOT NULL,
  phone VARCHAR(30),
  role_type_id INT,
  status VARCHAR(20) DEFAULT 'active',
  hire_date VARCHAR(20),
  note TEXT,
  created_at DATETIME NOT NULL,
  KEY idx_role (role_type_id),
  CONSTRAINT fk_staff_role FOREIGN KEY (role_type_id) REFERENCES role_types(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS users (
  id INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
  username VARCHAR(50) NOT NULL UNIQUE,
  password_hash VARCHAR(255) NOT NULL,
  staff_id INT,
  is_active TINYINT(1) DEFAULT 1,
  created_at DATETIME NOT NULL,
  CONSTRAINT fk_user_staff FOREIGN KEY (staff_id) REFERENCES staff(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS customers (
  id INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(50) NOT NULL,
  phone VARCHAR(30) UNIQUE,
  gender VARCHAR(10),
  birthday VARCHAR(20),
  source VARCHAR(50),
  tags VARCHAR(255),
  preferred_staff_id INT,
  advisor_staff_id INT,
  balance_cents BIGINT DEFAULT 0,
  note TEXT,
  created_at DATETIME NOT NULL,
  last_visit_at DATETIME,
  KEY idx_created (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS leads (
  id INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(50) NOT NULL,
  phone VARCHAR(30),
  source VARCHAR(50),
  intent_level VARCHAR(20),
  status VARCHAR(20) DEFAULT 'new',
  owner_staff_id INT,
  note TEXT,
  created_at DATETIME NOT NULL,
  customer_id INT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS follow_ups (
  id INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
  lead_id INT NOT NULL,
  staff_id INT,
  content TEXT NOT NULL,
  result VARCHAR(100),
  next_follow_at DATETIME,
  created_at DATETIME NOT NULL,
  KEY idx_next (next_follow_at),
  CONSTRAINT fk_follow_lead FOREIGN KEY (lead_id) REFERENCES leads(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS room_types (
  id INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(50) NOT NULL,
  note TEXT,
  is_active TINYINT(1) DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS rooms (
  id INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(50) NOT NULL,
  room_type_id INT,
  capacity INT DEFAULT 1,
  status VARCHAR(20) DEFAULT 'available',
  note TEXT,
  CONSTRAINT fk_room_type FOREIGN KEY (room_type_id) REFERENCES room_types(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS service_items (
  id INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(100) NOT NULL,
  category VARCHAR(50),
  duration_min INT,
  price_cents BIGINT DEFAULT 0,
  is_active TINYINT(1) DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS products (
  id INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(100) NOT NULL,
  category VARCHAR(50),
  spec VARCHAR(100),
  price_cents BIGINT DEFAULT 0,
  cost_price_cents BIGINT,
  stock_qty DOUBLE DEFAULT 0,
  stock_alert_qty DOUBLE DEFAULT 0,
  is_active TINYINT(1) DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS stock_records (
  id INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
  product_id INT NOT NULL,
  change_type VARCHAR(20) NOT NULL,
  qty_change DOUBLE NOT NULL,
  stock_after DOUBLE NOT NULL,
  source_type VARCHAR(30),
  source_id VARCHAR(30),
  unit_cost_cents BIGINT,
  operator_id INT,
  reason VARCHAR(255),
  created_at DATETIME NOT NULL,
  KEY idx_product (product_id),
  KEY idx_created (created_at),
  CONSTRAINT fk_stock_product FOREIGN KEY (product_id) REFERENCES products(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS bookings (
  id INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
  customer_id INT NOT NULL,
  staff_id INT,
  room_id INT,
  start_at DATETIME NOT NULL,
  end_at DATETIME,
  status VARCHAR(20) DEFAULT 'booked',
  total_amount_cents BIGINT DEFAULT 0,
  paid_balance_cents BIGINT DEFAULT 0,
  paid_cash_cents BIGINT DEFAULT 0,
  paid_other_cents BIGINT DEFAULT 0,
  pay_note VARCHAR(255),
  note TEXT,
  created_at DATETIME NOT NULL,
  KEY idx_start (start_at),
  KEY idx_customer (customer_id),
  CONSTRAINT fk_booking_customer FOREIGN KEY (customer_id) REFERENCES customers(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS booking_items (
  id INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
  booking_id INT NOT NULL,
  item_type VARCHAR(20) NOT NULL,
  service_item_id INT,
  product_id INT,
  staff_id INT,
  item_name VARCHAR(100),
  unit_price_cents BIGINT DEFAULT 0,
  qty DOUBLE DEFAULT 1,
  amount_cents BIGINT DEFAULT 0,
  refunded_qty DOUBLE DEFAULT 0,
  note TEXT,
  KEY idx_booking (booking_id),
  CONSTRAINT fk_item_booking FOREIGN KEY (booking_id) REFERENCES bookings(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS amount_logs (
  id INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
  entity_type VARCHAR(30) NOT NULL,
  entity_id INT NOT NULL,
  field_name VARCHAR(50),
  old_value BIGINT,
  new_value BIGINT,
  operator_id INT,
  reason VARCHAR(255),
  created_at DATETIME NOT NULL,
  KEY idx_entity (entity_type, entity_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS recharge_orders (
  id INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
  customer_id INT NOT NULL,
  pay_amount_cents BIGINT NOT NULL,
  gift_amount_cents BIGINT DEFAULT 0,
  gift_rule_id INT,
  pay_method VARCHAR(20),
  staff_id INT,
  note TEXT,
  created_at DATETIME NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS recharge_gift_rules (
  id INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(100),
  min_pay_amount_cents BIGINT,
  gift_amount_cents BIGINT,
  gift_percent DOUBLE,
  sort_order INT DEFAULT 0,
  is_active TINYINT(1) DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS wallet_transactions (
  id INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
  customer_id INT NOT NULL,
  type VARCHAR(20) NOT NULL,
  amount_cents BIGINT NOT NULL,
  balance_after_cents BIGINT NOT NULL,
  source_type VARCHAR(30),
  source_id VARCHAR(30),
  operator_id INT,
  note TEXT,
  created_at DATETIME NOT NULL,
  KEY idx_customer (customer_id),
  KEY idx_created (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS commission_rules (
  id INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
  priority INT DEFAULT 0,
  staff_id INT,
  role_type_id INT,
  service_item_id INT,
  category VARCHAR(50),
  scope VARCHAR(20) NOT NULL DEFAULT 'service',
  rate DOUBLE NOT NULL,
  is_active TINYINT(1) DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS commissions (
  id INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
  booking_id INT,
  booking_item_id INT NOT NULL,
  staff_id INT NOT NULL,
  base_amount_cents BIGINT NOT NULL,
  rate DOUBLE,
  amount_cents BIGINT NOT NULL,
  rule_snapshot TEXT,
  status VARCHAR(20) DEFAULT 'pending',
  adjusted_amount_cents BIGINT,
  adjust_reason VARCHAR(255),
  is_reversal TINYINT(1) DEFAULT 0,
  period VARCHAR(10),
  created_at DATETIME NOT NULL,
  KEY idx_period (period),
  KEY idx_staff (staff_id),
  KEY idx_booking (booking_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS settings (
  `key` VARCHAR(50) NOT NULL PRIMARY KEY,
  `value` TEXT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

SET FOREIGN_KEY_CHECKS = 1;
