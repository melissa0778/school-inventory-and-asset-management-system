# School Inventory Expo App Structure

This document describes the Expo/React Native application in `app/`, its source files, configuration, assets, nested backend, database dump, and installed top-level packages.

## Project Snapshot

- Project name: `myfirstapp`
- Expo SDK: `57.0.25`
- React: `19.2.3`
- React Native: `0.86.3`
- Language: JavaScript and JSX
- Routing: Expo Router with file-based routes in `src/app/`
- Platforms: Android, iOS, and web
- Web output: Static export
- Main entry: `expo-router/entry`
- Mobile API base URL currently used by the home screen: `http://192.168.1.15:5000/api`
- Database: MySQL/MariaDB database named `school_inventory_db`

## Directory Tree

```text
app/
|-- EXPO_APP_STRUCTURE.md       This document
|-- AGENTS.md                   Project-specific development rules
|-- README.md                   Expo starter setup instructions
|-- LICENSE                     Project license
|-- app.json                    Expo application configuration
|-- (no TypeScript config)      The app is configured as JavaScript/JSX
|-- package.json                Expo scripts and dependency manifest
|-- package-lock.json           Locked npm dependency tree
|-- jsconfig.json               JavaScript import aliases
|-- school_inventory_db.sql     Database schema/data dump used by the system
|-- .gitignore                  Git ignore rules for Expo and generated files
|-- .vscode/
|   |-- settings.json           Editor save actions
|   `-- extensions.json         Recommended VS Code extensions, if configured
|-- assets/
|   |-- images/                 App icons, splash images, logos, and tutorials
|   |   `-- tabIcons/            Home and Explore tab icons at 1x, 2x, and 3x
|   `-- expo.icon/               Expo icon source metadata and source assets
|-- scripts/
|   `-- reset-project.js        Interactive starter-project reset script
|-- src/
|   |-- global.css              Web font variables
|   |-- app/                    Expo Router screen files
|   |   |-- _layout.jsx         Auth-aware root layout and navigation
|   |   |-- welcome.jsx         Public landing screen
|   |   |-- login.jsx           Mobile login form
|   |   |-- index.jsx           IAMS dashboard/home screen
|   |   |-- assets.jsx          Asset list and editing screen
|   |   |-- stock.jsx           Stock inventory screen
|   |   |-- more.jsx            Account and additional navigation
|   |   `-- explore.jsx         Expo starter Explore screen
|   |-- config/
|   |   `-- api.js              PHP API host and endpoint map
|   |-- context/
|   |   `-- AuthContext.jsx     User/session state and auth actions
|   |-- services/
|   |   |-- api.js              JSON HTTP client and PHP session cookie handling
|   |   `-- auth.js             Login, logout, and cached-user helpers
|   |-- components/             Shared UI and platform components
|   |   |-- animated-icon.jsx   Native splash/logo animation
|   |   |-- animated-icon.web.jsx Web splash/logo implementation
|   |   |-- animated-icon.module.css Web-only logo background style
|   |   |-- app-tabs.jsx        Native tab bar
|   |   |-- app-tabs.web.jsx    Web tab bar
|   |   |-- external-link.jsx   External link behavior
|   |   |-- hint-row.jsx        Starter instruction row
|   |   |-- themed-text.jsx     Theme-aware text component
|   |   |-- themed-view.jsx     Theme-aware view component
|   |   |-- web-badge.jsx        Expo web version badge
|   |   `-- ui/
|   |       `-- collapsible.jsx Animated expandable content block
|   |-- constants/
|   |   `-- theme.js            Colors, fonts, spacing, and layout constants
|   `-- hooks/
|       |-- use-color-scheme.js React Native color-scheme export
|       |-- use-color-scheme.web.js Hydration-safe web color scheme hook
|       `-- use-theme.js        Theme lookup hook
|-- backend/
|   |-- server.js               Express/MySQL API server for the mobile app
|   |-- package.json             Backend dependency manifest
|   `-- package-lock.json        Locked backend dependency tree
`-- node_modules/                Installed dependencies; not committed
```

## Application Flow

1. `package.json` starts Expo through `expo-router/entry`.
2. Expo Router discovers screens in `src/app/`.
3. `src/app/_layout.jsx` supplies the light/dark theme, animated splash overlay, and tab navigator.
4. `src/app/login.jsx` calls the shared auth service, which sends JSON to the PHP API.
5. `src/config/api.js` resolves the PHP API host from Expo's LAN host (or `EXPO_PUBLIC_API_HOST`), and `src/services/api.js` preserves the PHP session for subsequent requests.
6. `back_end/apis.php` authenticates users and serves protected inventory endpoints; the nested `backend/server.js` remains a separate Node API used by the original dashboard screen implementation.
7. `school_inventory_db.sql` contains the database schema used by the PHP web application and the Node backend.

The current mobile app is primarily a dashboard and asset-list client. The PHP application in the parent project contains the broader browser-based inventory workflows and API endpoints.

## Expo Configuration Files

### `app.json`

Defines the Expo application metadata and native/web behavior:

- Application name and slug: `MyFirstApp`
- Version: `1.0.0`
- Portrait orientation
- App icon and iOS icon source
- Android adaptive icon assets
- Automatic light/dark user interface style
- URL scheme: `myfirstapp`
- Static web output and favicon
- `expo-router` plugin
- Splash screen background, image, and image width
- Typed routes and React Compiler experiments enabled

### `package.json`

Defines the project identity, Expo Router entry point, scripts, and direct dependencies. The project is private and uses npm.

Scripts:

- `npm start`: Start the Expo development server.
- `npm run android`: Start Expo and open Android.
- `npm run ios`: Start Expo and open iOS.
- `npm run web`: Start the web target.
- `npm run lint`: Run Expo linting.
- `npm run reset-project`: Run the interactive starter reset script.

### `package-lock.json`

Records the resolved npm dependency graph and exact package versions for reproducible installs. It should be updated together with `package.json` when dependencies change.

### JavaScript module aliases

The app uses Expo's Babel/Metro alias support through the existing `@/` imports. `jsconfig.json` maps `@/*` to `src/*` and `@/assets/*` to `assets/*`. The source files are JavaScript and JSX, with no TypeScript compiler configuration or generated TypeScript environment declaration.

### `AGENTS.md`

Project instructions for coding agents. It documents the Expo SDK compatibility rule, required commands, Expo Router conventions, native module guidance, EAS usage, and restrictions around generated `ios/` and `android/` folders.

### `README.md`

The default create-expo-app guide. It documents dependency installation, starting Expo, opening Android/iOS/web targets, resetting the starter project, and links to Expo documentation.

### `.gitignore`

Ignores dependencies, Expo output, native generated folders, local environment files, debug logs, and signing files.

### `.vscode/settings.json`

Enables explicit organize-imports, sort-members, and fix-all code actions on save.

### `.vscode/extensions.json`

VS Code extension recommendations for the workspace, when entries are configured in this file.

## Routes and Screens

Expo Router treats files in `src/app/` as routes.

### `src/app/_layout.jsx`

The root layout. It:

- Selects `DarkTheme` or `DefaultTheme` from the current React Native color scheme.
- Wraps the application with Expo Router's `ThemeProvider`.
- Renders `AnimatedSplashOverlay` during startup.
- Renders `AppTabs` for platform-specific navigation.
- Prevents the native splash screen from hiding until the overlay is ready.

### `src/app/index.jsx`

The IAMS home/dashboard screen. It:

- Defines the dashboard statistics and asset data shapes as JavaScript objects.
- Fetches `/dashboard/stats` and `/assets` concurrently from the Express API.
- Displays total assets, stock count, low-stock alerts, and active repairs.
- Lists assets with category, location, custodian, tag, and condition.
- Shows loading, empty, and error-to-console states.
- Supports pull-to-refresh and a reload control.
- Maps asset conditions to colored status styles.
- Uses a teal school-inventory visual style with React Native `StyleSheet`.

Dashboard, assets, and stock screens use the shared PHP API client. `src/config/api.js` derives the Expo Go LAN host; set `EXPO_PUBLIC_API_HOST` when running through a tunnel or when the API server is on a different host.

### `src/app/login.jsx`

Collects username and password, validates that neither is blank, and calls `AuthContext.signIn()`. The server enforces username syntax, account status, and `password_verify()`; passwords are not trimmed or normalized.

### `src/config/api.js`

Builds the PHP API base URL using the browser hostname on web, Expo's LAN host for a device on the same network, or the optional `EXPO_PUBLIC_API_HOST` override. It exports the action-name map used by the services.

### `src/services/api.js` and `src/services/auth.js`

The API client sends JSON, uses browser credentials for the PHP session, and persists the session cookie for native requests. The auth service stores the non-secret user summary locally, calls the server logout endpoint, and clears local session data.

### `src/context/AuthContext.jsx`

Restores the cached user, exposes sign-in/sign-out, and controls the authenticated layout. Cached user state is for navigation convenience; protected API routes still require a valid server session.

### `src/app/explore.jsx`

The default Expo starter Explore screen. It demonstrates:

- Safe-area-aware scrolling
- Themed text and views
- Collapsible sections
- External links
- Static image loading
- Android, iOS, and web content differences
- Light/dark theme support
- A web-only Expo badge

It is not part of the inventory workflow yet and remains useful as a component/API example screen.

## Shared Components

### `src/components/app-tabs.jsx`

Native tab navigation using `expo-router/unstable-native-tabs`. It creates Home and Explore tabs, applies theme colors, and loads the matching tab icon assets.

### `src/components/app-tabs.web.jsx`

Web-only tab navigation using `expo-router/ui`. It provides a web tab list, focused/unfocused tab styling, an Expo Starter label, and a documentation link.

### `src/components/animated-icon.jsx`

Native splash and logo animation. It uses `expo-image`, `expo-splash-screen`, Reanimated keyframes, and `react-native-worklets`. It hides the native splash screen after layout and then fades/scales the Expo logo overlay away.

### `src/components/animated-icon.web.jsx`

Web implementation of the animated icon. The web splash overlay is disabled, while the logo and glow animation remain available for other uses. It uses the CSS module for the gradient background.

### `src/components/animated-icon.module.css`

Web-only CSS class for the Expo logo background gradient and rounded shape.

### `src/components/external-link.jsx`

Reusable link wrapper. On web it opens a new tab; on native it prevents the default route behavior and opens the URL using `expo-web-browser`.

### `src/components/themed-text.jsx`

Theme-aware text component with semantic display types: default, title, small, smallBold, subtitle, link, linkPrimary, and code. It selects colors through `useTheme()` and fonts through the theme constants.

### `src/components/themed-view.jsx`

Theme-aware wrapper around React Native `View`. It selects a background color from the current theme using the optional `type` prop.

### `src/components/ui/collapsible.jsx`

Expandable content component. It toggles open/closed state, rotates a platform symbol, applies themed surfaces, and fades content in with Reanimated.

### `src/components/web-badge.jsx`

Web-only starter component that displays the installed Expo version and a light/dark Expo badge image.

### `src/components/hint-row.jsx`

Starter UI helper that displays a short instruction and a highlighted code snippet. It is currently available for starter screens but is not used by the IAMS home screen.

## Theme, Hooks, and Web Styling

### `src/constants/theme.js`

Central theme constants:

- Light and dark text/background colors
- Theme color type derived from both color maps
- Platform-specific font family names
- Shared spacing scale from 2 to 64 pixels
- Bottom tab inset values for iOS and Android
- Maximum content width of 800 pixels

It also imports `src/global.css` so web font variables are available.

### `src/hooks/use-theme.js`

Reads the current color scheme and returns the corresponding `Colors.light` or `Colors.dark` object. Unspecified schemes fall back to light.

### `src/hooks/use-color-scheme.js`

Re-exports React Native's `useColorScheme` hook for native and default resolution.

### `src/hooks/use-color-scheme.web.js`

Web-specific color scheme hook. It returns light during server/static rendering, then updates after hydration to avoid web color mismatches.

### `src/global.css`

Defines web CSS variables for display, monospace, rounded, and serif font families. It is not a full application stylesheet; most screen styling is still done with React Native `StyleSheet`.

## Assets

### `assets/images/`

- `icon.png`: General application icon.
- `favicon.png`: Web browser favicon.
- `splash-icon.png`: Splash screen image configured in `app.json`.
- `android-icon-foreground.png`: Android adaptive icon foreground.
- `android-icon-background.png`: Android adaptive icon background.
- `android-icon-monochrome.png`: Android monochrome icon.
- `expo-logo.png`: Expo logo used by animated splash/icon components.
- `logo-glow.png`: Animated glow layer behind the logo.
- `expo-badge.png`: Light web Expo badge.
- `expo-badge-white.png`: Dark-mode web Expo badge.
- `react-logo.png`, `react-logo@2x.png`, `react-logo@3x.png`: Explore-screen React image examples.
- `tutorial-web.png`: Explore-screen web tutorial image.

### `assets/images/tabIcons/`

- `home.png`, `home@2x.png`, `home@3x.png`: Home tab icon density variants.
- `explore.png`, `explore@2x.png`, `explore@3x.png`: Explore tab icon density variants.

### `assets/expo.icon/`

- `icon.json`: Expo icon source metadata.
- `Assets/grid.png`: Icon design grid.
- `Assets/expo-symbol 2.svg`: Expo symbol source artwork.

## Nested Backend

The mobile app includes an optional legacy Node.js backend under `backend/`. The current Expo app uses the PHP API instead.

### `backend/server.js`

Creates an Express server on port `5000`. Its `/api` routes are disabled by default. To opt in, configure `BACKEND_API_KEY` and send it as a Bearer token. It binds to `127.0.0.1` by default, uses environment-based database credentials, and accepts browser origins listed in `BACKEND_ALLOWED_ORIGINS`.

When explicitly enabled, it exposes:

- `GET /api/dashboard/stats`: Total assets, stock items, low-stock items, and active maintenance count.
- `GET /api/assets`: Asset list with category, location, and custodian names.
- `GET /api/stock`: Consumable stock list with category names.
- `POST /api/assets`: Creates a basic asset record.

Local fallback database values are host `127.0.0.1`, user `root`, empty password, and database `school_inventory_db`; configure `DB_HOST`, `DB_USER`, `DB_PASS`, and `DB_NAME` outside development.

### `backend/package.json`

Defines the CommonJS backend package and its dependencies. It currently has only a placeholder failing `test` script.

### `backend/package-lock.json`

Locks the backend's resolved dependency tree.

## Database

### `school_inventory_db.sql`

SQL dump for the inventory database. It defines tables including:

- `assets`
- `asset_categories`
- `locations`
- `staff`
- `departments`
- `stock_items`
- `stock_receipts`
- `stock_issues`
- `maintenance_records`
- `users`
- `audit_log`
- Other inventory, allocation, depreciation, and disposal tables

The Node backend and PHP application both use this database. Import it into MariaDB/MySQL through phpMyAdmin or the MySQL client before starting the backend.

## Installed Expo App Packages

The following top-level packages are installed under `app/node_modules` as verified with `npm list --depth=0`.

### Expo packages

| Package | Installed version | Purpose |
|---|---:|---|
| `expo` | `57.0.25` | Expo SDK runtime and tooling |
| `@expo/ui` | `57.0.20` | Expo UI components |
| `expo-constants` | `57.0.19` | App and device constants |
| `expo-device` | `57.0.2` | Device information |
| `expo-font` | `57.0.4` | Font loading support |
| `expo-glass-effect` | `57.0.4` | Expo glass visual effects |
| `expo-image` | `57.0.5` | Image component and image loading |
| `expo-linking` | `57.0.11` | Deep links and URL linking |
| `expo-router` | `57.0.23` | File-based navigation |
| `expo-splash-screen` | `57.0.9` | Native splash screen control |
| `expo-status-bar` | `57.0.1` | Status bar control |
| `expo-symbols` | `57.0.3` | Native/web symbol icons |
| `expo-system-ui` | `57.0.4` | System UI configuration |
| `expo-web-browser` | `57.0.3` | Open URLs in an in-app browser |

### React and React Native packages

| Package | Installed version | Purpose |
|---|---:|---|
| `@react-native-async-storage/async-storage` | `2.2.0` | Persistent key-value storage for React Native |
| `react` | `19.2.3` | React runtime |
| `react-dom` | `19.2.3` | React web renderer |
| `react-native` | `0.86.3` | Native UI runtime |
| `react-native-gesture-handler` | `2.32.0` | Native gesture handling |
| `react-native-reanimated` | `4.5.1` | Animations and entering effects |
| `react-native-safe-area-context` | `5.7.0` | Safe area insets |
| `react-native-screens` | `4.26.2` | Native screen management |
| `react-native-web` | `0.21.2` | React Native web renderer |
| `react-native-worklets` | `0.10.1` | Worklet scheduling used by animations |

There are no TypeScript or React type-definition packages in the app manifest. The app uses JavaScript/JSX and does not have a TypeScript compiler step. The installed Expo and React Native versions above are the authoritative versions currently present in `node_modules` and are also recorded by `package-lock.json`.

## Installed Backend Packages

The following top-level packages are installed under `app/backend/node_modules`:

| Package | Installed version | Purpose |
|---|---:|---|
| `express` | `5.2.1` | HTTP server and routing |
| `mysql2` | `3.24.4` | MySQL/MariaDB client and connection pool |
| `cors` | `2.8.6` | Cross-origin request headers |
| `dotenv` | `18.0.3` | Environment variable loading; declared but not currently used in `server.js` |

## Development Commands

Run Expo commands from `app/`:

```powershell
npm install
npm start
npm run android
npm run ios
npm run web
npm run lint
```

Run the nested backend from `app/backend/`:

```powershell
npm install
node server.js
```

The nested Node backend is an optional legacy service and rejects requests unless `BACKEND_API_KEY` is configured. The Expo client uses the PHP endpoint at `/school_inventory_system/back_end/apis.php`. A phone must be able to reach the computer's Apache server on the same hotspot/Wi-Fi; the LAN host is discovered from Expo while developing.

## Current Boundaries and Caveats

- The Expo app and the PHP frontend are separate clients in the same overall school inventory project.
- Mobile login and authenticated data calls use the PHP API router. The nested Node API is no longer used by the Expo screens.
- All PHP API actions except `ping` and `login` require an authenticated PHP session.
- Additional account creation is restricted to authenticated Administrators; first administrator setup is available only while the users table is empty.
- User email and phone are optional and validated when supplied. Apply `back_end/migrations/2026-10-02-add-user-contact-fields.sql` before using account setup/registration on an existing database.
- The Expo source is JavaScript/JSX rather than TypeScript/TSX.
- Expo login is implemented against the PHP API; authentication is not implemented in the nested Node backend.
- `expo-router/unstable-native-tabs` is used for native tabs, so Expo SDK compatibility should be checked before upgrading.
- `node_modules` is installed locally but should not be committed.
- The default Explore screen and several starter components remain alongside the custom inventory dashboard.
