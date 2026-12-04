-- Run ONCE on your POS database (kodafirca_db).
-- Receipts are now stored in the database, so they survive Render restarts/deploys.
CREATE TABLE IF NOT EXISTS expense_files (
  file_id INT AUTO_INCREMENT PRIMARY KEY,
  branch_id INT NOT NULL,
  mime VARCHAR(60) NOT NULL,
  file_name VARCHAR(120) NOT NULL,
  file_data MEDIUMBLOB NOT NULL,
  created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_expense_files_branch (branch_id)
) ENGINE=InnoDB;
