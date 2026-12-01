<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Mpdf\QrCode\Output\Svg;
use Mpdf\QrCode\QrCode;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/**
 * Local development only: hand the Android test build (mobile/build-apk.cmd) to a phone on the same
 * Wi-Fi without sending the file. The laptop shows /app with a QR code; the phone scans it and
 * downloads the app. Answers 404 anywhere but APP_ENV=local.
 */
class AppDownloadController extends Controller
{
    public function show(Request $request): View
    {
        $apk = $this->apk();
        $page = url('/app');

        return view('app-download', [
            'ready' => $apk !== null,
            'page' => $page,
            'download' => url('/app/download'),
            'builtAt' => $apk !== null ? date('Y-m-d H:i', (int) filemtime($apk)) : null,
            'sizeMb' => $apk !== null ? round(filesize($apk) / 1048576) : null,
            // Opened as localhost, a QR would point the phone at itself: use the network address.
            'onLocalhost' => in_array($request->getHost(), ['localhost', '127.0.0.1', '::1'], true),
            'qr' => (new Svg)->output(new QrCode($page, 'M'), 240),
        ]);
    }

    public function download(): BinaryFileResponse
    {
        $apk = $this->apk() ?? abort(404);

        return response()->download($apk, 'alarabia-insurance.apk', [
            'Content-Type' => 'application/vnd.android.package-archive',
        ]);
    }

    /** The file build-apk.cmd leaves in the mobile folder next to the backend. */
    private function apk(): ?string
    {
        $path = realpath(base_path('../mobile/alarabia-insurance.apk'));

        return $path !== false && is_file($path) ? $path : null;
    }
}
