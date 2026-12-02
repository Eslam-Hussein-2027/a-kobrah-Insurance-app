import 'package:flutter/widgets.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../../shared/image_picking.dart';
import 'passport_reader.dart';

/// Photo of the passport (camera or gallery) → the text recognised on it. A provider so tests can
/// stand in for the camera and ML Kit.
class PassportScanner {
  const PassportScanner();

  bool get supported => passportScanSupported;

  /// Null when the customer cancelled.
  Future<String?> scan(BuildContext context) async {
    final image = await pickDocumentImage(context);
    if (image == null) return null;
    return await readTextFromImage(image.path) ?? '';
  }
}

final passportScannerProvider = Provider<PassportScanner>((ref) => const PassportScanner());
