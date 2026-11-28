// GENERATED CODE - DO NOT MODIFY BY HAND

part of 'queue_providers.dart';

// **************************************************************************
// RiverpodGenerator
// **************************************************************************

// GENERATED CODE - DO NOT MODIFY BY HAND
// ignore_for_file: type=lint, type=warning

@ProviderFor(staffQueueRepository)
final staffQueueRepositoryProvider = StaffQueueRepositoryProvider._();

final class StaffQueueRepositoryProvider
    extends
        $FunctionalProvider<
          StaffQueueRepository,
          StaffQueueRepository,
          StaffQueueRepository
        >
    with $Provider<StaffQueueRepository> {
  StaffQueueRepositoryProvider._()
    : super(
        from: null,
        argument: null,
        retry: null,
        name: r'staffQueueRepositoryProvider',
        isAutoDispose: false,
        dependencies: null,
        $allTransitiveDependencies: null,
      );

  @override
  String debugGetCreateSourceHash() => _$staffQueueRepositoryHash();

  @$internal
  @override
  $ProviderElement<StaffQueueRepository> $createElement(
    $ProviderPointer pointer,
  ) => $ProviderElement(pointer);

  @override
  StaffQueueRepository create(Ref ref) {
    return staffQueueRepository(ref);
  }

  /// {@macro riverpod.override_with_value}
  Override overrideWithValue(StaffQueueRepository value) {
    return $ProviderOverride(
      origin: this,
      providerOverride: $SyncValueProvider<StaffQueueRepository>(value),
    );
  }
}

String _$staffQueueRepositoryHash() =>
    r'22f9825afb039de78bae5dcaad8432f7604ebf83';

/// The branch whose line is shown (the first of mine until I pick another).

@ProviderFor(QueueBranchChoice)
final queueBranchChoiceProvider = QueueBranchChoiceProvider._();

/// The branch whose line is shown (the first of mine until I pick another).
final class QueueBranchChoiceProvider
    extends $NotifierProvider<QueueBranchChoice, String?> {
  /// The branch whose line is shown (the first of mine until I pick another).
  QueueBranchChoiceProvider._()
    : super(
        from: null,
        argument: null,
        retry: null,
        name: r'queueBranchChoiceProvider',
        isAutoDispose: true,
        dependencies: null,
        $allTransitiveDependencies: null,
      );

  @override
  String debugGetCreateSourceHash() => _$queueBranchChoiceHash();

  @$internal
  @override
  QueueBranchChoice create() => QueueBranchChoice();

  /// {@macro riverpod.override_with_value}
  Override overrideWithValue(String? value) {
    return $ProviderOverride(
      origin: this,
      providerOverride: $SyncValueProvider<String?>(value),
    );
  }
}

String _$queueBranchChoiceHash() => r'f0b04242039e0f255b110c524b36f5510d3bf050';

/// The branch whose line is shown (the first of mine until I pick another).

abstract class _$QueueBranchChoice extends $Notifier<String?> {
  String? build();
  @$mustCallSuper
  @override
  WhenComplete runBuild() {
    final ref = this.ref as $Ref<String?, String?>;
    final element =
        ref.element
            as $ClassProviderElement<
              AnyNotifier<String?, String?>,
              String?,
              Object?,
              Object?
            >;
    return element.handleCreate(ref, build);
  }
}

/// The board: refetched on every live queue or booking change, and on a slow poll.

@ProviderFor(queueBoard)
final queueBoardProvider = QueueBoardProvider._();

/// The board: refetched on every live queue or booking change, and on a slow poll.

final class QueueBoardProvider
    extends
        $FunctionalProvider<
          AsyncValue<QueueBoard?>,
          QueueBoard?,
          FutureOr<QueueBoard?>
        >
    with $FutureModifier<QueueBoard?>, $FutureProvider<QueueBoard?> {
  /// The board: refetched on every live queue or booking change, and on a slow poll.
  QueueBoardProvider._()
    : super(
        from: null,
        argument: null,
        retry: null,
        name: r'queueBoardProvider',
        isAutoDispose: true,
        dependencies: null,
        $allTransitiveDependencies: null,
      );

  @override
  String debugGetCreateSourceHash() => _$queueBoardHash();

  @$internal
  @override
  $FutureProviderElement<QueueBoard?> $createElement(
    $ProviderPointer pointer,
  ) => $FutureProviderElement(pointer);

  @override
  FutureOr<QueueBoard?> create(Ref ref) {
    return queueBoard(ref);
  }
}

String _$queueBoardHash() => r'f6eee9aa7b538daa793cf4f422b6c3539a470843';

/// The branch's services, for adding a walk-in.

@ProviderFor(queueMenu)
final queueMenuProvider = QueueMenuFamily._();

/// The branch's services, for adding a walk-in.

final class QueueMenuProvider
    extends
        $FunctionalProvider<
          AsyncValue<ServiceMenu>,
          ServiceMenu,
          FutureOr<ServiceMenu>
        >
    with $FutureModifier<ServiceMenu>, $FutureProvider<ServiceMenu> {
  /// The branch's services, for adding a walk-in.
  QueueMenuProvider._({
    required QueueMenuFamily super.from,
    required String super.argument,
  }) : super(
         retry: null,
         name: r'queueMenuProvider',
         isAutoDispose: true,
         dependencies: null,
         $allTransitiveDependencies: null,
       );

  @override
  String debugGetCreateSourceHash() => _$queueMenuHash();

  @override
  String toString() {
    return r'queueMenuProvider'
        ''
        '($argument)';
  }

  @$internal
  @override
  $FutureProviderElement<ServiceMenu> $createElement(
    $ProviderPointer pointer,
  ) => $FutureProviderElement(pointer);

  @override
  FutureOr<ServiceMenu> create(Ref ref) {
    final argument = this.argument as String;
    return queueMenu(ref, argument);
  }

  @override
  bool operator ==(Object other) {
    return other is QueueMenuProvider && other.argument == argument;
  }

  @override
  int get hashCode {
    return argument.hashCode;
  }
}

String _$queueMenuHash() => r'27e987363ca07721e164dcd94655604a450c96de';

/// The branch's services, for adding a walk-in.

final class QueueMenuFamily extends $Family
    with $FunctionalFamilyOverride<FutureOr<ServiceMenu>, String> {
  QueueMenuFamily._()
    : super(
        retry: null,
        name: r'queueMenuProvider',
        dependencies: null,
        $allTransitiveDependencies: null,
        isAutoDispose: true,
      );

  /// The branch's services, for adding a walk-in.

  QueueMenuProvider call(String branch) =>
      QueueMenuProvider._(argument: branch, from: this);

  @override
  String toString() => r'queueMenuProvider';
}
