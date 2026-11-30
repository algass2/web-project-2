-- Run this ONCE in phpMyAdmin: click jvi_platform in the sidebar → SQL tab → paste → Go
-- Adds the payments table used by pay.php (in-app payment).
CREATE TABLE IF NOT EXISTS payments (
  id         INT AUTO_INCREMENT PRIMARY KEY,
  order_id   INT NOT NULL,
  user_id    INT NOT NULL,
  amount     DECIMAL(12,2) NOT NULL,
  method     VARCHAR(30)  NOT NULL,                       -- orange_money | afrimoney | card
  account    VARCHAR(30)  NOT NULL,                       -- masked phone or card number, e.g. ****3456
  reference  VARCHAR(40)  NOT NULL UNIQUE,
  status     VARCHAR(20)  NOT NULL DEFAULT 'successful',  -- successful | failed
  created_at DATETIME NOT NULL,
  FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE,
  FOREIGN KEY (user_id)  REFERENCES users(id)  ON DELETE CASCADE
);
