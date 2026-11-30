// Use the XAMPP computer's LAN address, not the Expo/Metro host. On a
// physical phone, localhost refers to the phone itself.
const API_HOST = process.env.EXPO_PUBLIC_API_HOST || '192.168.100.24';

export const API_BASE = `http://${API_HOST}/school_inventory_system/back_end/apis.php`;

export const ENDPOINTS = {
  ping: 'ping',
  login: 'login',
  logout: 'logout',
  users: 'users',
  userCreate: 'user_create',
  userUpdate: 'user_update',
  profileUpdate: 'profile_update',
  dashboard: 'dashboard',
  assets: 'assets',
  asset: 'asset',
  assetCreate: 'asset_create',
  assetUpdate: 'asset_update',
  assetDelete: 'asset_delete',
  stock: 'stock',
  stockItemCreate: 'stock_item_create',
  stockReceiptCreate: 'stock_receipt_create',
  stockIssueCreate: 'stock_issue_create',
  stockHistory: 'stock_history',
  categories: 'categories',
  locations: 'locations',
  staff: 'staff',
  departments: 'departments',
  reportAssetsByCategory: 'report_assets_by_category',
  reportAssetsByLocation: 'report_assets_by_location',
  reportStockLevels: 'report_stock_levels',
  reportMaintenance: 'report_maintenance',
};

export function url(action, params = null) {
  const query = new URLSearchParams({ action });

  if (params && typeof params === 'object') {
    Object.entries(params).forEach(([key, value]) => {
      if (value !== null && value !== undefined && value !== '') {
        query.set(key, String(value));
      }
    });
  }

  return `${API_BASE}?${query.toString()}`;
}
