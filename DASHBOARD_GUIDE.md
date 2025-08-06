# 🖥️ MikroTik DHCP Dashboard Guide

Dashboard web interface untuk testing dan mengelola DHCP leases MikroTik API.

## 🚀 Akses Dashboard

### **1. Homepage**

```
http://localhost:8000/
```

Landing page dengan informasi API dan tombol akses dashboard.

### **2. Dashboard**

```
http://localhost:8000/dashboard
```

Dashboard utama untuk mengelola DHCP leases.

## 📊 Fitur Dashboard

### **🔍 Connection Status**

-   **Green**: Terhubung ke MikroTik router
-   **Red**: Gagal terhubung (check konfigurasi)
-   Menampilkan info router: Host, Port, Username

### **➕ Add New DHCP Lease**

**Required Fields:**

-   **IP Address**: Format IPv4 (contoh: 192.168.1.100)
-   **MAC Address**: Format XX:XX:XX:XX:XX:XX

**Optional Fields:**

-   **Server**: Nama DHCP server (contoh: dhcp1)
-   **Comment**: Keterangan

**Cara Penggunaan:**

1. Isi form di bagian atas dashboard
2. Klik tombol **Add**
3. Lease baru akan muncul di tabel

### **📋 DHCP Leases Table**

**Kolom Informasi:**

-   **ID**: Internal ID MikroTik (untuk edit/delete)
-   **Status**:
    -   🟢 **bound** = Aktif
    -   🟡 **waiting** = Menunggu
-   **IP Address**: Alamat IP yang diberikan
-   **MAC Address**: MAC address device
-   **Server**: DHCP server yang memberikan lease
-   **Host Name**: Nama host device (jika ada)
-   **Expires**: Waktu kadaluarsa lease
-   **Last Seen**: Terakhir terlihat
-   **Comment**: Keterangan

**Filter Buttons:**

-   **🔄 Refresh**: Reload data terbaru
-   **✅ Active Only**: Tampilkan hanya lease aktif (status: bound)
-   **📋 Show All**: Tampilkan semua lease

### **✏️ Edit DHCP Lease**

1. Klik tombol **Edit** (ikon pensil) di tabel
2. Modal edit akan terbuka dengan data saat ini
3. Ubah field yang diperlukan
4. Klik **Save Changes**

**Field yang bisa diedit:**

-   IP Address
-   MAC Address
-   Server
-   Comment
-   Status Disabled (checkbox)

### **🗑️ Delete DHCP Lease**

1. Klik tombol **Delete** (ikon sampah) di tabel
2. Konfirmasi penghapusan
3. Lease akan dihapus dari MikroTik

## 🎯 Workflow Penggunaan

### **Scenario 1: Menambah Static Lease**

```
1. Buka dashboard
2. Isi IP Address: 192.168.1.50
3. Isi MAC Address: AA:BB:CC:DD:EE:FF
4. Isi Comment: "Server Backup"
5. Klik Add
6. Lease muncul di tabel dengan status "waiting"
```

### **Scenario 2: Edit Comment Lease**

```
1. Cari lease di tabel berdasarkan IP/MAC
2. Klik tombol Edit
3. Ubah field Comment
4. Save Changes
5. Table refresh otomatis
```

### **Scenario 3: Hapus Lease yang Tidak Diperlukan**

```
1. Cari lease yang ingin dihapus
2. Klik tombol Delete
3. Konfirmasi "Yes"
4. Lease hilang dari tabel dan MikroTik
```

### **Scenario 4: Monitor Active Leases**

```
1. Klik "Active Only" untuk filter
2. Lihat lease yang sedang aktif
3. Monitor "Expires" untuk lease yang akan habis
4. Klik "Show All" untuk kembali ke view lengkap
```

## 🛠️ Troubleshooting

### **Connection Failed**

```
❌ Problem: Connection status merah
✅ Solution:
   - Check MikroTik router nyala
   - Check IP 192.168.20.1 bisa di ping
   - Check API service aktif di MikroTik
   - Check port 8728 terbuka
```

### **Add Lease Failed**

```
❌ Problem: Error saat add lease
✅ Solution:
   - Check format IP address valid
   - Check format MAC address (XX:XX:XX:XX:XX:XX)
   - Check lease dengan MAC tersebut belum ada
```

### **Table Kosong**

```
❌ Problem: Table tidak menampilkan data
✅ Solution:
   - Click Refresh button
   - Check browser console untuk error
   - Test API endpoint langsung: /api/mikrotik/dhcp/leases/manage
```

## 🔧 Konfigurasi

Edit file `.env` untuk mengubah setting koneksi:

```env
MIKROTIK_HOST=192.168.20.1
MIKROTIK_PORT=8728
MIKROTIK_USERNAME=admin
MIKROTIK_PASSWORD=admin
```

## 📱 Browser Support

Dashboard tested di:

-   ✅ Chrome 90+
-   ✅ Firefox 88+
-   ✅ Safari 14+
-   ✅ Edge 90+

## 🎨 Features Dashboard

-   **Responsive Design**: Bekerja di desktop dan mobile
-   **Real-time Updates**: Data refresh otomatis setelah operasi
-   **Form Validation**: Validasi input client-side dan server-side
-   **Error Handling**: Error messages yang jelas
-   **Loading Indicators**: Feedback visual saat loading
-   **Confirmation Dialogs**: Konfirmasi sebelum delete
-   **Status Indicators**: Visual status connection dan lease

Dashboard siap digunakan untuk production! 🚀
