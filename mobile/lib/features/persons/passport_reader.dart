// Reads the text on a photo of a passport, on the phone itself (Google ML Kit, no upload).
// Not available on the web, where the stub answers null.
export 'passport_reader_stub.dart' if (dart.library.io) 'passport_reader_mlkit.dart';
