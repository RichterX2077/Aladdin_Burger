/**
 * ═══════════════════════════════════════════════════════════════
 *  SAAP DII — api.js  v3  |  PHP + MySQL Backend
 * ═══════════════════════════════════════════════════════════════
 *  ★ เปลี่ยนจาก localStorage → PHP API แล้ว
 *  ★ Interface เหมือนเดิมทุกอย่าง — customer/admin/kitchen.html
 *    ไม่ต้องแก้โค้ดเลย
 *
 *  ★ ถ้าต้องการย้อนกลับใช้ localStorage → แทนที่ BASE ด้วย
 *    BASE = null  แล้วเปิด comment ส่วน localStorage ด้านล่าง
 * ═══════════════════════════════════════════════════════════════
 */

const API = {

  /* ─────────────────────────────────────────────────────────
     CONFIG  ★ คำนวณ path อัตโนมัติ — ไม่ต้องแก้
  ───────────────────────────────────────────────────────── */
  BASE: (function() {
    // หา path ของ api/ โดย relative จาก script location
    // รองรับทั้ง /restaurant/pages/xxx.html และ /xxx.html
    const scripts = document.querySelectorAll('script[src]');
    for (const s of scripts) {
      if (s.src.includes('api.js')) {
        // api.js อยู่ใน js/ → api/ อยู่ข้างๆ
        return s.src.replace(/\/js\/api\.js.*$/, '/api');
      }
    }
    // fallback: ใช้ path ปัจจุบัน
    return location.pathname.replace(/\/pages\/.*$/, '/api');
  })(),

  /* ─────────────────────────────────────────────────────────
     SECTION 1 : HTTP HELPERS
  ───────────────────────────────────────────────────────── */
  async _get(endpoint) {
    try {
      const res = await fetch(`${this.BASE}/${endpoint}`);
      if (!res.ok) throw new Error(res.status);
      return await res.json();
    } catch (e) {
      console.error(`GET ${endpoint} failed`, e);
      return null;
    }
  },

  async _post(endpoint, body) {
    try {
      const res = await fetch(`${this.BASE}/${endpoint}`, {
        method:  'POST',
        headers: { 'Content-Type': 'application/json' },
        body:    JSON.stringify(body),
      });
      if (!res.ok) throw new Error(res.status);
      return await res.json();
    } catch (e) {
      console.error(`POST ${endpoint} failed`, e);
      return null;
    }
  },

  async _put(endpoint, body) {
    try {
      const res = await fetch(`${this.BASE}/${endpoint}`, {
        method:  'PUT',
        headers: { 'Content-Type': 'application/json' },
        body:    JSON.stringify(body),
      });
      if (!res.ok) throw new Error(res.status);
      return await res.json();
    } catch (e) {
      console.error(`PUT ${endpoint} failed`, e);
      return null;
    }
  },

  async _patch(endpoint, body) {
    try {
      const res = await fetch(`${this.BASE}/${endpoint}`, {
        method:  'PATCH',
        headers: { 'Content-Type': 'application/json' },
        body:    JSON.stringify(body),
      });
      if (!res.ok) throw new Error(res.status);
      return await res.json();
    } catch (e) {
      console.error(`PATCH ${endpoint} failed`, e);
      return null;
    }
  },

  async _delete(endpoint, params = {}) {
    try {
      const qs  = new URLSearchParams(params).toString();
      const res = await fetch(`${this.BASE}/${endpoint}${qs ? '?' + qs : ''}`, {
        method: 'DELETE',
      });
      if (!res.ok) throw new Error(res.status);
      return await res.json();
    } catch (e) {
      console.error(`DELETE ${endpoint} failed`, e);
      return null;
    }
  },

  _uid(p) {
    return p + Date.now() + '_' + Math.random().toString(36).substr(2, 5);
  },

  /* ─────────────────────────────────────────────────────────
     SECTION 2 : INIT
     (ไม่ต้อง seed data เหมือน localStorage เพราะ install.php จัดการให้แล้ว)
  ───────────────────────────────────────────────────────── */
  init() {
    // ไม่ทำอะไร — PHP backend พร้อมใช้งานเลย
    console.log('SAAP DII api.js v3 — PHP backend');
  },

  /* ─────────────────────────────────────────────────────────
     SECTION 3 : SETTINGS
  ───────────────────────────────────────────────────────── */
  async getSettings() {
    const s = await this._get('settings.php');
    return {
      shopName:      'SAAP DII',
      address:       '',
      taxId:         '',
      serviceRate:   7,
      promptpayId:   '',
      promptpayName: '',
      qrImageData:   '',
      logoUrl:       '',
      qrUrl:         '',
      ...(s || {}),
    };
  },


  /* ─── UPLOAD ─── */
  async uploadFile(file, type = 'logo') {
    const form = new FormData();
    form.append('file', file);
    form.append('type', type);
    const res = await fetch(this.BASE + '/upload.php', { method: 'POST', body: form });
    return await res.json();
  },

  async deleteUpload(type = 'logo') {
    await this._delete('upload.php', { type });
  },

  async updateSettings(patch) {
    await this._post('settings.php', patch);
  },

  /* ─────────────────────────────────────────────────────────
     SECTION 4 : CATEGORIES
  ───────────────────────────────────────────────────────── */
  async getCategories() {
    return (await this._get('categories.php')) || [];
  },

  async addCategory(name, emoji) {
    await this._post('categories.php', { id: this._uid('c'), name, emoji });
  },

  async deleteCategory(id) {
    await this._delete('categories.php', { id });
  },

  /* ─────────────────────────────────────────────────────────
     SECTION 5 : MENUS
  ───────────────────────────────────────────────────────── */
  async getMenus() {
    return (await this._get('menus.php')) || [];
  },

  async addMenu(data) {
    await this._post('menus.php', { ...data, id: this._uid('m') });
  },

  async updateMenu(id, data) {
    await this._put('menus.php', { ...data, id });
  },

  async deleteMenu(id) {
    await this._delete('menus.php', { id });
  },

  async deductStock(items) {
    await this._patch('menus.php', { action: 'deduct', items });
  },

  async returnStock(items) {
    await this._patch('menus.php', { action: 'return', items });
  },

  /* ─────────────────────────────────────────────────────────
     SECTION 6 : PROMOS
  ───────────────────────────────────────────────────────── */
  async getPromos() {
    return (await this._get('promos.php')) || [];
  },

  async addPromo(data) {
    await this._post('promos.php', { ...data, id: this._uid('p'), active: true });
  },

  async togglePromo(id) {
    const res = await this._patch('promos.php', { id });
    return res?.active ?? false;
  },

  async deletePromo(id) {
    await this._delete('promos.php', { id });
  },

  async getActivePromoForMenu(menu) {
    const promos = await this.getPromos();
    return promos.find(p => p.active && (p.category === 'all' || p.category === menu.cat));
  },

  async getFinalPrice(menu) {
    const promo = await this.getActivePromoForMenu(menu);
    return promo ? Math.round(menu.price * (1 - promo.discount / 100)) : menu.price;
  },

  /* ─────────────────────────────────────────────────────────
     SECTION 7 : ORDERS
  ───────────────────────────────────────────────────────── */
  async getOrders() {
    return (await this._get('orders.php')) || [];
  },

  async _nextOrderId() {
    const res = await this._post('counter.php', {});
    return '#' + (res?.val ?? Math.floor(Math.random() * 9000 + 1000));
  },

  /**
   * placeOrder()
   * ─ โต๊ะยังมี order active อยู่  → เพิ่มเมนูเข้า order เดิม
   * ─ โต๊ะว่าง (ชำระแล้ว)          → สร้าง order ใหม่
   */
  async placeOrder({ table, items, note }) {
    const settings = await this.getSettings();
    const rate     = ((settings.serviceRate != null && settings.serviceRate !== "") ? Number(settings.serviceRate) : 7) / 100;

    // หักสต็อกก่อน
    await this.deductStock(items);

    // ตรวจหาออร์เดอร์ที่ยัง active อยู่บนโต๊ะนี้
    const orders = await this.getOrders();
    const active = orders.find(o => o.table === table && o.status !== 'paid');

    if (active) {
      // รวม items เดิม + ใหม่ (รวมเฉพาะ id+optKey เดียวกัน)
      const merged = [...active.items];
      items.forEach(ni => {
        const ex = merged.find(i => i.id === ni.id && (i.optKey||'') === (ni.optKey||''));
        if (ex) ex.qty += ni.qty;
        else    merged.push({ ...ni });
      });
      const subtotal = merged.reduce((s, i) => s + i.price * i.qty, 0);
      const service  = Math.round(subtotal * rate);
      const newNote  = [active.note, note].filter(Boolean).join(' | ');

      await this._patch('orders.php', {
        action: 'addItems', id: active.id,
        items: merged, newItems: items,   // ★ ส่ง newItems แยก เพื่อให้ PHP ส่งครัวได้ถูก
        subtotal, service, total: subtotal + service,
        note: newNote,
      });
      return { orderId: active.id, isNew: false };
    }

    // สร้างออร์เดอร์ใหม่
    const subtotal = items.reduce((s, i) => s + i.price * i.qty, 0);
    const service  = Math.round(subtotal * rate);
    const orderId  = await this._nextOrderId();
    await this._post('orders.php', {
      id: orderId, table, items, note: note || '',
      status: 'pending', subtotal, service, total: subtotal + service,
      time: new Date().toLocaleTimeString('th-TH', { hour: '2-digit', minute: '2-digit' }),
      date: new Date().toLocaleDateString('th-TH', { day: '2-digit', month: '2-digit', year: 'numeric' }),
    });
    return { orderId, isNew: true };
  },

  async approveOrder(orderId) {
    await this._patch('orders.php', { action: 'approve', id: orderId });
  },

  async rejectOrder(orderId) {
    // คืนสต็อกก่อน แล้วค่อยลบออร์เดอร์
    const orders = await this.getOrders();
    const o      = orders.find(x => x.id === orderId);
    if (o) await this.returnStock(o.items);
    await this._patch('orders.php', { action: 'reject', id: orderId });
  },

  async setOrderStatus(orderId, status) {
    await this._patch('orders.php', { action: 'status', id: orderId, status });
  },

  /* ─────────────────────────────────────────────────────────
     SECTION 8 : KITCHEN
  ───────────────────────────────────────────────────────── */
  async getKitchen() {
    return (await this._get('kitchen.php')) || [];
  },

  async markKitchenItemDone(kiId) {
    await this._patch('kitchen.php', { action: 'itemDone', id: kiId });
  },

  async markKitchenOrderDone(orderId) {
    await this._patch('kitchen.php', { action: 'orderDone', orderId });
  },

  /* ─────────────────────────────────────────────────────────
     SECTION 9 : PROMPTPAY QR GENERATOR
  ───────────────────────────────────────────────────────── */
  generatePromptPayPayload(amount, settings) {
    const s  = settings || {};
    const id = (s.promptpayId || '').replace(/-/g, '');
    if (!id) return null;

    let accountId = id;
    if (/^0\d{9}$/.test(id)) accountId = '0066' + id.substring(1);

    const aid      = '0016A000000677010111' + '01' + String(accountId.length).padStart(2, '0') + accountId;
    const amtStr   = amount.toFixed(2);
    const amtField = '54' + String(amtStr.length).padStart(2, '0') + amtStr;
    let   payload  = '000201' + '010212' + '29' + String(aid.length).padStart(2, '0') + aid + '5303764' + amtField + '5802TH' + '6304';
    return payload + this._crc16(payload);
  },

  _crc16(str) {
    let crc = 0xFFFF;
    for (let i = 0; i < str.length; i++) {
      crc ^= str.charCodeAt(i) << 8;
      for (let j = 0; j < 8; j++) crc = (crc & 0x8000) ? (crc << 1) ^ 0x1021 : crc << 1;
    }
    return (crc & 0xFFFF).toString(16).toUpperCase().padStart(4, '0');
  },

}; // end API

API.init();

/* ── ARCHIVE (appended) ── */
Object.assign(API, {
  async getArchive(date) {
    const url = date ? BASE + '/archive.php?date=' + encodeURIComponent(date) : BASE + '/archive.php';
    try { const r = await fetch(url); const j = await r.json(); return j.data || { orders:[], dates:[] }; } catch(e) { return { orders:[], dates:[] }; }
  },
  async archiveOrders(date) {
    try { const r = await fetch(BASE+'/archive.php',{method:'POST',headers:{'Content-Type':'application/json'},body:JSON.stringify({date:date||'all'})}); return (await r.json()).data || {archived:0}; } catch(e) { return {archived:0}; }
  },
  async deleteArchiveDate(date) {
    try { const r = await fetch(BASE+'/archive.php',{method:'DELETE',headers:{'Content-Type':'application/json'},body:JSON.stringify({date})}); return (await r.json()).data || {}; } catch(e) { return {}; }
  },
  async deleteArchiveOrder(id) {
    try { const r = await fetch(BASE+'/archive.php',{method:'DELETE',headers:{'Content-Type':'application/json'},body:JSON.stringify({id})}); return (await r.json()).data || {}; } catch(e) { return {}; }
  },
});
