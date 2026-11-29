/// Typed models and repositories for the Smart Barber API (/api/v1). Values such as prices,
/// slots and balances always come from the server; nothing here computes business rules.
library;

export 'src/envelope.dart';
export 'src/models/ai_studio.dart';
export 'src/models/app_config.dart';
export 'src/models/booking.dart';
export 'src/models/catalog.dart';
export 'src/models/converters.dart';
export 'src/models/customer_account.dart';
export 'src/models/hair.dart';
export 'src/models/home.dart';
export 'src/models/inventory.dart';
export 'src/models/localized.dart';
export 'src/models/loyalty.dart';
export 'src/models/money.dart';
export 'src/models/notifications.dart';
export 'src/models/salon.dart';
export 'src/models/smart.dart';
export 'src/models/staff.dart';
export 'src/models/staff_work.dart';
export 'src/repositories/ai_studio_repository.dart';
export 'src/repositories/booking_repository.dart';
export 'src/repositories/catalog_repository.dart';
export 'src/repositories/customer_auth_repository.dart';
export 'src/repositories/customer_home_repository.dart';
export 'src/repositories/devices_repository.dart';
export 'src/repositories/hair_repository.dart';
export 'src/repositories/loyalty_repository.dart';
export 'src/repositories/meta_repository.dart';
export 'src/repositories/notification_repository.dart';
export 'src/repositories/salon_repository.dart';
export 'src/repositories/smart_repository.dart';
export 'src/repositories/staff_auth_repository.dart';
export 'src/repositories/staff_inventory_repository.dart';
export 'src/repositories/staff_queue_repository.dart';
export 'src/repositories/staff_work_repository.dart';
