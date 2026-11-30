const express = require('express');
const mysql = require('mysql2');
const cors = require('cors');
const crypto = require('crypto');
require('dotenv').config();

const app = express();
app.use(express.json());

const allowedOrigins = (process.env.BACKEND_ALLOWED_ORIGINS || 'http://localhost:8081')
  .split(',')
  .map((origin) => origin.trim())
  .filter(Boolean);

app.use(cors({
  origin(origin, callback) {
    if (!origin || allowedOrigins.includes(origin)) {
      callback(null, true);
      return;
    }
    callback(null, false);
  },
  methods: ['GET', 'POST'],
  allowedHeaders: ['Content-Type', 'Authorization'],
}));

const apiKey = process.env.BACKEND_API_KEY || '';
app.use('/api', (req, res, next) => {
  if (!apiKey) {
    return res.status(503).json({ error: 'Legacy Node API is disabled. Use the PHP API.' });
  }

  const suppliedKey = (req.get('authorization') || '').replace(/^Bearer\s+/i, '');
  const suppliedBuffer = Buffer.from(suppliedKey);
  const expectedBuffer = Buffer.from(apiKey);
  if (suppliedBuffer.length !== expectedBuffer.length
      || !crypto.timingSafeEqual(suppliedBuffer, expectedBuffer)) {
    return res.status(401).json({ error: 'Not authenticated.' });
  }

  next();
});

// The Expo app uses the PHP API; this legacy Node API is opt-in and localhost-only.
const db = mysql.createPool({
  host: process.env.DB_HOST || '127.0.0.1',
  user: process.env.DB_USER || 'root',
  password: process.env.DB_PASS || '',
  database: process.env.DB_NAME || 'school_inventory_db',
  waitForConnections: true,
  connectionLimit: 10,
  queueLimit: 0
});

// Test Connection
db.getConnection((err, connection) => {
  if (err) {
    console.error('❌ Database connection failed:', err.message);
  } else {
    console.log('✅ Connected to school_inventory_db successfully!');
    connection.release();
  }
});

// 1. Dashboard Overview Metrics
app.get('/api/dashboard/stats', async (req, res) => {
  try {
    const [assets] = await db.promise().query('SELECT COUNT(*) AS totalAssets FROM assets');
    const [stock] = await db.promise().query('SELECT COUNT(*) AS totalStock FROM stock_items');
    const [lowStock] = await db.promise().query('SELECT COUNT(*) AS lowStockCount FROM stock_items WHERE quantity_in_stock <= reorder_level');
    const [maintenance] = await db.promise().query("SELECT COUNT(*) AS activeMaintenance FROM maintenance_records WHERE status IN ('Reported', 'In Progress')");

    res.json({
      totalAssets: assets[0].totalAssets,
      totalStock: stock[0].totalStock,
      lowStockCount: lowStock[0].lowStockCount,
      activeMaintenance: maintenance[0].activeMaintenance,
    });
  } catch (err) {
    console.error('Dashboard query failed:', err.message);
    res.status(500).json({ error: 'Unable to load dashboard data.' });
  }
});

// 2. Fetch Assets List with Category & Location
app.get('/api/assets', (req, res) => {
  const query = `
    SELECT 
      a.asset_id, 
      a.asset_tag, 
      a.asset_name, 
      a.condition_status, 
      c.category_name,
      l.location_name,
      CONCAT(s.first_name, ' ', s.last_name) AS custodian_name
    FROM assets a
    LEFT JOIN asset_categories c ON a.category_id = c.category_id
    LEFT JOIN locations l ON a.location_id = l.location_id
    LEFT JOIN staff s ON a.custodian_id = s.staff_id
    ORDER BY a.created_at DESC
  `;
  db.query(query, (err, results) => {
    if (err) {
      console.error('Asset query failed:', err.message);
      return res.status(500).json({ error: 'Unable to load assets.' });
    }
    res.json(results);
  });
});

// 3. Fetch Consumable Stock Items
app.get('/api/stock', (req, res) => {
  const query = `
    SELECT 
      s.item_id,
      s.item_code,
      s.item_name,
      s.quantity_in_stock,
      s.reorder_level,
      s.unit_of_measure,
      c.category_name
    FROM stock_items s
    LEFT JOIN asset_categories c ON s.category_id = c.category_id
    ORDER BY s.item_name ASC
  `;
  db.query(query, (err, results) => {
    if (err) {
      console.error('Stock query failed:', err.message);
      return res.status(500).json({ error: 'Unable to load stock.' });
    }
    res.json(results);
  });
});

// 4. Create New Asset Entry
app.post('/api/assets', (req, res) => {
  const { asset_tag, asset_name, category_id, location_id, condition_status } = req.body;
  const query = `
    INSERT INTO assets (asset_tag, asset_name, category_id, location_id, condition_status)
    VALUES (?, ?, ?, ?, ?)
  `;
  db.query(query, [asset_tag, asset_name, category_id, location_id, condition_status || 'Good'], (err, result) => {
    if (err) {
      console.error('Asset insert failed:', err.message);
      return res.status(500).json({ error: 'Unable to create asset.' });
    }
    res.json({ message: 'Asset created successfully', asset_id: result.insertId });
  });
});

const PORT = 5000;
const HOST = process.env.BACKEND_HOST || '127.0.0.1';
app.listen(PORT, HOST, () => {
  console.log(`IAMS legacy API listening on http://${HOST}:${PORT}`);
});