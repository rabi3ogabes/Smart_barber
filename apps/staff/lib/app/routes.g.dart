// GENERATED CODE - DO NOT MODIFY BY HAND

part of 'routes.dart';

// **************************************************************************
// GoRouterGenerator
// **************************************************************************

List<RouteBase> get $appRoutes => [$splashRoute, $loginRoute, $staffShellRoute];

RouteBase get $splashRoute => GoRouteData.$route(
  path: '/splash',
  hasOverriddenOnExit: false,
  factory: $SplashRoute._fromState,
);

mixin $SplashRoute on GoRouteData {
  static SplashRoute _fromState(GoRouterState state) => const SplashRoute();

  @override
  String get location => GoRouteData.$location('/splash');

  @override
  void go(BuildContext context) => context.go(location);

  @override
  Future<T?> push<T>(BuildContext context) => context.push<T>(location);

  @override
  void pushReplacement(BuildContext context) =>
      context.pushReplacement(location);

  @override
  void replace(BuildContext context) => context.replace(location);
}

RouteBase get $loginRoute => GoRouteData.$route(
  path: '/login',
  hasOverriddenOnExit: false,
  factory: $LoginRoute._fromState,
  routes: [
    GoRouteData.$route(
      path: '2fa',
      hasOverriddenOnExit: false,
      factory: $TwoFactorRoute._fromState,
    ),
    GoRouteData.$route(
      path: 'salon',
      hasOverriddenOnExit: false,
      factory: $SalonPickerRoute._fromState,
    ),
  ],
);

mixin $LoginRoute on GoRouteData {
  static LoginRoute _fromState(GoRouterState state) => const LoginRoute();

  @override
  String get location => GoRouteData.$location('/login');

  @override
  void go(BuildContext context) => context.go(location);

  @override
  Future<T?> push<T>(BuildContext context) => context.push<T>(location);

  @override
  void pushReplacement(BuildContext context) =>
      context.pushReplacement(location);

  @override
  void replace(BuildContext context) => context.replace(location);
}

mixin $TwoFactorRoute on GoRouteData {
  static TwoFactorRoute _fromState(GoRouterState state) =>
      const TwoFactorRoute();

  @override
  String get location => GoRouteData.$location('/login/2fa');

  @override
  void go(BuildContext context) => context.go(location);

  @override
  Future<T?> push<T>(BuildContext context) => context.push<T>(location);

  @override
  void pushReplacement(BuildContext context) =>
      context.pushReplacement(location);

  @override
  void replace(BuildContext context) => context.replace(location);
}

mixin $SalonPickerRoute on GoRouteData {
  static SalonPickerRoute _fromState(GoRouterState state) =>
      const SalonPickerRoute();

  @override
  String get location => GoRouteData.$location('/login/salon');

  @override
  void go(BuildContext context) => context.go(location);

  @override
  Future<T?> push<T>(BuildContext context) => context.push<T>(location);

  @override
  void pushReplacement(BuildContext context) =>
      context.pushReplacement(location);

  @override
  void replace(BuildContext context) => context.replace(location);
}

RouteBase get $staffShellRoute => StatefulShellRouteData.$route(
  factory: $StaffShellRouteExtension._fromState,
  branches: [
    StatefulShellBranchData.$branch(
      routes: [
        GoRouteData.$route(
          path: '/today',
          hasOverriddenOnExit: false,
          factory: $TodayRoute._fromState,
          routes: [
            GoRouteData.$route(
              path: 'booking/:id',
              hasOverriddenOnExit: false,
              factory: $BookingRoute._fromState,
              routes: [
                GoRouteData.$route(
                  path: 'sale',
                  hasOverriddenOnExit: false,
                  factory: $SaleRoute._fromState,
                ),
              ],
            ),
            GoRouteData.$route(
              path: 'customer/:id',
              hasOverriddenOnExit: false,
              factory: $TodayCustomerRoute._fromState,
            ),
            GoRouteData.$route(
              path: 'notifications',
              hasOverriddenOnExit: false,
              factory: $NotificationsRoute._fromState,
            ),
          ],
        ),
      ],
    ),
    StatefulShellBranchData.$branch(
      routes: [
        GoRouteData.$route(
          path: '/queue',
          hasOverriddenOnExit: false,
          factory: $QueueRoute._fromState,
        ),
      ],
    ),
    StatefulShellBranchData.$branch(
      routes: [
        GoRouteData.$route(
          path: '/customers',
          hasOverriddenOnExit: false,
          factory: $CustomersRoute._fromState,
          routes: [
            GoRouteData.$route(
              path: ':id',
              hasOverriddenOnExit: false,
              factory: $CustomerCardRoute._fromState,
            ),
          ],
        ),
      ],
    ),
    StatefulShellBranchData.$branch(
      routes: [
        GoRouteData.$route(
          path: '/pos',
          hasOverriddenOnExit: false,
          factory: $PosRoute._fromState,
        ),
      ],
    ),
    StatefulShellBranchData.$branch(
      routes: [
        GoRouteData.$route(
          path: '/me',
          hasOverriddenOnExit: false,
          factory: $MeRoute._fromState,
          routes: [
            GoRouteData.$route(
              path: 'schedule',
              hasOverriddenOnExit: false,
              factory: $ScheduleRoute._fromState,
            ),
            GoRouteData.$route(
              path: 'time-off',
              hasOverriddenOnExit: false,
              factory: $TimeOffRoute._fromState,
            ),
            GoRouteData.$route(
              path: 'stock',
              hasOverriddenOnExit: false,
              factory: $StockCheckRoute._fromState,
            ),
            GoRouteData.$route(
              path: 'wallet',
              hasOverriddenOnExit: false,
              factory: $WalletStampRoute._fromState,
            ),
            GoRouteData.$route(
              path: 'commissions',
              hasOverriddenOnExit: false,
              factory: $MyCommissionsRoute._fromState,
              routes: [
                GoRouteData.$route(
                  path: ':id',
                  hasOverriddenOnExit: false,
                  factory: $CommissionStatementRoute._fromState,
                ),
              ],
            ),
          ],
        ),
      ],
    ),
  ],
);

extension $StaffShellRouteExtension on StaffShellRoute {
  static StaffShellRoute _fromState(GoRouterState state) =>
      const StaffShellRoute();
}

mixin $TodayRoute on GoRouteData {
  static TodayRoute _fromState(GoRouterState state) => const TodayRoute();

  @override
  String get location => GoRouteData.$location('/today');

  @override
  void go(BuildContext context) => context.go(location);

  @override
  Future<T?> push<T>(BuildContext context) => context.push<T>(location);

  @override
  void pushReplacement(BuildContext context) =>
      context.pushReplacement(location);

  @override
  void replace(BuildContext context) => context.replace(location);
}

mixin $BookingRoute on GoRouteData {
  static BookingRoute _fromState(GoRouterState state) =>
      BookingRoute(id: state.pathParameters['id']!);

  BookingRoute get _self => this as BookingRoute;

  @override
  String get location =>
      GoRouteData.$location('/today/booking/${Uri.encodeComponent(_self.id)}');

  @override
  void go(BuildContext context) => context.go(location);

  @override
  Future<T?> push<T>(BuildContext context) => context.push<T>(location);

  @override
  void pushReplacement(BuildContext context) =>
      context.pushReplacement(location);

  @override
  void replace(BuildContext context) => context.replace(location);
}

mixin $SaleRoute on GoRouteData {
  static SaleRoute _fromState(GoRouterState state) =>
      SaleRoute(id: state.pathParameters['id']!);

  SaleRoute get _self => this as SaleRoute;

  @override
  String get location => GoRouteData.$location(
    '/today/booking/${Uri.encodeComponent(_self.id)}/sale',
  );

  @override
  void go(BuildContext context) => context.go(location);

  @override
  Future<T?> push<T>(BuildContext context) => context.push<T>(location);

  @override
  void pushReplacement(BuildContext context) =>
      context.pushReplacement(location);

  @override
  void replace(BuildContext context) => context.replace(location);
}

mixin $TodayCustomerRoute on GoRouteData {
  static TodayCustomerRoute _fromState(GoRouterState state) =>
      TodayCustomerRoute(id: state.pathParameters['id']!);

  TodayCustomerRoute get _self => this as TodayCustomerRoute;

  @override
  String get location =>
      GoRouteData.$location('/today/customer/${Uri.encodeComponent(_self.id)}');

  @override
  void go(BuildContext context) => context.go(location);

  @override
  Future<T?> push<T>(BuildContext context) => context.push<T>(location);

  @override
  void pushReplacement(BuildContext context) =>
      context.pushReplacement(location);

  @override
  void replace(BuildContext context) => context.replace(location);
}

mixin $NotificationsRoute on GoRouteData {
  static NotificationsRoute _fromState(GoRouterState state) =>
      const NotificationsRoute();

  @override
  String get location => GoRouteData.$location('/today/notifications');

  @override
  void go(BuildContext context) => context.go(location);

  @override
  Future<T?> push<T>(BuildContext context) => context.push<T>(location);

  @override
  void pushReplacement(BuildContext context) =>
      context.pushReplacement(location);

  @override
  void replace(BuildContext context) => context.replace(location);
}

mixin $QueueRoute on GoRouteData {
  static QueueRoute _fromState(GoRouterState state) => const QueueRoute();

  @override
  String get location => GoRouteData.$location('/queue');

  @override
  void go(BuildContext context) => context.go(location);

  @override
  Future<T?> push<T>(BuildContext context) => context.push<T>(location);

  @override
  void pushReplacement(BuildContext context) =>
      context.pushReplacement(location);

  @override
  void replace(BuildContext context) => context.replace(location);
}

mixin $CustomersRoute on GoRouteData {
  static CustomersRoute _fromState(GoRouterState state) =>
      const CustomersRoute();

  @override
  String get location => GoRouteData.$location('/customers');

  @override
  void go(BuildContext context) => context.go(location);

  @override
  Future<T?> push<T>(BuildContext context) => context.push<T>(location);

  @override
  void pushReplacement(BuildContext context) =>
      context.pushReplacement(location);

  @override
  void replace(BuildContext context) => context.replace(location);
}

mixin $CustomerCardRoute on GoRouteData {
  static CustomerCardRoute _fromState(GoRouterState state) =>
      CustomerCardRoute(id: state.pathParameters['id']!);

  CustomerCardRoute get _self => this as CustomerCardRoute;

  @override
  String get location =>
      GoRouteData.$location('/customers/${Uri.encodeComponent(_self.id)}');

  @override
  void go(BuildContext context) => context.go(location);

  @override
  Future<T?> push<T>(BuildContext context) => context.push<T>(location);

  @override
  void pushReplacement(BuildContext context) =>
      context.pushReplacement(location);

  @override
  void replace(BuildContext context) => context.replace(location);
}

mixin $PosRoute on GoRouteData {
  static PosRoute _fromState(GoRouterState state) => const PosRoute();

  @override
  String get location => GoRouteData.$location('/pos');

  @override
  void go(BuildContext context) => context.go(location);

  @override
  Future<T?> push<T>(BuildContext context) => context.push<T>(location);

  @override
  void pushReplacement(BuildContext context) =>
      context.pushReplacement(location);

  @override
  void replace(BuildContext context) => context.replace(location);
}

mixin $MeRoute on GoRouteData {
  static MeRoute _fromState(GoRouterState state) => const MeRoute();

  @override
  String get location => GoRouteData.$location('/me');

  @override
  void go(BuildContext context) => context.go(location);

  @override
  Future<T?> push<T>(BuildContext context) => context.push<T>(location);

  @override
  void pushReplacement(BuildContext context) =>
      context.pushReplacement(location);

  @override
  void replace(BuildContext context) => context.replace(location);
}

mixin $ScheduleRoute on GoRouteData {
  static ScheduleRoute _fromState(GoRouterState state) => const ScheduleRoute();

  @override
  String get location => GoRouteData.$location('/me/schedule');

  @override
  void go(BuildContext context) => context.go(location);

  @override
  Future<T?> push<T>(BuildContext context) => context.push<T>(location);

  @override
  void pushReplacement(BuildContext context) =>
      context.pushReplacement(location);

  @override
  void replace(BuildContext context) => context.replace(location);
}

mixin $TimeOffRoute on GoRouteData {
  static TimeOffRoute _fromState(GoRouterState state) => const TimeOffRoute();

  @override
  String get location => GoRouteData.$location('/me/time-off');

  @override
  void go(BuildContext context) => context.go(location);

  @override
  Future<T?> push<T>(BuildContext context) => context.push<T>(location);

  @override
  void pushReplacement(BuildContext context) =>
      context.pushReplacement(location);

  @override
  void replace(BuildContext context) => context.replace(location);
}

mixin $StockCheckRoute on GoRouteData {
  static StockCheckRoute _fromState(GoRouterState state) =>
      const StockCheckRoute();

  @override
  String get location => GoRouteData.$location('/me/stock');

  @override
  void go(BuildContext context) => context.go(location);

  @override
  Future<T?> push<T>(BuildContext context) => context.push<T>(location);

  @override
  void pushReplacement(BuildContext context) =>
      context.pushReplacement(location);

  @override
  void replace(BuildContext context) => context.replace(location);
}

mixin $WalletStampRoute on GoRouteData {
  static WalletStampRoute _fromState(GoRouterState state) =>
      const WalletStampRoute();

  @override
  String get location => GoRouteData.$location('/me/wallet');

  @override
  void go(BuildContext context) => context.go(location);

  @override
  Future<T?> push<T>(BuildContext context) => context.push<T>(location);

  @override
  void pushReplacement(BuildContext context) =>
      context.pushReplacement(location);

  @override
  void replace(BuildContext context) => context.replace(location);
}

mixin $MyCommissionsRoute on GoRouteData {
  static MyCommissionsRoute _fromState(GoRouterState state) =>
      const MyCommissionsRoute();

  @override
  String get location => GoRouteData.$location('/me/commissions');

  @override
  void go(BuildContext context) => context.go(location);

  @override
  Future<T?> push<T>(BuildContext context) => context.push<T>(location);

  @override
  void pushReplacement(BuildContext context) =>
      context.pushReplacement(location);

  @override
  void replace(BuildContext context) => context.replace(location);
}

mixin $CommissionStatementRoute on GoRouteData {
  static CommissionStatementRoute _fromState(GoRouterState state) =>
      CommissionStatementRoute(id: state.pathParameters['id']!);

  CommissionStatementRoute get _self => this as CommissionStatementRoute;

  @override
  String get location =>
      GoRouteData.$location('/me/commissions/${Uri.encodeComponent(_self.id)}');

  @override
  void go(BuildContext context) => context.go(location);

  @override
  Future<T?> push<T>(BuildContext context) => context.push<T>(location);

  @override
  void pushReplacement(BuildContext context) =>
      context.pushReplacement(location);

  @override
  void replace(BuildContext context) => context.replace(location);
}
