import 'dart:io';

import 'package:google_mlkit_text_recognition/google_mlkit_text_recognition.dart';

/// Android and iOS: ML Kit's Latin text recognition, which covers the passport's MRZ lines.
final bool passportScanSupported = Platform.isAndroid || Platform.isIOS;

Future<String?> readTextFromImage(String path) async {
  final recognizer = TextRecognizer(script: TextRecognitionScript.latin);
  try {
    final recognised = await recognizer.processImage(InputImage.fromFilePath(path));
    return recognised.text;
  } finally {
    await recognizer.close();
  }
}
