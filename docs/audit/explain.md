# EXPLAIN — the 20 heaviest queries

Captured on 2026-11-29 by crawling 17 dashboard pages (slow-query log at 0 ms) against a production-sized copy: 82k customers, 147k bookings over two years, 66k sales, 115k sale lines, 98k payments, 82k invoices, 84k notification logs, 96k audit rows, 100k usage records. After the Phase 15 fixes (PERF-01…03). `type` = access method (`ref`/`range` use an index; `ALL` would be a full scan).

1. **222 ms total, ×1** — GET reports/sales  
   `select i.barber_id, COALESCE(SUM(CASE WHEN i.type IN ('service','addon') THEN CASE WHEN i.quantity = 0 THEN 0 ELSE (i.line_total * (i.quantity - i.refunded_quantity)) DIV i.quantity END ELSE 0 END),0) AS services, COALES`  
   Plan: i: ref via pos_order_items_salon_id_foreign (~56724 rows); pos_orders: eq_ref via PRIMARY (~1 rows)

2. **84 ms total, ×3** — GET reports  
   `select count(*) as `aggregate` from (select customer_id, max(starts_at) as last_at from `bookings` where `salon_id` = ? and `status` = ? group by `customer_id`) as `v` inner join `customers` on `customers`.`id` = `v`.`cu`  
   Plan: customers: ALL via NULL (~81396 rows) — **fixed after this capture**: the join now filters `customers.salon_id`; re-EXPLAIN: customers ref via customers_salon_id_phone_unique, bookings ref via bookings_salon_status_customer_index.

3. **57 ms total, ×2** — GET settings/billing  
   `select sum(`quantity`) as `aggregate` from `usage_records` where `salon_id` = ? and `meter` = ? and `occurred_at` >= ?`  
   Plan: usage_records: range via usage_records_salon_id_meter_occurred_at_index (~9648 rows)

4. **49 ms total, ×15** — GET settings/billing  
   `update `sessions` set `payload` = ?, `last_activity` = ?, `user_id` = ?, `ip_address` = ?, `user_agent` = ? where `id` = ?`  
   Plan: sessions: range via PRIMARY (~1 rows)

5. **45 ms total, ×63** — GET settings/billing  
   `select `roles`.*, `model_has_roles`.`model_id` as `pivot_model_id`, `model_has_roles`.`role_id` as `pivot_role_id`, `model_has_roles`.`model_type` as `pivot_model_type`, `model_has_roles`.`salon_id` as `pivot_salon_id` f`  
   Plan: model_has_roles: ref via model_has_roles_model_id_model_type_index (~1 rows); roles: eq_ref via PRIMARY (~1 rows)

6. **28 ms total, ×36** — GET settings/billing  
   `select `permissions`.*, `role_has_permissions`.`role_id` as `pivot_role_id`, `role_has_permissions`.`permission_id` as `pivot_permission_id` from `permissions` inner join `role_has_permissions` on `permissions`.`id` = `r`  
   Plan: role_has_permissions: ref via role_has_permissions_role_id_foreign (~79 rows); permissions: eq_ref via PRIMARY (~1 rows)

7. **27 ms total, ×44** — GET settings/billing  
   `select `feature_key` from `salon_features` where `salon_id` = ? and `enabled` = ? and (`expires_at` is null or `expires_at` > ?)`  
   Plan: salon_features: ref via salon_features_salon_id_feature_key_unique (~2 rows)

8. **24 ms total, ×15** — GET settings/billing  
   `select * from `sessions` where `id` = ? limit 1`  
   Plan: sessions: const via PRIMARY (~1 rows)

9. **23 ms total, ×36** — GET settings/billing  
   `select `permissions`.*, `model_has_permissions`.`model_id` as `pivot_model_id`, `model_has_permissions`.`permission_id` as `pivot_permission_id`, `model_has_permissions`.`model_type` as `pivot_model_type`, `model_has_per`  
   Plan: model_has_permissions: ref via PRIMARY (~1 rows); permissions: eq_ref via PRIMARY (~1 rows)

10. **17 ms total, ×25** — GET settings/billing  
   `select * from `branches` where `is_active` = ? and `branches`.`salon_id` = ? and `branches`.`deleted_at` is null order by `sort_order` asc, `id` asc`  
   Plan: branches: ref via branches_salon_id_is_active_index (~1 rows)

11. **14 ms total, ×25** — GET bookings  
   `select * from `branches` where `branches`.`id` in (1) and `branches`.`salon_id` = ? and `branches`.`deleted_at` is null`  
   Plan: branches: const via PRIMARY (~1 rows)

12. **11 ms total, ×15** — GET reports  
   `select coalesce(sum(revenue_amount), 0) as revenue_amount, coalesce(sum(tips_amount), 0) as tips_amount, coalesce(sum(refunds_amount), 0) as refunds_amount, coalesce(sum(items_sold), 0) as items_sold, coalesce(sum(bookin`  
   Plan: metrics_daily: range via metrics_daily_unique (~1 rows)

13. **11 ms total, ×18** — GET settings/billing  
   `select count(*) as `aggregate` from `notifications` where `salon_id` = ? and `notifiable_type` = ? and `notifiable_id` = ? and `read_at` is null`  
   Plan: notifications: ref via notifications_salon_id_foreign (~1 rows)

14. **10 ms total, ×15** — GET settings/billing  
   `select * from `users` where `id` = ? and `users`.`deleted_at` is null limit 1`  
   Plan: users: const via PRIMARY (~1 rows)

15. **9 ms total, ×15** — GET settings/billing  
   `select exists(select * from `model_has_roles` inner join `roles` on `roles`.`id` = `model_has_roles`.`role_id` where `model_has_roles`.`model_type` = ? and `model_has_roles`.`model_id` = ? and `roles`.`name` in (?...)) a`  
   Plan: NULL: NULL via NULL (~NULL rows); model_has_roles: ref via model_has_roles_model_id_model_type_index (~1 rows); roles: eq_ref via PRIMARY (~1 rows)

16. **8 ms total, ×18** — GET settings/billing  
   `select `status`, `trial_ends_at`, `grace_ends_at`, `cancel_at_period_end`, `current_period_end` from `salon_subscriptions` where `salon_id` = ? order by `id` desc limit 1`  
   Plan: salon_subscriptions: ref via salon_subscriptions_salon_id_foreign (~1 rows)

17. **8 ms total, ×12** — GET settings/billing  
   `select `permissions`.*, `model_has_permissions`.`model_id` as `pivot_model_id`, `model_has_permissions`.`permission_id` as `pivot_permission_id`, `model_has_permissions`.`model_type` as `pivot_model_type`, `model_has_per`  
   Plan: model_has_permissions: ref via PRIMARY (~1 rows); permissions: eq_ref via PRIMARY (~1 rows)

18. **8 ms total, ×15** — GET settings/billing  
   `select * from `salons` where `slug` = ? and `status` != ? and `salons`.`deleted_at` is null limit 1`  
   Plan: salons: const via salons_slug_unique (~1 rows)

19. **8 ms total, ×15** — GET settings/billing  
   `select * from `salon_user` where `user_id` = ? and `salon_id` = ? limit 1`  
   Plan: salon_user: const via salon_user_salon_id_user_id_unique (~1 rows)

20. **7 ms total, ×18** — GET settings/billing  
   `select `number`, `due_at`, `total_amount`, `currency` from `platform_invoices` where `salon_id` = ? and `status` = ? order by `due_at` asc limit 1`  
   Plan: platform_invoices: ref via platform_invoices_salon_id_status_index (~1 rows)
