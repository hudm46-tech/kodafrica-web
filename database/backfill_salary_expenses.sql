-- OPTIONAL. Run ONCE only if you want your OLD salary payments (made before this update)
-- to count as expenses in Profit, P&L and Tax reports.
-- WARNING: do NOT run it if you already typed those salaries into the Expenses page by hand,
-- or they will be counted twice.
INSERT INTO expenses (branch_id, employee_id, category, description, amount, expense_date, notes, last_updated)
SELECT sp.branch_id, 0,
       CASE sp.payment_type WHEN 'POSHO' THEN 'STAFF_POSHO' WHEN 'OVERTIME' THEN 'STAFF_OVERTIME'
            WHEN 'ADVANCE' THEN 'STAFF_ADVANCE' WHEN 'NSSF' THEN 'STAFF_NSSF' ELSE 'STAFF_SALARY' END,
       CONCAT(sp.payment_type, ' - ', e.full_name, ' (', sp.period_month, ' ', sp.period_year, ')'),
       sp.amount_paid, sp.payment_date, CONCAT('SALARY_PAYMENT:', sp.payment_id), NOW()
FROM salary_payments sp
JOIN employees e ON e.employee_id = sp.employee_id
WHERE NOT EXISTS (SELECT 1 FROM expenses x WHERE x.notes = CONCAT('SALARY_PAYMENT:', sp.payment_id));
