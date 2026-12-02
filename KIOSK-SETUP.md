# KYAMCH TQMS — Windows Self-Service Kiosk Setup Guide

This guide configures a Windows kiosk PC to run a login-free KYAMCH TQMS token kiosk in Chrome Kiosk Mode with silent thermal receipt printing.

## 1. Network & LAN Security Prerequisites
- The TQMS application server must be reachable on the internal hospital LAN (e.g., `http://tqms.hospital.local` or `https://tqms.hospital.local`).
- Restrict `/kiosk/*` and `/display*` at the Nginx reverse proxy / hospital firewall so they are accessible **only from internal hospital LAN subnets**, never from the public internet.
- Note that kiosk URLs (`/kiosk/opd`, `/kiosk/ipd`, `/kiosk/imaging`, etc.) are physical-location selectors, not authentication credentials.

## 2. Thermal Printer Driver & Windows Default Printer
1. Install the manufacturer's Windows printer driver for your 58 mm or 80 mm thermal receipt printer (USB or LAN).
2. Open **Windows Settings → Bluetooth & devices → Printers & scanners**.
3. Select the thermal printer and click **Set as default**.
   - Ensure **"Let Windows manage my default printer"** is turned **OFF** so Windows never switches the default printer away from the thermal printer.
4. Open **Printer properties → Preferences / Printing Defaults**:
   - Set paper size to **80mm x Receipt (continuous)** matching your physical 80 mm paper roll (or adjust **Paper Width / Printable Width / Margins** in **Admin → Settings → Token Print Settings**).
   - Set margins to minimum (0–3 mm) and enable **Auto-Cut** if supported by the hardware.
5. Print a Windows **Test Page** to verify paper alignment and legibility before configuring Chrome.

## 3. Dedicated Chrome User-Data Directory & Kiosk Shortcut
Each kiosk should use its own dedicated Chrome profile directory so kiosk settings do not interfere with regular browsing.

1. Create a folder on the kiosk PC, for example:
   ```
   C:\KYAMCH-Kiosk\chrome-profile
   ```
2. Right-click the Desktop → **New → Shortcut**.
3. Enter the target command (replace `<SERVER_URL>` and `<SLUG>` with the issuer URL copied from **Admin → Token Issuers**):
   ```
   "C:\Program Files\Google\Chrome\Application\chrome.exe" --kiosk --kiosk-printing --user-data-dir="C:\KYAMCH-Kiosk\chrome-profile" --no-first-run --disable-pinch --overscroll-history-navigation=0 "http://<SERVER_URL>/kiosk/<SLUG>"
   ```
   Example for OPD Kiosk:
   ```
   "C:\Program Files\Google\Chrome\Application\chrome.exe" --kiosk --kiosk-printing --user-data-dir="C:\KYAMCH-Kiosk\chrome-profile" --no-first-run --disable-pinch --overscroll-history-navigation=0 "http://192.168.10.50/kiosk/opd"
   ```
4. Name the shortcut `KYAMCH Token Kiosk`.

### What the flags do
- `--kiosk`: Launches Chrome full-screen without address bar, tabs, or window controls.
- `--kiosk-printing`: Automatically sends `window.print()` jobs to the Windows default printer without showing the print dialog.
- `--user-data-dir`: Isolates the kiosk session and printer preferences.
- `--disable-pinch --overscroll-history-navigation=0`: Prevents accidental touch-screen zoom or swipe-back navigation.

## 4. Supported Silent-Printing Browser Policy (Recommended)
If Chrome prompts or ignores `--kiosk-printing` due to managed browser policies, configure the official Chrome Enterprise policy on Windows:
- **Registry key:** `HKEY_LOCAL_MACHINE\SOFTWARE\Policies\Google\Chrome`
- **DWORD:** `PrintingEnabled` = `1`
- **String (`REG_SZ`):** `DefaultPrinterSelection` = `{"kind": "local", "namePattern": ".*"}` (or match your exact printer name pattern, e.g., `EPSON TM-T82`)
- **DWORD:** `DisablePrintPreview` = `1` (or rely on `--kiosk-printing`)

## 5. Touch-Screen Kiosk Exit Extension (One-Time Setup)
Because Google Chrome blocks `window.close()` on top-level `--kiosk` windows, a minimal offline Manifest V3 extension is included in `kiosk-extension/` so staff can exit to the Windows desktop by **double-tapping the organization logo** (within 400 ms) without a keyboard.

1. Copy the `kiosk-extension` folder from the TQMS repository to the kiosk PC (e.g. `C:\KYAMCH-Kiosk\kiosk-extension`).
2. Launch Chrome once using the dedicated kiosk profile **without** `--kiosk`:
   ```
   "C:\Program Files\Google\Chrome\Application\chrome.exe" --user-data-dir="C:\KYAMCH-Kiosk\chrome-profile"
   ```
3. Open `chrome://extensions`.
4. Enable **Developer mode** (top-right toggle).
5. Click **Load unpacked** and select `C:\KYAMCH-Kiosk\kiosk-extension`.
6. Close that Chrome window.
7. Launch the `KYAMCH Token Kiosk` shortcut normally.
   - Single tap on the organization logo does nothing.
   - Double-tap (within 400 ms) closes **only** the current kiosk window (blocked while token generation or printing is in progress).

## 6. Optional Automatic Startup After Windows Login
1. Press `Win + R`, type `shell:startup`, and press **Enter**.
2. Copy the `KYAMCH Token Kiosk` shortcut into the Startup folder.
3. Configure Windows auto-login for a restricted standard (non-admin) kiosk Windows account if unattended boot-to-kiosk is desired.

## 7. Operational Notes
- **Printer Failures:** If the printer runs out of paper or is disconnected, the token is still safely committed in the database. Staff can view/reprint tokens from the authenticated desk (`/issuer/tokens`, subject to the issuer's configured working hours) or review them in **Admin → Token Details**.
- **Automatic Schedule Updates:** The kiosk polls status every 5 seconds (`wire:poll.5s`) and automatically opens, closes ("Token Issuing Closed"), or rolls over the displayed Token Service Date at the configured cutoff without manual browser refresh.
- **Exiting Kiosk Mode (Maintenance):** Double-tap the organization logo on the touch screen (or press `Alt + F4` if a keyboard is attached).
