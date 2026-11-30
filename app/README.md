# Welcome to your Expo app 👋

This is an [Expo](https://expo.dev) project created with [`create-expo-app`](https://www.npmjs.com/package/create-expo-app).

## Get started

1. Install dependencies

   ```bash
   npm install
   ```

2. Start the app (keep your phone and computer on the same Wi-Fi network)

   ```bash
   npm start
   ```

   If the phone is on a different network, use the tunnel instead:

   ```bash
   npm run start:tunnel
   ```

The app connects to the PHP API on the XAMPP computer, independently of the
Expo tunnel. The current default API host is `192.168.100.24`; set
`EXPO_PUBLIC_API_HOST` to the computer's current LAN IP if it changes. Do not
use `localhost` for a physical phone, because that refers to the phone itself.

Administrators can add and manage accounts from **More → Manage Users** in the
app or from **Users** in the web dashboard. Both surfaces use the shared
`users` table and the authenticated PHP API; passwords are stored as hashes.
User accounts can be activated or deactivated, but are not deleted so audit
history remains intact.

New passwords and password changes must be 6–12 alphanumeric characters and
include at least one letter and one number.
All signed-in users can edit their own full name, email, phone, and password
from **More → Edit My Details**. Usernames and roles are not editable there.

In the output, you'll find options to open the app in a

- [development build](https://docs.expo.dev/develop/development-builds/introduction/)
- [Android emulator](https://docs.expo.dev/workflow/android-studio-emulator/)
- [iOS simulator](https://docs.expo.dev/workflow/ios-simulator/)
- [Expo Go](https://expo.dev/go), a limited sandbox for trying out app development with Expo

You can start developing by editing the files inside the **app** directory. This project uses [file-based routing](https://docs.expo.dev/router/introduction).

## Get a fresh project

When you're ready, run:

```bash
npm run reset-project
```

This command will move the starter code to the **app-example** directory and create a blank **app** directory where you can start developing.

### Other setup steps

- To set up ESLint for linting, run `npx expo lint`, or follow our guide on ["Using ESLint and Prettier"](https://docs.expo.dev/guides/using-eslint/)
- If you'd like to set up unit testing, follow our guide on ["Unit Testing with Jest"](https://docs.expo.dev/develop/unit-testing/)
- This project uses JavaScript and JSX source files under `src/`.

## Learn more

To learn more about developing your project with Expo, look at the following resources:

- [Expo documentation](https://docs.expo.dev/): Learn fundamentals, or go into advanced topics with our [guides](https://docs.expo.dev/guides).
- [Learn Expo tutorial](https://docs.expo.dev/tutorial/introduction/): Follow a step-by-step tutorial where you'll create a project that runs on Android, iOS, and the web.

## Join the community

Join our community of developers creating universal apps.

- [Expo on GitHub](https://github.com/expo/expo): View our open source platform and contribute.
- [Discord community](https://chat.expo.dev): Chat with Expo users and ask questions.
