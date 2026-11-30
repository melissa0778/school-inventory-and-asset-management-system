import { useSyncExternalStore } from 'react';
import { Appearance } from 'react-native';

function subscribe(callback) {
  const subscription = Appearance.addChangeListener(callback);
  return () => subscription.remove();
}

function getSnapshot() {
  return Appearance.getColorScheme() ?? 'light';
}

function getServerSnapshot() {
  return 'light';
}

export function useColorScheme() {
  return useSyncExternalStore(subscribe, getSnapshot, getServerSnapshot);
}
