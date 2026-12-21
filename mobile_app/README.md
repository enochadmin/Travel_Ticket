# EEC TravelPass Mobile App (Flutter)

Native Flutter mobile client for **EEC Travel Ticket Management** (Android & iOS).

## Supported Roles
- **Ticket Requester (`user`)**: Dashboard summary, submit For-Self & On-Behalf travel requests, manage additional passengers, edit/delete first-stage pending requests, track approval status & notifications.
- **Project Manager (`project-manager`, `head-office-manager`)**: Team approval queue (`pending_pm`), approve/reject with reason, switch between Team Requests and personal tickets.
- **Commercial Director (`commercial-director`)**: Organization overview, top destinations, CM approval queue (`pending_commercial` -> `approved` for national or `pending_ceo` for international), reject with reason, personal tickets.
- **Reception Booker (`reception`)**: Approved tickets queue & archived history, batch Process & Archive, Record Booking (carrier, PNR, reference, notes), reject approved duplicates with reason.

## Building Android APK (for cPanel / LAN)

```powershell
cd mobile_app
flutter build apk --release --dart-define=API_BASE_URL=https://travelticketing.eecproducts.com/api
```
Copy `mobile_app/build/app/outputs/flutter-apk/app-release.apk` to `public/downloads/eec-travelpass.apk`.

## Building Native iOS App (`.ipa`)

Apple requires macOS + Xcode to compile and sign iOS `.ipa` binaries (this cannot run on Windows). Two ways to build it:
1. **On a Mac with Xcode & an Apple Developer account:**
   ```bash
   cd mobile_app
   flutter build ipa --release --dart-define=API_BASE_URL=https://travelticketing.eecproducts.com/api
   ```
2. **Without owning a Mac (Cloud macOS build):**
   Run the included GitHub Actions workflow `.github/workflows/build-ios.yml` on `macos-latest`.

### Publishing iOS on the Landing Page
- **TestFlight / App Store (Recommended):** Set `IOS_APP_URL=https://testflight.apple.com/join/...` in Laravel `.env`.
- **Direct OTA `.ipa` (Ad-Hoc / Enterprise over HTTPS):** Place the signed `.ipa` at `public/downloads/eec-travelpass.ipa` on your cPanel server; the landing page will automatically serve it via Apple's `itms-services://` manifest at `/download-app/manifest.plist`.
