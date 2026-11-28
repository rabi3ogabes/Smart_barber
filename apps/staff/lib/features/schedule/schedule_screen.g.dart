// GENERATED CODE - DO NOT MODIFY BY HAND

part of 'schedule_screen.dart';

// **************************************************************************
// RiverpodGenerator
// **************************************************************************

// GENERATED CODE - DO NOT MODIFY BY HAND
// ignore_for_file: type=lint, type=warning
/// The next two weeks of working times (from the server's schedule: hours, breaks, days off).

@ProviderFor(mySchedule)
final myScheduleProvider = MyScheduleProvider._();

/// The next two weeks of working times (from the server's schedule: hours, breaks, days off).

final class MyScheduleProvider
    extends
        $FunctionalProvider<
          AsyncValue<List<BranchSchedule>>,
          List<BranchSchedule>,
          FutureOr<List<BranchSchedule>>
        >
    with
        $FutureModifier<List<BranchSchedule>>,
        $FutureProvider<List<BranchSchedule>> {
  /// The next two weeks of working times (from the server's schedule: hours, breaks, days off).
  MyScheduleProvider._()
    : super(
        from: null,
        argument: null,
        retry: null,
        name: r'myScheduleProvider',
        isAutoDispose: true,
        dependencies: null,
        $allTransitiveDependencies: null,
      );

  @override
  String debugGetCreateSourceHash() => _$myScheduleHash();

  @$internal
  @override
  $FutureProviderElement<List<BranchSchedule>> $createElement(
    $ProviderPointer pointer,
  ) => $FutureProviderElement(pointer);

  @override
  FutureOr<List<BranchSchedule>> create(Ref ref) {
    return mySchedule(ref);
  }
}

String _$myScheduleHash() => r'2050780821bfc59dcfde03b8d71495fc7e924b67';

@ProviderFor(myTimeOff)
final myTimeOffProvider = MyTimeOffProvider._();

final class MyTimeOffProvider
    extends
        $FunctionalProvider<
          AsyncValue<List<TimeOffRequest>>,
          List<TimeOffRequest>,
          FutureOr<List<TimeOffRequest>>
        >
    with
        $FutureModifier<List<TimeOffRequest>>,
        $FutureProvider<List<TimeOffRequest>> {
  MyTimeOffProvider._()
    : super(
        from: null,
        argument: null,
        retry: null,
        name: r'myTimeOffProvider',
        isAutoDispose: true,
        dependencies: null,
        $allTransitiveDependencies: null,
      );

  @override
  String debugGetCreateSourceHash() => _$myTimeOffHash();

  @$internal
  @override
  $FutureProviderElement<List<TimeOffRequest>> $createElement(
    $ProviderPointer pointer,
  ) => $FutureProviderElement(pointer);

  @override
  FutureOr<List<TimeOffRequest>> create(Ref ref) {
    return myTimeOff(ref);
  }
}

String _$myTimeOffHash() => r'30a0aa040c3c83abed6fa625a496509035d865df';
