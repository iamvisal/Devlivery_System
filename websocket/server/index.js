/**
 * Live-tracking WebSocket broadcast server (Step 5).
 *
 * One small Node process that does two jobs:
 *
 *  1. WebSocket endpoint  ws://host:8090
 *     - Dispatcher live map subscribes with {"type":"subscribe","room":"dispatch"}
 *       and receives every broadcast event.
 *     - Public tracking pages subscribe with {"type":"subscribe","delivery":"DLV..."}
 *       and receive ONLY events for their own delivery (a driver's position is
 *       never broadcast unless the driver is on an active delivery, in which
 *       case the event carries the delivery_code and is routed to that room).
 *
 *  2. HTTP ingest endpoint  POST http://host:8090/ingest
 *     - Yii2 (TrackingService) pushes {"event": {...}} after each GPS fix or
 *       delivery-status transition. The server validates the event and
 *       broadcasts it to the matching rooms.
 *
 * Configuration (env, all optional):
 *   WS_PORT   default 8090
 *   WS_SECRET when set, /ingest requires header X-WS-Secret: <secret>
 *
 * Run:  node websocket/server/index.js
 */
'use strict';

const http = require('http');
const { WebSocketServer } = require('ws');

const PORT = Number(process.env.WS_PORT || 8090);
const SECRET = process.env.WS_SECRET || '';
const MAX_BODY = 64 * 1024;      // ingest body cap
const MAX_EVENT = 32 * 1024;     // per-event cap
const ALLOWED_TYPES = new Set(['driver-location', 'delivery-status', 'driver-presence']);

const server = http.createServer();
const wss = new WebSocketServer({ server });

/** @type {Map<import('ws').WebSocket, Set<string>>} ws -> rooms */
const rooms = new Map();

function send(ws, obj) {
  if (ws.readyState === ws.OPEN) {
    ws.send(JSON.stringify(obj));
  }
}

/**
 * Broadcast one validated event to its rooms:
 *   - "dispatch"            always (the dispatcher live map)
 *   - "delivery:<code>"    when the event carries a delivery_code
 * Returns the number of sockets it reached.
 */
function broadcast(event) {
  const targetRooms = new Set(['dispatch']);
  if (event.delivery_code) {
    targetRooms.add('delivery:' + String(event.delivery_code).slice(0, 64));
  }

  let delivered = 0;
  const payload = JSON.stringify(event);
  for (const [ws, clientRooms] of rooms) {
    if (ws.readyState !== ws.OPEN) {
      continue;
    }
    if (clientRooms === null) {
      continue; // not ready (pre-subscribe)
    }
    const hit = [...targetRooms].some((r) => clientRooms.has(r));
    if (hit) {
      ws.send(payload);
      delivered += 1;
    }
  }
  return delivered;
}

/** Normalize an ingest body into a list of valid events (drops the rest). */
function extractEvents(body) {
  let data;
  try {
    data = JSON.parse(body);
  } catch (e) {
    return null;
  }
  if (Array.isArray(data)) {
    data = { events: data };
  }
  if (data === null || typeof data !== 'object') {
    return null;
  }

  const list = Array.isArray(data.events) ? data.events : [data.event].filter((e) => e !== undefined);
  const out = [];
  for (const ev of list) {
    if (ev === null || typeof ev !== 'object' || Array.isArray(ev)) {
      continue;
    }
    if (!ALLOWED_TYPES.has(ev.type)) {
      continue;
    }
    if (JSON.stringify(ev).length > MAX_EVENT) {
      continue;
    }
    out.push(ev);
  }
  return out;
}

server.on('request', (req, res) => {
  res.setHeader('Access-Control-Allow-Origin', '*');
  res.setHeader('Access-Control-Allow-Methods', 'POST, GET, OPTIONS');
  res.setHeader('Access-Control-Allow-Headers', 'Content-Type, X-WS-Secret');

  if (req.method === 'OPTIONS') {
    res.writeHead(204);
    return res.end();
  }

  if (req.method === 'GET' && req.url === '/health') {
    res.writeHead(200, { 'Content-Type': 'application/json' });
    return res.end(JSON.stringify({
      ok: true,
      clients: rooms.size,
      uptime_sec: Math.floor(process.uptime()),
    }));
  }

  if (req.method === 'POST' && req.url === '/ingest') {
    if (SECRET && req.headers['x-ws-secret'] !== SECRET) {
      res.writeHead(403, { 'Content-Type': 'application/json' });
      return res.end(JSON.stringify({ ok: false, error: 'bad secret' }));
    }

    let body = '';
    let overflow = false;
    req.on('data', (chunk) => {
      body += chunk;
      if (body.length > MAX_BODY) {
        overflow = true;
        req.destroy();
      }
    });
    req.on('end', () => {
      if (overflow) {
        res.writeHead(413, { 'Content-Type': 'application/json' });
        return res.end(JSON.stringify({ ok: false, error: 'body too large' }));
      }
      const events = extractEvents(body);
      if (events === null) {
        res.writeHead(400, { 'Content-Type': 'application/json' });
        return res.end(JSON.stringify({ ok: false, error: 'invalid JSON payload' }));
      }
      if (events.length === 0) {
        res.writeHead(400, { 'Content-Type': 'application/json' });
        return res.end(JSON.stringify({ ok: false, error: 'no valid events' }));
      }

      let delivered = 0;
      for (const ev of events) {
        delivered += broadcast(ev);
      }
      res.writeHead(202, { 'Content-Type': 'application/json' });
      return res.end(JSON.stringify({ ok: true, accepted: events.length, delivered }));
    });
    return;
  }

  res.writeHead(404, { 'Content-Type': 'application/json' });
  res.end(JSON.stringify({ ok: false, error: 'not found' }));
});

wss.on('connection', (ws) => {
  ws.isAlive = true;
  ws.on('pong', () => {
    ws.isAlive = true;
  });

  // Until the client subscribes, it belongs to no room (privacy first: a
  // public tracking page must not see other drivers' fixes).
  rooms.set(ws, null);

  send(ws, { type: 'hello', server: 'delivery-tracking', ts: Math.floor(Date.now() / 1000) });

  ws.on('message', (raw) => {
    let msg;
    try {
      msg = JSON.parse(raw.toString());
    } catch (e) {
      send(ws, { type: 'error', error: 'messages must be JSON' });
      return;
    }
    if (msg === null || typeof msg !== 'object') {
      return;
    }

    const mine = rooms.get(ws);
    if (msg.type === 'subscribe') {
      const set = mine === null ? new Set() : mine;
      // A client may subscribe by room name, by delivery code, or by a list.
      if (typeof msg.room === 'string' && msg.room.length <= 64) {
        set.add(msg.room.slice(0, 64));
      }
      if (typeof msg.delivery === 'string' && msg.delivery.length <= 64) {
        set.add('delivery:' + msg.delivery.slice(0, 64));
      }
      if (Array.isArray(msg.rooms)) {
        for (const r of msg.rooms) {
          if (typeof r === 'string' && r.length <= 64) {
            set.add(r.slice(0, 64));
          }
        }
      }
      rooms.set(ws, set);
      send(ws, { type: 'subscribed', rooms: [...set] });
    } else if (msg.type === 'unsubscribe') {
      if (typeof msg.room === 'string' && mine !== null) {
        mine.delete(msg.room);
      }
      send(ws, { type: 'subscribed', rooms: mine === null ? [] : [...mine] });
    } else if (msg.type === 'ping') {
      send(ws, { type: 'pong', ts: Math.floor(Date.now() / 1000) });
    } else {
      send(ws, { type: 'error', error: 'unknown message type' });
    }
  });

  ws.on('close', () => rooms.delete(ws));
  ws.on('error', () => rooms.delete(ws));
});

// Liveness: the standard ws ping/pong sweep so /health stays honest.
setInterval(() => {
  for (const ws of wss.clients) {
    if (ws.isAlive === false) {
      ws.terminate();
      continue;
    }
    ws.isAlive = false;
    try {
      ws.ping();
    } catch (e) {
      /* socket already broken */
    }
  }
}, 30000);

server.listen(PORT, () => {
  console.log(`[ws] live-tracking server on port ${PORT} (ws + HTTP /ingest + /health)`);
});
