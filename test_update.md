# Test Update DHCP Lease

## Current Available IDs (from log):

-   \*8: 192.168.20.253 (DESKTOP-0ALI2I1) - Comment: "Updated via API"
-   \*15: 192.168.20.21 (11:22:33:44:55:66) - No comment
-   \*16: 192.168.1.11 (26:18:99:BD:00:96) - No comment

## Test Update dengan PowerShell:

### Test 1: Update comment lease \*15

```powershell
$updateBody = @{
    comment = "Updated from Postman Test"
} | ConvertTo-Json

Invoke-WebRequest -Uri "http://localhost:8000/api/mikrotik/dhcp/leases/*15" -Method PUT -Body $updateBody -ContentType "application/json"
```

### Test 2: Update comment lease \*16

```powershell
$updateBody = @{
    comment = "Test update comment"
} | ConvertTo-Json

Invoke-WebRequest -Uri "http://localhost:8000/api/mikrotik/dhcp/leases/*16" -Method PUT -Body $updateBody -ContentType "application/json"
```

### Test 3: Update multiple fields

```powershell
$updateBody = @{
    comment = "Multi field update"
    server = "dhcp1"
} | ConvertTo-Json

Invoke-WebRequest -Uri "http://localhost:8000/api/mikrotik/dhcp/leases/*15" -Method PUT -Body $updateBody -ContentType "application/json"
```

## Test dengan cURL:

### Basic update:

```bash
curl -X PUT http://localhost:8000/api/mikrotik/dhcp/leases/*15 \
  -H "Content-Type: application/json" \
  -d '{"comment": "Updated via cURL"}'
```

## Expected Response:

```json
{
    "success": true,
    "message": "DHCP lease updated successfully",
    "data": { "id": "*15" }
}
```

## Debug Steps:

1. Check Laravel log for detailed update process
2. Verify ID format is correct
3. Check data being sent to MikroTik API
4. Verify response from MikroTik

## Common Issues:

-   **ID encoding**: Make sure \* character is properly encoded
-   **Empty values**: Check if empty strings are being filtered out
-   **Field names**: Verify MikroTik field names (mac-address vs mac_address)
-   **Data types**: Check boolean and string conversions
