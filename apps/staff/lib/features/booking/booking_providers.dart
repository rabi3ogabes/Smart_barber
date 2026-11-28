import 'package:flutter/foundation.dart';
import 'package:image_picker/image_picker.dart';
import 'package:riverpod_annotation/riverpod_annotation.dart';
import 'package:sb_api/sb_api.dart';
import 'package:smartbarber_staff/app/providers.dart';
import 'package:smartbarber_staff/features/common/async_view.dart';

part 'booking_providers.g.dart';

/// Takes a photo with the camera (overridden in tests). Null when the barber cancels.
typedef PhotoTaker = Future<Uint8List?> Function();

@Riverpod(keepAlive: true)
PhotoTaker photoTaker(Ref ref) => () async {
  final file = await ImagePicker().pickImage(source: ImageSource.camera, maxWidth: 1600, imageQuality: 82);
  return file == null ? null : await file.readAsBytes();
};

@Riverpod(keepAlive: true)
Future<List<HairStyle>> hairStyles(Ref ref) async => (await ref.watch(staffWorkRepositoryProvider).styles()).orThrow;

/// The branch menu (server prices) for "add a service / add-on".
@riverpod
Future<ServiceMenu> branchMenu(Ref ref, String branch) async => (await ref.watch(catalogRepositoryProvider).menu(branch)).orThrow;
