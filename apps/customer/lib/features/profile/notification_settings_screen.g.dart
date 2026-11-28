// GENERATED CODE - DO NOT MODIFY BY HAND

part of 'notification_settings_screen.dart';

// **************************************************************************
// RiverpodGenerator
// **************************************************************************

// GENERATED CODE - DO NOT MODIFY BY HAND
// ignore_for_file: type=lint, type=warning

@ProviderFor(NotificationSettings)
final notificationSettingsProvider = NotificationSettingsProvider._();

final class NotificationSettingsProvider
    extends
        $AsyncNotifierProvider<NotificationSettings, NotificationPreferences> {
  NotificationSettingsProvider._()
    : super(
        from: null,
        argument: null,
        retry: null,
        name: r'notificationSettingsProvider',
        isAutoDispose: true,
        dependencies: null,
        $allTransitiveDependencies: null,
      );

  @override
  String debugGetCreateSourceHash() => _$notificationSettingsHash();

  @$internal
  @override
  NotificationSettings create() => NotificationSettings();
}

String _$notificationSettingsHash() =>
    r'08aab34ddfd17ebc9ea3d1901fee7916b9e319bf';

abstract class _$NotificationSettings
    extends $AsyncNotifier<NotificationPreferences> {
  FutureOr<NotificationPreferences> build();
  @$mustCallSuper
  @override
  WhenComplete runBuild() {
    final ref =
        this.ref
            as $Ref<
              AsyncValue<NotificationPreferences>,
              NotificationPreferences
            >;
    final element =
        ref.element
            as $ClassProviderElement<
              AnyNotifier<
                AsyncValue<NotificationPreferences>,
                NotificationPreferences
              >,
              AsyncValue<NotificationPreferences>,
              Object?,
              Object?
            >;
    return element.handleCreate(ref, build);
  }
}

/// My WhatsApp / SMS opt-ins at the current salon (null when no salon is chosen).

@ProviderFor(MessagingConsents)
final messagingConsentsProvider = MessagingConsentsProvider._();

/// My WhatsApp / SMS opt-ins at the current salon (null when no salon is chosen).
final class MessagingConsentsProvider
    extends $AsyncNotifierProvider<MessagingConsents, CommunicationConsents?> {
  /// My WhatsApp / SMS opt-ins at the current salon (null when no salon is chosen).
  MessagingConsentsProvider._()
    : super(
        from: null,
        argument: null,
        retry: null,
        name: r'messagingConsentsProvider',
        isAutoDispose: true,
        dependencies: null,
        $allTransitiveDependencies: null,
      );

  @override
  String debugGetCreateSourceHash() => _$messagingConsentsHash();

  @$internal
  @override
  MessagingConsents create() => MessagingConsents();
}

String _$messagingConsentsHash() => r'8f254c0bdd3dc73e52492927a6dbeac631937ba6';

/// My WhatsApp / SMS opt-ins at the current salon (null when no salon is chosen).

abstract class _$MessagingConsents
    extends $AsyncNotifier<CommunicationConsents?> {
  FutureOr<CommunicationConsents?> build();
  @$mustCallSuper
  @override
  WhenComplete runBuild() {
    final ref =
        this.ref
            as $Ref<AsyncValue<CommunicationConsents?>, CommunicationConsents?>;
    final element =
        ref.element
            as $ClassProviderElement<
              AnyNotifier<
                AsyncValue<CommunicationConsents?>,
                CommunicationConsents?
              >,
              AsyncValue<CommunicationConsents?>,
              Object?,
              Object?
            >;
    return element.handleCreate(ref, build);
  }
}
