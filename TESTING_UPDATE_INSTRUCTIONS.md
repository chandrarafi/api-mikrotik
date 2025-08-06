# 🔧 Testing Update DHCP Lease - Step by Step Instructions

## 🎯 Problem Analysis

Update function tidak bekerja di Postman dan Dashboard. Mari kita debug secara sistematis.

## 📋 Step 1: Check Current DHCP Leases dengan ID

### PowerShell:

```powershell
Invoke-WebRequest -Uri "http://localhost:8000/api/mikrotik/dhcp/leases/manage" | Select-Object -ExpandProperty Content
```

### cURL:

```bash
curl http://localhost:8000/api/mikrotik/dhcp/leases/manage
```

**Expected Response:**

```json
{
    "success": true,
    "data": [
        {
            "id": "*8",
            "address": "192.168.20.253",
            "comment": "Updated via API"
        },
        { "id": "*15", "address": "192.168.20.21", "comment": "" },
        { "id": "*16", "address": "192.168.1.11", "comment": "" }
    ]
}
```

## 🧪 Step 2: Test Debug Update Endpoint

### Test dengan ID \*15 (PowerShell):

```powershell
$debugBody = @{
    comment = "Debug test comment"
} | ConvertTo-Json

Invoke-WebRequest -Uri "http://localhost:8000/api/mikrotik/dhcp/leases/*15/debug" -Method PUT -Body $debugBody -ContentType "application/json" | Select-Object -ExpandProperty Content
```

### Test dengan ID \*15 (cURL):

```bash
curl -X PUT "http://localhost:8000/api/mikrotik/dhcp/leases/*15/debug" \
  -H "Content-Type: application/json" \
  -d '{"comment": "Debug test comment"}'
```

**Expected Debug Response:**

```json
{
    "success": true,
    "message": "Debug update completed",
    "debug_info": {
        "request_id": "*15",
        "request_data": {"comment": "Debug test comment"},
        "update_data": {"comment": "Debug test comment"},
        "current_lease": {...},
        "updated_lease": {...}
    }
}
```

## 🔍 Step 3: Test Normal Update Endpoint

### Test dengan ID \*15 (PowerShell):

```powershell
$updateBody = @{
    comment = "Normal update test"
} | ConvertTo-Json

Invoke-WebRequest -Uri "http://localhost:8000/api/mikrotik/dhcp/leases/*15" -Method PUT -Body $updateBody -ContentType "application/json" | Select-Object -ExpandProperty Content
```

### Test dengan ID \*15 (cURL):

```bash
curl -X PUT "http://localhost:8000/api/mikrotik/dhcp/leases/*15" \
  -H "Content-Type: application/json" \
  -d '{"comment": "Normal update test"}'
```

## 📊 Step 4: Verify Update in MikroTik

### Check Updated Data:

```powershell
Invoke-WebRequest -Uri "http://localhost:8000/api/mikrotik/dhcp/leases/manage" | Select-Object -ExpandProperty Content
```

**Look for changed comment in ID \*15**

## 🕵️ Step 5: Check Laravel Logs

### Check logs for detailed debug info:

```powershell
Get-Content storage/logs/laravel.log -Tail 50
```

**Look for:**

-   `Updating DHCP lease ID: *15 with data:`
-   `Setting attribute: comment = ...`
-   `Update DHCP lease response:`

## 🚨 Common Issues to Check:

### 1. **ID Encoding Problem**

```
❌ Wrong: /leases/*15  (asterisk not encoded)
✅ Correct: /leases/%2A15  (asterisk URL encoded)
```

### 2. **Request Data Problem**

```json
❌ Wrong: {"comment": null}
✅ Correct: {"comment": "some value"}
```

### 3. **Field Name Mapping**

```
❌ Wrong: mac_address → mac_address
✅ Correct: mac_address → mac-address (in MikroTik)
```

### 4. **Empty Value Handling**

```
❌ Wrong: Skip empty values completely
✅ Correct: Allow empty strings to clear fields
```

## 🔧 Troubleshooting Actions:

### If Update Fails:

1. **Check ID Format:**

    ```powershell
    # Test with URL encoding
    Invoke-WebRequest -Uri "http://localhost:8000/api/mikrotik/dhcp/leases/%2A15" -Method PUT -Body $updateBody -ContentType "application/json"
    ```

2. **Test Minimal Update:**

    ```json
    { "comment": "test" }
    ```

3. **Check Request Validation:**

    - Ensure JSON is valid
    - Check Content-Type header
    - Verify field names

4. **Check MikroTik Connection:**
    ```powershell
    Invoke-WebRequest -Uri "http://localhost:8000/api/mikrotik/status"
    ```

## ✅ Success Criteria:

1. **Debug endpoint returns detailed info**
2. **Normal update endpoint returns success**
3. **Data actually changes in MikroTik**
4. **Dashboard update button works**
5. **Postman update request works**

## 📱 Dashboard Testing:

1. **Open dashboard**: `http://localhost:8000/dashboard`
2. **Click Edit button** on any lease
3. **Change comment field**
4. **Click Save Changes**
5. **Verify table refreshes with new data**

## 🔍 Expected Results:

-   ✅ Debug endpoint should work first
-   ✅ Normal update should work after debug succeeds
-   ✅ Dashboard should work after API is fixed
-   ✅ Postman should work with proper ID encoding

## 📝 Next Steps if Still Failing:

1. Check if MikroTik API service is responding correctly
2. Verify field mapping between Laravel and MikroTik
3. Test with different DHCP lease IDs
4. Check network connectivity to MikroTik router
