import 'package:flutter/widgets.dart';
import 'package:go_router/go_router.dart';
import 'package:smartbarber_staff/features/auth/login_screen.dart';
import 'package:smartbarber_staff/features/auth/salon_picker_screen.dart';
import 'package:smartbarber_staff/features/auth/two_factor_screen.dart';
import 'package:smartbarber_staff/features/booking/booking_screen.dart';
import 'package:smartbarber_staff/features/booking/sale_screen.dart';
import 'package:smartbarber_staff/features/commissions/my_commissions_screen.dart';
import 'package:smartbarber_staff/features/customers/customer_card_screen.dart';
import 'package:smartbarber_staff/features/customers/customers_screen.dart';
import 'package:smartbarber_staff/features/me/me_screen.dart';
import 'package:smartbarber_staff/features/notifications/notifications_screen.dart';
import 'package:smartbarber_staff/features/queue/queue_screen.dart';
import 'package:smartbarber_staff/features/schedule/schedule_screen.dart';
import 'package:smartbarber_staff/features/shell/placeholder_tabs.dart';
import 'package:smartbarber_staff/features/shell/staff_shell.dart';
import 'package:smartbarber_staff/features/splash/splash_screen.dart';
import 'package:smartbarber_staff/features/stock/stock_check_screen.dart';
import 'package:smartbarber_staff/features/today/today_screen.dart';
import 'package:smartbarber_staff/features/wallet/wallet_stamp_screen.dart';

part 'routes.g.dart';

@TypedGoRoute<SplashRoute>(path: '/splash')
class SplashRoute extends GoRouteData with $SplashRoute {
  const new();

  @override
  Widget build(BuildContext context, GoRouterState state) => const SplashScreen();
}

@TypedGoRoute<LoginRoute>(
  path: '/login',
  routes: [TypedGoRoute<TwoFactorRoute>(path: '2fa'), TypedGoRoute<SalonPickerRoute>(path: 'salon')],
)
class LoginRoute extends GoRouteData with $LoginRoute {
  const new();

  @override
  Widget build(BuildContext context, GoRouterState state) => const LoginScreen();
}

class TwoFactorRoute extends GoRouteData with $TwoFactorRoute {
  const new();

  @override
  Widget build(BuildContext context, GoRouterState state) => const TwoFactorScreen();
}

class SalonPickerRoute extends GoRouteData with $SalonPickerRoute {
  const new();

  @override
  Widget build(BuildContext context, GoRouterState state) => const SalonPickerScreen();
}

@TypedStatefulShellRoute<StaffShellRoute>(
  branches: [
    TypedStatefulShellBranch<TodayBranch>(
      routes: [
        TypedGoRoute<TodayRoute>(
          path: '/today',
          routes: [
            TypedGoRoute<BookingRoute>(path: 'booking/:id', routes: [TypedGoRoute<SaleRoute>(path: 'sale')]),
            TypedGoRoute<TodayCustomerRoute>(path: 'customer/:id'),
            TypedGoRoute<NotificationsRoute>(path: 'notifications'),
          ],
        ),
      ],
    ),
    TypedStatefulShellBranch<QueueBranch>(routes: [TypedGoRoute<QueueRoute>(path: '/queue')]),
    TypedStatefulShellBranch<CustomersBranch>(
      routes: [
        TypedGoRoute<CustomersRoute>(path: '/customers', routes: [TypedGoRoute<CustomerCardRoute>(path: ':id')]),
      ],
    ),
    TypedStatefulShellBranch<PosBranch>(routes: [TypedGoRoute<PosRoute>(path: '/pos')]),
    TypedStatefulShellBranch<MeBranch>(
      routes: [
        TypedGoRoute<MeRoute>(
          path: '/me',
          routes: [
            TypedGoRoute<ScheduleRoute>(path: 'schedule'),
            TypedGoRoute<TimeOffRoute>(path: 'time-off'),
            TypedGoRoute<StockCheckRoute>(path: 'stock'),
            TypedGoRoute<WalletStampRoute>(path: 'wallet'),
            TypedGoRoute<MyCommissionsRoute>(path: 'commissions', routes: [TypedGoRoute<CommissionStatementRoute>(path: ':id')]),
          ],
        ),
      ],
    ),
  ],
)
class StaffShellRoute extends StatefulShellRouteData {
  const new();

  @override
  Widget builder(BuildContext context, GoRouterState state, StatefulNavigationShell navigationShell) => StaffShell(
    currentIndex: navigationShell.currentIndex,
    onSelect: (i) => navigationShell.goBranch(i, initialLocation: i == navigationShell.currentIndex),
    child: navigationShell,
  );
}

class TodayBranch extends StatefulShellBranchData {
  const new();
}

class QueueBranch extends StatefulShellBranchData {
  const new();
}

class CustomersBranch extends StatefulShellBranchData {
  const new();
}

class PosBranch extends StatefulShellBranchData {
  const new();
}

class MeBranch extends StatefulShellBranchData {
  const new();
}

class TodayRoute extends GoRouteData with $TodayRoute {
  const new();

  @override
  Widget build(BuildContext context, GoRouterState state) => const TodayScreen();
}

class QueueRoute extends GoRouteData with $QueueRoute {
  const new();

  @override
  Widget build(BuildContext context, GoRouterState state) => const QueueScreen();
}

class CustomersRoute extends GoRouteData with $CustomersRoute {
  const new();

  @override
  Widget build(BuildContext context, GoRouterState state) => const CustomersScreen();
}

class PosRoute extends GoRouteData with $PosRoute {
  const new();

  @override
  Widget build(BuildContext context, GoRouterState state) => const PosTab();
}

class MeRoute extends GoRouteData with $MeRoute {
  const new();

  @override
  Widget build(BuildContext context, GoRouterState state) => const MeScreen();
}

class BookingRoute extends GoRouteData with $BookingRoute {
  const new({required this.id});

  final String id;

  @override
  Widget build(BuildContext context, GoRouterState state) => BookingScreen(id: id);
}

class SaleRoute extends GoRouteData with $SaleRoute {
  const new({required this.id});

  final String id;

  @override
  Widget build(BuildContext context, GoRouterState state) => SaleScreen(booking: id);
}

class TodayCustomerRoute extends GoRouteData with $TodayCustomerRoute {
  const new({required this.id});

  final String id;

  @override
  Widget build(BuildContext context, GoRouterState state) => CustomerCardScreen(id: id);
}

class CustomerCardRoute extends GoRouteData with $CustomerCardRoute {
  const new({required this.id});

  final String id;

  @override
  Widget build(BuildContext context, GoRouterState state) => CustomerCardScreen(id: id);
}

class ScheduleRoute extends GoRouteData with $ScheduleRoute {
  const new();

  @override
  Widget build(BuildContext context, GoRouterState state) => const ScheduleScreen();
}

class TimeOffRoute extends GoRouteData with $TimeOffRoute {
  const new();

  @override
  Widget build(BuildContext context, GoRouterState state) => const TimeOffScreen();
}

/// My notification centre (bell on Today).
class NotificationsRoute extends GoRouteData with $NotificationsRoute {
  const new();

  @override
  Widget build(BuildContext context, GoRouterState state) => const NotificationsScreen();
}

/// Scan or type a barcode: product, price and stock at my branch.
class StockCheckRoute extends GoRouteData with $StockCheckRoute {
  const new();

  @override
  Widget build(BuildContext context, GoRouterState state) => const StockCheckScreen();
}

/// Scan a customer's digital stamp card and stamp today's visit (ADR-021).
class WalletStampRoute extends GoRouteData with $WalletStampRoute {
  const new();

  @override
  Widget build(BuildContext context, GoRouterState state) => const WalletStampScreen();
}

/// My commissions: this month so far and my statements.
class MyCommissionsRoute extends GoRouteData with $MyCommissionsRoute {
  const new();

  @override
  Widget build(BuildContext context, GoRouterState state) => const MyCommissionsScreen();
}

class CommissionStatementRoute extends GoRouteData with $CommissionStatementRoute {
  const new({required this.id});

  final String id;

  @override
  Widget build(BuildContext context, GoRouterState state) => CommissionStatementScreen(id: id);
}
